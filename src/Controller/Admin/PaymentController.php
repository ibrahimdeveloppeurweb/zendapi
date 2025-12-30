<?php

namespace App\Controller\Admin;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Exception\ExceptionApi;
use App\Entity\Admin\PaymentBill;
use App\Manager\Admin\PaymentManager;
use App\Repository\Admin\AgencyRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Admin\PaymentBillRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/admin/payment")
 */
class PaymentController extends AbstractController
{
    private $paymentManager;
    private $paymentRepository;
    private $agencyRepository;
    public function __construct(
        PaymentManager $paymentManager,
        PaymentBillRepository $paymentRepository,
        AgencyRepository $agencyRepository
    )
    {
        $this->paymentManager = $paymentManager;
        $this->paymentRepository = $paymentRepository;
        $this->agencyRepository = $agencyRepository;
    }
    
    /**
     * @Route("/", name="index_payment_admin", methods={"GET"},
     * options={"description"="Liste des paiements", "permission"="PAYMENT:BILL:LIST"})
     */
    public function index(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = null;
        if (isset($data->agency) && TypeVariable::is_not_null($data->agency)) {
            $agency = $this->agencyRepository->findOneByUuid($data->agency);
        }  
        if ($agency) {
            $payments = $this->paymentRepository->findByAgency($agency);
            return $this->json($payments, 200, [], ['groups' => ['payment']]);
        }
        if ((isset($data->dateD) && TypeVariable::is_not_null($data->dateD)) && (isset($data->dateF) && TypeVariable::is_not_null($data->dateF))) { 
            $debut = new \DateTime($data->dateD);
            $fin = new \DateTime($data->dateF);
            $payments = $this->paymentRepository->findByDate($debut, $fin, PaymentBill::ETAT['VALIDE'], PaymentBill::STATUS['CONFIRMER']);
            return $this->json($payments, 200, [], ['groups' => ['payment']]);
        }
        $payments = $this->paymentRepository->findBy([], ['createdAt' => 'DESC'], 30);
        return $this->json($payments, 200, [], ['groups' => ['payment', 'file', 'folder']]);
    }

    /**
     * @Route("/new", name="new_payment_admin", methods={"POST"},
     * options={"description"="Ajouter un nouveau paiement", "permission"="PAYMENT:BILL:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            $payment = $this->paymentManager->create($content);
            $response = (new JsonHelper($payment, 'Paiement effectué avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['payment', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['payment','folder', 'file']]);
    }

    /**
     * @Route("/{uuid}/validate", name="payment_bill_validate_admin", methods={"POST"}, 
     * options={"description"="Validation d'un paiement", "permission"="PAYMENT:BILL:VALIDATE"})
     */
    public function validate(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params)); 
            $payment = $this->paymentManager->validate($data->uuid);
            $response = (new JsonHelper($payment, 'Paiement validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['payment', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['payment', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['payment', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_payment_admin", methods={"POST"}, 
     * options={"description"="Modifier un paiement", "permission"="PAYMENT:BILL:EDIT"})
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
     * @Route("/{uuid}/delete", name="delete_payment_admin", methods={"DELETE"},
     * options={"description"="Supprimer un paiement", "permission"="PAYMENT:BILL:DELETE"})
     */
    public function delete(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $payment = $this->paymentManager->delete($data->uuid);
            $code = 'N° ' . $payment->getCode();
            $response = (new JsonHelper(null, 'Paiement ' . $code . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['payment', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['payment', 'file', 'folder']]);
    }
}
