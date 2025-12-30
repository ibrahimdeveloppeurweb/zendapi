<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Entity\Client\Payment;
use App\Exception\ExceptionApi;
use App\Manager\Client\PaymentManager;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\AgentRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\PaymentRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/payment")
 */
class PaymentController extends AbstractController
{
    private $paymentManager;
    private $tenantRepository;
    private $paymentRepository;
    private $treasuryRepository;
    private $userRepository;
    private $agentRepository;
    private $agencyRepository;
    

    public function __construct(
        PaymentManager $paymentManager,
        TenantRepository $tenantRepository,
        PaymentRepository $paymentRepository,
        TreasuryRepository $treasuryRepository,
        UserRepository $userRepository,
        AgentRepository $agentRepository,
        AgencyRepository $agencyRepository
    )
    {
        $this->paymentManager = $paymentManager;
        $this->tenantRepository = $tenantRepository;
        $this->paymentRepository = $paymentRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->userRepository = $userRepository;
        $this->agentRepository = $agentRepository;
        $this->agencyRepository = $agencyRepository;
    }
    
    /**
     * @Route("/", name="index_payment", methods={"GET"},
     * options={"description"="Liste des paiements", "permission"="PAYMENT:LIST"})
     */
    public function index(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $tenant = null;
        $treasury = null;
        if (isset($data->tenant) && TypeVariable::is_not_null($data->tenant)) {
            $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
        }
        if (isset($data->treausry) && TypeVariable::is_not_null($data->treausry)) {
            $treasury = $this->treasuryRepository->findOneByUuid($data->treausry);
        }
        if (isset($data->mode) && TypeVariable::is_not_null($data->mode)) { 
            if ((isset($data->dateD) && TypeVariable::is_not_null($data->dateD)) && (isset($data->dateF) && TypeVariable::is_not_null($data->dateF)) && (isset($data->user) && TypeVariable::is_not_null($data->user))) { 
                $dateDeb = new \DateTime($data->dateD);
                $dateFin = new \DateTime($data->dateF);
                $payments = $this->paymentRepository->findByDate($agency, $dateDeb, $dateFin, Payment::ETAT['VALIDE'], Payment::STATUS['CONFIRMER'], $data->user, $this->getUser());
                return $this->json($payments, 200, [], ['groups' => ['payment', 'tenant', 'file', 'folder']]);
            }else {
                $payments = $this->paymentRepository->findByDate($agency, null, null, Payment::ETAT['VALIDE'], Payment::STATUS['CONFIRMER'], $data->user, $this->getUser());
                return $this->json($payments, 200, [], ['groups' => ['payment', 'tenant', 'file', 'folder']]);
            }
        }
        if ($treasury) {
            $payments = $this->paymentRepository->findBy([ 'agency' => $agency, 'treasury' => $treasury], ['createdAt' => 'DESC'], 10);
            return $this->json($payments, 200, [], ['groups' => ['payment', 'tenant', 'file', 'folder']]);
        }   
        if ($tenant) {
            $payments = $this->paymentRepository->findByTenant($tenant, $agency, $this->getUser());
            return $this->json($payments, 200, [], ['groups' => ['payment', 'tenant', 'file', 'folder']]);
        }
        // $payments = $this->paymentRepository->findBy([ 'agency' => $agency], ['date' => 'DESC'], 10);
        $payments = $this->paymentRepository->findByAttribution($this->getUser(), $data, $agency, $tenant);
        return $this->json($payments, 200, [], ['groups' => ['payment', 'tenant', 'file', 'folder']]);
    }

    /**
     * @Route("/new", name="new_payment", methods={"POST"},
     * options={"description"="Ajouter un nouveau paiement", "permission"="PAYMENT:NEW"})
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
            return $this->json($response, $e->getCode(), [], ['groups' => ['payment', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['payment','folder', 'file']]);
    }

    /**
     * @Route("/confirmation", name="confirmate_payment", methods={"POST"},
     * options={"description"="Confirmer un paiement", "permission"="PAYMENT:CONFIRMATE"})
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
     * @Route("/validate", name="payment_invoice", methods={"POST"}, 
     * options={"description"="Validation d'un paiement", "permission"="PAYMENT:VALIDATE"})
     */
    public function validate(Request $request)
    {
        $data = \json_decode($request->getContent());
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $payment = $this->paymentManager->validate($data ,$agency);
            $response = (new JsonHelper($payment, 'Paiement validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['payment', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['payment', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['payment', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/annuler", name="annuler_payment_invoice", methods={"POST"}, 
     * options={"description"="Annulation d'un paiement", "permission"="PAYMENT:ANNULER"})
     */
    public function annuler($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $payment = $this->paymentManager->annuler($uuid, $agency);
            $response = (new JsonHelper($payment, 'Paiement annuler avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['payment', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['payment', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['payment', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_payment", methods={"POST"}, 
     * options={"description"="Modifier un paiement", "permission"="PAYMENT:EDIT"})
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
     * @Route("/{uuid}/delete", name="delete_payment", methods={"DELETE"},
     * options={"description"="Supprimer un paiement", "permission"="PAYMENT:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $this->paymentManager->delete($uuid);
            $response = (new JsonHelper(null, 'Le paiement a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['payment', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['payment', 'file', 'folder']]);
    }


     /**
     * @Route("/recouvrement/{agent}/{dateD}/{dateF}", 
     * name="list_recouvrement", methods={"GET"}, 
     * options={"description"="La liste des recouvrements", "permission"="RECOUVREMENT:LIST"})
     */  
    public function recouvrement(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $agent = $this->userRepository->findOneByUuid($data->agent);
            $agency = $this->agencyRepository->findOneByUuid($agent->getAgency()->getUuid());
            $data->agent = $agent->getId();
            $payments = $this->paymentRepository->findAgent($data, null, $agency);
            return $this->json($payments, 200, [], ['groups' => ['payment', 'file', 'folder']]);
    
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }


}