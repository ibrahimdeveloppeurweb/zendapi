<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ContraintManager;
use App\Repository\Admin\UserRepository;
use App\Manager\Client\ReservationManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\ReservationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/reservation")
 */
class ReservationController extends AbstractController
{
    private $userRepository;
    private $contraintManager;
    private $reservationManager;
    private $reservationRepository;
    public function __construct(
        UserRepository $userRepository,
        ContraintManager $contraintManager,
        ReservationManager $reservationManager,
        ReservationRepository $reservationRepository
    ) {
        $this->userRepository = $userRepository;
        $this->contraintManager = $contraintManager;
        $this->reservationManager = $reservationManager;
        $this->reservationRepository = $reservationRepository;
    }

    /**
     * @Route("/", name="index_reservation", methods={"GET"},
     * options={"description"="Liste des reservations", "permission"="RESERVATION:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $reservations = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif($agency);
            $reservations = $this->reservationManager->index($agency, $data);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['reservation']]);
        }
        return $this->json($reservations, 200, [], ['groups' => ['reservation','file','folder']]);   
    }

    function generateUniqueId($prefix = 'RE-ZENAPI-', $length = 8) {
        // Générer une chaîne aléatoire et unique
        $bytes = random_bytes($length / 2); // Diviser par 2 car chaque byte correspond à 2 caractères hexadécimaux
        $uniquePart = bin2hex($bytes);
    
        // Retourner l'identifiant complet
        return $prefix . $uniquePart;
    }

    /**
     * @Route("/new", name="new_reservation_new", methods={"POST"}, 
     * options={"description"="Ajouter une nouvelle reservation", "permission"="RESERVATION:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $reservation = $this->reservationManager->create($content, $agency);
            $response = (new JsonHelper($reservation, 'la reservation '.$reservation->getNumero().' a été ajouté avec succès', 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['reservation', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['reservation', 'photo']]);
    }

    /**
     * @Route("/{reservation}/edit", name="edit_reservation", methods={"POST"}, 
     * options={"description"="Modifier une reservation", "permission"="RESERVATION:EDIT"})
    */
    public function edit(Request $request, $reservation)
    {  
        try {
            $data = \json_decode($request->getContent());
            $reservation = $this->reservationManager->update($reservation, $data);
            $response = (new JsonHelper($reservation, 'la reservation '.$reservation->getNumero().' modifié avec succès','success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['reservation', 'photo']]);
        }        
        return $this->json($response, 200, [], ['groups' =>['reservation', 'file', 'folder']]);
    }

    /**
     * @Route("/show", name="show_reservation", methods={"GET"},
     * options={"description"="Détails d'une reservation", "permission"="RESERVATION:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $reservation = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $reservation = $this->reservationRepository->findOneByUuid($data->uuid);
            }
            if (isset($data->user) && TypeVariable::is_not_null($data->user)) {
                $user = $this->userRepository->findOneByUuid($data->user);
            }
            if (isset($user) && $user) {
                $reservation = $user->getReservation();
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['reservation']]);
        }
        return $this->json($reservation, 200, [], ['groups' => ['reservation', 'file', 'folder']]);
    }

    /**
     * @Route("/{reservation}/delete", name="delete_reservation", methods={"DELETE"}, 
     * options={"description"="Supprimer une reservation", "permission"="RESERVATION:DELETE"})
     */
    public function delete(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $check = $this->reservationRepository->findOneBy(['agency' => $this->getUser()->getAgency(), 'uuid' => $data->reservation]);
        try {
            $nom = $check ? $check->getNumero() : '';
            $this->reservationManager->delete($data->reservation, $this->getUser()->getAgency());
            $response = (new JsonHelper(null, 'La reservation ' . $nom . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['reservation', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['list']]);
    }

    /**
     * @Route("/valider", name="valider_reservation", methods={"GET"},
     * options={"description"="Valider une reservation ", "permission"="RESERVATION:VALIDER"})
     */
    public function valider(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $reservation = $this->reservationManager->valider($data);
            $response = (new JsonHelper($reservation, 'la reservation '.$reservation->getNumero().' a ete migrer avec succès','success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['reservation']]);
        }
        return $this->json($reservation, 200, [], ['groups' => ['reservation', 'file', 'folder']]);
    }
}
