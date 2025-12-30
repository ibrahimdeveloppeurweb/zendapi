<?php

namespace App\Controller\Printer\Trustee;

use App\Utils\Printer;
use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Services\QrCodeService;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Trustee\TrusteeRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/trustee/homeco")
 */
class HomeCoPrinterController extends AbstractController
{
    /** @var TypeVariable $type */
    private $type;
    private $printer;
    private $checkManager;
    private $qrCodeService;
    private $userRepository;
    private $trusteeRepository;
    private $homeCoRepository;
    private $agencyRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        TypeVariable $type,
        CheckManager $checkManager,
        QrCodeService $qrCodeService,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        HomeCoRepository $homeCoRepository,
        SettingRepository $settingRepository,
        TrusteeRepository $trusteeRepository
    ) {
        $this->type = $type;
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->qrCodeService = $qrCodeService;
        $this->userRepository = $userRepository;
        $this->agencyRepository = $agencyRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{trustee}/{type}/{categorie}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_homeco", methods={"GET"}, 
     * options={"description"="Imprimer la liste des maisons (lot)", "permission"="HOMECO:PRINTER:LIST"})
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
            $homes = $this->homeCoRepository->findFilter($data, $agency, $trustee);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $entete = (isset($trustee) && $trustee !== null)?"LISTE DES LOTS DU SYNDIC : " . $trustee->getNom():"LISTE DES LOTS";
            $html = $this->renderView('printer/trustee/homeco/index.html.twig', [
                'title' => "LISTE DES LOTS",
                'entete' => $entete,
                'homes' => $homes,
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
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_homeco", methods={"GET"}, 
     * options={"description"="Imprimer le détail d'une maison (lot)", "permission"="HOMECO:PRINTER:SHOW"},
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
            $home = $this->homeCoRepository->findOneByUuid($data->uuid);
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $qrcode = $home && $home->getQrCode() ? $home->getQrCode()->getNom() : null;
            $trustee = $trustee ? $trustee : $home->getTrustee();
            $setting = $this->settingRepository->findOneByAgency($agency);
            $categorie = ($home->getType() == 'VILLA') ? 'LA VILLA' : 'L\'APPARTEMENT';
            $html = $this->renderView('printer/trustee/homeco/find.html.twig', [
                'title' => "FICHE DE " . $categorie . " " . $home->getNom(),
                'entete' => "FICHE DE " . $categorie . " " . $home->getNom(),
                'house' => $home,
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
