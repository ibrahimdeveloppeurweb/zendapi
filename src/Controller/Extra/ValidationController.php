<?php

namespace App\Controller\Extra;

use App\Helpers\AgencyHelper;
use App\Repository\Client\PaymentRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/validations")
 */
class ValidationController extends AbstractController
{
    private $paymentRepository;
    public function __construct(
        PaymentRepository $paymentRepository
    ) {
        $this->paymentRepository = $paymentRepository;
    }

    /**
     * @Route("/", name="index_validations", methods={"GET"}, 
     * options={"description"="Données en attente de validations"})
     */
    public function index()
    {
        $agency = AgencyHelper::agency($this->getUser());
        
        // Nombres
        $data['payments']['nbr'] = 0;
        $data['spents']['nbr'] = 0;
        $data['supplies']['nbr'] = 0;
        $data['fundings']['nbr'] = 0;
        $data['funds']['nbr'] = 0;
        $data['payment_repayments']['nbr'] = 0;
        $data['payment_customers']['nbr'] = 0;

        // Listing
        $data['payments']['list'] = [];
        $data['spents']['list'] = [];
        $data['supplies']['list'] = [];
        $data['fundings']['list'] = [];
        $data['funds']['list'] = [];
        $data['payment_repayments']['list'] = [];
        $data['payment_customers']['list'] = [];

        $payments = $this->paymentRepository->findByAgency($agency);

        foreach ($payments as $payment) {
            $check = $payment->getEtat() === "INVALIDE" &&  ($payment->getInvoice()->getContract() ? $payment->getInvoice()->getContract()->getEtat() === "ACTIF" : ($payment->getInvoice()->getShort() ? $payment->getInvoice()->getShort()->getEtat() === "ACTIF" : false));
            if ($check) {
                $data['payments']['nbr']++;
                $data['payments']['list'][] = $payment;
            }
        }

        return $this->json($data, 200, [], ['groups' => ['payment', 'tenant']]);
    }
}