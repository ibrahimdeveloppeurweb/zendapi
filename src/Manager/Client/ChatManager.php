<?php

namespace App\Manager\Client;

use App\Entity\Client\Chat;
use App\Exception\ExceptionApi;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\TicketRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ChatManager
{
    private $em;
    /** @var User */
    private $user;
    private $ticketRepository;
    public function __construct(
        TicketRepository $ticketRepository,
        EntityManagerInterface $em,
        TokenStorageInterface $tokenStorage)
    {
        $this->em = $em;
        $this->ticketRepository = $ticketRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency, $user): Chat
    {
        $this->checkRequirements($data, $agency);
        $ticket = $this->ticketRepository->findOneByUuid($data->ticket);
        $chat = new Chat();
        $chat
            ->setAgency($agency)
            ->setTicket($ticket)
            ->setUser($user);
        $this->add($data, $chat);
        $this->em->persist($chat);
        $this->em->flush();
        return $chat;
    }

    public function add($data, $chat)
    {
        $chat
            ->setDate(new \DateTime())
            ->setMessage($data->message)
            ->setFolderUuid($data->folderUuid)
            ->setMessage($data->message);
    }

    public function checkRequirements($data, $agency)
    {
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à cette ressource.",
                ['msg' => "Vous n'avez pas accès à cette ressource."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
