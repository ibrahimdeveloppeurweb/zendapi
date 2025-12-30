<?php

namespace App\Controller\Download\Agency;

use App\Entity\Client\Contract;
use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\ContractRepository;
use App\Repository\Extra\SettingRepository;
use App\Utils\Convertir;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/download/agency/contract")
 */
class ContractDownloadController extends AbstractController
{
    private $printer;
    private $userRepository;
    private $contractRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        UserRepository $userRepository,
        SettingRepository $settingRepository,
        ContractRepository $contractRepository
    ) {
        $this->printer = $printer;
        $this->userRepository = $userRepository;
        $this->contractRepository = $contractRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{userKey}/{uuid}", name="download_printer_contract", methods={"GET"}, 
     * options={"description"="Télécharger le contrat"})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $contract = $this->contractRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($contract->getAgency());
            $qrcode = $contract && $contract->getQrCode() ? $contract->getQrCode()->getNom() : null;
            $lettre = new Convertir();
            $payeLoyer = $lettre->ConvNumberLetter($contract->getLoyer(), 1, 0);
            $payeCaution = $lettre->ConvNumberLetter($contract->getCaution(), 1, 0);
            $payeAvance = $lettre->ConvNumberLetter($contract->getAvance(), 1, 0);
            $title = $contract->getType() === Contract::TYPE['HABITATION'] ? "CONTRAT D'HABITATION" : "CONTRAT COMMERCIAL";
            $html = $this->renderView('printer/client/contract/find.html.twig', [
                'title' => $title,
                'entete' => $title,
                'contract' => $contract,
                'qrcode' => $qrcode,
                'user' => $user,
                'payeLoyer' => $payeLoyer,
                'payeCaution' => $payeCaution,
                'payeAvance' => $payeAvance,
                'agency' => $contract->getAgency(),
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, true, $title);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
