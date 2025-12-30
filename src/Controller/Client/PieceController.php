<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Entity\Client\Piece;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\PieceManager;
use App\Manager\Client\ContraintManager;
use App\Repository\Client\RentalRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\PieceRentalRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/piece")
 */
class PieceController extends AbstractController
{
    private $pieceManager;
    private $pieceRepository;
    private $rentalRepository;
    private $contraintManager;
    public function __construct(
        PieceManager $pieceManager,
        PieceRentalRepository $pieceRepository,
        RentalRepository $rentalRepository,
        ContraintManager $contraintManager
    ){
        $this->pieceManager = $pieceManager;
        $this->pieceRepository = $pieceRepository;
        $this->rentalRepository = $rentalRepository;
        $this->contraintManager = $contraintManager;
    }

    /**
     * @Route("/", name="index_piece", methods={"GET"}, 
     * options={"description"="Liste des pièces d'une locative", "permission"="PIECE:LIST"})
     */
    public function index(Request $request)
    {
        $pieces = [];
        $data = \json_decode(json_encode($request->query->all()));
        $rental = null;
        $agency = AgencyHelper::agency($this->getUser());
        $this->contraintManager->actif($agency);
        if (isset($data->rental) && TypeVariable::is_not_null($data->rental)){
            $rental = $this->rentalRepository->findOneByUuid($data->rental); 
        }
        if ($rental){
            $pieces = $this->pieceRepository->findBy(['agency' => $agency, 'rental' => $rental], ['id' => 'DESC']);
            return $this->json($pieces, 200, [], ['groups' => ['piece-rental', "default"]]);     
        }

        $pieces = $this->pieceRepository->findBy(['agency' => $this->getUser()->getAgency()],['createdAt' => 'DESC'], 10);
        return $this->json($pieces, 200, [], ['groups' => ['piece-rental']]);                       
    }

    /**
     * @Route("/new", name="new_piece", methods={"POST"}, 
     * options={"description"="Ajouter une nouve pièce de la locative", "permission"="PIECE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $piece = $this->pieceManager->create($data, $agency);
            $response = (new JsonHelper($piece, 'Piece ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['piece-rental', 'photo', "default"]]);
        }
        return $this->json($response, 200, [], ['groups' => ['piece-rental', 'file', 'folder', "default"]]);
    }

    /**
     * @Route("/show", name="piece_show", methods={"GET"}, 
     * options={"description"="Detail d une pièce", "permission"="PIECE:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        try {
            $piece = $this->pieceRepository->findOneBy(['agency' => $agency, 'uuid' => $data->uuid]);
            if(!$piece){
                $response = (new JsonHelper($piece, 'Pièce introuvable', 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['piece-rental', "default"]]);
            }else{
                $response = (new JsonHelper($piece, null, 'success', 200, []))->serialize();
            }
            return $this->json($response, 200, [], ['groups' => ['piece-rental', "default"]]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['piece-rental', "default"]]);
        }
        return $this->json($piece, 200, [], ['groups' => ['piece-rental','photo', "default"]]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_piece", methods={"POST"},
     * options={"description"="Modifier une pièce", "permission"="PIECE:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        $agency = AgencyHelper::agency($this->getUser());
        $piece = $this->pieceRepository->findOneByUuid($uuid);
        if (!$piece instanceof Piece) {
            $response = (new JsonHelper($piece, 'Pièce introuvable', 'success', 200, []))->serialize();
            return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['piece-rental']]);
        }
        if ($agency === $piece->getCreateBy()->getAgency()) {
            $data = json_decode($request->getContent(), true);
            $piece = $this->pieceManager->update($data, $uuid);
            $this->getDoctrine()->getManager()->flush();
            $response = (new JsonHelper($piece, 'Pièce modifié avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['piece-rental', 'file', 'folder']]);
        }
        return $this->json(['status' => 'error', 'message' => 'Vous n\'avez pas les accès pour modifier ce prestataire'], 403);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_piece", methods={"DELETE"},
     * options={"description"="Supprimer une pièce", "permission"="PIECE:DELETE"})
     */
    public function delete($uuid, PieceManager $manager)
    {
        $piece = $this->pieceRepository->findOneByUuid($uuid);
        try {
            /** @var Piece $piece */
            $piece = $manager->delete($piece);
            $name = $piece->getLibelle();
            $this->getDoctrine()->getManager()->flush();
            $response = (new JsonHelper(null, 'Pièce ' . $name . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['piece-rental']]);
        }
        return $this->json($response, 200, []);
    }

}
