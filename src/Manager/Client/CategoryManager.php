<?php

namespace App\Manager\Client;

use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Entity\Client\Category;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\TicketRepository;
use App\Repository\Client\CategoryRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class CategoryManager
{
    private $em;
    /** @var User */
    private $user;
    private $ticketRepository;
    private $categoryRepository;
    public function __construct(
        EntityManagerInterface $em,
        TicketRepository $ticketRepository,
        TokenStorageInterface $tokenStorage,
        CategoryRepository $categoryRepository
    ) {
        $this->em = $em;
        $this->ticketRepository = $ticketRepository;
        $this->categoryRepository = $categoryRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return Category
     */
    public function create(object $data, Agency $agency): Category
    {
        $this->checkRequirements($data, $agency);
        $category = new Category();
        $category
            ->setAgency($agency);
        $this->add($data, $category);
        $this->em->persist($category);
        $this->em->flush();
        return $category;
    }

    /**
     * @param object $data
     * @param Category $category
     * @return void
     */
    public function add(object $data, Category $category)
    {
        $category
            ->setLibelle($data->libelle);
    }

    /**
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @return Category
     */
    public function update(object $data, string $uuid, Agency $agency)
    {
        $this->checkRequirements($data, $agency);
        /** @var Category $ticket */
        $category = $this->categoryRepository->findOneByUuid($uuid);
        if (!$category) {
            throw new ExceptionApi('Catégorie introuvable');
        }
        $this->add($data, $category);
        $this->em->persist($category);
        $this->em->flush();
        return $category;
    }

    /**
     * @param string $uuid
     * @param Agency $agency
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        /** @var Category $ticket */
        $category = $this->categoryRepository->findOneByUuid($uuid);
        if (!$category) {
            throw new ExceptionApi('Catégorie introuvable');
        }
        $ticket = $this->ticketRepository->findBy(['category' => $category, 'category' => $category]);
        if ($ticket) {
            throw new ExceptionApi(
                'Cette catégorie ne peut être supprimé, car il existe un ticket lié à cette catégorie.',
                ['msg' => 'Cette catégorie ne peut être supprimé, car il existe un ticket lié à cette catégorie.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($category);
        $this->em->flush();
        return $category;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency)
    {
        if ($agency) {
            $checkC = $this->categoryRepository->findOneBy(['agency' => $agency, 'libelle' => $data->libelle]);
            if ($checkC) {
                throw new ExceptionApi('Cette catégorie existe déja.',
                ['msg' => 'Cette catégorie existe déja.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        } else {
            $checkA = $this->categoryRepository->findOneBy(['agency' => null, 'libelle' => $data->libelle]);
            if ($checkA) {
                throw new ExceptionApi('Cette catégorie existe déja.',
                ['msg' => 'Cette catégorie existe déja.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à cette ressource.",
                ['msg' => "Vous n'avez pas accès à cette ressource."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
