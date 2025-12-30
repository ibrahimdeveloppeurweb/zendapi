<?php

namespace App\Controller\Printer\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Entity\Client\Rent;
use App\Entity\Client\Invoice;
use App\Entity\Client\Contract;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\RentRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/agency/rent")
 */
class RentPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $rentRepository;
    private $agencyRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        RentRepository $rentRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository
    )
    {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->rentRepository = $rentRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}",
     * name="index_printer_rents", methods={"GET"},
     * options={"description"="Imprimer la liste des loyers", "permission"="RENT:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $rents = $this->rentRepository->findFilter($data, null, $agency, $user);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/rent/index.html.twig', [
                'title' => "LISTE DES LOYERS",
                'entete' => "LISTE DES LOYERS",
                'rents' => $rents,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');

        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_rent", methods={"GET"},
     * options={"description"="Imprimer du détail d'une quittance", "permission"="RENT:PRINTER:SHOW"},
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

            $signPath = $agency  && $agency->getSetting() && $agency->getSetting()->getSignature() ? $agency->getSetting()->getSignature()->getPhotoSrc() : null;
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

            // $rent = $this->rentRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $rents[0] && $rents[0]->getQrCode() ? $rents[0]->getQrCode()->getNom() : null;
            $html = $this->renderView('printer/client/rent/find.html.twig', [
                // 'title' => "QUITTANCE DE LOYER N° ".$rent->getCode(),
                'title' => "QUITTANCE DE LOYER",
                // 'rent' => $rent,
                'rents' => $rents,
                'user' => $user,
                'signPath' => $signPath,
                'signcheck' => $signcheck,
                'agency' => $agency,
                'setting' => $setting,
                'tenant' => $tenant,
                'house' => $house,
                'rental' => $rental,
                'total' => $total,
                'agency' => $agency,
                'qrcode' => $qrcode,
            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/associe/{agencyKey}/{userKey}/{items}", name="show_printer_rent_associe", methods={"POST"},
     * options={"description"="Imprimer en association plusieurs quittance", "permission"="RENT:PRINTER:ASSOCIE:SHOW"})
     */
    public function associe(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $rents = new ArrayCollection();
            $contract = null;
            foreach ($data->lignes as $item) {
                if($item->checked === true && TypeVariable::is_not_null($item->uuid) && $item->uuid){
                    /** @var Rent $rent */
                    $rent = $this->rentRepository->findOneByUuid($item->uuid);
                    if(!$rent) {
                        throw new ExceptionApi(
                            "Un ou plusieurs des loyers sélectionnés sont introuvable(s).",
                            ['msg' => "Un ou plusieurs des loyers sélectionnés sont introuvable(s)."],
                            Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    }
                    $contract = $rent->getContract();
                    if($contract && $contract->getEtat() === Contract::ETAT['INACTIF']) {
                        throw new ExceptionApi(
                            "Le " . $contract->getLibelle() . " n'est pas actif.",
                            ['msg' => "Le " . $contract->getLibelle() . " n'est pas actif."],
                            Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    }
                    if($contract && $contract->getEtat() === Contract::ETAT['RESILIE']) {
                        throw new ExceptionApi(
                            "Le " . $contract->getLibelle() . " est résilié.",
                            ['msg' => "Le " . $contract->getLibelle() . " est résilié."],
                            Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    }
                    if($rent->getInvoice()->getEtat() !== Invoice::ETAT['SOLDE']) {
                        throw new ExceptionApi(
                            "Le " . $rent->getMois() . " n'est pas encore soldé.",
                            ['msg' => "Le " . $rent->getMois() . " n'est pas encore soldé."],
                            Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    }
                    if($rent){
                        $rents->add($rent);
                    }
                }
            }
            $setting = $this->settingRepository->findOneByAgency($rents[0]->getAgency());
            $html = $this->renderView('printer/client/rent/associe.html.twig', [
                'title' => "QUITTANCE ASSOCIATIF DE LOYER",
                'rents' => $rents,
                'setting' => $setting,
                'contract' => $contract
            ]);
            return $this->printer->pageA4($html, false, null, 'portrait', 'blob');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
