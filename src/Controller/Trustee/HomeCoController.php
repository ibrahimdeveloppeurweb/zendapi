<?php

namespace App\Controller\Trustee;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;

use App\Manager\Trustee\HomeCoManager;
use App\Repository\Client\OwnerCoRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Trustee\HouseCoRepository;
use App\Repository\Client\OwnerRepository;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/trustee/homeco")
 */
class HomeCoController extends AbstractController
{
    private $em;
    private $homeCoManager;
    private $trusteeRepository;
    private $houseCoRepository;
    private $homeCoRepository;
    private $ownerRepository;
    private $ownerCoRepository;

    public function __construct(
        HomeCoManager $homeCoManager,
        TrusteeRepository $trusteeRepository,
        HouseCoRepository $houseCoRepository,
        HomeCoRepository $homeCoRepository,
        OwnerRepository $ownerRepository,
        OwnerCoRepository $ownerCoRepository,
        EntityManagerInterface $em
    ) {
        $this->homeCoManager = $homeCoManager;
        $this->trusteeRepository = $trusteeRepository;
        $this->houseCoRepository = $houseCoRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->ownerRepository = $ownerRepository;
        $this->ownerCoRepository = $ownerCoRepository;
        $this->em = $em;
    }

    /**
     * @Route("/", name="index_home_co", methods={"GET"},
     * options={"description"="Liste des maisons (lots)", "permission"="HOMECO:LIST"},)
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $trustee = null;
        $houseCo = null;
        $owner = null;
        $homesCo = [];
        
        if(isset($data->syndic)  && TypeVariable::is_not_null($data->syndic)){
            $trustee = $this->trusteeRepository
                            ->findOneByUuid($data->syndic);
        }
       
        if(isset($trustee) && TypeVariable::is_not_null($trustee)){
            $homesCo = $this->homeCoManager->read($trustee, null, null);
            return $this->json($homesCo, 200, [], ['groups' => ['home_co', 'photo' ,'file', 'folder', 'default']]);
        }

        if(isset($data->houseCo) && $data->houseCo != '' && $data->houseCo != null && $data->houseCo != 'null'){
            $houseCo = $this->houseCoRepository
                           ->findOneByUuid($data->houseCo);
        }

        if(isset($houseCo) && TypeVariable::is_not_null($houseCo)){
            $homesCo = $this->homeCoManager->read(null, $houseCo, null);
            return $this->json($homesCo, 200, [], ['groups' => ['home_co', 'photo' ,'file', 'folder', 'default']]);
        }


        if(isset($data->owner) && $data->owner != '' && $data->owner != null && $data->owner != 'null'){
            $owner = $this->ownerCoRepository
                           ->findOneByUuid($data->owner);
                          
        }

        if(isset($owner) && TypeVariable::is_not_null($owner)){
            $homesCo = $this->homeCoManager->read(null, null, $owner);

            return $this->json($homesCo, 200, [], ['groups' => ['home_co', 'photo' ,'file', 'folder', 'default']]);
        }
        
        $agency = AgencyHelper::agency($this->getUser());
        
        $homesCo = $this->homeCoManager->read(null, null,null, $agency);
        return $this->json($homesCo, 200, [], ['groups' => ['home_co', 'photo' ,'file', 'folder', 'default']]);
    }



    /**
     * @Route("/{homecoUuid}/show", name="show_home_co", methods={"GET"}, 
     * options={"description"="Détails d'une maison (lots)", "permission"="HOMECO:SHOW"})
     */
    public function show($homecoUuid)
    {
        try {
            $homeCo = $this->homeCoManager->readOne($homecoUuid);
            $response = (new JsonHelper($homeCo, 'Requête effectuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['home_co']]);
        }
        return $this->json($response, 200, [], ['groups' => ['home_co', 'photo' ,'file', 'folder', 'default']]);
    }

    /**
     * @Route("/new", name="new_home_co", methods={"POST"}, 
     * options={"description"="Ajouter une nouvelle maison (lots)", "permission"="HOMECO:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
           
            $homeCo = $this->homeCoManager->create($data, null);
            $response = (new JsonHelper($homeCo, 'La maison N°' . $homeCo->getCode() . ' a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['home_co', 'photo' ,'file', 'folder', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['home_co', 'photo' ,'file', 'folder', 'default']]);
    }

    /**
     * @Route("/milliemes", name="milliemes_home_co", methods={"POST"}, 
     * options={"description"="Configurer les millimes", "permission"="HOMECO:MILLIEMES"})
     */
    public function milliemes(Request $request)
    {
        try {
            
            $data = \json_decode($request->getContent());
            $tantiemes = $this->homeCoManager->milliemes($data);
           
            $response = (new JsonHelper($tantiemes, 'Les millièmes ont été configurés avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['house', 'home_co', 'photo' ,'file', 'folder', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['house', 'rental', 'home_co', 'photo' ,'file', 'folder', 'default']]);
    }

    /**
     * @Route("/{homecoUuid}/edit", name="edit_home_co", methods={"POST"}, 
     * options={"description"="Modifier une maison (lots)", "permission"="HOMECO:EDIT"})
     */
    public function edit(Request $request, $homecoUuid)
    {
        try {
            $data = \json_decode($request->getContent());

            $homeCo = $this->homeCoManager->update($data, $homecoUuid);
            $response = (new JsonHelper($homeCo, 'La maison N°' . $homeCo->getCode() . ' a été modifiée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['home_co', 'photo' ,'file', 'folder', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['home_co', 'photo' ,'file', 'folder', 'default']]);
    }

    /**
     * @Route("/{homecoUuid}/delete", name="delete_home_co", methods={"POST","DELETE"}, 
     * options={"description"="Supprimer une maison (lots)", "permission"="HOMECO:DELETE"})
     */
    public function delete($homecoUuid)
    {
        try {
            $code = $this->homeCoManager->delete($homecoUuid);
            $response = (new JsonHelper(true, 'Le lot N°' . $code . ' a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['house_co', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['house_co', 'default']]);
    }
    
}