<?php

namespace App\Controller\Accounting;

use App\Exception\ExceptionApi;
use App\Helpers\JsonHelper;
use App\Manager\Accounting\AccountingSettingManager;
use App\Repository\Accounting\AccountingSettingRepository;
use App\Repository\Admin\AgencyRepository;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route(path="/api/private/accounting/settings")
 */
class AccountingSettingController extends AbstractController {

    public $accountingSettingRepository;
    public $accountingSettingManager;
    public $agencyRepository;

    public function __construct(
        AccountingSettingRepository $accountingSettingRepository,
        AccountingSettingManager $accountingSettingManager,
        AgencyRepository $agencyRepository
    ) {
        $this->accountingSettingRepository = $accountingSettingRepository;
        $this->accountingSettingManager = $accountingSettingManager;
        $this->agencyRepository = $agencyRepository;
    }

    /**
     * @Route("/", name="index_accounting_setting", methods={"GET"}, 
     * options={"description"="Liste des parametres générals de comptabilité", "permission"="ACCOUNTING:SETTING:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $agency = null;
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency)) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }
            if($agency){
                $settings = $this->accountingSettingRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
                return $this->json($settings, 200, [], ['groups' => ['accountingSetting']]);
            }
            $settings = $this->accountingSettingRepository->findBy([], ['id' => 'DESC'], 10);
            return $this->json($settings, 200, [], ['groups' => ['accountingSetting']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['accountingSetting']]);
        }
        return $this->json($settings, 200, [],['groups' => ['accountingSetting']]);
    }

    /**
     * @Route("/{uuid}/show", name="show_accounting_setting", methods={"GET"},
     * options={"description"="Détails des parametres générals de comptabilité", "permission"="ACCOUNTING:SETTING:SHOW"})
     */
    public function show($uuid)
    {
        $settings = null;
        try {
            // $settings = $this->accountingSettingRepository->findOneByUuid($uuid); 
            $agency = $this->agencyRepository->findOneByUuid($uuid);
            $settings = $agency->getAccountingSettings();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['accountingSetting']]);
        }
        return $this->json($settings, 200, [], ['groups' => ['accountingSetting']]);
    }

    /**
     * @Route("/new", name="new_accounting_setting", methods={"POST"}, 
     * options={"description"="Ajouter les paramètres de comptabilité", "permission"="ACCOUNTING:SETTING:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $settings = $this->accountingSettingManager->create($request, $data);
            $response = (new JsonHelper($settings, 'Les paramètres de comptabilité ont été créés avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['accountingSetting', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['accountingSetting', 'file', 'folder']]);
    }


    /**
     * @Route("/{settings}/edit", name="edit_accounting_setting", methods={"POST"}, 
     * options={"description"="Mise à jour des paramètres de comptabilité", "permission"="ACCOUNTING:SETTING:EDIT"})
     */
    public function edit(Request $request, $settings)
    {
        try {
            $data = \json_decode($request->getContent());
            $settings = $this->accountingSettingManager->update($settings, $data);
            $response = (new JsonHelper($settings, 'Les paramètres de comptabilité ont été mis à jour avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['accountingSetting']]);
        }
        
        return $this->json($response, 200, [], ['groups' => ['accountingSetting']]);
    }
}