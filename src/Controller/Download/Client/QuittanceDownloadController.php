<?php

namespace App\Controller\Download\Client;

use App\Entity\Client\Invoice;
use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\RentRepository;
use App\Repository\Extra\SettingRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/download/agency/rent")
 */
class QuittanceDownloadController extends AbstractController
{
    private $printer;
    private $userRepository;
    private $rentRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        UserRepository $userRepository,
        SettingRepository $settingRepository,
        RentRepository $rentRepository
    ) {
        $this->printer = $printer;
        $this->userRepository = $userRepository;
        $this->rentRepository = $rentRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{userKey}/{uuid}", name="download_printer_quittance", methods={"GET"}, 
     * options={"description"="Télécharger la quittance"})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $rent = $this->rentRepository->findOneByUuid($data->uuid);
            $signPath = $rent  && $rent->getAgency()->getSetting() && $rent->getAgency()->getSetting()->getSignature() ? $rent->getAgency()->getSetting()->getSignature()->getPhotoSrc() : null;
            $signcheck = $signPath && file_exists($this->getParameter('kernel.project_dir') . '/public/' . $signPath);
            $uuids = explode(',', $data->uuid);
            $rents = [];
            if ($uuids && count($uuids) > 0) {
                foreach ($uuids as $uuid) {
                    $rents[] = $this->rentRepository->findOneByUuid($uuid);
                }
            }
            $tenant = $rents[0]->getContract()->getTenant();
            $house = $rents[0]->getContract()->getRental()->getHouse();
            $rental = $rents[0]->getContract()->getRental();
            $total = 0;

            foreach ($rents as $rent) {
                $total += $rent->getMontant();
                if ($rent->getPenality() && !$rent->getPenality()->getDeletedAt()) {
                    $penality = $rent->getPenality();
                    $invoice = $penality->getInvoice();
                    if ($invoice->getEtat() === Invoice::ETAT['SOLDE']) {
                        $total += $penality->getMontant();
                    } else {
                        $total += $invoice->getPaye();
                    }
                }
            }

            $setting = $this->settingRepository->findOneByAgency($rent->getAgency());
            $title = "QUITTANCE DE LOYER";
            $html = $this->renderView('printer/client/rent/find.html.twig', [
                'title' => $title,
                'rents' => $rents,
                'user' => $user,
                'tenant' => $tenant,
                'house' => $house,
                'rental' => $rental,
                'total' => $total,
                'signPath' => $signPath,
                'signcheck' => $signcheck,
                'agency' => $rent->getAgency(),
                'setting' => $setting
            ]);
            $this->printer->pageA4($html, true, $title);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
