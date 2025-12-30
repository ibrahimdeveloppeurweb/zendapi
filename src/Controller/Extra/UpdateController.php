<?php

namespace App\Controller\Extra;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Extra\UpdateManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/extra/update")
 */
class UpdateController extends AbstractController
{
    private $updateManager;
    public function __construct(
        UpdateManager $updateManager
    )
    {
        $this->updateManager = $updateManager;
    }

    /**
     * @Route("/util", name="util_update", methods={"POST"}, 
     * options={"description"="Mise à jour des données", "permission"="UPDATE:UTIL"})
    */
    public function util(Request $request)
    {  
        try {
            $data = \json_decode($request->getContent());
            $setting = $this->updateManager->update($data);               
            $response = (new JsonHelper($setting, 'Les données ont bien été mise à jour avec succès','success', 201, []))->serialize();          
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tenant', 'owner', 'customer']]);
        }        
        return $this->json($response, 200, [], ['groups' => ['tenant', 'owner', 'customer']]);
    }

}