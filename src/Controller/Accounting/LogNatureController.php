<?php

namespace App\Controller\Accounting;

use App\Exception\ExceptionApi;
use App\Helpers\JsonHelper;
use App\Manager\Accounting\LogNatureManager;
use App\Repository\Accounting\LogNatureRepository;
use App\Repository\Admin\AgencyRepository;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route(path="/api/private/accounting/log/nature")
 */
class LogNatureController extends AbstractController {

    public $accountingLogNatureRepository;
    public $accountingLogNatureManager;
    public $agencyRepository;

    public function __construct(
        LogNatureRepository $accountingLogNatureRepository,
        LogNatureManager $accountingLogNatureManager,
        AgencyRepository $agencyRepository
    ) {
        $this->accountingLogNatureRepository = $accountingLogNatureRepository;
        $this->accountingLogNatureManager = $accountingLogNatureManager;
        $this->agencyRepository = $agencyRepository;
    }

    /**
     * @Route("/", name="index_accounting_log_nature", methods={"GET"}, 
     * options={"description"="Liste des natures de journaux comptables", "permission"="ACCOUNTING:LOG:NATURE:LIST"})
     */
    public function index(Request $request)
    {
        $natures = [];
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $agency = null;
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency)) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }
            if($agency){
                $natures = $this->accountingLogNatureRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
                return $this->json($natures, 200, [], ['groups' => ['logNature']]);
            }
            $natures = $this->accountingLogNatureRepository->findBy([], ['id' => 'DESC'], 10);
            return $this->json($natures, 200, [], ['groups' => ['logNature']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['logNature']]);
        }
        return $this->json($natures, 200, [],['groups' => ['logNature']]);
    }

    /**
     * @Route("/new", name="new_accounting_log_nature", methods={"POST"}, 
     * options={"description"="Ajouter une nature de journal comptable", "permission"="ACCOUNTING:LOG:NATURE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $nature = $this->accountingLogNatureManager->create($request, $data);
            $response = (new JsonHelper($nature, 'La nature de journal comptable a été ajoutée avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['logNature', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['logNature', 'file', 'folder']]);
    }


    /**
     * @Route("/{nature}/edit", name="edit_accounting_log_nature", methods={"POST"}, 
     * options={"description"="Mettre à jour une nature de journal comptable", "permission"="ACCOUNTING:LOG:NATURE:EDIT"})
     */
    public function edit(Request $request, $nature)
    {
        try {
            $data = \json_decode($request->getContent());
            $nature = $this->accountingLogNatureManager->update($nature, $data);
            $response = (new JsonHelper($nature, 'La nature de journal comptable été mise à jour avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['logNature']]);
        }
        
        return $this->json($response, 200, [], ['groups' => ['logNature']]);
    }

    /**
     * @Route("/{nature}/delete", name="delete_accounting_log_nature", methods={"DELETE"},
     * options={"description"="Supprimer une nature de journal comptable", "permission"="ACCOUNTING:LOG:NATURE:DELETE"})
     */
    public function delete($nature)
    {
        try {
            $nature = $this->accountingLogNatureManager->delete($nature);
            $response = (new JsonHelper(null, 'La nature de journal comptable a été supprimée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['logNature', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['logNature', 'file', 'folder']]);
    }
}