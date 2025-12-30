<?php

namespace App\Controller\Printer\Trustee;

use DateTime;
use App\Utils\Printer;
use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\OwnerCoManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Repository\Client\OwnerCoRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Trustee\TrusteeRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/agency/ownerco")
 */
class OwnerCoPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $ownerCoManager;
    private $userRepository;
    private $agencyRepository;
    private $trusteeRepository;
    private $ownerCoRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        OwnerCoManager $ownerCoManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        TrusteeRepository $trusteeRepository,
        OwnerCoRepository $ownerCoRepository,
        SettingRepository $settingRepository,
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->ownerCoManager = $ownerCoManager;
        $this->userRepository = $userRepository;
        $this->agencyRepository = $agencyRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->settingRepository = $settingRepository;
        $this->ownerCoRepository = $ownerCoRepository;
    }
    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="syndic_proprietaire", methods={"GET"}, 
     * options={"description"="Imprimer la liste des coproprietaires", "permission"="OWNERCO:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $ownerco = $this->ownerCoRepository->findFilter($data, $agency);
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/trustee/ownerco/index.html.twig', [
                'title' => "LISTE DES COPROPRIETAIRES",
                'entete' => "LISTE DES COPROPRIETAIRES",
                'ownerco' => $ownerco,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="syndic_show_printer_owner", methods={"GET"}, 
     * options={"description"="Imprimer du détail du coproprietaires", "permission"="OWNERCO:PRINTER:SHOW"},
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
            $ownerco = $this->ownerCoRepository->findOneByUuid($data->uuid);
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $qrcode = $ownerco && $ownerco->getQrCode() ? $ownerco->getQrCode()->getNom() : null;
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/trustee/ownerco/find.html.twig', [
                'title' => "FICHE DU COPROPRIETAIRE " . $ownerco->getNom(),
                'ownerco' => $ownerco,
                'user' => $user,
                'qrcode' => $qrcode,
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