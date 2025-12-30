<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Entity\Client\Provider;
use App\Exception\ExceptionApi;
use App\Manager\Client\ContraintManager;
use App\Manager\Client\ProviderManager;
use App\Repository\Client\ProviderRepository;
use App\Helpers\AgencyHelper;
use App\Utils\TypeVariable;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * @Route("/api/private/agency/provider")
 */
class ProviderController extends AbstractController
{
    private $providerRepository;
    private $providerManager;
    private $contraintManager;
    public function __construct(
        ProviderRepository $providerRepository,
        ProviderManager $providerManager,
        ContraintManager $contraintManager
    ){
        $this->providerRepository = $providerRepository;
        $this->providerManager = $providerManager;
        $this->contraintManager = $contraintManager;
    }

    /**
     * @Route("/", name="index_provider", methods={"GET"}, 
     * options={"description"="Liste des prestataires", "permission"="PROVIDER:LIST"})
     */
    public function index()
    {
        $providers = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());    
            $this->contraintManager->actif($agency);
            $providers = $this->providerRepository->findBy(['agency' => $this->getUser()->getAgency()],['createdAt' => 'DESC'], 10);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['provider']]);
        }
        return $this->json($providers, 200, [], ['groups' => ['provider']]);                       
    }

    /**
     * @Route("/new", name="new_provider", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau prestataire", "permission"="PROVIDER:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $provider = $this->providerManager->create($data, $agency);
            $response = (new JsonHelper($provider, 'Prestataire ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['provider']]);
        }
        return $this->json($response, 200, [], ['groups' => ['provider']]);
    }

    /**
     * @Route("/show", name="provider_show", methods={"GET"}, 
     * options={"description"="Detail d un prestataire", "permission"="PROVIDER:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        try {
            $provider = $this->providerRepository->findOneBy(['agency' => $agency, 'uuid' => $data->uuid]);
            if(!$provider){
                $response = (new JsonHelper($provider, 'Prestataire introuvable', 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['provider']]);
            }else{
                $response = (new JsonHelper($provider, null, 'success', 200, []))->serialize();
            }
            return $this->json($response, 200, [], ['groups' => ['provider']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['provider']]);
        }
        return $this->json($provider, 200, [], ['groups' => ['provider','photo']]);
    }

    /**
     * @Route("/dash/viewer", name="construction_dash_viewer", methods={"POST"},
     * options={"description"="Visualiser les donnees dans le tableau de bord widget Proprietaire", "permission"="OWNER:DASH:VIEWER"})
     */
    public function viewer(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $providers = $this->providerRepository->findByDashViewer($agency, $content);
            $response = (new JsonHelper($providers, 'Requete effectuer avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['provider', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['provider', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_provider", methods={"POST"},
     * options={"description"="Modifier un prestataire", "permission"="PROVIDER:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        $agency = AgencyHelper::agency($this->getUser());
        $provider = $this->providerRepository->findOneByUuid($uuid);
        if (!$provider instanceof Provider) {
            $response = (new JsonHelper($provider, 'Prestataire introuvable', 'success', 200, []))->serialize();
            return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['provider']]);
        }
        if ($agency === $provider->getCreateBy()->getAgency()) {
            $data = json_decode($request->getContent(), true);
            $provider = $this->providerManager->update($data, $uuid);
            $this->getDoctrine()->getManager()->flush();
            $response = (new JsonHelper($provider, 'Prestataire modifié avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['provider', 'file', 'folder']]);
        }
        return $this->json(['status' => 'error', 'message' => 'Vous n\'avez pas les accès pour modifier ce prestataire'], 403);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_provider", methods={"DELETE"},
     * options={"description"="Supprimer un prestataire", "permission"="PROVIDER:DELETE"})
     */
    public function delete($uuid, ProviderManager $manager)
    {
        $provider = $this->providerRepository->findOneBy(['uuid' => $uuid]);
        try {
            /** @var Provider $provider */
            $provider = $manager->delete($provider);
            $name = $provider->getNom();
            $this->getDoctrine()->getManager()->flush();
            $response = (new JsonHelper(null, 'Prestataire ' . $name . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['provider']]);
        }
        return $this->json($response, 200, []);
    }

}
