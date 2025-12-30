<?php

namespace App\Manager\Budget;

use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Entity\Budget\TypeLoad;
use App\Repository\Accounting\AccountRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Budget\LoadCategoryRepository;
use App\Repository\Budget\TypeLoadRepository;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class TypeLoadManager
{
    private $em;
    /** @var User */
    private $user;
    private $loadCategoryRepository;
    private $typeLoadRepository;
    private $accountRepository;
    public function __construct(
        EntityManagerInterface $em,
        LoadCategoryRepository $loadCategoryRepository,
        TokenStorageInterface $tokenStorage,
        TypeLoadRepository $typeLoadRepository,
        AccountRepository $accountRepository
    ) {
        $this->em = $em;
        $this->loadCategoryRepository = $loadCategoryRepository;
        $this->typeLoadRepository = $typeLoadRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
        $this->accountRepository = $accountRepository;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return TypeLoad
     */
    public function create(object $data, Agency $agency)
    {
        $this->checkRequirements($data, $agency);
        $typeLoad = new TypeLoad();
        $this->add($data, $typeLoad, $agency);
        $this->em->flush();
        // return $typeLoad;
    }

    /**
     * Function Add
     * @param object $data
     * @param TypeLoad $typeLoad
     * @return void
     */
    public function add(object $data, TypeLoad $typeLoad, Agency $agency)
    {
        $loadCategory = $this->loadCategoryRepository->findOneByUuid($data->category);
        // on enregistre les type de charges
        if ($data->uuid != null) {
            $typeLoad
                ->setAgency($agency)
                ->setLoadCategory($loadCategory)
                ->setLibelle($data->libelle);
        } else {
            foreach ($data->products as $item) {
                $typeLoad = new TypeLoad();
                $typeLoad
                    ->setAgency($agency)
                    ->setLoadCategory($loadCategory)
                    ->setLibelle($item->libelle);
                $this->em->persist($typeLoad);
            }
        }
        $this->em->persist($typeLoad);
    }

    /**
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @return TypeLoad
     */
    public function update(object $data, string $uuid, Agency $agency)
    {
        $typeLoad = $this->typeLoadRepository->findOneByUuid($uuid);
        if (!$typeLoad) {
            throw new ExceptionApi(
                'le type de charge lié a ce code comptable est introuvable',
                ['msg' => 'le type de charge lié a ce code comptable est introuvable'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->add($data, $typeLoad, $agency);
        $this->em->flush();
        return $typeLoad;
    }

    /**
     * @param string $uuid
     * @param Agency $agency
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        $typeLoad  = $this->typeLoadRepository->findOneByUuid($uuid);
        if (!$typeLoad) {
            throw new ExceptionApi(
                'Cette type de charge n\'existe pas.',
                ['msg' => 'Cette type de charge n\'existe pas.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($typeLoad);
        $this->em->flush();
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency)
    {
        if (count($data->products) > 0 && $data->uuid == null) {
            foreach ($data->products as $item) {
                $loadCategory = $this->loadCategoryRepository->findOneByUuid($data->category);
                $check = $this->typeLoadRepository->findOneBy(['libelle' => $item->libelle, 'agency' => $agency, 'loadCategory' => $loadCategory]);
                if ($check) {
                    throw new ExceptionApi(
                        'Il existe déjà un type de charge nommé ' . $item->libelle . '.',
                        ['msg' => 'Il existe déjà un type de charge nommé ' . $item->libelle . '.'],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
        } else {
            $check = $this->typeLoadRepository->findOneBy(['libelle' => $data->libelle, 'agency' => $agency]);
            if ($check) {
                throw new ExceptionApi(
                    'Il existe déjà un type de charge nommé ' . $data->libelle . '.',
                    ['msg' => 'Il existe déjà un type de charge nommé ' . $data->libelle . '.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
    }
}
