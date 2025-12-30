<?php

namespace App\Controller\Printer\Trustee;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Services\QrCodeService;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Trustee\HouseCoRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/trustee/houseco")
 */
class HouseCoPrinterController extends AbstractController
{
    /** @var TypeVariable $type */
    private $type;
    private $printer;
    private $checkManager;
    private $qrCodeService;
    private $userRepository;
    private $agencyRepository;
    private $trusteeRepository;
    private $houseCoRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        TypeVariable $type,
        CheckManager $checkManager,
        QrCodeService $qrCodeService,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        HouseCoRepository $houseCoRepository,
        TrusteeRepository $trusteeRepository
    ) {
        $this->type = $type;
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->qrCodeService = $qrCodeService;
        $this->userRepository = $userRepository;
        $this->agencyRepository = $agencyRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->houseCoRepository = $houseCoRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{trustee}/{type}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_houseco", methods={"GET"}, 
     * options={"description"="Imprimer la liste des immeubles (lot)", "permission"="HOUSECO:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $houses = $this->houseCoRepository->findFilter($data, $agency, $trustee);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/trustee/houseco/index.html.twig', [
                'title' => "LISTE DES IMMEUBLES",
                'entete' => "LISTE DES IMMEUBLES",
                'houses' => $houses,
                'user' => $user,
                'agency' => $agency,
                'trustee' => $trustee,
                'setting' => $setting,
                'trustee' => $trustee
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_houseco", methods={"GET"}, 
     * options={"description"="Imprimer le détail d'un immeuble (lot)", "permission"="HOUSECO:PRINTER:SHOW"},
     * defaults={"agencyKey"="", "userKey"="", "uuid"=""})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $house = $this->houseCoRepository->findOneByUuid($data->uuid);
            // dd($house);
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $qrcode = $house && $house->getQrCode() ? $house->getQrCode()->getNom() : null;
            $trustee = $trustee ? $trustee : $house->getTrustee();
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/trustee/houseco/find.html.twig', [
                'title' => "FICHE DU BIEN " . $house->getNom(),
                'entete' => "FICHE DU BIEN " . $house->getNom(),
                'house' => $house,
                'qrcode' => $qrcode,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'trustee' => $trustee

            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
