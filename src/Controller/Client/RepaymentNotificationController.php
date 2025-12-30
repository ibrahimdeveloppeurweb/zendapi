<?php

namespace App\Controller\Client;

use App\Entity\Client\RepaymentNotification;
use App\Exception\ExceptionApi;
use App\Helpers\AgencyHelper;
use App\Helpers\JsonHelper;
use App\Repository\Client\RepaymentNotificationRepository;
use App\Services\RepaymentNotificationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/api/notifications/repayment")
 */
class RepaymentNotificationController extends AbstractController
{
    private RepaymentNotificationRepository $repository;
    private RepaymentNotificationService $service;

    public function __construct(
        RepaymentNotificationRepository $repository,
        RepaymentNotificationService $service
    ) {
        $this->repository = $repository;
        $this->service = $service;
    }

    /**
     * Récupérer toutes les notifications de l'agence courante
     * 
     * @Route("", name="api_repayment_notifications_list", methods={"GET"})
     */
    public function list(Request $request): JsonResponse
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            if (!$agency) {
                throw new ExceptionApi('Agence non trouvée', [], 404);
            }

            $limit = $request->query->get('limit', null);
            $notifications = $this->repository->findByAgency($agency, $limit);
            $unreadCount = $this->repository->countUnreadByAgency($agency);

            $data = [
                'notifications' => $notifications,
                'unread_count' => $unreadCount
            ];

            $response = (new JsonHelper($data, 'Notifications récupérées avec succès', 'success', 200))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['notification']]);
        }
        
        return $this->json($response, 200, [], ['groups' => ['notification']]);
    }

    /**
     * Récupérer uniquement les notifications non lues
     * 
     * @Route("/unread", name="api_repayment_notifications_unread", methods={"GET"})
     */
    public function unread(): JsonResponse
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            if (!$agency) {
                throw new ExceptionApi('Agence non trouvée', [], 404);
            }

            $notifications = $this->repository->findUnreadByAgency($agency);

            $data = [
                'notifications' => $notifications,
                'count' => count($notifications)
            ];

            $response = (new JsonHelper($data, 'Notifications non lues récupérées avec succès', 'success', 200))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['notification']]);
        }
        
        return $this->json($response, 200, [], ['groups' => ['notification']]);
    }

    /**
     * Récupérer uniquement les notifications en retard
     * 
     * @Route("/overdue", name="api_repayment_notifications_overdue", methods={"GET"})
     */
    public function overdue(): JsonResponse
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            if (!$agency) {
                throw new ExceptionApi('Agence non trouvée', [], 404);
            }

            $notifications = $this->repository->findOverdueByAgency($agency);

            $data = [
                'notifications' => $notifications,
                'count' => count($notifications)
            ];

            $response = (new JsonHelper($data, 'Notifications en retard récupérées avec succès', 'success', 200))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['notification']]);
        }
        
        return $this->json($response, 200, [], ['groups' => ['notification']]);
    }

    /**
     * Compter les notifications non lues
     * 
     * @Route("/count", name="api_repayment_notifications_count", methods={"GET"})
     */
    public function count(): JsonResponse
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            if (!$agency) {
                throw new ExceptionApi('Agence non trouvée', [], 404);
            }

            $count = $this->repository->countUnreadByAgency($agency);

            $data = ['unread_count' => $count];

            $response = (new JsonHelper($data, 'Compteur récupéré avec succès', 'success', 200))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
        
        return $this->json($response, 200);
    }

    /**
     * Marquer une notification comme lue
     * 
     * @Route("/{uuid}/read", name="api_repayment_notification_read", methods={"POST"})
     */
    public function markAsRead(string $uuid): JsonResponse
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            if (!$agency) {
                throw new ExceptionApi('Agence non trouvée', [], 404);
            }

            $notification = $this->repository->findOneBy(['uuid' => $uuid]);
            
            if (!$notification) {
                throw new ExceptionApi('Notification non trouvée', [], 404);
            }

            // Vérifier que la notification appartient à l'agence de l'utilisateur
            if ($notification->getAgency()->getId() !== $agency->getId()) {
                throw new ExceptionApi('Accès non autorisé', [], 403);
            }

            $this->service->markAsRead($notification->getUuid());

            $response = (new JsonHelper($notification, 'Notification marquée comme lue', 'success', 200))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['notification']]);
        }
        
        return $this->json($response, 200, [], ['groups' => ['notification']]);
    }

    /**
     * Marquer une notification comme ignorée
     * 
     * @Route("/{uuid}/dismiss", name="api_repayment_notification_dismiss", methods={"POST"})
     */
    public function dismiss(string $uuid): JsonResponse
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            if (!$agency) {
                throw new ExceptionApi('Agence non trouvée', [], 404);
            }

            $notification = $this->repository->findOneBy(['uuid' => $uuid]);
            
            if (!$notification) {
                throw new ExceptionApi('Notification non trouvée', [], 404);
            }

            // Vérifier que la notification appartient à l'agence de l'utilisateur
            if ($notification->getAgency()->getId() !== $agency->getId()) {
                throw new ExceptionApi('Accès non autorisé', [], 403);
            }

            $this->service->dismiss($notification->getUuid());

            $response = (new JsonHelper($notification, 'Notification ignorée', 'success', 200))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['notification']]);
        }
        
        return $this->json($response, 200, [], ['groups' => ['notification']]);
    }

    /**
     * Marquer toutes les notifications comme lues
     * 
     * @Route("/read-all", name="api_repayment_notifications_read_all", methods={"POST"})
     */
    public function markAllAsRead(): JsonResponse
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            if (!$agency) {
                throw new ExceptionApi('Agence non trouvée', [], 404);
            }

            $count = $this->repository->markAllAsReadForAgency($agency);

            $data = ['updated_count' => $count];

            $response = (new JsonHelper($data, 'Toutes les notifications ont été marquées comme lues', 'success', 200))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
        
        return $this->json($response, 200);
    }

    /**
     * Récupérer les statistiques des notifications
     * 
     * @Route("/stats", name="api_repayment_notifications_stats", methods={"GET"})
     */
    public function stats(): JsonResponse
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            if (!$agency) {
                throw new ExceptionApi('Agence non trouvée', [], 404);
            }

            $unreadCount = $this->repository->countUnreadByAgency($agency);
            $overdueNotifications = $this->repository->findOverdueByAgency($agency);
            
            $totalOverdueAmount = 0;
            foreach ($overdueNotifications as $notification) {
                $totalOverdueAmount += $notification->getAmount();
            }

            $data = [
                'unread_count' => $unreadCount,
                'overdue_count' => count($overdueNotifications),
                'total_overdue_amount' => $totalOverdueAmount
            ];

            $response = (new JsonHelper($data, 'Statistiques récupérées avec succès', 'success', 200))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
        
        return $this->json($response, 200);
    }
}
