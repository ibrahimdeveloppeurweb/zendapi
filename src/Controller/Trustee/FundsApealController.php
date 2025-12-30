<?php

namespace App\Controller\Trustee;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;

use App\Manager\Trustee\FundsApealManager;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Budget\BudgetRepository;
use App\Repository\Client\OwnerCoRepository;
use App\Repository\Trustee\FundsApealRepository;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/trustee/fundsapeal")
 */
class FundsApealController extends AbstractController
{
    private $em;
    private $fundsApealManager;
    private $trusteeRepository;
    private $houseCoRepository;
    private $homeCoRepository;
    private $ownerCoRepository;
    private $budgetRepository;
    private $fundsApealRepository;

    public function __construct(
        FundsApealManager $fundsApealManager,
        TrusteeRepository $trusteeRepository,
        FundsApealRepository $fundsApealRepository,
        HomeCoRepository $homeCoRepository,
        OwnerCoRepository $ownerCoRepository,
        BudgetRepository $budgetRepository,
        EntityManagerInterface $em
    ) {
        $this->fundsApealManager = $fundsApealManager;
        $this->trusteeRepository = $trusteeRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->ownerCoRepository = $ownerCoRepository;
        $this->budgetRepository = $budgetRepository;
        $this->fundsApealRepository = $fundsApealRepository;
        $this->em = $em;
    }

    /**
     * @Route("/", name="index_funds_apeal", methods={"GET"},
     * options={"description"="Liste des appels de charges", "permission"="FUNDS:APEAL:LIST"},)
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $trustee = null;
        $homeCo = null;
        $ownerCo = null;
        $fundsApeals = [];

        if(isset($data->syndic) && TypeVariable::is_not_null($data->syndic)){
            $trustee = $this->trusteeRepository
                            ->findOneByUuid($data->syndic);
                            
        }

        if(isset($data->owner) && TypeVariable::is_not_null($data->owner)){
            $ownerCo = $this->ownerCoRepository
                            ->findOneByUuid($data->owner);
        }

        if(isset($trustee) && TypeVariable::is_not_null($trustee)){
            $fundsApeals = $this->fundsApealManager->read($trustee, null);
            return $this->json($fundsApeals, 200, [], ['groups' => ['funds-apeal', 'default']]);
        }

        if(isset($ownerCo) && TypeVariable::is_not_null($ownerCo)){
            $agency = AgencyHelper::agency($this->getUser());
            $fundsApeals = $this->fundsApealManager->read(null, $ownerCo,$agency);

            return $this->json($fundsApeals, 200, [], ['groups' => ['funds-apeal', 'default']]);
        }
        
       
        $fundsApeals = $this->fundsApealManager->read(null, null);
        return $this->json($fundsApeals, 200, [], ['groups' => ['funds-apeal', 'default']]);
    }

    /**
     * @Route("/{uuid}/show", name="show_funds_apeal", methods={"GET"}, 
     * options={"description"="Détails d'un appel de charges", "permission"="FUNDS:APEAL:SHOW"})
     */
    public function show($uuid)
    {
        try {
            $fundsApeal = $this->fundsApealManager->readOne($uuid);
            $response = (new JsonHelper($fundsApeal, 'Requête effectuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['home_co']]);
        }
        return $this->json($response, 200, [], ['groups' => ['funds-apeal', 'photo' ,'file', 'folder', 'default']]);
    }

    /**
     * @Route("/{uuid}/show/impayers", name="show_impayers_funds_apeal", methods={"GET"}, 
     * options={"description"="Liste des impayers d'un copropriétaire pour un appel de charges", "permission"="FUNDS:APEAL:IMPAYERS"})
     */
    public function impayers($uuid)
    {
        try {
            $fundsApeal = $this->fundsApealRepository->findOneByUuid($uuid);
            $impayers = $this->fundsApealManager->getImpayesList($fundsApeal);
            $response = (new JsonHelper($impayers, 'Requête effectuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['home_co']]);
        }
        return $this->json($response, 200, [], ['groups' => ['funds-apeal', 'photo' ,'file', 'folder', 'default']]);
    }

    /**
     * @Route("/generate", name="generate_funds_apeal", methods={"POST"}, 
     * options={"description"="Générer les appels de charges", "permission"="FUNDS:APEAL:GENERATE"})
     */
    public function generate(Request $request)
    {
       
        try {
            $data = \json_decode($request->getContent());

            $budget = (isset($data->budget) && $data->budget !== null)?$this->budgetRepository->findOneByUuid($data->budget):null;
            $trustee = (isset($data->syndic) && $data->syndic !== null)?$this->trusteeRepository->findOneByUuid($data->syndic):null;
           
            if(isset($data->budget) && !$this->fundsApealManager->checkGeneration($budget, $data->statut)){
                $response =  (new JsonHelper([], 'Impossible de générer l\'appel de charges car des paiements ont déjà été éffectués', 'success', 422, []))->serialize();
                return $this->json($response, 422, [], ['groups' => ['funds-apeal', 'default']]);
            }
            
            if(isset($data->budget) && !$this->fundsApealManager->checkTantiemeReserve($budget->getTrustee(), $data->statut) && $budget->getTrustee()->getMode() !== 'MONTANT_FIXE'){
                $response =  (new JsonHelper([], "Impossible de générer l'appel de charges, aucun tantième ".\strtolower($data->statut)." n'existe pour le syndic ", 'success', 422, []))->serialize();
                return $this->json($response, 422, [], ['groups' => ['funds-apeal', 'default']]);
            }
            
            $fundsApeals = $this->fundsApealManager->generate($budget, $data->statut, $trustee);
            
            $response = (new JsonHelper($fundsApeals, 'Les appels de charges ont été générés avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['funds-apeal', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['funds-apeal', 'default']]);
    }

    /**
     * Configurer une tâche CRON chaque jour
     * @Route("/status", name="status_funds_apeal", methods={"POST"}, 
     * options={"description"="Actualiser les statuts des appels de charges", "permission"="FUNDS:APEAL:CHECK:STATUS"})
     */
    public function checkStatus(Request $request)
    {
        try {
            $funds = $this->fundsApealRepository
                          ->findAll();

            $fundsApeals = $this->fundsApealManager->checkState($funds);
            $response = (new JsonHelper($fundsApeals, 'Les appels de charges ont été actualisés avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['funds-apeal', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['funds-apeal', 'default']]);
    }
    
}