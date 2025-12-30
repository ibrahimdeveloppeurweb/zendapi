<?php

namespace App\Controller\Web;

use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Repository\Admin\BillRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/bill/web")
 */
class BillController extends AbstractController
{
    private $billRepository;
    public function __construct(
        BillRepository $billRepository
    ){
        $this->billRepository = $billRepository;
    }

    /**
     * @Route("/", name="index_web_bill", methods={"GET"}, 
     * options={"description"="Liste des factures d'une agence"})
     */
    public function index()
    {
        $agency = AgencyHelper::agency($this->getUser());
        $bills = $this->billRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 100);
        return $this->json($bills, 200, [], ['groups' => ['bill']]);
    }
    
    /**
     * @Route("/{uuid}/show", name="bill_web_show", methods={"GET"},
     * options={"description"="Details d'une facture"})
     */
    public function show(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $bill = $this->billRepository->findOneByUuid($data->uuid);
        if (!$bill) {
            $response = (new JsonHelper($bill, 'Facture introuvable', 'success', 422, []))->serialize();
            return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['bill']]);
        } else {
            $response = (new JsonHelper($bill, null, 'success', 200, []))->serialize();
        }
        return $this->json($response, 200, [], ['groups' => ['bill']]);
    }
}