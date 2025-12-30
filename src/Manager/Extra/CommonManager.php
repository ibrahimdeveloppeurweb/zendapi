<?php

namespace App\Manager\Extra;

use App\Utils\TypeVariable;
use App\Entity\Extra\Common;
use App\Exception\ExceptionApi;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\CityRepository;
use App\Repository\Extra\CommonRepository;
use Symfony\Component\HttpFoundation\Response;

class CommonManager
{
    private $em;
    private  $cityRepository;
    private $commonRepository;
    public function __construct(
        EntityManagerInterface $em,
        cityRepository  $cityRepository,
        CommonRepository $commonRepository
    ) {
        $this->em = $em;
        $this->cityRepository =  $cityRepository;
        $this->commonRepository = $commonRepository;
    }

    public function create($data) {
        $city = $this-> cityRepository->findOneByUuid($data->city);
        $common = new Common();
        $common
            ->setCity( $city)
            ->setLibelle($data->libelle)
        ;
        $this->em->persist($common);
        $this->em->flush();
        return $common;
    }

    public function edit($uuid, $data)
    {
        $common = $this->commonRepository->findOneByUuid($uuid);
        if (!$common) {
            throw new ExceptionApi("commune introuvable.", 
                ['msg' => "commune introuvable."], Response::HTTP_NOT_FOUND);
        }
        $common = $this->add($data, $common);
        $this->em->flush();
        return $common;
    }
    /**
     * Supprimer un element
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid): void
    {
        /** @var Common $common */
        $common = $this->commonRepository->findOneByUuid($uuid);
        if(!$common) {
            throw new ExceptionApi( "commune est introuvable.",
                ['msg' => "commune est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if(!$common->getIsDelete()) {
            throw new ExceptionApi("Cette commune ne peut être supprimé.",
                ['msg' => "Cette commune ne peut être supprimé."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->remove($common);
        $this->em->flush();
        
    }

    
    /**
     * Add element
     * @param object $data
     * @param Common $common
     * @return void
     */
    public function add(object $data, Common $common)
    {
        $city = $this->cityRepository->find($data->city);
        $common
            ->setLibelle($data->libelle)
            ->setCity($city);
        ;
        $this->em->persist($common);
        return $common;

    }

    /**
     * Validation
     * @param object $data
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data): void
    {            
        if(!isset($data->libelle) || !TypeVariable::is_not_null($data->libelle)) {
            throw new ExceptionApi("Le libellé est requis.",
                ['msg' => "Le libellé est requis."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        //En cas de modification
        if(isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
            /** @var Common $common */
            $common = $this->commonRepository->findOneByUuid($data->uuid);
            if(!$common) {
                throw new ExceptionApi( "commune est introuvable.",
                    ['msg' => "commune est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            // Vérifier si la valeur existe déjà dans la base de données
            $existe = $this->commonRepository->findOneByLibelle($data->libelle);
            if ($existe && $existe->getId() !== $common->getId()) {
                throw new ExceptionApi("commune " . $data->libelle . " existe déjà.",
                    ['msg' => "commune " . $data->libelle . " existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
        //En cas d'ajout
        if(!isset($data->uuid) && !TypeVariable::is_not_null($data->uuid)) {
            
            $existe = $this->commonRepository->findOneBy(['libelle' => $data->libelle]);
            if ($existe) {
                throw new ExceptionApi("commune " . $data->libelle . " existe déjà.",
                    ['msg' => "commune " . $data->libelle . " existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            
        }
    }
}