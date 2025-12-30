<?php

namespace App\Manager\Budget;

use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Entity\Budget\LoadCategory;
use App\Repository\Accounting\AccountRepository;
use App\Repository\Trustee\TypeTantiemeRepository;
use App\Events\CodeGenerateEvent;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Budget\LoadCategoryRepository;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class LoadCategoryManager
{
    private $em;
    /** @var User */
    private $user;
    private $loadCategoryRepository;
    private $accountRepository;
    private $typeTantiemeRepository;
    private $codeGenerateEvent;
    public function __construct(
        EntityManagerInterface $em,
        TokenStorageInterface $tokenStorage,
        LoadCategoryRepository $loadCategoryRepository,
        TypeTantiemeRepository $typeTantiemeRepository,
        AccountRepository $accountRepository,
        CodeGenerateEvent $codeGenerateEvent
    ) {
        $this->em = $em;
        $this->loadCategoryRepository = $loadCategoryRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
        $this->accountRepository = $accountRepository;
        $this->typeTantiemeRepository = $typeTantiemeRepository;
        $this->codeGenerateEvent = $codeGenerateEvent;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return LoadCategory
     */
    public function create(object $data, Agency $agency): LoadCategory
    {
        $this->checkRequirements($data, $agency);
        $loadCategory = new LoadCategory();
        $this->add($data, $loadCategory, $agency);
        $this->em->flush();
        return $loadCategory;
    }

    /**
     * Function Add
     * @param object $data
     * @param LoadCategory $loadCategory
     * @return void
     */
    public function add(object $data, LoadCategory $loadCategory, Agency $agency)
    {
        $loadCategory
            ->setAgency($agency)     
            ->setLibelle($data->libelle)
        ;
        $this->em->persist($loadCategory);
    }

    /**
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @return LoadCategory
     */
    public function update(object $data, string $uuid, Agency $agency)
    {
        $loadCategory = $this->loadCategoryRepository->findOneByUuid($uuid);
        if (!$loadCategory) {
            throw new ExceptionApi('Cette catégorie de charge est introuvable',
                ['msg' => 'Cette catégorie de charge est introuvable'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $this->add($data, $loadCategory, $agency);
        $this->em->flush();
        return $loadCategory;
    }

    /**
     * @param string $uuid
     * @param Agency $agency
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        $loadCategory  = $this->loadCategoryRepository->findOneByUuid($uuid);
        if (!$loadCategory) {
            throw new ExceptionApi(
                'Cette catégorie de charge n\'existe pas.',
                ['msg' => 'Cette catégorie de charge n\'existe pas.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }    
        $this->em->remove($loadCategory);
        $this->em->flush();
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency)
    {
        $check = $this->loadCategoryRepository->findOneBy(['libelle' => $data->libelle, 'agency' => $agency]);
        if ($check) {
            throw new ExceptionApi('Il existe déjà une catégorie de charge nommé '. $data->libelle . '.',
                ['msg' => 'Il existe déjà une catégorie nommé '. $data->libelle . '.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
