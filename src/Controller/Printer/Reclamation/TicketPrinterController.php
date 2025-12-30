<?php

namespace App\Controller\Printer\Reclamation;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\TicketRepository;
use App\Repository\Extra\SettingRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/printer/reclamation/ticket")
 */
class TicketPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $ticketRepository;
    private $reclamationRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $reclamationRepository,
        SettingRepository $settingRepository,
        TicketRepository $ticketRepository
    )
    {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->ticketRepository = $ticketRepository;
        $this->reclamationRepository = $reclamationRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{reclamationKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}",
     * name="index_printers_ticket", methods={"GET"},
     * options={"description"="Imprimer la liste des biens", "permission"="TICKET:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->reclamationKey, $data->userKey);
            $reclamation = $this->reclamationRepository->findOneByUuid($data->reclamationKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $tickets = $this->ticketRepository->findFilter($data, null, $reclamation);
            $setting = $this->settingRepository->findOneByAgency($reclamation);
            $html = $this->renderView('printer/client/ticket/index.html.twig', [
                'title' => "LISTE DES BIENS",
                'entete' => "LISTE DES BIENS",
                'tickets' => $tickets,
                'user' => $user,
                'reclamation' => $reclamation,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');

        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{reclamationKey}/{userKey}/{uuid}", name="show_printer_ticket", methods={"GET"},
     * options={"description"="Imprimer du détail de bien", "permission"="TICKET:PRINTER:SHOW"},
     * defaults={"reclamationKey"="", "userKey"="", "uuid"=""})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->reclamationKey, $data->userKey);
            $reclamation = $this->reclamationRepository->findOneByUuid($data->reclamationKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $ticket = $this->ticketRepository->findOneByUuid($data->uuid);
            // $rentals = $ticket->getRentals();
            // foreach ($rentals as $rental) {
            //     $array1[] = [ 
            //         "charge" => $rental->getCharge(),
            //     ];
            // }
            // dd($ticket->getRentals());
            $setting = $this->settingRepository->findOneByAgency($reclamation);
            $html = $this->renderView('printer/client/ticket/find.html.twig', [
                'title' => "FICHE DU BIEN ".$ticket->getNom(),
                'entete' => "FICHE DU BIEN ".$ticket->getNom(),
                'ticket' => $ticket,
                'user' => $user,
                'reclamation' => $reclamation,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null);

        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
