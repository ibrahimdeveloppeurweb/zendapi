<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ContraintManager;
use App\Manager\Client\ProductManager;
use App\Repository\Client\ProductRepository;
use App\Helpers\AgencyHelper;
use App\Utils\TypeVariable;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * @Route(path="/api/private/agency/product")
 */
class ProductController extends AbstractController
{
    private $productManager;
    private $productRepository;
    private $contraintManager;

    public function __construct(
        ProductManager $productManager,
        ProductRepository $productRepository,
        ContraintManager $contraintManager
    ) {
        $this->productManager = $productManager;
        $this->productRepository = $productRepository;  
        $this->contraintManager = $contraintManager;  
    }

    /**
     * @Route("/", name="index_product", methods={"GET"}, 
     * options={"description"="Liste des produits", "permission"="PRODUCT:LIST"})
     */
    public function index()
    {
        $products = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif($agency);
            $products = $this->productRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['product']]);
        }
        return $this->json($products, 200, [], ['groups' => ['product']]);        
    }

    /**
     * @Route("/new", name="new_product", methods={"POST"}, 
     * options={"description"="Ajouter un produit", "permission"="PRODUCT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $product = $this->productManager->create($data, $agency);
            $response = (new JsonHelper($product, 'Ajout de produit enregistré avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['product','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['product','default']]);
    }

    /**
     * @Route("/show", name="product_show", methods={"GET"}, 
     * options={"description"="Details d'un produit", "permission"="PRODUCT:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $product = $this->productRepository->findOneByUuid($data->uuid);
            if(!$product){
                $response = (new JsonHelper($product, 'Produit introuvable', 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['product']]);
            }else{
                $response = (new JsonHelper($product, null, 'success', 200, []))->serialize();
            }
            return $this->json($response, 200, [], ['groups' => ['product']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['product']]);
        }
        return $this->json($product, 200, [], ['groups' => ['product','photo']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_produit", methods={"POST"},
     * options={"description"="Modifier un produit", "permission"="PRODUCT:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        $data = json_decode($request->getContent());
        $product = $this->productManager->update($data, $uuid);
        $this->getDoctrine()->getManager()->flush();
        $response = (new JsonHelper($product, 'Produit modifié avec succès', 'success', 200, []))->serialize();
        return $this->json($response, 200, [], ['groups' => ['product', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_produit", methods={"DELETE"},
     * options={"description"="Supprimer un produit", "permission"="PRODUCT:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $product = $this->productManager->delete($uuid, $agency);
            $code = 'N° ' . $product->getCode();
            $response = (new JsonHelper(null, 'Produit ' . $code . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['product']]);
        }
        return $this->json($response, 200, [], ['groups' => ['product']]);
    }
}