<?php

namespace App\Controller\Provider;

use App\Helpers\JsonHelper;
use App\Repository\Client\OwnerRepository;
use App\Utils\TypeVariable;
use App\Entity\Provider\InvoiceCo;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Provider\InvoiceCoManager;
use App\Manager\Provider\InvoiceCoOwnerManager;
use App\Repository\Provider\InvoiceCoRepository;
use App\Repository\Trustee\TrusteeRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\ProviderRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\ConstructionRepository;
use App\Repository\Provider\InvoiceCoOwnerRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/invoicecoowner")
 */
class InvoiceCoOwnerController extends AbstractController
{
    private $constructionRepository;
    private $trusteeRepository;
    private $invoiceCoRepository;
    private $invoiceCoManager;
    private $ownerRepository;
    private $providerRepository;
    public function __construct(
        ConstructionRepository $constructionRepository,
        InvoiceCoOwnerRepository $invoiceCoRepository,
        TrusteeRepository $trusteeRepository,
        ProviderRepository $providerRepository,
        InvoiceCoOwnerManager $invoiceCoManager,
        OwnerRepository $ownerRepository
    ) {
        $this->constructionRepository = $constructionRepository;
        $this->invoiceCoRepository = $invoiceCoRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->providerRepository = $providerRepository;
        $this->invoiceCoManager = $invoiceCoManager;
        $this->ownerRepository = $ownerRepository;
    }

    /**
     * @Route("/", name="index_invoice_co_owner", methods={"GET"}, 
     * options={"description"="Liste des factures tiers (Prestataire, Fournisseur)", "permission"="INVOICE:CO:OWNER:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $construction = null;
        $trustee = null;
        $provider = null;
        $etat = null;
        if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid) && (isset($data->type) && TypeVariable::is_not_null($data->type)) && $data->type === "PRESTATION") {
            $construction = $this->constructionRepository->findOneByUuid($data->uuid);
        }

        if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid) && (isset($data->type) && TypeVariable::is_not_null($data->type)) && $data->type === "FACTURE") {
            $provider = $this->providerRepository->findOneByUuid($data->uuid);
        }

        if (isset($data->etat) && TypeVariable::is_not_null($data->etat)) {
            $etat = $data->etat;
        }

        if (isset($data->syndic) && TypeVariable::is_not_null($data->syndic) && $data->syndic != '' && $data->syndic != null && $data->syndic != 'null') {
            $trustee = $this->trusteeRepository
                ->findOneByUuid($data->syndic);
        }

        if ($construction) {
            $invoiceCos = $this->invoiceCoRepository->findBy(['agency' => $agency, 'construction' => $construction], ['id' => 'DESC']);
            return $this->json($invoiceCos, 200, [], ['groups' => ['invoiceCo_owner', 'file', 'folder', 'default']]);
        }

        if ($provider && $etat) {
            $invoiceCos = $this->invoiceCoRepository->findBy(['agency' => $agency, 'provider' => $provider, 'etat' => $etat], ['id' => 'DESC']);
            return $this->json($invoiceCos, 200, [], ['groups' => ['invoiceCo_owner', 'file', 'folder', 'default']]);
        }

        if ($provider) {
            $invoiceCos = $this->invoiceCoRepository->findBy(['agency' => $agency, 'provider' => $provider], ['id' => 'DESC']);
            return $this->json($invoiceCos, 200, [], ['groups' => ['invoiceCo_owner', 'file', 'folder', 'default']]);
        }

        if ($etat) {
            $invoiceCos = $this->invoiceCoRepository->findBy(['agency' => $agency, 'etat' => $etat], ['id' => 'DESC']);
            return $this->json($invoiceCos, 200, [], ['groups' => ['invoiceCo_owner', 'file', 'folder', 'default']]);
        }

        if ($construction && $construction->getFunding() !== null && (isset($data->type) && TypeVariable::is_not_null($data->type))) {
            $invoiceCos = $this->invoiceCoRepository->findBy([
                'agency' => $agency,
                'construction' => $construction,
                'type' => InvoiceCo::TYPE[$data->type]
            ], ['id' => 'DESC']);
            return $this->json($invoiceCos, 200, [], ['groups' => ['invoiceCo_owner', 'file', 'folder', 'default']]);
        }
        //Liste des factures d'un syndic
        if ($trustee) {
            $invoiceCos = $this->invoiceCoRepository->findBy(['agency' => $agency, 'trustee' => $trustee], ['id' => 'DESC'], 10);
            return $this->json($invoiceCos, 200, [], ['groups' => ['default', 'invoiceCo_owner', 'file', 'folder']]);
        }

        $invoiceCos = $this->invoiceCoRepository->findList($data, $agency);
        return $this->json($invoiceCos, 200, [], ['groups' => ['invoiceCo_owner', 'file', 'folder', 'default']]);
    }

    /**
     * @Route("/totalinvoice", name="total_invoice_co_owner", methods={"GET"}, 
     * options={"description"="Somme total des paiements des factures tiers (Prestataire, Fournisseur)", "permission"="TOTAL:INVOICE:CO:OWNER"})
     */
    public function totalInvoice(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $trustee = null;
        $provider = null;
        $owner = null;
        
        if (isset($data->provider) && TypeVariable::is_not_null($data->provider) && $data->provider != '' && $data->provider != null && $data->provider != 'null') {
            $provider = $this->providerRepository->findOneByUuid($data->provider);
        }

        if (isset($data->owner) && TypeVariable::is_not_null($data->owner) && $data->owner != '' && $data->owner != null && $data->owner != 'null') {
            $owner = $this->ownerRepository->findOneByUuid($data->owner);
        }

        if (isset($data->syndic) && TypeVariable::is_not_null($data->syndic) && $data->syndic != '' && $data->syndic != null && $data->syndic != 'null') {
            $trustee = $this->trusteeRepository
                ->findOneByUuid($data->syndic);
        }

        if ($provider) {
            $data->provider = $provider->getId();
            $total = $this->invoiceCoRepository->getTotal($data, $agency);
            return $this->json($total, 200, [], ['groups' => ['invoiceCo_owner', 'file', 'folder', 'default']]);
        }

        if ($owner) {
            $data->owner = $owner->getId();
            $total = $this->invoiceCoRepository->getTotal($data, $agency);
            return $this->json($total, 200, [], ['groups' => ['invoiceCo_owner', 'file', 'folder', 'default']]);
        }

        if ($trustee) {
            $data->syndic = $trustee->getId();
            $total = $this->invoiceCoRepository->getTotal($data, $agency);
            return $this->json($total, 200, [], ['groups' => ['invoiceCo_owner', 'file', 'folder', 'default']]);
        }

        return $this->json(0, 200, [], ['groups' => ['invoiceCo_owner', 'file', 'folder', 'default']]);
    }

    /**
     * @Route("/new", name="new_invoice_co_owner", methods={"POST"}, 
     * options={"description"="Ajouter une nouvelle facture tiers (Prestataire, Fournisseur)", "permission"="INVOICE:CO:OWNER:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $invoiceCo = $this->invoiceCoManager->create($data, $agency);
            $response = (new JsonHelper($invoiceCo, 'Facture ajoutée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['invoiceCo_owner']]);
        }
        return $this->json($response, 200, [], ['groups' => ['invoiceCo_owner', 'file', 'folder', 'default']]);
    }

    /**
     * @Route("/show", name="invoice_co_show_owner", methods={"GET"}, 
     * options={"description"="Details d'une facture tiers (Prestataire, Fournisseur)", "permission"="INVOICE:CO:OWNER:SHOW"})
     */
    public function show(Request $request)
    {

        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $invoiceCo = $this->invoiceCoRepository->findOneByUuid($data->uuid);
            if (!$invoiceCo) {
                $response = (new JsonHelper($invoiceCo, 'Facture introuvable', 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['invoiceCo_owner', 'default', 'folder']]);
            } else {
                $response = (new JsonHelper($invoiceCo, null, 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['invoiceCo_owner', 'default', 'folder']]);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['invoiceCo_owner', 'file', 'folder', 'default']]);
        }
    }

    /**
     * @Route("/{uuid}/validate", name="validate_invoice_co_owner", methods={"POST"}, 
     * options={"description"="Validation d'une facture tiers (Prestataire, Fournisseur)", "permission"="INVOICE:CO:OWNER:VALIDATE"})
     */
    public function validate($uuid)
    {
        try {
            $invoiceCo = $this->invoiceCoManager->validate($uuid);
            $response = (new JsonHelper($invoiceCo, 'Facture validée avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['invoiceCo_owner', 'file', 'folder', 'default']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['invoiceCo_owner', 'file', 'folder', 'default']]);
        }
    }

    /**
     * @Route("/{uuid}/edit", name="edit_invoice_co_owner", methods={"POST"},
     * options={"description"="Modifier une facture tiers (Prestataire, Fournisseur)", "permission"="INVOICE:CO:OWNER:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $invoiceCo = $this->invoiceCoManager->update($data, $uuid, $agency);
            $response = (new JsonHelper($invoiceCo, 'Modifiée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['invoiceCo_owner', 'file', 'folder', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['invoiceCo_owner', 'file', 'folder', 'default']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_invoice_co_owner", methods={"DELETE"},
     * options={"description"="Supprimer une facture tiers (Prestataire, Fournisseur)", "permission"="INVOICE:CO:OWNER:DELETE"})
     */
    public function delete($uuid)
    {
        $invoiceCo = $this->invoiceCoRepository->findOneByUuid($uuid);
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->invoiceCoManager->delete($invoiceCo, $agency);
            $this->getDoctrine()->getManager()->flush();
            $response = (new JsonHelper(null, 'Facture supprimée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['invoiceCo_owner', 'file', 'folder', 'default']]);
        }
        return $this->json($response, 200, []);
    }

}