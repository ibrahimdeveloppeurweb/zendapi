<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\FundingManager;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\FundingRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\ConstructionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/funding")
 */
class FundingController extends AbstractController
{
    private $constructionRepository;
    private $fundingRepository;
    private $ownerRepository;
    private $fundingManager;
    public function __construct(
        ConstructionRepository $constructionRepository,
        FundingRepository $fundingRepository,
        OwnerRepository $ownerRepository,
        FundingManager $fundingManager
    ) {
        $this->constructionRepository = $constructionRepository;
        $this->fundingRepository = $fundingRepository;
        $this->ownerRepository = $ownerRepository;
        $this->fundingManager = $fundingManager;
    }

    /**
     * @Route("/", name="index_funding", methods={"GET"}, 
     * options={"description"="Liste des financement", "permission"="FUNDING:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $construction = null;
        $owner = null;
        if (isset($data->construction) && TypeVariable::is_not_null($data->construction)) {
          $construction = $this->constructionRepository->findOneByUuid($data->construction);
        }
        if (isset($data->owner) && TypeVariable::is_not_null($data->owner)) {
          $owner = $this->ownerRepository->findOneByUuid($data->owner);
        }
        if($owner){
            $fundings = $this->fundingRepository->findByOwner($agency, $owner);
            return $this->json($fundings, 200, [], ['groups' => ['funding']]);
        }
        if($construction){
            $fundings = $this->fundingRepository->findBy(['agency' => $agency, 'construction' => $construction],['createdAt' => 'DESC']);
            return $this->json($fundings, 200, [], ['groups' => ['funding']]);
        }
        $fundings = $this->fundingRepository->findBy(['agency' => $agency],['createdAt' => 'DESC'], 10);
        return $this->json($fundings, 200, [], ['groups' => ['funding']]);
    }

    /**
     * @Route("/new", name="new_funding", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau financement", "permission"="FUNDING:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $funding = $this->fundingManager->create($data, $agency);
            $response = (new JsonHelper($funding, 'Devis ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
        }
        return $this->json($response, 200, [], ['groups' => ['funding']]);
    }

    /**
     * @Route("/show", name="funding_show", methods={"GET"}, 
     * options={"description"="Details d'un financement", "permission"="FUNDING:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $funding = $this->fundingRepository->findOneByUuid($data->uuid);
            if(!$funding){
                $response = (new JsonHelper($funding, 'Financement introuvable', 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['funding']]);
            }else{
                $response = (new JsonHelper($funding, null, 'success', 200, []))->serialize();
            }
            return $this->json($response, 200, [], ['groups' => ['funding']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['funding']]);
        }
        return $this->json($funding, 200, [], ['groups' => ['funding','photo']]);
    }

    /**
     * @Route("/{uuid}/validate", name="validate_funding", methods={"POST"}, 
     * options={"description"="Validation d'un financement", "permission"="FUNDING:VALIDATE"})
     */
    public function validate(Request $request, $uuid)
    {
        try {
            $funding = $this->fundingManager->validate($uuid);
            $response = (new JsonHelper($funding, 'Financement validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['funding']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['funding']]);
        }
        return $this->json($response, 200, [], ['groups' => ['funding']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_funding", methods={"POST"},
     * options={"description"="Modifier un financement", "permission"="FUNDING:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $funding = $this->fundingManager->update($data, $uuid, $agency);
            $response = (new JsonHelper($funding, 'Modifier avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['funding']]);
        }
        return $this->json($response, 200, [], ['groups' => ['funding']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_funding", methods={"DELETE"},
     * options={"description"="Supprimer un financement", "permission"="FUNDING:DELETE"})
     */
    public function delete($uuid)
    {
        $funding = $this->fundingRepository->findOneByUuid($uuid);
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $funding = $this->fundingManager->delete($funding, $agency);
            $this->getDoctrine()->getManager()->flush();
            $response = (new JsonHelper(null, 'Financement supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['funding']]);
        }
        return $this->json($response, 200, []);
    }
}
