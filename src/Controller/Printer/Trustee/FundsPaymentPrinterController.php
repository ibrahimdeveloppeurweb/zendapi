<?php

namespace App\Controller\Printer\Trustee;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Services\QrCodeService;
use App\Exception\ExceptionApi;
use App\Entity\Trustee\FundsApeal;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Manager\Trustee\FundsApealManager;
use App\Repository\Client\OwnerRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Trustee\TrusteeRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Trustee\FundsApealRepository;
use App\Repository\Trustee\FundsPaymentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/trustee/fundspayment")
 */
class FundsPaymentPrinterController extends AbstractController
{
    /** @var TypeVariable $type */
    private $type;
    private $printer;
    private $checkManager;
    private $qrCodeService;
    private $userRepository;
    private $ownerRepository;
    private $agencyRepository;
    private $trusteeRepository;
    private $settingRepository;
    private $fundsApealManager;
    private $fundsApealRepository;
    private $fundsPaymentRepository;
    public function __construct(
        Printer $printer,
        TypeVariable $type,
        CheckManager $checkManager,
        QrCodeService $qrCodeService,
        UserRepository $userRepository,
        OwnerRepository $ownerRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        TrusteeRepository $trusteeRepository,
        FundsApealManager $fundsApealManager,
        FundsApealRepository $fundsApealRepository,
        FundsPaymentRepository $fundsPaymentRepository
    ) {
        $this->type = $type;
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->qrCodeService = $qrCodeService;
        $this->userRepository = $userRepository;
        $this->ownerRepository = $ownerRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->fundsApealManager = $fundsApealManager;
        $this->fundsApealRepository = $fundsApealRepository;
        $this->fundsPaymentRepository = $fundsPaymentRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{trustee}/{type}/{etat}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_fundspayment", methods={"GET"}, 
     * options={"description"="Imprimer la liste des reglements", "permission"="FUNDSPAYMENT:PRINTER:LIST"})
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
            $payments = $this->fundsPaymentRepository->findFilter($data, $agency, $trustee);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/trustee/fundspayment/index.html.twig', [
                'title' => "LISTE DES PROVISIONS",
                'entete' => "LISTE DES PROVISIONS",
                'funds' => $payments,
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
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_fundspayment", methods={"GET"}, 
     * options={"description"="Imprimer un reçu de paiement (reglements)", "permission"="FUNDSPAYMENT:PRINTER:SHOW"},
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
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $fundsPayment = $this->fundsPaymentRepository->findOneByUuid($data->uuid);
            $qrcode = $fundsPayment && $fundsPayment->getQrCode() ? $fundsPayment->getQrCode()->getNom() : null;
            $currency = "XOF";
            $setting = $this->settingRepository->findOneByAgency($agency);
            $now = new \DateTime('now');
            $html = $this->renderView('printer/trustee/fundspayment/find.html.twig', [
                'title' => "REÇU DE PAIEMENT " . $fundsPayment->getCode(),
                'entete' => "REÇU DE PAIEMENT " . $fundsPayment->getCode(),
                'fundsPayment' => $fundsPayment,
                'trustee' => $fundsPayment->getTrustee(),
                'now' => $now,
                'user' => $user,
                'currency' => $currency,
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
