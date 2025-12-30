<?php

namespace App\Controller\Download\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Entity\Client\Invoice;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Extra\SettingRepository;
use App\Repository\Client\InvoiceRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/download/agency/invoice")
 */
class InvoiceDownloadController extends AbstractController
{
    private $printer;
    private $userRepository;
    private $invoiceRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        UserRepository $userRepository,
        SettingRepository $settingRepository,
        InvoiceRepository $invoiceRepository
    ) {
        $this->printer = $printer;
        $this->userRepository = $userRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{userKey}/{uuid}", name="download_printer_invoice", methods={"GET"}, 
     * options={"description"="Télécharger la facture en fonction de leur type"})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $invoice = $this->invoiceRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($invoice->getAgency());
            $title = null;
            if ($invoice->getType() === Invoice::TYPE['ENTREE']) {
                $title = "FACTURE D'ENTRÉE N° " . $invoice->getCode();
            } elseif ($invoice->getType() === Invoice::TYPE['PENALITE']) {
                $title = "FACTURE DE PENALITÉ N° " . $invoice->getCode();
            } elseif ($invoice->getType() === Invoice::TYPE['AUTRE']) {
                $title = "FACTURE N° " . $invoice->getCode();
            } elseif ($invoice->getType() === Invoice::TYPE['RESILIATION']) {
                $title = "FACTURE DE RÉSILIATION N° " . $invoice->getCode();
            } elseif ($invoice->getType() === Invoice::TYPE['RENOUVELLEMENT']) {
                $title = "FACTURE DE RENOUVELLEMENT N° " . $invoice->getCode();
            }
            $html = $this->renderView('printer/client/invoice/find.html.twig', [
                'title' => $title,
                'entete' => $title,
                'invoice' => $invoice,
                'type' => $invoice->getType(),
                'user' => $user,
                'agency' => $invoice->getAgency(),
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, true, $title);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
