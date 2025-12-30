<?php

namespace App\Controller\Filter;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Filter\FilterAdminManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/admin/filter")
 */
class FilterAdminController extends AbstractController
{
    private $filterAdminManager;
    public function __construct(FilterAdminManager $filterAdminManager)
    {
        $this->filterAdminManager = $filterAdminManager;
    }

    /**
     * @Route("/agency/{agencyUuid}", name="filter_admin_agency", methods={"POST"}, 
     * defaults={"agencyUuid"=""}, 
     * options={"description"="Filtre agence", "permission"="FILTER:AGENCY"})
     */
    public function agency($agencyUuid, Request $request)
    {
        $groups = 'agency';
        try {
            $group = [
                'CLIENT' => ['agency','file', 'folder'],
                'FACTURE' => ['bill', 'file', 'folder'],
                'REABONNEMENT' => ['subscription', 'subscription:c', 'file', 'folder'],
                'PAIEMENT' => ['payment', 'file', 'folder'],
                'RECOMMANDATION' => ['recommandation'],
            ];
            $data = json_decode($request->getContent());
            $datas = $this->filterAdminManager->agency($data, $agencyUuid);
            $groups = isset($data->type) ? $group[$data->type] : $groups;
            $msg = count($datas) > 0 ? "Votre recherche a renvoyé ".count($datas)." résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
            $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder']]);
        }

        return $this->json($response, 200, [], ['groups' => $groups]);
    }

    /**
     * @Route("/package/{packageUuid}", name="filter_admin_package", methods={"POST"}, 
     * defaults={"packageUuid"=""}, 
     * options={"description"="Filtre package", "permission"="FILTER:PACKAGE"})
     */
    public function package($packageUuid, Request $request)
    {
        $groups = 'package';
        try {
            $group = [ 
                'LICENCE' => 'package', 
                'AUTRE' => 'package' 
            ];
            $data = json_decode($request->getContent());
            $datas = $this->filterAdminManager->package($data);
            $groups = isset($data->type) ? $group[$data->type] : $groups;
            $msg = count($datas) > 0 ? "Votre recherche a renvoyé ".count($datas)." résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
            $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder']]);
        }

        return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder']]);
    }
    
    /**
     * @Route("/user/{userUuid}", name="filter_admin_user", methods={"POST"}, 
     * defaults={"userUuid"=""}, 
     * options={"description"="Filtre user", "permission"="FILTER:USER"})
     */
    public function user($userUuid, Request $request)
    {
        $groups = 'user';
        try {
            $group = [ 
                'USER' => 'user',
                'PERMISSION' => 'role', 
                'SERVICE' => 'service',
                'PATH' => 'path',
            ];
            $agency = $this->getUser()->getAgency() ? $this->getUser()->getAgency() : null;
            $data = json_decode($request->getContent());
            $datas = $this->filterAdminManager->user($data, $userUuid, $agency);
            $groups = isset($data->type) ? $group[$data->type] : $groups;
            $msg = count($datas) > 0 ? "Votre recherche a renvoyé ".count($datas)." résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
            $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder']]);
        }

        return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder']]);
    }


     /**
     * @Route("/bill/{agencyKey}", name="filter_bill_list", methods={"POST"}, 
     * defaults={"agencyKey"=""}, 
     * options={"description"="Filtre facture", "permission"="FILTER:BILL"})
     */
    public function bill($agencyKey, Request $request){

        try{
            $data = json_decode($request->getContent());
            $datas = $this->filterAdminManager->bill($data, $agencyKey);
            $msg = count($datas) > 0 ? "Votre recherche a renvoyé ".count($datas)." résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
            $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['bill', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['bill', 'file', 'folder']]);

    }

    /**
     * @Route("/disburs/{disbursUuid}", name="filter_admin_disburs", methods={"POST"}, 
     * defaults={"disbursUuid"=""}, 
     * options={"description"="Filtre decaissement", "permission"="FILTER:DISBURS"})
     */
    public function disburs($disbursUuid, Request $request)
    {
        $groups = 'disburs';
        try {
            $group = [
                'DECAISSEMENT' => ['disburs', 'file', 'folder']
            ];
            $data = json_decode($request->getContent());
            $datas = $this->filterAdminManager->disburs($data, $disbursUuid);
            $groups = isset($data->type) ? $group[$data->type] : $groups;
            $msg = count($datas) > 0 ? "Votre recherche a renvoyé ".count($datas)." résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
            $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder']]);
        }

        return $this->json($response, 200, [], ['groups' => $groups]);
    }
}