<?php

namespace App\Manager\Client;

use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Entity\Client\Worksite;
use App\Entity\Client\OptionWorksite;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\OptionWorksiteRepository;
use App\Repository\Client\WorksiteRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class OptionWorksiteManager
{
    private $em;
    /** @var User */
    private $user;
    private $worksiteRepository;
    private $optionWorksiteRepository;
    public function __construct(
        EntityManagerInterface $em,
        TokenStorageInterface $tokenStorage,
        WorksiteRepository $worksiteRepository,
        OptionWorksiteRepository $optionWorksiteRepository
    ) {
        $this->em = $em;
        $this->worksiteRepository = $worksiteRepository;
        $this->optionWorksiteRepository = $optionWorksiteRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create(object $data, Agency $agency)
    {     
        $worksite = $this->worksiteRepository->findOneByUuid($data->worksite);
        $datas = $this->add($data,$worksite, $agency);
        $this->heritage($data->options);
        return $datas;
    }


    public function add(object $data, $worksite, Agency $agency)
    {           
        $options = [];
        $liaisons = [];
        foreach ($data->options as $option) {
            $this->checkRequirements($option,$worksite, $agency); 
            $optionDq = $this->optionWorksiteRepository->findOneByUuid($option->id) ?
                $this->optionWorksiteRepository->findOneByUuid($option->id) :
                new OptionWorksite();
          
            $optionDq
                ->setUuid($option->id)
                ->setNumero($option->code)
                ->setLibelle($option->title)                
                ->setUnite(isset($option->unite) ? $option->unite : null)
                ->setWorksite($worksite)
                ->setAgency($agency);

            $this->em->persist($optionDq);
            $options[] = $optionDq;
        }
        $datas['options'] = $options;
        $datas['liaisons'] = $liaisons;
        $this->em->flush();
        return $datas;
    }


    /**
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @return OptionWorksite
     */
    public function update(object $data, string $uuid, Agency $agency)
    {
        $worksite = $this->worksiteRepository->findOneByUuid($uuid);
        if (!$worksite) {
            throw new ExceptionApi(
                'le type de chantier est introuvable',
                ['msg' => 'le type de chantier est introuvable'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $datas = $this->add($data, $worksite, $agency);
        $this->em->flush();
        return $datas;
    }

    public function delete(string $option)
    {
        $option = $this->optionWorksiteRepository->findOneByUuid($option);
        if (!$option) {
            throw new ExceptionApi(
                'Option du devis quantitatif introuvable.',
                ['msg' => 'Option du devis quantitatif introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($option);
        $this->em->flush();
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function checkRequirements($option, Worksite $worksite, Agency $agency)
    {
        $checkCode = $this->optionWorksiteRepository->findOneBy(['numero' => $option->code, 'worksite'=>$worksite,'agency' => $agency]);
        if ($checkCode && $option->id === null) {
            throw new ExceptionApi(
                'Il existe déjà un type de chantier portant le code ' . $option->code . '.',
                ['msg' => 'Il existe déjà un type de chantier portant le code ' . $option->code . '.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }


    public function heritage($options)
    {        
        foreach ($options as $option) {

            if (isset($option->parentId) && $option->parentId !== null) {
                $parent = $this->optionWorksiteRepository->findOneByUuid($option->parentId);
                $fils = $this->optionWorksiteRepository->findOneByUuid($option->id);

                if ($parent && $fils) {
                    $parent->addFils($fils);
                    $this->em->persist($parent);
                }
            }
        }
        $this->em->flush();
    }
}
