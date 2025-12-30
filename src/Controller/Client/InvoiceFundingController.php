<?php

namespace App\Controller\Client;

use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\ConstructionRepository;
use App\Repository\Client\InvoiceFundingRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/funding/invoice")
 */
class InvoiceFundingController  extends AbstractController
{
    private $invoiceFundingRepository;
    private $constructionRepository;

    public function __construct(
        InvoiceFundingRepository $invoiceFundingRepository,
        ConstructionRepository $constructionRepository
    ) {
        $this->invoiceFundingRepository = $invoiceFundingRepository;
        $this->constructionRepository = $constructionRepository;
    }

    /**
     * @Route("/", name="index_invoice_funding", methods={"GET"},
     * options={"description"="Liste des factures financement", "permission"="INVOICE:FUNDING:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $construction = null;
        if (isset($data->construction) && TypeVariable::is_not_null($data->construction)) {
            $construction = $this->constructionRepository->findOneByUuid($data->construction);
        }
        if ($construction) {
            $invoices = $this->invoiceFundingRepository->findByConstruction($construction, $agency);
            return $this->json($invoices, 200, [], ['groups' => ['invoiceFu']]);
        }

        $invoices = $this->invoiceFundingRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 30);
        return $this->json($invoices, 200, [], ['groups' => ['invoiceFu']]);
    }
}
