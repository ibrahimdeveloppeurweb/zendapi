<?php

namespace App\Controller\Client;

use App\Helpers\AgencyHelper;
use App\Utils\TypeVariable;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\CustomerRepository;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\InvoiceFolderRepository;
use App\Repository\Client\FolderCustomerRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/folder/invoice")
 */
class InvoiceFolderController extends AbstractController
{
    private $customerRepository;
    private $invoiceFolderRepository;
    private $folderCustomerRepository;

    public function __construct(
        CustomerRepository $customerRepository,
        InvoiceFolderRepository $invoiceFolderRepository,
        FolderCustomerRepository $folderCustomerRepository
    ) {
        $this->customerRepository = $customerRepository;
        $this->invoiceFolderRepository = $invoiceFolderRepository;
        $this->folderCustomerRepository = $folderCustomerRepository;
    }

    /**
     * @Route("/", name="index_invoice_folder", methods={"GET"},
     * options={"description"="Liste des factures dossiers", "permission"="INVOICE:FOLDER:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $folder = null;
        $customer = null;
        if (isset($data->folder) && TypeVariable::is_not_null($data->folder)) {
            $folder = $this->folderCustomerRepository->findOneByUuid($data->folder);
        }
        if (isset($data->customer) && TypeVariable::is_not_null($data->customer)) {
            $customer = $this->customerRepository->findOneByUuid($data->customer);
        }
        if ($folder && isset($data->type) && TypeVariable::is_not_null($data->type)) {
            $invoices = $this->invoiceFolderRepository->findByEtatFolder($folder, $data->type, $agency);
            return $this->json($invoices, 200, [], ['groups' => ['invoiceF']]);
        }
        if ($customer) {
            $invoices = $this->invoiceFolderRepository->findByCustomer($customer, $agency);
            return $this->json($invoices, 200, [], ['groups' => ['invoiceF']]);
        }

        $invoices = $this->invoiceFolderRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 30);
        return $this->json($invoices, 200, [], ['groups' => ['invoiceF']]);
    }
}
