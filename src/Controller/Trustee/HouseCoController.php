<?php

namespace App\Controller\Trustee;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;

use App\Manager\Trustee\HouseCoManager;
use App\Manager\Trustee\HomeCoManager;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Trustee\HouseCoRepository;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/trustee/houseco")
 */
class HouseCoController extends AbstractController
{
    private $em;
    private $houseCoManager;
    private $homeCoManager;
    private $trusteeRepository;
    private $homeCoRepository;
    private $houseCoRepository;

    public function __construct(
        HouseCoManager $houseCoManager,
        HomeCoManager $homeCoManager,
        TrusteeRepository $trusteeRepository,
        HouseCoRepository $houseCoRepository,
        HomeCoRepository $homeCoRepository,
        EntityManagerInterface $em
    ) {
        $this->houseCoManager = $houseCoManager;
        $this->homeCoManager = $homeCoManager;
        $this->trusteeRepository = $trusteeRepository;
        $this->houseCoRepository = $houseCoRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->em = $em;
    }

    /**
     * @Route("/", name="index_house_co", methods={"GET"},
     * options={"description"="Liste des immeubles (lots)", "permission"="HOUSECO:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $trustee = null;
        $housesCo = [];
        $homesCo = [];
        $response = [];

        if(isset($data->syndic)  && TypeVariable::is_not_null($data->syndic)){
            $trustee = $this->trusteeRepository
                            ->findOneByUuid($data->syndic);
        }

        if(isset($trustee) && $trustee != null){
            $housesCo = $this->houseCoManager->read($trustee);
            return $this->json($housesCo, 200, [], ['groups' => ['default', 'house_co', 'file', 'folder', 'photo']]);
        }

        $housesCo = $this->houseCoManager->read(null);
        return $this->json($housesCo, 200, [], ['groups' => ['default', 'house_co', 'file', 'folder', 'photo']]);
    }

    /**
     * @Route("/all", name="index_all_house_co", methods={"GET"},
     * options={"description"="Liste de tous les lots (lots)", "permission"="LOTS:LIST:ALL"})
     */
    public function lots(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $trustee = null;
        $housesCo = [];
        $homesCo = [];
        $response = [];

        if(isset($data->syndic) && $data->syndic != '' && $data->syndic != null && $data->syndic != 'null'){
            $trustee = $this->trusteeRepository
                            ->findOneByUuid($data->syndic);
        }

        if(isset($trustee) && $trustee != null){
            $housesCo = $this->houseCoManager->read($trustee);
            $homesCo = $this->homeCoRepository->findByTrustee($trustee);
            foreach ($housesCo as $k => $v) {
                $response[] = $housesCo[$k];
            }
            foreach ($homesCo as $k => $v) {
                $response[] = $homesCo[$k];
            }
            return $this->json($response, 200, [], ['groups' => ['default', 'homeco-lot', 'houseco-lot']]);
        }

        $housesCo = $this->houseCoManager->read(null);
        $homesCo = $this->homeCoRepository->findAll();
        foreach ($housesCo as $k => $v) {
            $response[] = $housesCo[$k];
        }
        foreach ($homesCo as $k => $v) {
            $response[] = $homesCo[$k];
        }
        return $this->json($response, 200, [], ['groups' => ['default', 'homeco-lot', 'houseco-lot']]);
    }



    /**
     * @Route("/{houseCoUuid}/show", name="show_house_co", methods={"GET"}, 
     * options={"description"="Détails d'un immeuble (lots)", "permission"="HOUSECO:SHOW"})
     */
    public function show($houseCoUuid)
    {
        try {
            $houseCo = $this->houseCoManager->readOne($houseCoUuid);
            $response = (new JsonHelper($houseCo, 'Requête effectuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['house_co', 'photo' ,'file', 'folder', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['house_co', 'photo' ,'file', 'folder', 'default']]);
    }

    /**
     * @Route("/new", name="new_house_co", methods={"POST"}, 
     * options={"description"="Ajouter un nouvel immeuble (lots)", "permission"="HOUSECO:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $houseCo = $this->houseCoManager->create($data, null);
            $response = (new JsonHelper($houseCo, 'Le immeuble N°' . $houseCo->getCode() . ' a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['house_co', 'photo' ,'file', 'folder', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['house_co', 'photo' ,'file', 'folder', 'default']]);
    }

    /**
     * @Route("/{houseCoUuid}/edit", name="edit_house_co", methods={"POST"}, 
     * options={"description"="Modifier un immeuble (lots)", "permission"="HOUSECO:EDIT"})
     */
    public function edit(Request $request, $houseCoUuid)
    {
        try {
            $data = \json_decode($request->getContent());
            $houseCo = $this->houseCoManager->update($data, $houseCoUuid);
            $response = (new JsonHelper($houseCo, 'Le immeuble N°' . $houseCo->getCode() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['house_co', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['house_co', 'photo' ,'file', 'folder', 'default']]);
    }

    /**
     * @Route("/{houseCoUuid}/delete", name="delete_house_co", methods={"POST","DELETE"}, 
     * options={"description"="Supprimer un immeuble (lots)", "permission"="HOUSECO:DELETE"})
     */
    public function delete($houseCoUuid)
    {
        try {
            $code = $this->houseCoManager->delete($houseCoUuid);
            $response = (new JsonHelper(true, 'Le lot N°' . $code . ' a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['house_co', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['house_co', 'default']]);
    }

    
}