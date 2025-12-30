<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Manager\Client\PaymentFundingManager;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\ConstructionRepository;
use App\Repository\Client\PaymentFundingRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/funding/payment")
 */
class PaymentFundingController extends AbstractController
{
    private $paymentFundingManager;
    private $constructionRepository;
    private $paymentFundingRepository;
    private $treasuryRepository;

    public function __construct(
        PaymentFundingManager $paymentFundingManager,
        ConstructionRepository $constructionRepository,
        PaymentFundingRepository $paymentFundingRepository,
        TreasuryRepository $treasuryRepository
    )
    {
        $this->paymentFundingManager = $paymentFundingManager;
        $this->constructionRepository = $constructionRepository;
        $this->paymentFundingRepository = $paymentFundingRepository;
        $this->treasuryRepository = $treasuryRepository;
    }
    
    /**
     * @Route("/", name="funding_index_payment", methods={"GET"},
     * options={"description"="Liste des paiements financement", "permission"="PAYMENT:FUNDING:LIST"})
     */
    public function index(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $treasury = null;
        $construction = null;
        if ( isset($data->treausry) && TypeVariable::is_not_null($data->treausry)) {
            $treasury = $this->treasuryRepository->findOneByUuid($data->treausry);
        }
        if (isset($data->construction) && TypeVariable::is_not_null($data->construction)) {
            $construction = $this->constructionRepository->findOneByUuid($data->construction);
        }
        if ($treasury) {
            $payments = $this->paymentFundingRepository->findBy([ 'agency' => $agency, 'treasury' => $treasury], ['createdAt' => 'DESC'], 10);
            return $this->json($payments, 200, [], ['groups' => ['paymentF']]);
        } 
        if ($construction) {
            $payments = $this->paymentFundingRepository->findByConstruction($agency, $construction);
            return $this->json($payments, 200, [], ['groups' => ['paymentF']]);
        } 
        $payments = $this->paymentFundingRepository->findBy([ 'agency' => $agency], ['createdAt' => 'DESC'], 10);
        return $this->json($payments, 200, [], ['groups' => ['paymentF', 'customer', 'folder']]);
    }

    /**
     * @Route("/new", name="new_payment_funding", methods={"POST"},
     * options={"description"="Ajouter un nouveau paiement financement", "permission"="PAYMENT:FUNDING:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $payment = $this->paymentFundingManager->create($content, $agency);
            $response = (new JsonHelper($payment, 'Paiement effectué avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['paymentF','folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['paymentF','folder']]);
    }

    /**
     * @Route("/{uuid}/validate", name="validate_payment_funding", methods={"POST"}, 
     * options={"description"="Validation d'un paiement funding", "permission"="PAYMENT:FUNDING:VALIDATE"})
     */
    public function validate($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $payment = $this->paymentFundingManager->validate($uuid, $agency);
            $response = (new JsonHelper($payment, 'Paiement validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['paymentF', 'file', 'folder', 'searchable']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['paymentF', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['paymentF', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_payment_funding", methods={"POST"}, 
     * options={"description"="Modifier un paiement financement", "permission"="PAYMENT:FUNDING:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = json_decode($request->getContent());
            $payment = $this->paymentFundingManager->update($data, $uuid);
            $response = (new JsonHelper($payment, 'Paiement avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['paymentF', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['paymentF', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['paymentF', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_payment_funding", methods={"DELETE"},
     * options={"description"="Supprimer un paiement financement", "permission"="PAYMENT:FUNDING:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $payment = $this->paymentFundingManager->delete($uuid);
            $code = 'PAIEMENT N° ' . $payment->getCode();
            $response = (new JsonHelper(null, 'Paiement financement ' . $code . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['paymentF','folder']]);
        }
        return $this->json($response, 200, []);
    }
}
