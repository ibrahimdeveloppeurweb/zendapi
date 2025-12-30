<?php

namespace App\Controller\Accounting;

use App\Exception\ExceptionApi;
use App\Helpers\JsonHelper;
use App\Manager\Accounting\DefaultAccountManager;
use App\Repository\Accounting\DefaultAccountRepository;
use App\Repository\Admin\AgencyRepository;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route(path="/api/private/accounting/default/account")
 */
class DefaultAccountController extends AbstractController {

    public $defaultAccountRepository;
    public $defaultAccountManager;
    public $agencyRepository;

    public function __construct(
        DefaultAccountRepository $defaultAccountRepository,
        DefaultAccountManager $defaultAccountManager,
        AgencyRepository $agencyRepository
    ) {
        $this->defaultAccountRepository = $defaultAccountRepository;
        $this->defaultAccountManager = $defaultAccountManager;
        $this->agencyRepository = $agencyRepository;
    }

    /**
     * @Route("/", name="index_accounting_default_account", methods={"GET"}, 
     * options={"description"="Liste des comptes par défaut", "permission"="ACCOUNTING:ACCOUNT:DEFAULT:LIST"})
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
                $accounts = $this->defaultAccountRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
                return $this->json($accounts, 200, [], ['groups' => ['defaultAccount']]);
            }
            $accounts = $this->defaultAccountRepository->findBy([], ['id' => 'DESC'], 10);
            return $this->json($accounts, 200, [], ['groups' => ['defaultAccount']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['defaultAccount']]);
        }
        return $this->json($accounts, 200, [],['groups' => ['defaultAccount']]);
    }


    /**
     * @Route("/edit", name="edit_accounting_default_account", methods={"POST"}, 
     * options={"description"="Mise à jour des comptes par défaut", "permission"="ACCOUNTING:ACCOUNT:DEFAULT:EDIT"})
     */
    public function edit(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $accounts = $this->defaultAccountManager->update($data);
            $response = (new JsonHelper($accounts, 'Les comptes par défaut ont été mis à jour avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['defaultAccount']]);
        }
        
        return $this->json($response, 200, [], ['groups' => ['defaultAccount']]);
    }
}