<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ChatManager;
use App\Helpers\AgencyHelper;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/chat")
 */
class ChatController extends AbstractController
{
    private $chatManager;
    public function __construct(ChatManager $chatManager)
    {
        $this->chatManager = $chatManager;
    }

    /**
     * @Route("/new", name="new_chat", methods={"POST"}, 
     * options={"description"="Ajouter un message au ticket", "permission"="CHAT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $chat = $this->chatManager->create($data, $agency, $this->getUser());
            $response = (new JsonHelper($chat, 'Message envoyé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['chat']]);
        }

        return $this->json($response, 200, [], ['groups' => ['chat','file','folder']]);
    }
}
