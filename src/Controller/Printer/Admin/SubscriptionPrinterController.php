<?php

namespace App\Controller\Printer\Admin;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\SubscriptionRepository;
use App\Manager\Printer\Admin\CheckManager;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Extra\SettingRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/printer/admin/subscription")
 */
class SubscriptionPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $subscriptionRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        SubscriptionRepository $subscriptionRepository,
        SettingRepository $settingRepository
    )
    {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->subscriptionRepository = $subscriptionRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{userKey}/{type}/{categorie}/{name}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}", 
     * name="index_printers_subscriptions", methods={"GET"}, 
     * options={"description"="Imprimer la liste des ré/abonnements", "permission"="SUBSCRIPTION:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $subscriptions = $this->subscriptionRepository->findFilter($data, null);
            $setting = $this->settingRepository->findOneByAgency(null);
            $html = $this->renderView('printer/admin/subscription/index.html.twig', [
                'title' => "LISTE DES REABONNEMENTS",
                'entete' => "LISTE DES REABONNEMENTS",
                'subscriptions' => $subscriptions,
                'user' => $user,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');

        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{userKey}/{uuid}", name="show_printer_subscription", methods={"GET"}, 
     * options={"description"="Imprimer le détails d'un ré/abonnement", "permission"="SUBSCRIPTION:PRINTER:SHOW"},
     * defaults={"agencyKey"="", "userKey"="", "uuid"=""})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $subscription = $this->subscriptionRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency(null);
            $html = $this->renderView('printer/admin/subscription/find.html.twig', [
                'title' => "CLIENT N° ".$subscription->getCode(),
                'entete' => "CLIENT N° ".$subscription->getCode(),
                'subscription' => $subscription,
                'user' => $user,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null);

        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
