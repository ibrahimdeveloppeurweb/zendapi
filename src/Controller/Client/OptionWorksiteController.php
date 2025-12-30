<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\OptionWorksiteManager;
use App\Repository\Client\WorksiteRepository;
use App\Repository\Client\OptionWorksiteRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/option/worksite")
 */
class OptionWorksiteController extends AbstractController
{
    private $worksiteRepository;
    private $optionWorksiteManager;
    private $optionWorksiteRepository;
    public function __construct(
        WorksiteRepository $worksiteRepository,
        OptionWorksiteManager $optionWorksiteManager,
        OptionWorksiteRepository $optionWorksiteRepository
    ) {
        $this->worksiteRepository = $worksiteRepository;
        $this->optionWorksiteManager = $optionWorksiteManager;
        $this->optionWorksiteRepository = $optionWorksiteRepository;
    }

    /**
     * @Route("/", name="index_option_worksite", methods={"GET"}, 
     * options={"description"="Liste des options du type chantier", "permission"="OPTION:WORKSITE:LIST"})
     */
    public function index(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $optionWorksites = [];
        try {
            if (isset($data->dqUuid) && TypeVariable::is_not_null($data->dqUuid)) {
                $worksite = $this->worksiteRepository->findOneByUuid($data->dqUuid);  
            }
            $agency = AgencyHelper::agency($this->getUser());  
            $optionWorksites = $this->optionWorksiteRepository->findBy(['agency' => $agency, 'worksite' => $worksite], ['numero' => 'ASC']);

        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['option-worksite']]);
        }

        return $this->json($optionWorksites, 200, [], ['groups' => ['option-worksite']]);          
    }

    /**
     * @Route("/show", name="show_optionWorksite", methods={"GET"},
     * options={"description"="Details d'un type de chantier", "permission"="OPTION:WORKSITE:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $optionWorksite = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)){
                $optionWorksite = $this->optionWorksiteRepository->findOneByUuid($data->uuid);
            }
            $response = (new JsonHelper($optionWorksite, null, 'success', 201, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['optionWorksite']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['optionWorksite']]);
        }
        return $this->json($optionWorksite, 200, [], ['groups' => ['optionWorksite']]);
    }

    /**
     * @Route("/new", name="new_option_worksite", methods={"POST"}, 
     * options={"description"="Ajouter les options d'un type de chantier", "permission"="OPTION:WORKSITE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->get('data'));
            $agency = AgencyHelper::agency($this->getUser());
            $optionWorksite = $this->optionWorksiteManager->create($data, $agency);                    
            $response = (new JsonHelper($optionWorksite, 'Les options du type de chantier ont été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ["option-worksite"]]);
        }
        return $this->json($response, 200, [], ['groups' => ['option-worksite']]);
    }

    /**
     * @Route("/{optionWorksite}/delete", name="delete_option_worksite", methods={"DELETE"},
     * options={"description"="Supprimer une option du type de chantier", "permission"="OPTION:WORKSITE:DELETE"})
     */
    public function delete($optionWorksite)
    {
        $agency = AgencyHelper::agency($this->getUser());
        try {
            $optionWorksite = $this->optionWorksiteManager->delete($optionWorksite, $agency);
            $response = (new JsonHelper(null, "Option supprimée avec succès", 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['option-worksite', 'file', 'folder']]);
        }
        return $this->json($response, 200, []);
    }
}
