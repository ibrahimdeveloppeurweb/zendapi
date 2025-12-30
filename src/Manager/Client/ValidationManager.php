<?php

namespace App\Manager\Client;

use App\Utils\TypeVariable;
use App\Repository\Admin\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\PromotionRepository;
use App\Repository\Client\SubdivisionRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ValidationManager
{
    private $em;
    /** @var User */
    private $user;
    private $userRepository;
    private $houseRepository;
    private $promotionRepository;
    private $subdivisionRepository;
    public function __construct(
        UserRepository $userRepository,
        HouseRepository $houseRepository,
        PromotionRepository $promotionRepository,
        SubdivisionRepository $subdivisionRepository,
        EntityManagerInterface $em,
        TokenStorageInterface $tokenStorage
    ) {
        $this->em = $em;
        $this->userRepository = $userRepository;
        $this->houseRepository = $houseRepository;
        $this->promotionRepository = $promotionRepository;
        $this->subdivisionRepository = $subdivisionRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }
    public function create($data, $agency)
    {
        $entities = [];
    
        if (isset($data->options) && TypeVariable::is_not_null($data->options) && count($data->options) > 0) {
            // Obtenir les entités selon le type et le status
            if ($data->status === 'GROUPE') {
                foreach ($data->options as $opt) {
                    $entities[] = $this->getEntityByType($data->type, $opt);
                }
            } else {
                $entities = $this->getEntitiesByTypeAndAgency($data->type, $agency);
            }
    
            // Traiter les entités trouvées
            foreach ($entities as $entity) {
                if ($entity) {
                    $this->processValidateurs($entity, $data->validateurs);
                }
            }
        }
    
        if (!empty($entities)) {
            foreach ($entities as $entity) {
                $this->em->persist($entity);
            }
            $this->em->flush();
        }
    
        return !empty($entities) ? $entities : null;
    }
    
    /**
     * Retourne une entité unique selon le type et l'UUID.
     */
    private function getEntityByType($type, $uuid)
    {
        if ($type === 'HOUSE') {
            return $this->houseRepository->findOneByUuid($uuid);
        } elseif ($type === 'PROMOTION') {
            return $this->promotionRepository->findOneByUuid($uuid);
        } else {
            return $this->subdivisionRepository->findOneByUuid($uuid);
        }
    }
    
    /**
     * Retourne une liste d'entités selon le type et l'agence.
     */
    private function getEntitiesByTypeAndAgency($type, $agency)
    {
        if ($type === 'HOUSE') {
            return $this->houseRepository->findByAgency($agency);
        } elseif ($type === 'PROMOTION') {
            return $this->promotionRepository->findByAgency($agency);
        } else {
            return $this->subdivisionRepository->findByAgency($agency);
        }
    }
    
    /**
     * Gère l'ajout et la suppression des validateurs pour une entité.
     */
    private function processValidateurs($entity, $validateurs)
    {
        $uuidR = array_map(function ($item) {
            return !empty($item->uuid) ? $item->uuid : null;
        }, $validateurs ?? []);
    
        // Suppression des validateurs non présents
        foreach ($entity->getValidateurs() as $value) {
            if (!in_array($value->getUuid(), $uuidR)) {
                $entity->removeValidateur($value);
            }
        }
    
        // Ajout des nouveaux validateurs
        if (isset($validateurs)) {
            foreach ($validateurs as $item) {
                $user = $this->userRepository->findOneByUuid($item->uuid);
                if ($user) {
                    $entity->addValidateur($user);
                }
            }
        }
    }
    
}
