<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\LotManager;
use App\Repository\Client\IsletRepository;
use App\Repository\Client\LotRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\SubdivisionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/geo")
 */
class GeoController extends AbstractController
{
    private $lotManager;
    private $lotRepository;
    private $isletRepository;
    private $subdivisionRepository;

    public function __construct(
        SubdivisionRepository $subdivisionRepository,
        IsletRepository $isletRepository,
        LotRepository $lotRepository
    ) {
        $this->subdivisionRepository = $subdivisionRepository;
        $this->isletRepository = $isletRepository;
        $this->lotRepository = $lotRepository;
    }

    /**
    * @Route("/", name="index_geo", methods={"GET"},
    * options={"description"="Geo-Localisation du patrimoine", "permission"="GEO-LOCALISATION"})
    */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $subdivisions = $this->subdivisionRepository->findByAgency($agency);
        $islets = $this->isletRepository->findByAgency($agency);
        $lots = $this->lotRepository->findByAgency($agency);
        $data = [];
        foreach ($subdivisions as $key => $subdivision) {
            dump($subdivision);
            $data[$key]['type']= 'LOTISSEMENT';
            $data[$key]['id']= $subdivision->getId();
            $data[$key]['uuid']= $subdivision->getUuid();
            $data[$key]['data']= $subdivision->getCoordonnees();
        }
        dd('fin');
        // foreach ($islets as $key => $islet) {
        //     $data[]['type']= 'ILOT';
        //     $data[]['id']= $islet->getId();
        //     $data[]['uuid']= $islet->getUuid();
        //     $data[]['data']= $islet->getCoordonnees();
        // }
        // foreach ($lots as $key => $lot) {
        //     $data[]['type']= 'ILOT';
        //     $data[]['ID']= $lot->getId();
        //     $data[]['uuid']= $lot->getUuid();
        //     $data[]['data']= $lot;
        // }
        return $this->json($data, 200, [], ['groups' => ['data']]);
    }
}
