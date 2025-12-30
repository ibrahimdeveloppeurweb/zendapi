<?php

namespace App\Controller\Admin;

use App\Helpers\JsonHelper;
use App\Entity\Admin\Bill;
use App\Exception\ExceptionApi;
use App\Repository\Admin\BillRepository;
use App\Repository\Admin\AgencyRepository;
use App\Utils\TypeVariable;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/admin/bill")
 */
class BillController extends AbstractController
{
    private $agencyRepository;
    private $billRepository;
    public function __construct(
        AgencyRepository $agencyRepository,
        BillRepository $billRepository
    )
    {
        $this->agencyRepository = $agencyRepository;
        $this->billRepository = $billRepository;
    }

    /**
     * @Route("/", name="index_bill", methods={"GET"}, 
     * options={"description"="Liste des factures", "permission"="BILL:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = null;
        if (isset($data->agency) && TypeVariable::is_not_null($data->agency)) {
            $agency = $this->agencyRepository->findOneByUuid($data->agency);
        }
        if ($agency && isset($data->type) && TypeVariable::is_not_null($data->type)) {
            $bills = $this->billRepository->findByAgency($agency, Bill::TYPE[$data->type], Bill::ETAT['SOLDE']);
            return $this->json($bills, 200, [], ['groups' => ['bill']]);
        }
        if ($agency) {
            $bills = $this->billRepository->findBy(["agency" => $agency], ['createdAt' => 'DESC']);
            return $this->json($bills, 200, [], ['groups' => ['bill']]);
        }
        $bills = $this->billRepository->findBy([], ['createdAt' => 'DESC'], 20);
        return $this->json($bills, 200, [], ['groups' => ['bill']]);
    }
    
    /**
     * @Route("/show", name="bill_show", methods={"GET"},
     * options={"description"="Details d'un bill", "permission"="BILL:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $bill = $this->billRepository->findOneByUuid($data->uuid);
            if (!$bill) {
                $response = (new JsonHelper($bill, 'Facture introuvable', 'success', 422, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['bill']]);
            } else {
                $response = (new JsonHelper($bill, null, 'success', 200, []))->serialize();
            }
            return $this->json($response, 200, [], ['groups' => ['bill']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['bill']]);
        }
        return $this->json($bill, 200, [], ['groups' => ['bill','photo']]);
    }
}