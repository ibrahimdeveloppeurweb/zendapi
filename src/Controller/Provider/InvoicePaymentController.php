<?php

namespace App\Controller\Provider;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Entity\Provider\InvoicePayment;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Provider\InvoicePaymentManager;
use App\Repository\Provider\InvoicePaymentRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\ProviderRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Provider\InvoiceCoRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/invoicepayment")
 */
class InvoicePaymentController extends AbstractController
{
    private $invoiceCoRepository;
    private $invoicePaymentRepository;
    private $invoicePaymentManager;
    private $providerRepository;
    private $treasuryRepository;
    public function __construct(
        InvoiceCoRepository $invoiceCoRepository,
        InvoicePaymentRepository $invoicePaymentRepository,
        InvoicePaymentManager $invoicePaymentManager,
        ProviderRepository $providerRepository,
        TreasuryRepository $treasuryRepository
    ) {
        $this->invoiceCoRepository = $invoiceCoRepository;
        $this->invoicePaymentRepository = $invoicePaymentRepository;
        $this->invoicePaymentManager = $invoicePaymentManager;
        $this->providerRepository = $providerRepository;
        $this->treasuryRepository = $treasuryRepository;
    }
    
    /**
     * @Route("/", name="index_invoice_payment", methods={"GET"}, 
     * options={"description"="Liste des paiements tiers (Prestataire, Fournisseur)", "permission"="INVOICE:PAYMENT:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $invoiceCo = null;
        $provider = null;
        $treasury = null;
        
        if (isset($data->Uuid) && TypeVariable::is_not_null($data->Uuid)) {
          $invoiceCo = $this->invoiceCoRepository->findOneByUuid($data->Uuid);
        } 
        
        if (isset($data->provider) && TypeVariable::is_not_null($data->provider)) {
          $provider = $this->providerRepository->findOneByUuid($data->provider);
        }
        
        if (isset($data->treasury) && TypeVariable::is_not_null($data->treasury)) {
          $treasury = $this->treasuryRepository->findOneByUuid($data->treasury);
        }

        if ($invoiceCo) {
            $invoicePayments = $this->invoicePaymentRepository->findBy(['agency' => $agency,'invoiceCo' => $invoiceCo],['id' => 'DESC']);
            return $this->json($invoicePayments, 200, [], ['groups' => ['invoiceP']]);
        }

        if ($provider) {
            $invoicePayments = $this->invoicePaymentRepository->findBy(['agency' => $agency,'provider' => $provider],['id' => 'DESC']);
            return $this->json($invoicePayments, 200, [], ['groups' => ['invoiceP']]);
        } 

        if ($treasury) {
            $invoicePayments = $this->invoicePaymentRepository->findBy(['agency' => $agency, 'treasury' => $treasury],['id' => 'DESC']);
            return $this->json($invoicePayments, 200, [], ['groups' => ['invoiceP']]);
        } 

        if ($invoiceCo && $provider) {
            $invoicePayments = $this->invoicePaymentRepository->findBy(['agency' => $agency,'invoiceCo' => $invoiceCo, 'provider' => $provider],['id' => 'DESC']);
            return $this->json($invoicePayments, 200, [], ['groups' => ['invoiceP']]);
        }    

        if ($invoiceCo && $treasury) {
            $invoicePayments = $this->invoicePaymentRepository->findBy(['agency' => $agency,'invoiceCo' => $invoiceCo, 'treasury' => $treasury],['id' => 'DESC']);
            return $this->json($invoicePayments, 200, [], ['groups' => ['invoiceP']]);
        }  

        if ($provider && $treasury) {
            $invoicePayments = $this->invoicePaymentRepository->findBy(['agency' => $agency,'treasury' => $treasury, 'provider' => $provider],['id' => 'DESC']);
            return $this->json($invoicePayments, 200, [], ['groups' => ['invoiceP']]);
        } 

        if ($invoiceCo && $provider && $treasury) {
            $invoicePayments = $this->invoicePaymentRepository->findBy(['agency' => $agency,'invoiceCo' => $invoiceCo, 'provider' => $provider, 'treasury' => $treasury],['id' => 'DESC']);
            return $this->json($invoicePayments, 200, [], ['groups' => ['invoiceP']]);
        }   

        $invoicePayments = $this->invoicePaymentRepository->findBy(['agency' => $agency],['id' => 'DESC'], 10);
        return $this->json($invoicePayments, 200, [], ['groups' => ['invoiceP']]);
    }

    /**
     * @Route("/new", name="new_invoice_payment", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau paiement tiers (Prestataire, Fournisseur)", "permission"="INVOICE:PAYMENT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $invoicePayment = $this->invoicePaymentManager->create($data, $agency);
            $response = (new JsonHelper($invoicePayment, 'Paiement ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['invoiceP']]);
        }
        return $this->json($response, 200, [], ['groups' => ['invoiceP']]);
    }

    /**
     * @Route("/show", name="invoice_payment_show", methods={"GET"}, 
     * options={"description"="Détails d'un paiement tiers (Prestataire, Fournisseur)", "permission"="INVOICE:PAYMENT:SHOW"})
     */
    public function show(Request $request)
    {

        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $invoicePayment = $this->invoicePaymentRepository->findOneByUuid($data->uuid);
            if(!$invoicePayment){
                $response = (new JsonHelper($invoicePayment, 'Paiement introuvable', 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['invoiceP']]);
            }else{
                $response = (new JsonHelper($invoicePayment, null, 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['invoiceP']]);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['invoiceP']]);
        }
    }

    /**
     * @Route("/{uuid}/edit", name="edit_invoice_payment", methods={"POST"},
     * options={"description"="Modifier un paiement tiers (Prestataire, Fournisseur)", "permission"="INVOICE:PAYMENT:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $invoicePayment = $this->invoicePaymentManager->update($data, $uuid, $agency);
            $response = (new JsonHelper($invoicePayment, 'Modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['invoiceP']]);
        }
        return $this->json($response, 200, [], ['groups' => ['invoiceP']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_invoice_payment", methods={"DELETE"},
     * options={"description"="Supprimer un paiement tiers (Prestataire, Fournisseur)", "permission"="INVOICE:PAYMENT:DELETE"})
     */
    public function delete($uuid)
    {
        $invoicePayment = $this->invoicePaymentRepository->findOneByUuid($uuid);
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->invoicePaymentManager->delete($invoicePayment, $agency);
            $this->getDoctrine()->getManager()->flush();
            $response = (new JsonHelper(null, 'Paiement supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['invoiceP']]);
        }
        return $this->json($response, 200, []);
    }

    /**
     * @Route("/{uuid}/validate", name="validate_invoice_payment", methods={"POST"}, 
     * options={"description"="Validation d'un paiement tiers (Prestataire, Fournisseur)", "permission"="INVOICE:PAYMENT:VALIDATE"})
     */
    public function validate($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $invoicePayment = $this->invoicePaymentManager->validate($uuid, $agency);
            $response = (new JsonHelper($invoicePayment, 'Paiement validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['invoiceP', 'file', 'photo', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['supply', 'file', 'photo', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['invoiceP', 'file', 'photo', 'folder']]);
    }

    /**
     * @Route("/log/update", name="invoice_payment_log_update", methods={"POST"}, 
     * options={"description"="Mise à jour du journal comptable d'un paiement tiers (Prestataire, Fournisseur)", "permission"="INVOICE:PAYMENT:LOG"})
     */
    public function updateLog(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $invoicePayment = $this->invoicePaymentManager->updateLog($data, $agency);
            $response = (new JsonHelper($invoicePayment, 'Journal comptable de la dépense enregistré avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['invoiceP']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['invoiceP']]);
        }
        return $this->json($response, 200, [], ['groups' => ['invoiceP']]);
    }

}
