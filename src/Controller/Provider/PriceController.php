<?php

namespace App\Controller\Provider;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ContraintManager;
use Symfony\Component\HttpFoundation\Request;
use App\Manager\Provider\PriceManager;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Provider\PriceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/syndic/price")
 */
class PriceController extends AbstractController
{
    private $priceRepository;
    private $priceManager;
    private $contraintManager;
    public function __construct(
        ContraintManager $contraintManager,
        PriceManager $priceManager,
        PriceRepository $priceRepository
    ) {
        $this->contraintManager = $contraintManager;
        $this->priceManager = $priceManager;
        $this->priceRepository = $priceRepository;
    }

    /**
     * @Route("/", name="index_price", methods={"GET"},
     * options={"description"="Liste des prix", "permission"="PRIX:LIST"})
     */
    public function index()
    {
        $prices = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif(AgencyHelper::agency($this->getUser()));
            $prices = $this->priceRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['Price','default']]);
        }
        return $this->json($prices, 200, [], ['groups' => ['price', 'default']]);
    }

    /**
     * @Route("/show", name="price_show", methods={"GET"},
     * options={"description"="Details d'un prix", "permission"="PRICE:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $price = null;
        try {
            if(isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
            $price = $this->priceRepository->findOneByUuid($data->uuid);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['price','default']]);
        }
        return $this->json($price, 200, [], ['groups' => ['price','default']]);
    }

    /**
     * @Route("/new", name="new_price", methods={"POST"}, 
     * options={"description"="Ajouter un prix", "permission"="PRIX:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $price = $this->priceManager->create($data, $agency);
            $response = (new JsonHelper($price, 'Prix ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['price','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['price','default']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_price", methods={"POST"},
     * options={"description"="Modifier un prix", "permission"="PRICE:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = json_decode($request->getContent());
            $price = $this->priceManager->update($data, $uuid, $agency);
            $response = (new JsonHelper($price, 'Le prix' . $price->getCode() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['price','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['price', 'file', 'folder','default']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_price", methods={"DELETE"},
     * options={"description"="Supprimer un prix", "permission"="PRICE:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->priceManager->delete($uuid,$agency);
            $response = (new JsonHelper(null, 'Le prix a  été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['price']]);
        }
        return $this->json($response, 200, [], ['groups' => ['price']]);
    }
}
