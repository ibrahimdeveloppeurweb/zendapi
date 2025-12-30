<?php

namespace App\Controller\Web;

use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Entity\Client\House;
use App\Exception\ExceptionApi;
use App\Repository\Client\LotRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\HomeRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\IsletRepository;
use App\Repository\Client\RentalRepository;
use App\Repository\Client\BuildingRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\PromotionRepository;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\SubdivisionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/zen360")
 */
class ZenViewerController extends AbstractController
{
    private $lotRepository;
    private $homeRepository;
    private $isletRepository;
    private $houseRepository;
    private $rentalRepository;
    private $agencyRepository;
    private $buildingRepository;
    private $promotionRepository;
    private $subdivisionRepository;
    public function __construct(
        LotRepository $lotRepository,
        HomeRepository $homeRepository,
        IsletRepository $isletRepository,
        HouseRepository $houseRepository,
        RentalRepository $rentalRepository,
        AgencyRepository $agencyRepository,
        BuildingRepository $buildingRepository,
        PromotionRepository $promotionRepository,
        SubdivisionRepository $subdivisionRepository
    ) {
        $this->lotRepository = $lotRepository;
        $this->homeRepository = $homeRepository;
        $this->isletRepository = $isletRepository;
        $this->houseRepository = $houseRepository;
        $this->rentalRepository = $rentalRepository;
        $this->agencyRepository = $agencyRepository;
        $this->buildingRepository = $buildingRepository;
        $this->promotionRepository = $promotionRepository;
        $this->subdivisionRepository = $subdivisionRepository;
    }

    /**
     * @Route("/promotion", name="promotion_zen360", methods={"GET"},
     * options={"description"="Liste des promotions depuis zen360"})
     */
    public function promotion(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = null;
        $promotions = [];
        $datas = [];
        try {
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency) && $data->agency) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }    
            if ($agency) {
                $promotions = $this->promotionRepository->findBy(['agency' => $agency],['createdAt' => 'DESC']);
            }  
            $datas = $this->returnData($promotions);
            $response = (new JsonHelper($datas, 'Promotions trouvées avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['transaction']]);
        }
        return $this->json($response, 200, [], ['groups' => ['transaction']]);
    }

    /**
     * @Route("/home", name="home_zen360", methods={"GET"},
     * options={"description"="Liste des maisons de promotion depuis zen360"})
     */
    public function home(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = null;
        $promotion = null;
        $homes = [];
        $datas = [];
        try {
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency) && $data->agency) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }    
            if (isset($data->promotion) && TypeVariable::is_not_null($data->promotion) && $data->promotion && $agency) {
                $promotion = $this->promotionRepository->findOneBy(["uuid" => $data->promotion, "agency" => $agency]);
            }  
            if ($agency && $promotion) {
                $homes = $this->homeRepository->findBy(['agency' => $agency, 'promotion' => $promotion],['createdAt' => 'DESC']);
            }  
            $datas = $this->returnData($homes);
            $response = (new JsonHelper($datas, 'Maisons trouvées avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency']]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency']]);
    }

    /**
     * @Route("/batiment", name="batiment_zen360", methods={"GET"},
     * options={"description"="Liste des bâtiments de promotion depuis zen360"})
     */
    public function batiment(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = null;
        $promotion = null;
        $batiments = [];
        $datas = [];
        try {
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency) && $data->agency) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }    
            if (isset($data->promotion) && TypeVariable::is_not_null($data->promotion) && $data->promotion && $agency) {
                $promotion = $this->promotionRepository->findOneBy(["uuid" => $data->promotion, "agency" => $agency]);
            }  
            if ($agency && $promotion) {
                $batiments = $this->buildingRepository->findBy(['agency' => $agency, 'promotion' => $promotion],['createdAt' => 'DESC']);
            }    
            $datas = $this->returnData($batiments);
            $response = (new JsonHelper($datas, 'Bâtiments trouvées avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency']]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency']]);
    }

    /**
     * @Route("/subdivision", name="subdivision_zen360", methods={"GET"},
     * options={"description"="Liste des lotissements depuis zen360"})
     */
    public function subdivision(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = null;
        $subdivisions = [];
        $datas = [];
        try {
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency) && $data->agency) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }    
            if ($agency) {
                $subdivisions = $this->subdivisionRepository->findBy(['agency' => $agency],['createdAt' => 'DESC']);
            }   
            $datas = $this->returnData($subdivisions);
            $response = (new JsonHelper($datas, 'Lotissements trouvées avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency']]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency']]);
    }

    /**
     * @Route("/islet", name="islet_zen360", methods={"GET"},
     * options={"description"="Liste des ilots d'un lotissement depuis zen360"})
     */
    public function islet(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = null;
        $subdivision = null;
        $islets = [];
        $datas = [];
        try {
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency) && $data->agency) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }
            if (isset($data->subdivision) && TypeVariable::is_not_null($data->subdivision) && $data->subdivision && $agency) {
                $subdivision = $this->subdivisionRepository->findOneBy(['uuid' => $data->subdivision, 'agency' => $agency]);
            }      
            if ($agency && $subdivision) {
                $islets = $this->isletRepository->findBy(['agency' => $agency, 'subdivision' => $subdivision],['createdAt' => 'DESC']);
            } 
            $datas = $this->returnData($islets);
            $response = (new JsonHelper($datas, 'Ilots trouvées avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency']]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency']]);
    }

    /**
     * @Route("/lot", name="lot_zen360", methods={"GET"},
     * options={"description"="Liste des lots d'un lotissement depuis zen360"})
     */
    public function lot(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = null;
        $subdivision = null;
        $islet = null;
        $lots = [];
        $datas = [];
        try {
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency) && $data->agency) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }
            if (isset($data->subdivision) && TypeVariable::is_not_null($data->subdivision) && $data->subdivision && $agency) {
                $subdivision = $this->subdivisionRepository->findOneBy(['uuid' => $data->subdivision, 'agency' => $agency]);
            }      
            if (isset($data->islet) && TypeVariable::is_not_null($data->islet) && $data->islet && $agency && $subdivision) {
                $islet = $this->isletRepository->findOneBy(['uuid' => $data->islet, 'agency' => $agency, 'subdivision' => $subdivision]);
            }   
            if ($agency && $subdivision && $islet) {
                $lots = $this->lotRepository->findBy(['agency' => $agency, 'subdivision' => $subdivision, 'islet' => $islet],['createdAt' => 'DESC']);
            }    
            $datas = $this->returnData($lots);
            $response = (new JsonHelper($datas, 'lots trouvées avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency']]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency']]);
    }

    /**
     * @Route("/house", name="house_zen360", methods={"GET"},
     * options={"description"="Liste des biens depuis zen360"})
     */
    public function house(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = null;
        $houses = [];
        $datas = [];
        try {
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency) && $data->agency) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }
            if ($agency && isset($data->type) && TypeVariable::is_not_null($data->type) && $data->type) {
                $houses = $this->houseRepository->findBy(['agency' => $agency, 'disponible' => House::DISPONIBLE[$data->type]],['createdAt' => 'DESC']);
            }  
            $datas = $this->returnData($houses);
            $response = (new JsonHelper($datas, 'les maisons trouvées avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency']]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency']]);
    }

    /**
     * @Route("/rental", name="rental_zen360", methods={"GET"},
     * options={"description"="Liste des locatives depuis zen360"})
     */
    public function rental(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = null;
        $house = null;
        $rentals = [];
        $datas = [];
        try {
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency) && $data->agency) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }
            if (isset($data->house) && TypeVariable::is_not_null($data->house) && $data->agency && $agency) {
                $house = $this->houseRepository->findOneBy(["uuid" => $data->house, "agency" => $agency]);
            }
            if ($agency && $house) {
                $rentals = $this->rentalRepository->findBy(['agency' => $agency, 'house' => $house],['createdAt' => 'DESC']);
            }  
            $datas = $this->returnData($rentals);
            $response = (new JsonHelper($datas, 'les locatives trouvées avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency']]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency']]);
    }    

    public function returnData($entities)
    {
        $datas = [];
        foreach ($entities as $key => $item) {
            $row = [];
            $row['uuid'] = $item->getUuid();
            $row['title'] = $this->getDynamicProperty($item);
            $datas[] = $row;
        }
        return $datas;
    }
    
    private function getDynamicProperty($item)
    {
        if (method_exists($item, 'getSearchableTitle')) {
            return $item->getSearchableTitle();
        } elseif (method_exists($item, 'getLibelle')) {
            return $item->getLibelle();
        } elseif (method_exists($item, 'getTitle')) {
            return $item->getTitle();
        } elseif (method_exists($item, 'getCode')) {
            return $item->getCode();
        } else {
            return ''; // Si aucune méthode n'est trouvée, retourne une chaîne vide ou une valeur par défaut
        }
    }
}