<?php

namespace App\Manager\Client;

use App\Utils\TypeVariable;
use App\Entity\Client\Piece;
use App\Exception\ExceptionApi;
use App\Entity\Client\PieceRental;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\RentalRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\PieceRentalRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class PieceManager
{
    private $em;
    /** @var User $user */
    private $user;
    private $type;
    private $pieceRepository;
    private $rentalRepository;
    public function __construct(
        TypeVariable $type,
        EntityManagerInterface $em,
        RentalRepository $rentalRepository,
        TokenStorageInterface $tokenStorage,
        PieceRentalRepository $pieceRepository
    ){
        $this->em = $em;
        $this->type = $type;
        $this->pieceRepository = $pieceRepository;
        $this->rentalRepository = $rentalRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    {
        // $this->checkRequirements($data, $agency);
        $piece = new PieceRental();
        $piece->setAgency($agency);
        $piece = $this->add($piece, $data);
        $this->em->persist($piece);
        $this->em->flush();
        return $piece;
    }

    public function add($piece, $data)
    {
        $rental = $this->rentalRepository->findOneByUuid($data->rental);
        $piece
            ->setRental($rental)
            ->setNumero($data->numero)
            ->setLibelle($data->libelle)
            ->setDescription($data->description)
        ;
        return $piece;
    }

    public function update($data, $uuid)
    {
        $piece = $this->pieceRepository->findOneByUuid($uuid);
        $piece->hydrate([$data]);
        $this->em->persist($piece);
    }

    public function delete($piece)
    {
        $user = $this->user;
        if (!$piece instanceof Piece) {
            throw new ExceptionApi('Proprietaire introuvable',
                ['msg' => 'Proprietaire introuvable'], Response::HTTP_FORBIDDEN);
        }
        if ($user->getAgency() === $piece->getCreateBy()->getAgency()) {
            $this->em->remove($piece);
        }else{
            throw new ExceptionApi("Vous n'avez pas les accès pour supprimer ce proprietaire.",
                ['msg' => "Vous n'avez pas les accès pour supprimer ce proprietaire."], Response::HTTP_FORBIDDEN);
        }
        return $piece;
    }

    public function checkRequirements($data, $agency)
    {
        $checkLibelle = $this->pieceRepository->findOneBy(["libelle" => $data->libelle, "agency" => $agency]);
        if ($checkLibelle) {
            throw new ExceptionApi('Il existe déjà une piece avec ce libellé',
                ['msg' => 'Il existe déjà un piece avec ce nom'], Response::HTTP_FORBIDDEN);
        }
        $check = $this->pieceRepository->findOneBy(["numero" => $data->numero, "agency" => $agency]);
        if ($check) {
            throw new ExceptionApi('Il existe déjà une piece avec ce numero',
                ['msg' => 'Il existe déjà une piece avec ce numero'], Response::HTTP_FORBIDDEN);
        }
        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi("Vous n'avez pas les accès a cette platform.",
                ['msg' => "Vous n'avez pas les accès a cette platform."], Response::HTTP_FORBIDDEN);
        }
    }
}
