<?php

namespace App\Controller\Client;

use App\Repository\Client\GroupedContractRepository;
use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Entity\Client\Invoice;
use App\Exception\ExceptionApi;
use App\Manager\Client\InvoiceManager;
use App\Manager\Client\RepaymentManager;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\ContractRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\ShortContractRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/invoice")
 */
class InvoiceController extends AbstractController
{
    private $invoiceManager;
    private $shortRepository;
    private $houseRepository;
    private $tenantRepository;
    private $repaymentManager;
    private $invoiceRepository;
    private $contractRepository;
    private $groupedContractRepository;
    public function __construct(
        InvoiceManager $invoiceManager,
        HouseRepository $houseRepository,
        TenantRepository $tenantRepository,
        RepaymentManager $repaymentManager,
        InvoiceRepository $invoiceRepository,
        ContractRepository $contractRepository,
        ShortContractRepository $shortRepository,
        GroupedContractRepository $groupedContractRepository
    ) {
        $this->invoiceManager = $invoiceManager;
        $this->shortRepository = $shortRepository;
        $this->houseRepository = $houseRepository;
        $this->tenantRepository = $tenantRepository;
        $this->repaymentManager = $repaymentManager;
        $this->invoiceRepository = $invoiceRepository;
        $this->contractRepository = $contractRepository;
        $this->groupedContractRepository = $groupedContractRepository;
    }

    /**
     * @Route("/", name="index_invoice", methods={"GET"},
     * options={"description"="Liste des factures", "permission"="INVOICE:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $short = null;
        $contract = null;
        $house = null;
        $tenant = null;
        $dateFin = null;
        $dateDeb = null;
        $groupedContract = null;

        if (isset($data->tenant) && TypeVariable::is_not_null($data->tenant)) {
            $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
        }
        if (isset($data->house) && TypeVariable::is_not_null($data->house)) {
            $house = $this->houseRepository->findOneByUuid($data->house);
        }
        if (isset($data->contract) && TypeVariable::is_not_null($data->contract)) {
            $contract = $this->contractRepository->findOneByUuid($data->contract);
            if (!$contract) {
                $groupedContract = $this->groupedContractRepository->findOneByUuid($data->contract);
            }
        }
        if (isset($data->contract) && TypeVariable::is_not_null($data->contract) && isset($data->type) && TypeVariable::is_not_null($data->type) && $data->type === 'COURT-TERME') {
            $short = $this->shortRepository->findOneByUuid($data->contract);
        }

        if (
            $house &&
            isset($data->mode) && TypeVariable::is_not_null($data->mode) &&
            isset($data->dateD) && TypeVariable::is_not_null($data->dateD) &&
            isset($data->dateF) && TypeVariable::is_not_null($data->dateF)
        ) {
            $invoices = $this->invoiceRepository->findFilterRepayments($agency, $house, $data->dateD, $data->dateF, $data->mode, $this->getUser());

            $invoices = $this->repaymentManager->filtre($invoices, $agency);
            return $this->json($invoices, 200, []);
        }
        if (
            ($contract || $tenant) &&
            isset($data->etat) && TypeVariable::is_not_null($data->etat) &&
            $data->etat === Invoice::ETAT['SOLDE']
        ) {
            $type = isset($data->type) && TypeVariable::is_not_null($data->type) ? $data->type : null;
            $invoices = $this->invoiceRepository->findByNoSolde($contract, $tenant, $data->etat, $type, $agency, $this->getUser());
            return $this->json($invoices, 200, [], ['groups' => ['invoice']]);
        }
        if ($contract && isset($data->type) && TypeVariable::is_not_null($data->type)) {
            $invoices = $this->invoiceRepository->findByTypeContract($contract, $data->type, $agency, 'CONTRAT', $this->getUser());
            return $this->json($invoices, 200, [], ['groups' => ['invoice']]);
        }
        if ($groupedContract && isset($data->type) && TypeVariable::is_not_null($data->type)) {
            $invoices = $this->invoiceRepository->findByTypeGroupedContract($groupedContract, $data->type, $agency, 'CONTRAT', $this->getUser());
            return $this->json($invoices, 200, [], ['groups' => ['invoice']]);
        }
        if ($short && isset($data->type) && TypeVariable::is_not_null($data->type)) {
            $invoices = $this->invoiceRepository->findByTypeContract($short, $data->type, $agency, 'SHORT', $this->getUser());
            return $this->json($invoices, 200, [], ['groups' => ['invoice']]);
        }
        if (
            $tenant && isset($data->etat) && TypeVariable::is_not_null($data->etat) && isset($data->type) && TypeVariable::is_not_null($data->type)
        ) {
            $invoices = $this->invoiceRepository->findByTenant($tenant, $data->etat, $data->type, $agency, $this->getUser());
            return $this->json($invoices, 200, [], ['groups' => ['invoice']]);
        }
        if (
            $tenant && isset($data->etat) && TypeVariable::is_not_null($data->etat) && !isset($data->type)
        ) {
            $invoices = $this->invoiceRepository->findByTenant($tenant, $data->etat, null, $agency, $this->getUser());
            return $this->json($invoices, 200, [], ['groups' => ['invoice']]);
        }
        if ($tenant && isset($data->type) && TypeVariable::is_not_null($data->type)) {
            $invoices = $this->invoiceRepository->findByTypeTenant($tenant, $data->type, $agency, $this->getUser());
            return $this->json($invoices, 200, [], ['groups' => ['invoice']]);
        }
        if ($tenant && !isset($data->type)) {
            $invoices = $this->invoiceRepository->findByTypeTenant($tenant, null, $agency, $this->getUser());
            return $this->json($invoices, 200, [], ['groups' => ['invoice']]);
        }
        if (isset($data->type) && TypeVariable::is_not_null($data->type)) {
            // $invoices = $this->invoiceRepository->findBy(['agency' => $agency, 'type' => $data->type],['createdAt' => 'DESC'], 30);
            $invoices = $this->invoiceRepository->findByAttribution($this->getUser(), $data, $agency, $house, $contract, $short, $tenant);
            return $this->json($invoices, 200, [], ['groups' => ['invoice']]);
        }
        if (
            $contract &&
            isset($data->etat) && TypeVariable::is_not_null($data->etat) &&
            isset($data->platform) && TypeVariable::is_not_null($data->platform) && $data->platform === "MOBILE") {
            $invoices = $this->invoiceRepository->findByContrat($contract, $data->etat, $agency, $this->getUser());
            return $this->json($invoices, 200, [], ['groups' => ['invoice']]);
        }
        if ($contract && TypeVariable::is_not_null($data->etat) && !isset($data->platform)) {
            $invoices = $this->invoiceRepository->findByEtatExceptContract($contract, $data->etat, $agency, $this->getUser());
            return $this->json($invoices, 200, [], ['groups' => ['invoice']]);
        }
        if (
            $house &&
            isset($data->dateD) && TypeVariable::is_not_null($data->dateD) &&
            isset($data->dateF) && TypeVariable::is_not_null($data->dateF)
        ) {
            $dateDeb = new \DateTime($data->dateD);
            $dateFin = new \DateTime($data->dateF);
            $invoices = [];
            $invoiceRow = $this->invoiceRepository->findByRepayment($agency, $house, $dateDeb, $dateFin, $this->getUser());
            foreach ($invoiceRow as $val) {
                if ($val->getPaye() > 0) {
                    $invoices[] = $val;
                }
            }
            return $this->json($invoices, 200, [], ['groups' => ['invoice']]);
        }

        // $invoices = $this->invoiceRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 30);
        $invoices = $this->invoiceRepository->findByAttribution($this->getUser(), $data, $agency, $house, $contract, $short, $tenant);
        return $this->json($invoices, 200, [], ['groups' => ['invoice']]);
    }

    /**
     * @Route("/show", name="show_invoice", methods={"GET"},
     * options={"description"="Détails d'une factures", "permission"="INVOICE:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $invoice = $this->invoiceRepository->findOneByUuid($data->uuid);

            return $this->json($invoice, 200, [], ['groups' => ['invoice', 'photo','folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['invoice']]);
        }
        return $this->json($invoice, 200, [], ['groups' => ['invoice','photo']]);
    }

    /**
     * @Route("/new", name="new_invoice", methods={"POST"},
     * options={"description"="Ajouter une nouvelle facture", "permission"="INVOICE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $invoice = $this->invoiceManager->create($data, AgencyHelper::agency($this->getUser()));
            $response = (new JsonHelper($invoice, 'Ajouter avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['invoice']]);
        }
        return $this->json($response, 200, [], ['groups' => ['invoice', 'photo','folder']]);
    }

    /**
     * @Route("/dash/viewer", name="invoice_dash_viewer", methods={"POST"},
     * options={"description"="Visualiser les donnees dans le tableau de bord widget Proprietaire", "permission"="OWNER:DASH:VIEWER"})
     */
    public function viewer(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $invoices = $this->invoiceRepository->findByDashViewer($agency, $content);
            $response = (new JsonHelper($invoices, 'Requete effectuer avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['invoice', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['invoice', 'file', 'folder']]);
    }

    /**
     * @Route("/{invoice}/edit", name="edit_invoice", methods={"POST"},
     * options={"description"="Modifier une facture ", "permission"="INVOICE:EDIT"})
     */
    public function edit(Request $request, $invoice)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $invoice = $this->invoiceManager->update($data, $invoice, $agency);
            $response = (new JsonHelper($invoice, 'Facture modifiée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['invoice', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['invoice', 'photo']]);
    }

    /**
     * @Route("/{invoice}/delete", name="delete_invoice", methods={"DELETE"},
     * options={"description"="Supprimer une facture", "permission"="INVOICE:DELETE"})
     */
    public function delete($invoice)
    {
        try {
            $this->invoiceManager->delete($invoice);
            $response = (new JsonHelper(null, 'Facture supprimée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['invoice', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['invoice', 'photo']]);
    }
}