<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ContraintManager;
use App\Repository\Admin\UserRepository;
use App\Manager\Client\AttributionManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\AttribuateRepository;
use App\Repository\Client\HouseRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/attribution")
 */
class AttributionController extends AbstractController
{
    private $userRepository;
    private $houseRepository;
    private $contraintManager;
    private $attributionRepository;
    public function __construct(
        UserRepository $userRepository,
        HouseRepository $houseRepository,
        ContraintManager $contraintManager,
        AttribuateRepository $attributionRepository
    )  {
        $this->userRepository = $userRepository;
        $this->houseRepository = $houseRepository;
        $this->contraintManager = $contraintManager;
        $this->attributionRepository = $attributionRepository;
    }

    /**
     * @Route("/", name="index_attribution", methods={"GET"},
     * options={"description"="Liste des activités", "permission"="ACTIVITY:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $user = null;
        $house = null;
        $agency = AgencyHelper::agency($this->getUser());
        if (isset($data->userUuid) && TypeVariable::is_not_null($data->userUuid)) {
            $user = $this->userRepository->findOneByUuid($data->userUuid);
        }
        if (isset($data->houseUuid) && TypeVariable::is_not_null($data->houseUuid)) {
            $house = $this->houseRepository->findOneByUuid($data->houseUuid);
        }
        if ($user || $house) {
            $attribuates = $this->attributionRepository->findByUserHouse($agency, $user, $house);
            return $this->json($attribuates, 200, [], ['groups' => ['attibuate', 'photo', 'folder']]);
        }

        $attribuates = $this->attributionRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 30);
        return $this->json($attribuates, 200, [], ['groups' => ['attibuate', 'photo', 'folder']]);
    }  
}
