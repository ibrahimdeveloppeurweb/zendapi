<?php

namespace App\Controller\Client;

use App\Entity\Client\NoteTraitement;
use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Entity\Client\Ticket;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\TicketManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\RentalRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\TicketRepository;
use App\Repository\Client\CustomerRepository;
use App\Repository\Client\NoteTraitementRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\RessourceRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/ticket")
 */
class TicketController extends AbstractController
{

    private $ticketManager;
    private $userRespository;
    private $ticketRepository;
    private $customerRepository;
    private $tenantRepository;
    private $ownerRepository;
    private $houseRepository;
    private $rentalRepository;
    private $ressourceRepository;
    private $noteTraitementRepository;
    public function __construct(
        TicketManager $ticketManager,
        TicketRepository $ticketRepository,
        UserRepository $userRepository,
        CustomerRepository $customerRepository,
        TenantRepository $tenantRepository,
        OwnerRepository $ownerRepository,
        HouseRepository $houseRepository,
        RentalRepository $rentalRepository,
        RessourceRepository $ressourceRepository,
        NoteTraitementRepository $noteTraitementRepository
    ) {
        $this->ticketManager = $ticketManager;
        $this->userRespository = $userRepository;
        $this->ticketRepository = $ticketRepository;
        $this->customerRepository = $customerRepository;
        $this->tenantRepository = $tenantRepository;
        $this->ownerRepository = $ownerRepository;
        $this->houseRepository = $houseRepository;
        $this->rentalRepository = $rentalRepository;
        $this->ressourceRepository = $ressourceRepository;
        $this->noteTraitementRepository = $noteTraitementRepository;
    }

    /**
     * @Route("/", name="index_ticket", methods={"GET"}, 
     * options={"description"="Liste des tickets", "permission"="TICKET:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $customer = null;
        $tenant = null;
        $owner = null;
        $house = null;
        $rental = null;
        $ressource = null;
       
        if (isset($data->customer) && !empty($data->customer) && TypeVariable::is_not_null($data->customer)) {
            $customer = $this->customerRepository->findOneByUuid($data->customer);
        } 
        if (isset($data->tenant) && !empty($data->tenant) && TypeVariable::is_not_null($data->tenant)) {
            $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
        } 
        if (isset($data->owner) && !empty($data->owner) && TypeVariable::is_not_null($data->owner)) {
            $owner = $this->ownerRepository->findOneByUuid($data->owner);
        } 
        if (isset($data->house) && !empty($data->house) && TypeVariable::is_not_null($data->house)) {
            $house = $this->houseRepository->findOneByUuid($data->house);
        }
        if (isset($data->rental) && !empty($data->rental) && TypeVariable::is_not_null($data->rental)) {
            $rental = $this->rentalRepository->findOneByUuid($data->rental);
        } 
        if (isset($data->ressource) && !empty($data->ressource) && TypeVariable::is_not_null($data->ressource)) {
            $ressource = $this->ressourceRepository->findOneByUuid($data->ressource);
        }
       
        $tickets = $this->ticketRepository->findIndex($agency, $customer, $tenant, $owner, $house, $rental, $ressource, $data);
        return $this->json($tickets, 200, [], ['groups' => ['ticket', 'file', 'folder', 'default']]);
    }

    /**
     * @Route("/stats", name="stats_ticket", methods={"GET"}, 
     * options={"description"="Stats tickets", "permission"="TICKET:STATS"})
     */
    public function stats(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        if (isset($data->status) && !empty($data->status) && TypeVariable::is_not_null($data->status)) {
            $tickets = $this->ticketRepository->findBy(['agency' => $agency, 'status' => Ticket::STATUS[$data->status]], ['createdAt' => 'DESC'], 20);
            return $this->json($tickets, 200, [], ['groups' => ['ticket', 'file', 'folder', 'default']]);
        }
        
        if (isset($data->customer) && !empty($data->customer) && TypeVariable::is_not_null($data->customer)) {
            $customer = $this->customerRepository->findOneByUuid($data->customer);
            $tickets = $this->ticketRepository->findBy(['customer' => $customer], ['createdAt' => 'DESC'], 20);
            return $this->json($tickets, 200, [], ['groups' => ['ticket', 'file', 'folder', 'default']]);
        } elseif (isset($data->tenant) && !empty($data->tenant) && TypeVariable::is_not_null($data->tenant)) {
            $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
            $tickets = $this->ticketRepository->findBy(['tenant' => $tenant], ['createdAt' => 'DESC'], 20);
            return $this->json($tickets, 200, [], ['groups' => ['ticket', 'file', 'folder', 'default']]);
        } elseif (isset($data->owner) && !empty($data->owner) && TypeVariable::is_not_null($data->owner)) {
            $owner = $this->ownerRepository->findOneByUuid($data->owner);
            $tickets = $this->ticketRepository->findBy(['owner' => $owner], ['createdAt' => 'DESC'], 20);
        } else {
            $tickets = $this->ticketRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
        }

        $data = [
            "all" => 0,
            "ouvert" => 0,
            "ferme" => 0,
            "assigne" => 0
        ];
        $data['all'] = count($tickets);
        foreach ($tickets as $key => $value) {
            if ($value->getEtat() === Ticket::ETAT['OUVERT']) {
                $data['ouvert'] = $data['ouvert'] + 1;
            }
            if ($value->getEtat() === Ticket::ETAT['FERME']) {
                $data['ferme'] = $data['ferme'] + 1;
            }
            if ($value->getUser()) {
                $data['assigne'] = $data['assigne'] + 1;
            }
        }
        return $this->json($data, 200, [], ['groups' => ['ticket', 'file', 'folder']]);
    }

    /**
     * @Route("/show", name="ticket_show", methods={"GET"},
     * options={"description"="Détails d'un ticket", "permission"="TICKET:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $ticket = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $ticket = $this->ticketRepository->findOneByUuid($data->uuid);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['ticket']]);
        }
        return $this->json($ticket, 200, [], ['groups' => ['ticket', 'file', 'folder']]);
    }

    /**
     * @Route("/dash/viewer", name="ticket_dash_viewer", methods={"POST"},
     * options={"description"="Visualiser les donnees dans le tableau de bord widget Proprietaire", "permission"="OWNER:DASH:VIEWER"})
     */
    public function viewer(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $tickets = $this->ticketRepository->findByDashViewer($agency, $content);
            $response = (new JsonHelper($tickets, 'Requete effectuer avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['ticket', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['ticket', 'file', 'folder']]);
    }


    /**
     * @Route("/new", name="new_ticket", methods={"POST"}, 
     * options={"description"="Créer un nouveau ticket", "permission"="TICKET:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $ticket = $this->ticketManager->create($data, $agency);
            $response = (new JsonHelper($ticket, 'Ticket créé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['ticket', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['ticket', 'file', 'folder']]);
    }

    /**
     * @Route("/{ticket}/edit", name="edit_ticket", methods={"POST"},
     * options={"description"="Modifier un ticket", "permission"="TICKET:EDIT"})
     */
    public function edit(Request $request, $ticket)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $ticket = $this->ticketManager->update($data, $ticket, $agency);
            $response = (new JsonHelper($ticket, 'Ticket ' . $ticket->getLibelle() . ' modifié avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['ticket', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['ticket', 'file', 'folder']]);
        }

    }

    /**
     * @Route("/qualification", name="new_qualification_ticket", methods={"POST"}, 
     * options={"description"="Créer une qualification ticket", "permission"="TICKET:QUALIFICATION"})
     */
    public function qualification (Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $ticket = $this->ticketManager->qualification($data, $agency);
            $response = (new JsonHelper($ticket, 'Ticket qualifié  avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['ticket', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['ticket', 'default','file', 'folder']]);
    }

    /**
     * @Route("/ferme", name="ferme_ticket", methods={"POST"}, 
     * options={"description"="Ferme   une ticket", "permission"="TICKET:FERME"})
     */
    public function ferme(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $ticket = $this->ticketManager->ferme($data, $agency);
            $response = (new JsonHelper($ticket, 'Ce Ticket est ferme avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['ticket','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['ticket','default']]);
    }


    /**
     * @Route("/note-list", name="liste_note_ticket", methods={"GET"}, 
     * options={"description"="Liste des notes sur le ticket", "permission"="TICKET:NOTE:LIST"})
     */
    public function noteList(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $ticket = null;
        $notes = null;
        if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
            $ticket = $this->ticketRepository->findOneByUuid($data->uuid);

        if($ticket){
            $notes = $this->noteTraitementRepository->findBy(["ticket" => $ticket, "agency" => $agency], ['createdAt' => 'DESC']);
            return $this->json($notes, 200, [], ['groups' => ['note', 'photo', 'folder', 'default']]);  
        }

        $notes = $this->noteTraitementRepository->findBy(["agency" => $agency]);
        return $this->json($notes, 200, [], ['groups' => ['note', "default"]]);

     
      
    }

    /**
     * @Route("/note", name="note_ticket", methods={"POST"}, 
     * options={"description"="Note  une ticket", "permission"="TICKET:NOTE"})
     */
    public function note(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $ticket = $this->ticketManager->note($data, $agency);
            $response = (new JsonHelper($ticket, 'La note ajouté avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['ticket','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['ticket','default']]);
    }

    /**
     * @Route("/{uuid}/close", name="close_ticket", methods={"POST"}, 
     * options={"description"="Fermer un ticket", "permission"="TICKET:CLOSE"})
     */
    public function close($uuid)
    {
        try {
            $ticket = $this->ticketManager->close($uuid);
            $response = (new JsonHelper($ticket, 'Ticket fermé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['ticket', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['ticket', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['ticket']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_ticket", methods={"DELETE"},
     * options={"description"="Supprimer un ticket", "permission"="TICKET:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $ticket = $this->ticketManager->delete($uuid);
            $response = (new JsonHelper(null, 'Le ticket a  été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['ticket']]);
        }
        return $this->json($response, 200, [], ['groups' => ['ticket']]);
    }

    /**
     * @Route("/{uuid}/assign", name="assign_ticket", methods={"POST"}, 
     * options={"description"="Assginer un ticket", "permission"="TICKET:ASSIGN"})
     */
    public function assign($uuid, Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $ticket = $this->ticketManager->assign($uuid, $data, $agency);
            $response = (new JsonHelper($ticket, 'Ticket assginé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['ticket', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['ticket']]);
        }
        return $this->json($response, 200, [], ['groups' => ['ticket']]);
    }
}
