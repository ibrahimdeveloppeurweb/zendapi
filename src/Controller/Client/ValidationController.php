<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ValidationManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/validation")
 */
class ValidationController extends AbstractController
{
    private $validationManager;
    public function __construct(ValidationManager $validationManager)
    {
        $this->validationManager = $validationManager;
    }

    /**
     * @Route("/new", name="new_validation", methods={"POST"}, 
     * options={"description"="Ajouter un message au ticket", "permission"="CHAT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $validation = $this->validationManager->create($data, $agency, $this->getUser());
            $response = (new JsonHelper($validation, 'Validateur attribuer envoyé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['validation']]);
        }

        return $this->json($response, 200, [], ['groups' => ['validation','file','folder']]);
    }
}
