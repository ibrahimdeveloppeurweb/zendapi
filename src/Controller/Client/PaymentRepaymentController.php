<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\RepaymentRepository;
use Symfony\Component\Routing\Annotation\Route;
use App\Manager\Client\PaymentRepaymentManager;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\PaymentRepaymentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/repayment/payment")
 */
class PaymentRepaymentController extends AbstractController
{
    private $ownerRepository;
    private $paymentRepository;
    private $treasuryRepository;
    private $repaymentRepository;
    private $paymentRepaymentManager;

    public function __construct(
        OwnerRepository $ownerRepository,
        TreasuryRepository $treasuryRepository,
        RepaymentRepository $repaymentRepository,
        PaymentRepaymentRepository $paymentRepository,
        PaymentRepaymentManager $paymentRepaymentManager
    ){
        $this->ownerRepository = $ownerRepository;
        $this->paymentRepository = $paymentRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->repaymentRepository = $repaymentRepository;
        $this->paymentRepaymentManager = $paymentRepaymentManager;
    }
    
    /**
     * @Route("/", name="repayment_index_payment", methods={"GET"},
     * options={"description"="Liste des paiements de reversement", "permission"="PAYMENT:REPAYMENT:LIST"})
     */
    public function index(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $treasury = null;
        $repayment = null;
        $owner = null;
        if ( isset($data->treausry) && TypeVariable::is_not_null($data->treausry)) {
            $treasury = $this->treasuryRepository->findOneByUuid($data->treausry);
        }
        if (isset($data->repayment) && TypeVariable::is_not_null($data->repayment)) {
            $repayment = $this->repaymentRepository->findOneByUuid($data->repayment);
        }
        if (isset($data->owner) && TypeVariable::is_not_null($data->owner)) {
            $owner = $this->ownerRepository->findOneByUuid($data->owner);
        }
        if ($treasury) {
            $payments = $this->paymentRepository->findBy([ 'agency' => $agency, 'treasury' => $treasury], ['createdAt' => 'DESC'], 10);
            return $this->json($payments, 200, [], ['groups' => ['paymentR']]);
        } 
        if ($repayment) {
            $payments = [];
            return $this->json($payments, 200, [], ['groups' => ['paymentR']]);
        } 
        if ($owner) {
            $payments = $this->paymentRepository->findByOnwer($owner);
            return $this->json($payments, 200, [], ['groups' => ['paymentR']]);
        } 
        $payments = $this->paymentRepository->findBy([ 'agency' => $agency], ['createdAt' => 'DESC'], 10);
        return $this->json($payments, 200, [], ['groups' => ['paymentR', 'customer', 'folder']]);
    }

    /**
     * @Route("/new", name="new_payment_repayment", methods={"POST"},
     * options={"description"="Ajouter un nouveau paiement reversement", "permission"="PAYMENT:REPAYMENT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $payment = $this->paymentRepaymentManager->create($content, $agency);
            $response = (new JsonHelper($payment, 'Paiement reversement ajouté effectué avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['paymentR','folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['paymentR','folder']]);
    }

    /**
     * @Route("/{uuid}/validate", name="validate_payment_repayment", methods={"POST"}, 
     * options={"description"="Validation d'un paiement reversement", "permission"="PAYMENT:REPAYMENT:VALIDATE"})
     */
    public function validate($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $payment = $this->paymentRepaymentManager->validate($uuid, $agency);
            $response = (new JsonHelper($payment, 'Paiement reversement validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['paymentR', 'file', 'folder', 'searchable']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['paymentR', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['paymentR', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_payment_repayment", methods={"POST"}, 
     * options={"description"="Modifier un paiement d'un reversement", "permission"="PAYMENT:REPAYMENT:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = json_decode($request->getContent());
            $payment = $this->paymentRepaymentManager->update($data, $uuid);
            $response = (new JsonHelper($payment, 'Paiement reversement modifié avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['paymentR', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['paymentR', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['paymentR', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_payment_repayment", methods={"DELETE"},
     * options={"description"="Supprimer un paiement reversement", "permission"="PAYMENT:REPAYMENT:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $payment = $this->paymentRepaymentManager->delete($uuid);
            $code = 'PAIEMENT N° ' . $payment->getCode();
            $response = (new JsonHelper(null, 'Paiement reversement ' . $code . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['paymentR','folder']]);
        }
        return $this->json($response, 200, []);
    }
}
