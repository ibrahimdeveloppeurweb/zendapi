<?php

namespace App\Manager\Client;

use App\Entity\Client\Response;
use App\Exception\ExceptionApi;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\ResponseRepository;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class OffreManager
{
    private $em;
    private $responseRepository;
    private $user;

    public function __construct(
        EntityManagerInterface $em,
        ResponseRepository $responseRepository,
        TokenStorageInterface $tokenStorage
    ) {
        $this->em = $em;
        $this->responseRepository = $responseRepository;

        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Create a new response
     *
     * @param object $data
     * @return Response
     * @throws ExceptionApi
     */
    public function create(object $data): Response
    {
        $response = new Response();
        $this->populateResponse($response, $data);
        
        $this->em->persist($response);
        $this->em->flush();

        return $response;
    }

    /**
     * Update an existing response
     *
     * @param object $data
     * @param int $id
     * @return Response
     * @throws ExceptionApi
     */
    public function update(object $data, int $id): Response
    {
        /** @var Response|null */
        $response = $this->responseRepository->find($id);
        
        if (!$response) {
            throw new ExceptionApi('Response not found.', ['msg' => 'Response not found.'], HttpResponse::HTTP_NOT_FOUND);
        }

        $this->populateResponse($response, $data);

        $this->em->flush();

        return $response;
    }

    /**
     * Delete a response
     *
     * @param int $id
     * @throws ExceptionApi
     */
    public function delete(int $id): void
    {
        /** @var Response|null */
        $response = $this->responseRepository->find($id);
        
        if (!$response) {
            throw new ExceptionApi('Response not found.', ['msg' => 'Response not found.'], HttpResponse::HTTP_NOT_FOUND);
        }

        $this->em->remove($response);
        $this->em->flush();
    }

    /**
     * Populate response entity
     *
     * @param Response $response
     * @param object $data
     * @return void
     */
    private function populateResponse(Response $response, object $data): void
    {
        $response->setStatut($data->statut);
        $response->setDisponibilite($data->disponibilite);
        $response->setEvaluation($data->evaluation);
        $response->setBien($data->bien);
        $response->setObjet($data->objet);
        $response->setCommentaire($data->commentaire);
        $response->setPiece($data->piece);
    }
}
