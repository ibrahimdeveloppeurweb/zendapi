<?php

namespace App\Controller\Download\Client;

use App\Utils\Printer;
use App\Utils\Convertir;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Extra\SettingRepository;
use App\Repository\Client\PenalityRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/download/agency/penality")
 */
class PenalityDownloadController extends AbstractController
{
    private $printer;
    private $userRepository;
    private $penalityRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        UserRepository $userRepository,
        SettingRepository $settingRepository,
        PenalityRepository $penalityRepository
    ) {
        $this->printer = $printer;
        $this->userRepository = $userRepository;
        $this->penalityRepository = $penalityRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{userKey}/{uuid}", name="download_printer_penality", methods={"GET"}, 
     * options={"description"="Télécharger la facture de penalité"})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $penality = $this->penalityRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($penality->getAgency());
            $lettre = new Convertir();
            $paye = $lettre->ConvNumberLetter($penality->getMontant(), 1, 0) . " FCFA ";
            $title = "FACTURE DE PÉNALITÉ N° " . $penality->getCode();
            $html = $this->renderView('printer/client/penality/find.html.twig', [
                'title' => $title,
                'entete' => $title,
                'penality' => $penality,
                'user' => $user,
                'paye' => $paye,
                'agency' => $penality->getAgency(),
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, true, $title);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
