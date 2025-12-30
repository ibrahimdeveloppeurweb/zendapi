<?php

namespace App\Controller\Printer\Budget;

use App\Utils\Printer;
use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Services\QrCodeService;
use App\Repository\Client\loadCategory;
use App\Manager\Client\CategoryManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Manager\Printer\Admin\CheckManager;
use App\Repository\Budget\BudgetRepository;
use App\Repository\Extra\SettingRepository;
use App\Repository\Trustee\TrusteeRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Budget\LoadCategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/budget/load/category")
 */
class CategoryPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $qrCodeService;
    private $userRepository;
    private $agencyRepository;
    private $budgetRepository;
    private $trusteeRepository;
    private $settingRepository;
    private $loadCategoryRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        QrCodeService $qrCodeService,
        UserRepository $userRepository,
        BudgetRepository $budgetRepository,
        AgencyRepository $agencyRepository,
        TrusteeRepository $trusteeRepository,
        SettingRepository $settingRepository,
        LoadCategoryRepository $loadCategoryRepository

    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->qrCodeService = $qrCodeService;
        $this->userRepository = $userRepository;
        $this->budgetRepository = $budgetRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->loadCategoryRepository = $loadCategoryRepository;
    }

    /**
     * 
     * @Route("/{agencyKey}/{userKey}/{type}/{autre}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_category_trustee", methods={"GET"}, 
     * options={"description"="Imprimer la liste des categories de charge", "permission"="CATEGORY:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $loadCategory = $this->loadCategoryRepository->findFilter($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/budget/category/index.html.twig', [
                'title' => "LISTE DES CATEGORIES DE CHARGE",
                'entete' => "LISTE DES CATEGORIES DE CHARGE",
                'category' => $loadCategory,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null);
            // $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_category", methods={"GET"}, 
     * options={"description"="Imprimer le détail de la catégorie de charge", "permission"="CATEGORY:PRINTER:SHOW"},
     * defaults={"agencyKey"="", "userKey"="", "uuid"=""})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $loadCategory = $this->loadCategoryRepository->findOneByUuid($data->uuid);
            $qrcode = $loadCategory && $loadCategory->getQrCode() ? $loadCategory->getQrCode()->getNom() : null;
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $qrLink = $this->qrCodeService->qr_code('https://syndic-api.zenapi.net' . '/printer/budget/load/category/' . $data->agencyKey . '/' . $data->userKey . '/' . $data->uuid,  $trustee);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/budget/category/find.html.twig', [
                'title' => "DÉTAILS DE LA CATÉGORIE DE CHARGE ",
                'entete' => "DÉTAILS DE LA CATÉGORIE DE CHARGE ",
                'category' => $loadCategory,
                'qrcode' => $qrcode,
                'qrLink' => $qrLink,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
