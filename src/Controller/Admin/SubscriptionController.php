<?php

namespace App\Controller\Admin;

use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\AgencyRepository;
use App\Manager\Admin\SubscriptionManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Admin\SubscriptionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/admin/subscription")
 */
class SubscriptionController extends AbstractController
{
    private $subscriptionRepository;
    private $subscriptionManager;
    private $agencyRepository;
    public function __construct(
        SubscriptionRepository $subscriptionRepository,
        SubscriptionManager $subscriptionManager,
        AgencyRepository $agencyRepository
    )
    {
        $this->subscriptionRepository = $subscriptionRepository;
        $this->subscriptionManager = $subscriptionManager;
        $this->agencyRepository = $agencyRepository;
    }

    /**
     * @Route("/", name="index_subscription", methods={"GET"}, 
     * options={"description"="Liste des ré/abonnements", "permission"="SUBSCRIPTION:NEW"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = null;
        if (isset($data->agency) && TypeVariable::is_not_null($data->agency)) {
            $agency = $this->agencyRepository->findOneByUuid($data->agency);
        }
        if ($agency) {
            $subscriptions = $this->subscriptionRepository->findBy(["agency" => $agency], ['createdAt' => 'DESC'], 10);
            return $this->json($subscriptions, 200, [], ['groups' => ['subscription','subscription:c']]);
        }
        $subscriptions = $this->subscriptionRepository->findBy([], ['createdAt' => 'DESC'], 10);
        return $this->json($subscriptions, 200, [], ['groups' => ['subscription','subscription:c']]);
    }

    /**
     * @Route("/new", name="new_subscription", methods={"POST"}, 
     * options={"description"="Ajouter un ré/abonnement", "permission"="SUBSCRIPTION:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $subscription = $this->subscriptionManager->create($data);
            $response = (new JsonHelper($subscription, 'Ajouter avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['subscription']]);
        }
        return $this->json($response, 200, [], ['groups' => ['subscription']]);
    }

    /**
     * @Route("/{subscription}/edit", name="edit_subscription", methods={"POST"}, 
     * options={"description"="Modifier un ré/abonnement", "permission"="SUBSCRIPTION:EDIT"})
     */
    public function edit(Request $request, $subscription)
    {
        try {
            $data = \json_decode($request->getContent());
            $subscription = $this->subscriptionManager->update($subscription, $data);
            $response = (new JsonHelper($subscription, 'Reabonnement '. $subscription->getLibelle() .' modifie avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['subscription']]);
        }
        return $this->json($response, 200, [], ['groups' => ['subscription']]);
    }

    /**
     * @Route("/{uuid}/validate", name="validate_subscription", methods={"POST"}, 
     * options={"description"="Validation d'un ré/abonnement", "permission"="SUBSCRIPTION:VALIDATE"})
     */
    public function validate($uuid)
    {
        try {
            $subscription = $this->subscriptionManager->validate($uuid);
            $response = (new JsonHelper($subscription, 'Reabonnement '. $subscription->getLibelle() .' validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['subscription']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['subscription']]);
        }
        return $this->json($response, 200, [], ['groups' => ['subscription']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_subscription", methods={"DELETE"},
     * options={"description"="Supprimer un ré/abonnement", "permission"="SUBSCRIPTION:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $subscription = $this->subscriptionManager->delete($uuid);
            $response = (new JsonHelper($subscription, 'La subscription a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['subscription', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['subscription']]);
    }
}