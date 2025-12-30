<?php

namespace App\Controller\Web;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Entity\Admin\Subscription;
use App\Manager\Web\SubscriptionWebManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Admin\SubscriptionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/subscription")
 */
class SubscriptionController extends AbstractController
{
    private $subscriptionManager;
    private $subscriptionRepository;
    public function __construct(
        SubscriptionWebManager $subscriptionManager,
        SubscriptionRepository $subscriptionRepository
    ){
        $this->subscriptionManager = $subscriptionManager;
        $this->subscriptionRepository = $subscriptionRepository;
    }

    /**
     * @Route("/new", name="new_web_subscription", methods={"POST"}, 
     * options={"description"="Ajouter un abonnement sur le web"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $subscription = $this->subscriptionManager->create($data);
            $response = (new JsonHelper($subscription, 'Transaction ajouter avec success.','success', 200, []))->serialize();
            if($subscription instanceof Subscription) {
                return $this->json($response, 200, [], ['groups' => ['subscription', 'file', 'folder']]);
            }
            return $this->json($response, 200, [], []);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['default', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], []);
    }

    /**
     * @Route("/{code}/show", name="show_web_subscription", methods={"GET"}, defaults={"code"=""}, 
     * options={"description"="Détails d'un abonnement sur le web"})
     */
    public function show(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $subscription = $this->subscriptionRepository->findOneByCode($data->code);
        return $this->json($subscription, 200, [], ['groups' => ['subscription', 'file', 'folder']]);
    }

    /**
     * @Route("/payment", name="new_web_payment", methods={"POST"}, 
     * options={"description"="Ajouter un payment facture agence sur le web"})
     */
    public function payment(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $payment = $this->subscriptionManager->payment($data);
            $response = (new JsonHelper($payment, 'Processus de paiement en cours...','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['default', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], []);
    }
}