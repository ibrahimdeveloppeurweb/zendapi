<?php

namespace App\Controller\Client;

use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Entity\Client\PaymentCustomer;
use App\Repository\Client\TreasuryRepository;
use App\Repository\Client\CustomerRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Manager\Client\PaymentCustomerManager;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\PaymentCustomerRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/payment/customer")
 */
class PaymentCustomerController extends AbstractController
{
    private $customerRepository;
    private $treasuryRepository;
    private $paymentCustomerManager;
    private $paymentCustomerRepository;

    public function __construct(
        PaymentCustomerManager $paymentCustomerManager,
        PaymentCustomerRepository $paymentCustomerRepository,
        CustomerRepository $customerRepository,
        TreasuryRepository $treasuryRepository
    ) {
        $this->customerRepository = $customerRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->paymentCustomerManager = $paymentCustomerManager;
        $this->paymentCustomerRepository = $paymentCustomerRepository;
    }
    
    /**
     * @Route("/", name="index_payment_customer", methods={"GET"},
     * options={"description"="Liste des paiements client", "permission"="PAYMENT:CUSTOMER:LIST"})
     */
    public function index(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $customer = null;
        $treasury = null;
        if (isset($data->customer) && TypeVariable::is_not_null($data->customer)) {
            $customer = $this->customerRepository->findOneByUuid($data->customer);
        }
        if (isset($data->treausry) && TypeVariable::is_not_null($data->treausry)) {
            $treasury = $this->treasuryRepository->findOneByUuid($data->treausry);
        }
        if (isset($data->mode) && TypeVariable::is_not_null($data->mode)) {   
            if ((isset($data->dateD) && TypeVariable::is_not_null($data->dateD)) && (isset($dateF) && TypeVariable::is_not_null($data->dateF)) && (isset($data->user) && TypeVariable::is_not_null($data->user))) { 
                $dateDeb = new \DateTime($data->dateD);
                $dateFin = new \DateTime($data->dateF);
                $payments = $this->paymentCustomerRepository->findByDate($agency, $dateDeb, $dateFin, PaymentCustomer::ETAT['VALIDE'], PaymentCustomer::STATUS['CONFIRMER'], $data->user);
                return $this->json($payments, 200, [], ['groups' => ['paymentC', 'paymentC:inv']]);
            }else {
                $payments = $this->paymentCustomerRepository->findByDate($agency, null, null, PaymentCustomer::ETAT['VALIDE'], PaymentCustomer::STATUS['CONFIRMER'], $data->user);
                return $this->json($payments, 200, [], ['groups' => ['paymentC', 'paymentC:inv']]);
            }
        }
        if ($treasury) {
            $payments = $this->paymentCustomerRepository->findBy([ 'agency' => $agency, 'treasury' => $treasury], ['createdAt' => 'DESC'], 10);
            return $this->json($payments, 200, [], ['groups' => ['paymentC', 'paymentC:inv']]);
        } 
        if ($customer) {
            $payments = $this->paymentCustomerRepository->findByCustomer($customer, $agency);
            return $this->json($payments, 200, [], ['groups' => ['paymentC', 'paymentC:inv']]);
        }  
        $payments = $this->paymentCustomerRepository->findBy([ 'agency' => $agency], ['createdAt' => 'DESC'], 10);
        return $this->json($payments, 200, [], ['groups' => ['paymentC', 'paymentC:inv']]);
    }

    /**
     * @Route("/new", name="new_payment_customer", methods={"POST"},
     * options={"description"="Ajouter un nouveau paiement client", "permission"="PAYMENT:CUSTOMER:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $payment = $this->paymentCustomerManager->create($content, $agency);
            $response = (new JsonHelper($payment, 'Paiement effectué avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['paymentC','folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['paymentC','folder']]);
    }

    /**
     * @Route("/confirmation", name="confirmate_payment_customer", methods={"POST"},
     * options={"description"="Confirmer un paiement client", "permission"="PAYMENT:CUSTOMER:CONFIRMATE"})
     */
    public function confirmate(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $payment = $this->paymentCustomerManager->confirmate($content, $agency);
            $response = (new JsonHelper($payment, 'Confirmation effectué avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['paymentC','folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['paymentC','folder', 'file']]);
    }

    /**
     * @Route("/validate", name="validate_payment_customer", methods={"POST"}, 
     * options={"description"="Validation d'un paiement client", "permission"="PAYMENT:CUSTOMER:VALIDATE"})
     */
    public function validate(Request $request)
    {
        $data = \json_decode($request->getContent());
        try {
            $agency =  $this->getUser()->getAgency();
            $agency = AgencyHelper::agency($this->getUser());
            $payment = $this->paymentCustomerManager->validate( $data, $agency);
            $response = (new JsonHelper($payment, 'Paiement validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['paymentC', 'file', 'folder', 'searchable']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['paymentC', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['paymentC', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_payment_customer", methods={"POST"}, 
     * options={"description"="Modifier un paiement client", "permission"="PAYMENT:CUSTOMER:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = json_decode($request->getContent());
            $payment = $this->paymentCustomerManager->update($data, $uuid);
            $response = (new JsonHelper($payment, 'Paiement avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['paymentC', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['paymentC', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['paymentC', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_payment_customer", methods={"DELETE"},
     * options={"description"="Supprimer un paiement client", "permission"="PAYMENT:CUSTOMER:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $this->paymentCustomerManager->delete($uuid);
            $response = (new JsonHelper(null, 'Le paiement a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['paymentC','folder']]);
        }
        return $this->json($response, 200, []);
    }
}
