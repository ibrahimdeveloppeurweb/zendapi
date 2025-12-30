<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ContraintManager;
use App\Manager\Client\PromotionManager;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\PromotionRepository;
use App\Helpers\AgencyHelper;
use App\Utils\TypeVariable;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/promotion")
 */
class PromotionController extends AbstractController
{
    private $promotionRepository;
    private $promotionManager;
    private $contraintManager;
    public function __construct(
        PromotionRepository $promotionRepository,
        PromotionManager $promotionManager,
        ContraintManager $contraintManager
    ) {
        $this->promotionRepository = $promotionRepository;
        $this->promotionManager = $promotionManager;
        $this->contraintManager = $contraintManager;
    }

    /**
     * @Route("/", name="index_promotion", methods={"GET"}, 
     * options={"description"="Liste des promotions", "permission"="PROMOTION:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $promotions = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif($agency);
            $promotions = $this->promotionRepository->findBy(['agency' => $this->getUser()->getAgency(),  'parent' => null], ['createdAt' => 'DESC'], 10);
            if(isset($data->parent) && TypeVariable::is_not_null($data->parent)){
                $parent = $this->promotionRepository->findOneByUuid($data->parent);  
                $promotions = $this->promotionRepository->findBy(['agency' => $this->getUser()->getAgency(), 'parent' => $parent], ['createdAt' => 'DESC']);          
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['promotion', 'photo','folder']]);
        }
        return $this->json($promotions, 200, [], ['groups' => ['promotion', 'photo','folder']]);               
    }

    /**
     * @Route("/new", name="new_promotion", methods={"POST"}, 
     * options={"description"="Ajouter une nouvelle promotion", "permission"="PROMOTION:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $promotion = $this->promotionManager->create($data, $agency);
            $response = (new JsonHelper($promotion, 'Promotion immobilière '.$promotion->getLibelle().' ajouté avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['promotion','photo','folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['promotion','photo','folder']]);
    }

    /**
     * @Route("/{promotion}/edit", name="edit_promotion", methods={"POST"},
     * options={"description"="Modifier une promotion", "permission"="PROMOTION:EDIT"})
     */
    public function edit(Request $request, $promotion)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $promotion = $this->promotionManager->update($data, $promotion, $agency);
            $response = (new JsonHelper($promotion, 'Promotion immobilière '.$promotion->getLibelle().' modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['promotion','photo','folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['promotion','photo','folder']]);
    }

    /**
     * @Route("/offre", name="genere_offre_promotion", methods={"POST"}, 
     * options={"description"="Generer les offres de la promotion", "permission"="PROMOTION:OFFRE:GENERER"})
     */
    public function genererOffre(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $promotion = $this->promotionManager->offre($data, $agency);
            $response = (new JsonHelper($promotion, 'Les offres de la promotions on été generer','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['home','photo','folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['home','photo','folder']]);
    }

    /**
     * @Route("/show", name="show_promotion", methods={"GET"}, 
     * options={"description"="Détails d'une promotion", "permission"="PROMOTION:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $promotion = $this->promotionRepository->findOneByUuid($data->uuid);
            return $this->json($promotion, 200, [], ['groups' => ['promotion','photo','folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['promotion']]);
        }
        return $this->json($promotion, 200, [], ['groups' => ['promotion','photo']]);
    }

    /**
     * @Route("/{promotion}/delete", name="delete_promotion", methods={"DELETE"},
     * options={"description"="Supprimer une promotion", "permission"="PROMOTION:DELETE"})
     */
    public function delete($promotion)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $promotion = $this->promotionManager->delete($promotion, $agency);
            $response = (new JsonHelper($promotion, 'Ajouter avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['promotion','photo','folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['default','photo','folder']]);
    }
}