<?php

namespace App\Controller\Accounting;

use App\Exception\ExceptionApi;
use App\Helpers\JsonHelper;
use App\Repository\Accounting\AccountRepository;
use App\Repository\Admin\AgencyRepository;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route(path="/api/private/accounting/auxiliary")
 */
class AuxiliaryController extends AbstractController {

    public $accountRepository;
    public $agencyRepository;

    public function __construct(
        AccountRepository $accountRepository,
        AgencyRepository $agencyRepository
    ) {
        $this->accountRepository = $accountRepository;
        $this->agencyRepository = $agencyRepository;
    }

    /**
     * @Route("/", name="index_auxiliary_account", methods={"GET"}, 
     * options={"description"="Liste des comptes comptables auxiliares", "permission"="ACCOUNTING:ACCOUNT:LIST"})
     */
    public function index(Request $request)
    {
        $accounts = [];
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $agency = null;
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency)) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }
            if($agency){
                $accounts = $this->accountRepository->findBy(['agency' => $agency, 'isAuxiliary' => true], ['numero' => 'ASC'], 10);
                return $this->json($accounts, 200, [], ['groups' => ['account']]);
            }
            $accounts = $this->accountRepository->findBy(['isAuxiliary' => true], ['numero' => 'ASC'], 10);
            return $this->json($accounts, 200, [], ['groups' => ['account']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['account']]);
        }
        return $this->json($accounts, 200, [], ['groups' => ['account']]);
    }
}