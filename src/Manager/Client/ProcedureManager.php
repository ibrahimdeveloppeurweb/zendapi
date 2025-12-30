<?php

namespace App\Manager\Client;

use App\Entity\Admin\Agency;
use App\Entity\Client\Category;
use App\Entity\Client\EtapeTraitement;
use App\Entity\Client\OptionProcedure;
use App\Entity\Client\OptionProcess;
use App\Exception\ExceptionApi;
use App\Entity\Client\Procedure;
use App\Repository\Client\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\EtapeTraitementRepository;
use App\Repository\Client\OptionProcessRepository;
use App\Repository\Client\ProcedureRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ProcedureManager
{
    private $em;
    /** @var User */
    private $user;
    private $etapeTraitementRepository;
    private $procedureRepository;
    private $categoryRepository;
    private $optionProcessRepository;
    public function __construct(
        EntityManagerInterface $em,
        TokenStorageInterface $tokenStorage,
        EtapeTraitementRepository $etapeTraitementRepository,
        CategoryRepository $categoryRepository,
        OptionProcessRepository $optionProcessRepository,
        ProcedureRepository $procedureRepository
    ) {
        $this->em = $em;
        $this->etapeTraitementRepository = $etapeTraitementRepository;
        $this->categoryRepository = $categoryRepository;
        $this->procedureRepository = $procedureRepository;
        $this->optionProcessRepository = $optionProcessRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return Procedure
     */
    public function create(object $data, Agency $agency): Procedure
    {
     
        $this->checkRequirements($data, $agency);
        $this->checkDuplicate($data->etapes);
        $category = $this->categoryRepository->findOneByUuid($data->category);
   
      
        if (!$category) {
            throw new ExceptionApi('Catégorie  introuvable');
        }


        $check = $this->procedureRepository->findOneByCategory($category);
       
        $procedure = $check ? $check : new Procedure();
        $this->add($data, $procedure, $category,$agency);
      
        $this->em->flush();
        return $procedure;
    }

    /**
     * @param object $data
     * @param Procedure $procedure
     * @return void
     */
  

    public function add(object $data, Procedure $procedure, Category $category,  Agency $agency)
    {
      
      
        $opts = $procedure->getOptionProcesses();
        foreach($opts as $item ){
            $procedure->removeOptionProcess($item);
        }
      
        $procedure
            ->setAgency($agency)
            ->setCategory($category)
        ;
      
        $this->em->persist($procedure);
      
        $array = [];
        foreach ($data->etapes as $item) { $array[] = $item->etape; }
   
        $arr = array_count_values($array);
        foreach ($arr as $row) {
            if ($row > 1) {
                throw new ExceptionApi("Impossible d'avoir la meme etape plus d'une fois dans le processus.",
                    ['msg' => "Impossible d'avoir la meme etape plus d'une fois dans le processus."], Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
  
  
        foreach ($data->etapes as $item) {
            $option =  new OptionProcess();
            $this->addOptions($item, $option, $procedure);
            $procedure->addOptionProcess($option);
        }
       
       
    }
    

    /**
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @return Procedure
     */
    public function update(object $data, string $uuid, Agency $agency)
    {
        // $this->checkRequirements($data, $agency);
        
        $this->checkDuplicate($data->etapes);
        /** @var Procedure $procedure */
        $procedure = $this->procedureRepository->findOneByUuid($uuid);
        if (!$procedure) {
            throw new ExceptionApi('Procedure introuvable');
        }
        $category = $this->categoryRepository->findOneByUuid($data->category);
        if (!$category) {
            throw new ExceptionApi('Catégorie  introuvable');
        }
              
        $this->add($data, $procedure, $category,$agency);
     
        $this->em->flush();
        return $procedure;
    }

    /**
     * @param string $uuid
     * @param Agency $agency
     * @return void
     */
    public function delete(string $uuid)
    {
        /** @var Procedure $procedure */
        $procedure = $this->procedureRepository->findOneByUuid($uuid);
        if (!$procedure) {
            throw new ExceptionApi('Procedure  introuvable');
        }
  
        $this->em->remove($procedure);
        $this->em->flush();
        return $procedure;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency)
    {
        $category = $this->categoryRepository->findOneByUuid($data->category);
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à cette ressource.",
                ['msg' => "Vous n'avez pas accès à cette ressource."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

     
    }
    function checkDuplicate($etapes) {
        $count = [];
       
        foreach ($etapes as $etape) {
            $uuid = $etape->etape;

            if (!isset($count[$uuid])) {  $count[$uuid] = 0;  }

            $count[$uuid]++;
        }
     
        foreach ($count as $uuid => $i) {
            if ($i > 1) {
                throw new ExceptionApi(
                    "Désolé, vous ne pouvez pas utiliser la même étape plus de deux fois dans la procédure.",
                    ['msg' => "Désolé, vous ne pouvez pas utiliser la même étape plus de deux fois dans la procédure."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
    }

    public function addOptions($item, $option, $process)
    {
        $etape = $this->etapeTraitementRepository->findOneByUuid($item->etape);

        $option
            ->setEtape($etape)
            ->setProcess($process)
        ;
       
        $this->em->persist($option);
    }

}
