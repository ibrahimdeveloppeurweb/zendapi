<?php

namespace App\Controller\Printer\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\RecommandationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/agency/recommandation")
 */
class RecommandationPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $settingRepository;
    private $recommandationRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        SettingRepository $settingRepository,
        RecommandationRepository $recommandationRepository
    )
    {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->recommandationRepository = $recommandationRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{userKey}/{type}/{categorie}/{name}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}", 
     * name="index_printers_recommandation", methods={"GET"}, 
     * options={"description"="Imprimer la liste des recommandations", "permission"="RECOMMANDATION:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements(null, $data->userKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $recommandations = $this->recommandationRepository->findFilter($data, null);
            $setting = $this->settingRepository->findOneByAgency(null);
            $html = $this->renderView('printer/client/recommandation/index.html.twig', [
                'title' => "LISTE DES RECOMMANDATIONS",
                'entete' => "LISTE DES RECOMMANDATIONS",
                'recommandations' => $recommandations,
                'user' => $user,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
