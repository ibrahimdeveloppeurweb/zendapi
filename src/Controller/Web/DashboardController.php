<?php

namespace App\Controller\Web;

use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Dashboard\DashboardManager;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency")
 */
class DashboardController extends AbstractController
{
    private $dashboardManager;
    public function __construct(
        DashboardManager $dashboardManager
    ){
        $this->dashboardManager = $dashboardManager;
    }

    /**
     * @Route("/dashboard", name="agency_web_dashboard", methods={"GET","POST"}, 
     * options={"description"="Tableau de bord du site"})
     */
    public function web()
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $web = $this->dashboardManager->web($agency);
            $response = (new JsonHelper($web, 'Résultats trouvés', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency', 'file', 'folder']]);
    }
}