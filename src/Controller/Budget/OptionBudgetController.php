<?php

namespace App\Controller\Budget;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Repository\Trustee\TrusteeRepository;
use App\Entity\Budget;
use App\Repository\Budget\BudgetRepository;
use App\Repository\Budget\OptionBudgetRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/budget/option")
 */
class OptionBudgetController extends AbstractController
{    
    private $budgetRepository;
    private $trusteeRepository;
    private $optionBudgetRepository;

    public function __construct(
        TrusteeRepository $trusteeRepository,
        BudgetRepository $budgetRepository,
        OptionBudgetRepository $optionBudgetRepository
    ) {
        $this->trusteeRepository = $trusteeRepository;
        $this->budgetRepository = $budgetRepository;
        $this->optionBudgetRepository = $optionBudgetRepository;
    }

    /**
     * @Route("/", name="index_option_budget", methods={"GET"}, 
     * options={"description"="Liste des options budget", "permission"="OPTION:BUDGET:LIST"})
     */
    public function index(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $options = [];
        $trustee = null;
        try {
            if (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) {
                $trustee = $this->trusteeRepository->findOneByUuid($data->trustee);
            }
            if ($trustee) {
                $budget = $trustee->getCurrentBudget();
                $option = [];
                if($budget->getEtat() ==='VALIDE') {
                    $option = $this->optionBudgetRepository->findBy(['budget' => $budget], ['id' => 'DESC']);              
                }
                return $this->json($option, 200, [], ['groups' => ['option', 'default']]);
            }

            $option = $this->budgetRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['budget', 'default']]);
        }
        return $this->json($options, 200, [], ['groups' => ['budget', 'default']]);
    }

}
