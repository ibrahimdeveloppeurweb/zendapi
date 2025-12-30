<?php

namespace App\Controller\Client;

use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Entity\Client\Repayment;
use App\Manager\Client\RepaymentManager;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\RepaymentRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="api/private/agency/repayment")
 */
class RepaymentController extends AbstractController
{
    private $ownerRepository;
    private $houseRepository;
    private $repaymentManager;
    private $repaymentRepository; 
    public function __construct(
        OwnerRepository $ownerRepository,
        HouseRepository $houseRepository,        
        RepaymentManager $repaymentManager,
        RepaymentRepository $repaymentRepository
    ){
        $this->ownerRepository = $ownerRepository;
        $this->houseRepository = $houseRepository;                
        $this->repaymentManager = $repaymentManager;
        $this->repaymentRepository = $repaymentRepository;
    }
    
    /**
     * @Route("/", name="index_repayment", methods={"GET"}, 
     * options={"description"="Liste des reversements", "permission"="REPAYMENT:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $owner = null;
        $house = null;
        if(isset($data->owner) && TypeVariable::is_not_null($data->owner)){
          $owner = $this->ownerRepository->findOneByUuid($data->owner);            
        }         
        if (isset($data->house) && TypeVariable::is_not_null($data->house)) {
          $house = $this->houseRepository->findOneByUuid($data->house);
        }

        // liste des reversements d'un proprietaire en fonction de l'etat du reversement    
        // if ($owner && isset($data->etat) && TypeVariable::is_not_null($data->etat)) { 
        //     $repayments = $this->repaymentRepository->findBy(['owner' => $owner, 'etat' => Repayment::ETAT[$data->etat], 'agency' => $agency ], ['createdAt' => 'DESC']);
        //     return $this->json($repayments, 200, [], ['groups' => ['repayment']]);
        // }  

        // // liste des reversements d'un proprietaire      
        // if ($owner) { 
        //     $repayments = $this->repaymentRepository->findBy(['owner' => $owner, 'agency' => $agency], ['createdAt' => 'DESC']);
        //     return $this->json($repayments, 200, [], ['groups' => ['repayment']]);
        // }    
            
        // // liste des reversements d'un bien
        // if ($house) {            
        //   $repayments = $this->repaymentRepository->findBy(['agency' => $agency, 'house' => $house],['createdAt' => 'DESC']);
        //   return $this->json($repayments, 200, [], ['groups' => ['repayment']]);
        // }   

        // $repayments = $this->repaymentRepository->findBy(['agency' => $agency],['createdAt' => 'DESC'], 10);

        $repayments = $this->repaymentRepository->findByAttribution($this->getUser(), $agency, $owner, $house, $data);
        return $this->json($repayments, 200, [], ['groups' => ['repayment']]);
    }
    
    /**
     * @Route("/filter", name="filtre_invoice_repayment", methods={"GET"}, 
     * options={"description"="Liste options facture, depense, et financement pour les reversement", "permission"="REPAYMENT:FILTER"})
     */
    public function filter(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $repayments = $this->repaymentManager->filter($agency, $data);
        return $this->json($repayments, 200, [], ['groups' => []]);
    }

    /**
     * @Route("/new", name="new_repayment", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau reversement", "permission"="REPAYMENT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = json_decode($request->getContent());
            $repayment = $this->repaymentManager->create($data, $agency);
            $response = (new JsonHelper($repayment, 'Reversement ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['repayment']]);
        }
        return $this->json($response, 200, [], ['groups' => ['repayment']]);
    }

    /**
     * @Route("/show", name="repayment_show", methods={"GET"}, 
     * options={"description"="Details d'un reversement", "permission"="REPAYMENT:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $repayment = $this->repaymentRepository->findOneByUuid($data->uuid);
            if(!$repayment){
                $response = (new JsonHelper($repayment, 'Reversement introuvable', 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['repayment']]);
            }else{
                $response = (new JsonHelper($repayment, null, 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['repayment']]);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['repayment']]);
        }
        return $this->json($repayment, 200, [], ['groups' => ['repayment','photo']]);
    }

    /**
     * @Route("/validate", name="validate_repayment", methods={"POST"}, 
     * options={"description"="Validation d'un reversement", "permission"="REPAYMENT:VALIDATE"})
     */
    public function validate(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $repayment = $this->repaymentManager->validate($data, $agency);
            $response = (new JsonHelper($repayment, 'Reversement validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['repayment']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['repayment']]);
        }
        return $this->json($response, 200, [], ['groups' => ['repayment']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_repayment", methods={"POST"},
     * options={"description"="Modifier un reversement", "permission"="REPAYMENT:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $repayment = $this->repaymentManager->update($data, $uuid, $agency);
            $response = (new JsonHelper($repayment, 'Modifier avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['repayment']]);
        }
        return $this->json($response, 200, [], ['groups' => ['repayment']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_repayment", methods={"DELETE"},
     * options={"description"="Supprimer un reversement", "permission"="REPAYMENT:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $repayment = $this->repaymentManager->delete($uuid, $agency);
            $response = (new JsonHelper($repayment, 'Reversement supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['repayment']]);
        }
        return $this->json($response, 200, [], ['groups' => ['repayment']]);
    }
}
