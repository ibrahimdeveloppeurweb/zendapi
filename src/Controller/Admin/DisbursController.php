<?php

namespace App\Controller\Admin;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Admin\DisbursManager;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Admin\DisbursRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Billing\TransactionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/admin/disburs")
 */
class DisbursController extends AbstractController
{
    private $disbursManager;
    private $agencyRepository;
    private $disbursRepository;
    private $transactionRepository;
    public function __construct(
        DisbursManager $disbursManager,
        AgencyRepository $agencyRepository,
        DisbursRepository $disbursRepository,
        TransactionRepository $transactionRepository
    ){
        $this->disbursManager = $disbursManager;
        $this->agencyRepository = $agencyRepository;
        $this->disbursRepository = $disbursRepository;
        $this->transactionRepository = $transactionRepository;
    }

    /**
     * @Route("/", name="index_disburs", methods={"GET"}, 
     * options={"description"="Liste des décaissements", "permission"="DISBURS:LIST"})
     */
    public function index()
    {
        $agencys = $this->disbursRepository->findBy([], ['createdAt' => 'DESC'], 10);
        return $this->json($agencys, 200, [], ['groups' => ['disburs', 'file', 'folder']]);
    }

    /**
     * @Route("/show", name="show_disburs", methods={"GET"},
     * options={"description"="Détails d'un décaissement", "permission"="DISBURS:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $disburs = null;
            if (isset($data->code) && TypeVariable::is_not_null($data->code)) {
                $disburs = $this->disbursRepository->findOneByCode($data->code);
            } else if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $disburs = $this->disbursRepository->findOneByUuid($data->uuid);
            }
            return $this->json($disburs, 200, [], ['groups' => ['disburs', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['disburs']]);
        }
        return $this->json($disburs, 200, [], ['groups' => ['disburs','photo']]);
    }

    /**
     * @Route("/new", name="new_disburs", methods={"POST"}, 
     * options={"description"="Ajouter un décaissement", "permission"="DISBURS:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $disburs = $this->disbursManager->create($data);
            $response = (new JsonHelper($disburs, 'Le décaissement ' . $disburs->getLibelle() . ' a été ajouté avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['disburs', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['disburs', 'file', 'folder']]);
    }

    /**
     * @Route("/{disburs}/edit", name="edit_disburs", methods={"POST"}, 
     * options={"description"="Modifier un décaissement", "permission"="DISBURS:EDIT"})
     */
    public function edit(Request $request, $disburs)
    {
        try {
            $data = \json_decode($request->getContent());
            $disburs = $this->disbursManager->update($disburs, $data);
            $response = (new JsonHelper($disburs, 'Décaissement' . $disburs->getLibelle() . ' a été modifié avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['disburs']]);
        }
        
        return $this->json($response, 200, [], ['groups' => ['disburs']]);
    }

    /**
     * @Route("/{uuid}/validate", name="validate_disburs", methods={"POST"}, 
     * options={"description"="Validation d'un décaissement", "permission"="DISBURS:VALIDATE"})
     */
    public function validate($uuid)
    {
        try {
            $dirburs = $this->disbursManager->validate($uuid);
            $response = (new JsonHelper($dirburs, 'Décaissement validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['dirburs', 'file', 'folder', 'searchable']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['dirburs', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['paymdirbursentF', 'file', 'folder']]);
    }

    /**
     * @Route("/{disburs}/delete", name="delete_disburs", methods={"DELETE"},
     * options={"description"="Supprimer un décaissement", "permission"="DISBURS:DELETE"})
     */
    public function delete($disburs)
    {
        try {
            $disburs = $this->disbursManager->delete($disburs);
            $response = (new JsonHelper(null, 'Le décaissement a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['disburs', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['disburs', 'file', 'folder']]);
    }
}