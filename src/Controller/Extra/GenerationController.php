<?php

namespace App\Controller\Extra;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Extra\GenerationManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/command/generate")
 */
class GenerationController extends AbstractController
{
    private $generationManager;
    public function __construct(GenerationManager $generationManager){
        $this->generationManager = $generationManager;
    }

    /**
     * @Route("/", name="generate_tache_cron", methods={"POST"}, 
     * options={"description"="Générer les tâches cron"})
     */
    public function generate(Request $request)
    {
        $data = \json_decode($request->getContent());
        $groups = 'notice';        
        $group = ['AVIS' => 'notice', 'RENT' => 'rent', 'PENALITY' => 'penality'];
        try {
            $generate = null;
            if(isset($data->type) && TypeVariable::is_not_null($data->type)){
                if ($data->type !== "FACTURE") {
                    $generate = $this->generationManager->generate($data);
                }
                $groups = isset($data->type) ? $group[$data->type] : $groups;
                $response = (new JsonHelper($generate, 'Génétation effectuée avec succès','success', 200, []))->serialize();
                return $this->json($response, 200, [], ['groups' => [$groups]]);
            }
            $response = (new JsonHelper($generate, "Un problème c'est produit.",'bad_request', 422, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['notice']]);
        }
        return $this->json($response, 200, [], ['groups' => [$groups]]);
    }

    /**
     * @Route("/notice", name="generate_notice_date", methods={"POST"}, 
     * options={"description"="Générer les avis d'écheance par date"})
     */
    public function date(Request $request)
    {
        $data = \json_decode($request->getContent());
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $generate = $this->generationManager->notice($data, $agency);
            $response = (new JsonHelper($generate, "Un problème c'est produit.",'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['notice']]);
        }
        return $this->json($response, 200, [], ['groups' => ['notice']]);
    }
}