<?php

namespace App\Controller\Web;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Web\AgencyWebManager;
use App\Manager\Web\DashboardWebManager;
use App\Manager\Admin\SubscriptionManager;
use App\Repository\Admin\AgencyRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


/**
 * @Route(path="/agency")
 */
class AgencyController extends AbstractController
{
    private $agencyManager;
    private $dashboardManager;
    private $agencyRepository;
    private $subscriptionManager;
    public function __construct(
        AgencyWebManager $agencyManager,
        AgencyRepository $agencyRepository,
        DashboardWebManager $dashboardManager,
        SubscriptionManager $subscriptionManager
    ){
        $this->agencyManager = $agencyManager;
        $this->dashboardManager = $dashboardManager;
        $this->agencyRepository = $agencyRepository;
        $this->subscriptionManager = $subscriptionManager;
    }

    /**
     * @Route("/new", name="new_web_agency", methods={"POST"}, 
     * options={"description"="Ajouter une agence sur le web"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = $this->agencyManager->create($data);
            $response = (new JsonHelper($agency, 'Votre compte client ' . $agency->getNom() . ' a été ajouté avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency', 'file', 'folder']]);
    }

    /**
     * @Route("/{code}/show", name="show_web_agency", methods={"GET"},  
     * defaults={"code"=""}, 
     * options={"description"="Détails d'une agence sur le web"})
     */
    public function show(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $agency = $this->agencyRepository->findOneByCode($data->code);
        return $this->json($agency, 200, [], ['groups' => ['agency', 'file', 'folder']]);
    }

    /**
     * @Route("/subscription/new", name="new_web_subscription", methods={"POST"}, 
     * options={"description"="Ajouter une subscription sur le web"})
     */
    public function subscription(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $subscription = $this->subscriptionManager->create($data);
            $response = (new JsonHelper($subscription, 'Ajouter avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency', 'file', 'folder']]);
    }

    /**
     * @Route("/{agency}/dashboard", name="dashboard_web", methods={"GET"}, 
     * options={"description"="Tableau de board sur le web"})
     */
    public function dashboard(Request $request, $agency)
    {
        try {
            $data = \json_decode($request->getContent());
            $data = $this->dashboardManager->dashboard($agency);
            $response = (new JsonHelper($data, 'Ajouter avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency', 'file', 'folder']]);
    }
}