<?php

namespace App\Controller\Client;

use App\Helpers\AgencyHelper;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\RepaymentRepository;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\InvoiceRepaymentRepository;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route(path="/api/private/agency/repayment/invoice")
 */
class InvoiceRepaymentController extends AbstractController
{
    private $ownerRepository;
    private $repaymentRepository;
    private $invoiceRepository;
    public function __construct(
        OwnerRepository $ownerRepository,
        RepaymentRepository $repaymentRepository,
        InvoiceRepaymentRepository $invoiceRepository
    ){
        $this->ownerRepository = $ownerRepository;
        $this->repaymentRepository = $repaymentRepository;
        $this->invoiceRepository = $invoiceRepository;
    }

    /**
     * @Route("/", name="index_invoice_repayment", methods={"GET"},
     * options={"description"="Liste des factures reversements", "permission"="INVOICE:REPAYMENT:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $owner = null;
        $repayment = null;
        $agency = AgencyHelper::agency($this->getUser());
        if (isset($data->owner) && TypeVariable::is_not_null($data->owner)) {
            $owner = $this->ownerRepository->findOneByUuid($data->owner);
        }
        if (isset($data->repayment) && TypeVariable::is_not_null($data->repayment)) {
            $repayment = $this->repaymentRepository->findOneByUuid($data->repayment);
        }
        if ($repayment && isset($data->etat) && TypeVariable::is_not_null($data->etat)) {
            $invoices = $this->invoiceRepository->findByRepayment($repayment, $data->etat, $agency);
            return $this->json($invoices, 200, [], ['groups' => ['invoiceR']]);
        }

        $invoices = $this->invoiceRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 30);
        return $this->json($invoices, 200, [], ['groups' => ['invoiceR']]);
    }
}
