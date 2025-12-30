<?php

namespace App\Manager\Client;

use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Entity\Client\Category;
use App\Entity\Client\Gestionnaire;
use App\Repository\Admin\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\TicketRepository;
use App\Repository\Client\CategoryRepository;
use App\Repository\Client\GestionnaireRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class GestionnaireManager
{
    private $em;
    /** @var User */
    private $user;
    private $userRepository;
    private $gestionnaireRepository;
    public function __construct(
        EntityManagerInterface $em,
        UserRepository $userRepository,
        TokenStorageInterface $tokenStorage,
        GestionnaireRepository $gestionnaireRepository
    ) {
        $this->em = $em;
        $this->userRepository = $userRepository;
        $this->gestionnaireRepository = $gestionnaireRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return Gestionnaire
     */
    public function create(object $data, Agency $agency): array
    {

        $this->checkRequirements($data, $agency);
        $row = [];
       
        foreach ($data->users as $item) {
            $user = $this->userRepository->findOneByUuid($item);
      
      
            if (!$user) {
                throw new ExceptionApi('Gestionnaire  introuvable');
            }
    
         
            $check = $this->gestionnaireRepository->findOneByUser($user);
            $gestionnaire = $check ? $check : new Gestionnaire();
    
            $gestionnaire
                ->setAgency($agency);
            $this->add($user, $gestionnaire);
            $this->em->persist($gestionnaire);
            $row[] = $gestionnaire;
        }
    
        $this->em->flush();
        return $row;
    }

    /**
     * @param object $data
     * @param Gestionnaire $gestionnaire
     * @return void
     */
    public function add($user, Gestionnaire $gestionnaire)
    {
        $gestionnaire
            ->setUser($user);
    }

    /**
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @return Gestionnaire
     */
    public function update(object $data, string $uuid, Agency $agency)
    {
        $this->checkRequirements($data, $agency);
        /** @var Gestionnaire $Gestionnaire */
        $gestionnaire = $this->gestionnaireRepository->findOneByUuid($uuid);
        if (!$gestionnaire) {
            throw new ExceptionApi('Gestionnaire introuvable');
        }
        $this->add($data, $gestionnaire);
        $this->em->persist($gestionnaire);
        $this->em->flush();
        return $gestionnaire;
    }

    /**
     * @param string $uuid
     * @param Agency $agency
     * @return void
     */

    public function delete(string $uuid)
{
    /** @var Gestionnaire $gestionnaire */
    $gestionnaire = $this->gestionnaireRepository->findOneByUuid($uuid);
    
    // Si le gestionnaire n'est pas trouvé, lever une exception
    if (!$gestionnaire) {
        throw new ExceptionApi('Gestionnaire introuvable');
    }
   
    // Modifier des propriétés avant suppression
    // Exemple : ajouter une date de suppression, ou modifier un statut
    
    // Si le gestionnaire est lié à un utilisateur, dissocier la relation
    if ($gestionnaire->getUser()) {
        $user = $gestionnaire->getUser();
        $user->setGestionnaire(null);  // Met à jour l'utilisateur pour supprimer la relation
        $gestionnaire->setUser(null);  // Dissocier le gestionnaire de l'utilisateur
    }

    // Optionnel : appliquer un soft delete si nécessaire au lieu de supprimer définitivement
    // Exemple : $gestionnaire->setDeletedAt(new \DateTime());
    
    // Supprimer le gestionnaire
    $this->em->remove($gestionnaire);
    
    // Valider les modifications en base de données
    $this->em->flush();
    
    // Retourner le gestionnaire supprimé (encore présent en mémoire jusqu'à la fin de la transaction)
    return $gestionnaire;
}


    /**
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency)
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
