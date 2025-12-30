<?php

namespace App\Manager\Extra;

use App\Entity\Extra\Neighborhood;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\CommonRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Extra\NeighborhoodRepository;

class NeighborhoodManager
{
    private $em;
    private $neighborhoodRepository;
    private $commonRepository;
    public function __construct(
        EntityManagerInterface $em,
        NeighborhoodRepository $neighborhoodRepository,
        CommonRepository $commonRepository
    ) {
        $this->em = $em;
        $this->neighborhoodRepository = $neighborhoodRepository;
        $this->commonRepository = $commonRepository;
    }

    public function create($data) {
        $common = $this->commonRepository->findOneByUuid($data->common);
        $neighborhood = new Neighborhood();
        $neighborhood
            ->setCommon($common)
            ->setLibelle($data->libelle)
        ;
        $this->em->persist($neighborhood);
        $this->em->flush();
        return $neighborhood;
    }
    
    public function edit( $uuid, $data)
    {
        $neighborhood = $this->neighborhoodRepository->findOneByUuid($uuid);
        if (!$neighborhood) {
            throw new ExceptionApi("quartier introuvable.", 
                ['msg' => "quartier introuvable."], Response::HTTP_NOT_FOUND);
        }
        $neighborhood = $this->add($data, $neighborhood );
        $this->em->flush();
        return $neighborhood;
    }

    
    /**
     * Supprimer un element
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid): void
    {
        /** @var Neighborhood $neighborhood */
        $neighborhood = $this->neighborhoodRepository->findOneByUuid($uuid);
        if(!$neighborhood) {
            throw new ExceptionApi( "quartier est introuvable.",
                ['msg' => "quartier est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if(!$neighborhood->getIsDelete()) {
            throw new ExceptionApi("Cet quartier ne peut être supprimé.",
                ['msg' => "Cet quartier ne peut être supprimé."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->remove($neighborhood);
        $this->em->flush();
    }

    
    /**
     * Add element
     * @param object $data
     * @param Neighborhood $neighborhood
     * @return void
     */
    public function add(object $data, Neighborhood $neighborhood)
    {
        $common = $this->commonRepository->find($data->common);
        $neighborhood
            ->setLibelle($data->libelle)
            ->setCommon($common)
        ;
        $this->em->persist($neighborhood);
        return $neighborhood;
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
            dd($data);
            throw new ExceptionApi("Le libellé est requis.",
                ['msg' => "Le libellé est requis."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        //En cas de modification
        if(isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
            /** @var Neighborhood $neighborhood */
            $neighborhood = $this->neighborhoodRepository->findOneByUuid($data->uuid);
            if(!$neighborhood) {
                throw new ExceptionApi( "quartier est introuvable.",
                    ['msg' => "quartier est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            // Vérifier si la valeur existe déjà dans la base de données
            $existe = $this->neighborhoodRepository->findOneByLibelle($data->libelle);
            if ($existe && $existe->getId() !== $neighborhood->getId()) {
                throw new ExceptionApi("quartier " . $data->libelle . " existe déjà.",
                    ['msg' => "quartier " . $data->libelle . " existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
        //En cas d'ajout
        if(!isset($data->uuid) && !TypeVariable::is_not_null($data->uuid)) {

            $existe = $this->neighborhoodRepository->findOneBy(['libelle' => $data->libelle]);
            if ($existe) {
                throw new ExceptionApi("quartier " . $data->libelle . " existe déjà.",
                    ['msg' => "quartier " . $data->libelle . " existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
    }
}