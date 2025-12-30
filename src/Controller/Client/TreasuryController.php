<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\TreasuryManager;
use App\Manager\Client\ContraintManager;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/treasury")
 */
class TreasuryController extends AbstractController
{
    private $treasuryManager;
    private $treasuryRepository;
    private $contraintManager;
    public function __construct(
        TreasuryManager $treasuryManager,
        TreasuryRepository $treasuryRepository,
        ContraintManager $contraintManager
    ) {
        $this->treasuryManager = $treasuryManager;
        $this->treasuryRepository = $treasuryRepository;
        $this->contraintManager = $contraintManager;
    }

    /**
     * @Route("/", name="treasury_index", methods={"GET"}, 
     * options={"description"="Liste des tresoreries", "permission"="TREASURY:LIST"})
     */
    public function index(): Response
    {
        $treasuries = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());  
            $this->contraintManager->actif($agency);
            $treasuries = $this->treasuryRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 20);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['treasury']]);
        }
        return $this->json($treasuries, 200, [], ['groups' => ['treasury']]);          
    }

    /**
     * @Route("/show", name="treasury_show", methods={"GET"},
     * options={"description"="Details d'une tresorerie", "permission"="TREASURY:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $treasury = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)){
                $treasury = $this->treasuryRepository->findOneByUuid($data->uuid);
            }
            if(!$treasury){
                $response = (new JsonHelper($treasury, 'La trésorerie est introuvable', 'success', 201, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['treasury']]);
            }
            $response = (new JsonHelper($treasury, null, 'success', 201, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['treasury']]);
    
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['treasury']]);
        }
        return $this->json($treasury, 200, [], ['groups' => ['treasury','photo']]);
    }

    /**
     * @Route("/new", name="new_treasury", methods={"POST"}, 
     * options={"description"="Ajouter une tresorerie", "permission"="TREASURY:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());  
            $treasury = $this->treasuryManager->create($content, $agency);
            $response = (new JsonHelper($treasury, 'La trésorerie ' . $treasury->getNom() . ' a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['treasury', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['treasury', 'file', 'folder']]);
    }

    /**
     * @Route("/{treasury}/edit", name="edit_treasury", methods={"POST"},
     * options={"description"="Modifier une tresorerie", "permission"="TREASURY:EDIT"})
     */
    public function edit(Request $request, $treasury)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());  
            $treasury = $this->treasuryManager->update($data, $treasury, $agency);
            $response = (new JsonHelper($treasury, 'La trésorerie ' . $treasury->getNom() . ' a été modifié avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['treasury', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['treasury', 'file', 'folder']]);
        }

    }

    /**
     * @Route("/{treasury}/delete", name="delete_treasury", methods={"DELETE"},
     * options={"description"="Supprimer une tresorerie", "permission"="TREASURY:DELETE"})
     */
    public function delete($treasury)
    {
        $agency = AgencyHelper::agency($this->getUser());
        try {
            $treasury = $this->treasuryManager->delete($treasury, $agency);
            $response = (new JsonHelper(null, 'La trésorerie a été supprimée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['treasury', 'file', 'folder']]);
        }
        return $this->json($response, 200, []);
    }

    /**
     * @Route("/account/statements", name="treasury_account_statements", methods={"GET"}, 
     * options={"description"="Relevé de compte d'une trésorerie", "permission"="TREASURY:SHOW"})
     */
    public function accountStatements(Request $request) {
        $statements = [];
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $statements = $this->treasuryManager->getAccountStatements($data);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['treasury']]);
        }
        return $this->json($statements, 200, [], ['groups' => ['treasury', 'file', 'folder']]);
    }

    /**
     * @Route("/{treasury}/reinitialize", name="reinitialize_treasury", methods={"GET"},
     * options={"description"="Réinitialiser une tresorerie", "permission"="TREASURY:REINITIALIZE"})
     */
    public function reinitialize($treasury)
    {
        $agency = AgencyHelper::agency($this->getUser());
        try {
            $treasury = $this->treasuryManager->reinitializeTreasury($treasury, $agency);
            $response = (new JsonHelper(null, 'La trésorerie a été réinitialisée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['treasury', 'file', 'folder']]);
        }
        return $this->json($response, 200, []);
    }
}
