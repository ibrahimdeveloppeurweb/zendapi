<?php

namespace App\Manager\Budget;

use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Entity\Budget\Budget;
use App\Entity\Budget\OptionBudget;
use App\Repository\Budget\TypeLoadRepository;
use App\Repository\Budget\LoadCategoryRepository;
use App\Repository\Trustee\TypeTantiemeRepository;
use App\Repository\Budget\OptionBudgetRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Trustee\MandateSyndicRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Budget\BudgetRepository;
use App\Manager\Trustee\FundsApealManager;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class BudgetManager
{
    private $em;
    /** @var User */
    private $user;
    private $trusteeRepository;
    private $typeLoadRepository;
    private $budgetRepository;
    private $optionBudgetRepository;
    private $typeTantiemeRepository;
    private $loadCategoryRepository;
    private $mandateRepository;
    private $fundsApealManager;
    public function __construct(
        EntityManagerInterface $em,
        TrusteeRepository $trusteeRepository,
        TokenStorageInterface $tokenStorage,
        BudgetRepository $budgetRepository,
        MandateSyndicRepository $mandateRepository,
        TypeLoadRepository $typeLoadRepository,
        OptionBudgetRepository $optionBudgetRepository,
        TypeTantiemeRepository $typeTantiemeRepository,
        LoadCategoryRepository $loadCategoryRepository,
        FundsApealManager $fundsApealManager
    ) {
        $this->em = $em;
        $this->trusteeRepository = $trusteeRepository;
        $this->mandateRepository = $mandateRepository;
        $this->budgetRepository = $budgetRepository;
        $this->typeLoadRepository = $typeLoadRepository;
        $this->fundsApealManager = $fundsApealManager;
        $this->loadCategoryRepository = $loadCategoryRepository;
        $this->optionBudgetRepository = $optionBudgetRepository;
        $this->typeTantiemeRepository = $typeTantiemeRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return Budget
     */
    public function create(object $data, Agency $agency): Budget
    {
        $this->checkRequirements($data, $agency);
        $budget = new Budget();
        $this->add($data, $budget, $agency);
        $this->em->flush();
        return $budget;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return Budget
     */
    public function elaborated(object $data, Agency $agency)
    {
        $option = [];
        foreach ($data->options as $item) {
            $option =  $this->optionBudgetRepository->findOneByUuid($item->uuid);
            if (!$option) {
                throw new ExceptionApi(
                    'Cette catégorie de charge' . $item->libelleType . ' est introuvable',
                    ['msg' => 'Cette catégorie de charge' . $item->libelleType . ' est introuvable'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            $option
                ->setMontantP($item->budgetP ? $item->budgetP : 0)
                ->setMontantV($item->budgetV ? $item->budgetP : $item->budgetP)
                ->setAgency($agency);
            $this->em->persist($option);
        }
        $this->em->flush();
        return $option;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return Budget
     */
    public function validate(object $data, Agency $agency)
    {
        $budget = $this->budgetRepository->findOneByUuid($data->uuid);
        if (!$budget) {
            throw new ExceptionApi(
                'Ce budget est introuvable',
                ['msg' => 'Ce budget est introuvable'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $budget->setEtat($data->etat);
        $this->em->persist($budget);
        $this->em->flush();        
        return $budget;
    }

     /**
     * @param object $data
     * @param Agency $agency
     * @return Budget
     */
    public function cloture(object $data, Agency $agency)
    {
        $budget = $this->budgetRepository->findOneByUuid($data->uuid);
        if (!$budget) {
            throw new ExceptionApi(
                'Ce budget est introuvable',
                ['msg' => 'Ce budget est introuvable'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $budget->setEtat(BUDGET::ETAT[$data->etat]);
        $budget->setStatut(BUDGET::STATUT['TERMINE']);
        $this->em->persist($budget);
        $this->em->flush();        
        return $budget;
    }

    /**
     * Function Add
     * @param object $data
     * @param Budget $budget
     * @return void
     */
    public function add(object $data, Budget $budget, Agency $agency)
    {
        if ($budget->getId() === null) {
            $trustee =  $this->trusteeRepository->findOneByUuid($data->trustee);
            $mandat =  $this->mandateRepository->findOneByUuid($data->mandat);
            $budget
                ->setTrustee($trustee)
                ->setAgency($agency)
                ->setAnneeEx($mandat->getAnneeEx());
        }
        if (isset($data->etat) && $data->etat != null) {
            $budget
                ->setEtat(Budget::ETAT[$data->etat]);
        }
        if (isset($data->options)) {
            $this->elaborated($data, $agency);
        }
        if (isset($data->types)) {
            foreach ($data->types as $item) {
                $option =  $this->optionBudgetRepository->findOneByUuid(isset($item->uuid) ? $item->uuid : null);
                $option = $option ? $option : new OptionBudget();
                $typeL = $this->typeLoadRepository->findOneByUuid($item->type);
                $option
                    ->setBudget($budget)
                    ->setTypeLoad($typeL)
                    ->setAgency($agency);

                // enregistrement des types de trantiemes
                if (isset($item->tantieme) && $item->tantieme !== null && $item->tantieme !== '') {
                    $tantieme = $this->typeTantiemeRepository->findOneByUuid($item->tantieme);
                    $loadCategory = $this->loadCategoryRepository->findOneByUuid($item->categoryUuid);
                    $loadCategory->addTypeTantieme($tantieme);

                    $this->em->persist($loadCategory);
                    $this->em->flush();                            
                }
                $this->em->persist($option);
            }
        }
        // on supprimer les elements s'il yen a
        if (isset($data->deleted) && count($data->deleted) > 0) {
            foreach ($data->deleted as $value) {
                if ($value->uuid != null && $value->uuid != 'null') {
                    $option =  $this->optionBudgetRepository->findOneByUuid($value->uuid);
                    $this->em->remove($option);
                }
            }
        }
        $this->em->persist($budget);
    }

    /**
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @return Budget
     */
    public function update(object $data, string $uuid, Agency $agency)
    {
        $budget = $this->budgetRepository->findOneByUuid($uuid);
        if (!$budget) {
            throw new ExceptionApi(
                'Ce budget est introuvable',
                ['msg' => 'Ce budget est introuvable'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->add($data, $budget, $agency);
        $this->em->flush();
        return $budget;
    }

    /**
     * @param string $uuid
     * @param Agency $agency
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        $budget  = $this->budgetRepository->findOneByUuid($uuid);
        if (!$budget) {
            throw new ExceptionApi(
                'Ce budget n\'existe pas.',
                ['msg' => 'Ce budget n\'existe pas.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        } 
        $this->em->remove($budget);
        $this->em->flush();
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency)
    {
        $trustee =  $this->trusteeRepository->findOneByUuid($data->trustee);
        $mandat =  $this->mandateRepository->findOneByUuid($data->mandat);
        if ($trustee && $mandat) {
            $annnee = $mandat->getAnneeEx();
            $check = $this->budgetRepository->findOneBy(['trustee' => $trustee, 'agency' => $agency, 'anneeEx' => $annnee]);
            if ($check) {
                throw new ExceptionApi(
                    'Il existe déjà un budget pour l\'année d\'exercice ' . $annnee . '.',
                    ['msg' => 'Il existe déjà un budget pour l\'année d\'exercice ' . $annnee . '.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        } else {
            throw new ExceptionApi(
                'Aucun syndic ou aucun mandat  trouvé .',
                ['msg' => 'Aucun syndic ou aucun mandat trouvé.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
