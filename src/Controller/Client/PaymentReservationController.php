<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Entity\Client\Payment;
use App\Exception\ExceptionApi;
use App\Manager\Client\PaymentReservationManager;
use App\Repository\Client\PaymentPreservationRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\ProspectRepository;
use App\Repository\Client\PaymentRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/reservation/payment")
 */
class PaymentReservationController extends AbstractController
{
    private $paymentManager;
    private $tenantRepository;
    private $paymentRepository;
    private $treasuryRepository;
    private $paymentPreservationRepository;
    private $prospectRepository;

    public function __construct(
        PaymentReservationManager $paymentManager,
        TenantRepository $tenantRepository,
        PaymentRepository $paymentRepository,
        TreasuryRepository $treasuryRepository,
        PaymentPreservationRepository $paymentPreservationRepository,
        ProspectRepository $prospectRepository
    )
    {
        $this->paymentManager = $paymentManager;
        $this->tenantRepository = $tenantRepository;
        $this->paymentRepository = $paymentRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->prospectRepository = $prospectRepository;
        $this->paymentPreservationRepository = $paymentPreservationRepository;
    }
    
    /**
     * @Route("/", name="index_reservation_payment", methods={"GET"},
     * options={"description"="Liste des paiements d'une reservation", "permission"="PAYMENT:RESERVATION:LIST"})
     */
    public function index(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $tenant = null;
        $prospect = null;
        $treasury = null;        
        if (isset($data->treausry) && TypeVariable::is_not_null($data->treausry)) {
            $treasury = $this->treasuryRepository->findOneByUuid($data->treausry);
        }
        if (isset($data->prospect) && TypeVariable::is_not_null($data->prospect)) {
            $prospect = $this->prospectRepository->findOneByUuid($data->prospect);
        }
        if (isset($data->mode) && TypeVariable::is_not_null($data->mode)) { 
            if ((isset($data->dateD) && TypeVariable::is_not_null($data->dateD)) && (isset($data->dateF) && TypeVariable::is_not_null($data->dateF)) && (isset($data->user) && TypeVariable::is_not_null($data->user))) { 
                $dateDeb = new \DateTime($data->dateD);
                $dateFin = new \DateTime($data->dateF);
                $payments = $this->paymentRepository->findByDate($agency, $dateDeb, $dateFin, Payment::ETAT['VALIDE'], Payment::STATUS['CONFIRMER'], $data->user, $this->getUser());
                return $this->json($payments, 200, [], ['groups' => ["paymentP","invoiceP", 'file', 'folder']]);
            }else {
                $payments = $this->paymentRepository->findByDate($agency, null, null, Payment::ETAT['VALIDE'], Payment::STATUS['CONFIRMER'], $data->user, $this->getUser());
                return $this->json($payments, 200, [], ['groups' => ["paymentP","invoiceP", 'file', 'folder']]);
            }
        }
        if ($treasury) {
            $payments = $this->paymentRepository->findBy([ 'agency' => $agency, 'treasury' => $treasury], ['date' => 'DESC'], 10);
            return $this->json($payments, 200, [], ['groups' => ["paymentP","invoiceP", 'file', 'folder']]);
        } 

        if($prospect) {
            $payments = $this->paymentPreservationRepository->findByAttribution(null, $data ,$agency, $prospect);
            return $this->json($payments, 200, [], ['groups' => ['paymentP', 'invoiceP']]);    
        }

        // $payments = $this->paymentRepository->findBy([ 'agency' => $agency], ['date' => 'DESC'], 10);
        $payments = $this->paymentPreservationRepository->findByAttribution($this->getUser(), $data, $agency, $prospect);                   
        return $this->json($payments, 200, [], ['groups' => ["paymentP","invoiceP", 'file', 'folder']]);
    }

    /**
     * @Route("/new", name="new_reservation_payment", methods={"POST"},
     * options={"description"="Ajouter un nouveau paiement d'une reservation", "permission"="PAYMENT:RESERVATION:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());         
            $payment = $this->paymentManager->create($content, $agency);            
            $response = (new JsonHelper($payment, 'Paiement effectué avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ["paymentP","invoiceP", 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ["paymentP","invoiceP",'folder', 'file']]);
    }

    /**
     * @Route("/confirmation", name="confirmate_reservation_payment", methods={"POST"},
     * options={"description"="Confirmer un paiement d'une reservation", "permission"="PAYMENT:REVERVATION:CONFIRMATE"})
     */
    public function confirmate(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $payment = $this->paymentManager->confirmate($content, $agency);
            $response = (new JsonHelper($payment, 'Confirmation effectué avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['payment', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['payment','folder', 'file']]);
    }

    /**
     * @Route("/{uuid}/validate", name="payment_reservation_invoice", methods={"POST"}, 
     * options={"description"="Validation d'un paiement d'une reservation", "permission"="PAYMENT:RESERVATION:VALIDATE"})
     */
    public function validate($uuid, Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());           
            $payment = $this->paymentManager->validate($uuid, $agency);            
            $response = (new JsonHelper($payment, 'Paiement validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['payment', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['payment', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['payment', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_reservation_payment", methods={"POST"}, 
     * options={"description"="Modifier un paiement de reservation", "permission"="PAYMENT:RESERVATION:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = json_decode($request->getContent());
            $payment = $this->paymentManager->update($data, $uuid);
            $response = (new JsonHelper($payment, 'Paiement avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['payment', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['payment', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['payment', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_reservation_payment", methods={"DELETE"},
     * options={"description"="Supprimer un paiement", "permission"="PAYMENT:RESERVATION:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $this->paymentManager->delete($uuid);
            $response = (new JsonHelper(null, 'Le paiement a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ["paymentP","invoiceP", 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ["paymentP", "invoiceP", 'file', 'folder']]);
    }
}