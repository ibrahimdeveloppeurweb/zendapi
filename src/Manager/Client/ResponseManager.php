<?php

namespace App\Manager\Client;

use App\Entity\Admin\Agency;
use App\Entity\Client\Response;
use App\Exception\ExceptionApi;
use App\Manager\Extra\UploaderManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\ResponseRepository;
use App\Repository\Client\ReservationRepository;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ResponseManager
{ 
    private $em;
    private $user;
    private $uploaderManager;
    private $besoinRepository;
    private $responseRepository;
    public function __construct(
        EntityManagerInterface $em,
        UploaderManager $uploaderManager,
        TokenStorageInterface $tokenStorage,
        ResponseRepository $responseRepository,
        ReservationRepository $besoinRepository
    ) {
        $this->em = $em;
        $this->uploaderManager = $uploaderManager;
        $this->besoinRepository = $besoinRepository;
        $this->responseRepository = $responseRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Créer une nouvelle réponse officielle
     *
     * @param object $data
     * @param Agency $agency
     * @return Response
     * @throws ExceptionApi
     */
    public function create(object $data, Agency $agency): Response
    {
        $response = new Response();
        $response->setFolderUuid(isset($data->folderUuid) && $data->folderUuid ? $data->folderUuid : null);
        $this->add($response, $data, $agency);
        $this->em->flush();
        // $this->upload($data, $response, $agency);
        return $response;
    }

    /**
     * Mettre à jour une réponse existante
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
            throw new ExceptionApi('Réponse introuvable.', ['msg' => 'Réponse introuvable.'], HttpResponse::HTTP_NOT_FOUND);
        }
        $this->populateResponse($response, $data);
        $this->em->flush();
        return $response;
    }   

    /**
     * Supprimer une réponse
     *
     * @param int $id
     * @throws ExceptionApi
     */
    public function delete(int $id): void
    {
        /** @var Response|null */
        $response = $this->responseRepository->find($id);
        
        if (!$response) {
            throw new ExceptionApi('Réponse introuvable.', ['msg' => 'Réponse introuvable.'], HttpResponse::HTTP_NOT_FOUND);
        }

        $this->em->remove($response);
        $this->em->flush();
    }

    /**
     * Remplir l'entité de réponse
     *
     * @param Response $response
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    private function add(Response $response, object $data, Agency $agency): void
    {
        $besoin = $this->besoinRepository->findOneByUuid($data->besoin);

        $response->setBesoin($besoin);
        $response->setAgency($agency);
        $response->setBien(isset($data->bien) && $data->bien ? $data->bien :null);
        $response->setObjet($data->objet);
        $response->setStatut($data->statut);
        $response->setEvaluation($data->evaluation);
        $response->setDescription($data->description);
        $response->setDisponibilite($data->disponibilite);

        $this->em->persist($response);
    }

    public function upload($data, $entity, $agency)
    {
        if(count($data->files) === 0 ){
            if($entity->getPhoto()){
                $src = $entity->getPhoto()->getSrc();
                $entity->setPhoto(null);
                $file = $this->fileRepository->findOneBySrc($src);
                $path = __DIR__ . '/../../../public/' . $entity->getFolderPath() . $src;
                if (file_exists($path)) 
                @unlink($path);
                $this->em->remove($file);
            }
        }
        foreach ($data->files as $item) {
            $this->uploaderManager->create($item, $entity);
        }
    }
}
