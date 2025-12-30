<?php

namespace App\Controller\Dashboard;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Manager\Dashboard\DashboardAdminManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/admin/dashboard")
 */
class DashboardAdminController extends AbstractController
{
    private $dashboardAdminManager;
    public function __construct(DashboardAdminManager $dashboardAdminManager)
    {
        $this->dashboardAdminManager = $dashboardAdminManager;
    }

    /**
     * @Route("/default", name="dashboard_admin_default", methods={"GET","POST"}, 
     * options={"description"="Tableau de bord Principal admin", "permission"="DASHBOARD:DEFAULT"})
     */
    public function default(Request $request)
    {        
        $groups = 'agency';
        try {
            $group = [
                'TOUT' => ['subscription', 'subscription:c', 'file', 'folder']
            ];
            $data = json_decode($request->getContent());
            $resultat = $this->dashboardAdminManager->default($data);
            $groups = isset($data->type) ? $group[$data->type] : $groups;
            $response = (new JsonHelper($resultat, 'Résultats trouvés', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => [$groups]]);
        }
        return $this->json($response, 200, [], ['groups' => $groups]);
    }
}