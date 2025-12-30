<?php

namespace App\Manager\Client;

use App\Entity\Client\Lot;
use App\Entity\Client\Islet;
use App\Entity\Admin\Agency;
use App\Entity\Client\Data;
use App\Entity\Client\Gallery;
use App\Entity\Client\Offre;
use App\Entity\Client\OffreParent;
use App\Entity\Client\Plan;
use App\Exception\ExceptionApi;
use App\Manager\Extra\UploaderManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\LotRepository;
use App\Repository\Client\IsletRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\SubdivisionRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class IsletManager
{
    private $em;
    /** @var User */
    private $user;
    private $lotRepository;
    private $isletRepository;
    private $uploaderManager;
    private $subdivisionRepository;
    public function __construct(
        EntityManagerInterface $em,
        LotRepository $lotRepository,
        IsletRepository $isletRepository,
        UploaderManager $uploaderManager,
        TokenStorageInterface $tokenStorage,
        SubdivisionRepository $subdivisionRepository
    ) {
        $this->em = $em;
        $this->lotRepository = $lotRepository;
        $this->isletRepository = $isletRepository;
        $this->uploaderManager = $uploaderManager;
        $this->subdivisionRepository = $subdivisionRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, Agency $agency) {
        $subdivision = $this->subdivisionRepository->findOneByUuid($data->subdivision);
        if($subdivision && $subdivision->getIsOffre() === 'OUI'){
            $parent = $subdivision->getOffreParent() ? $subdivision->getOffreParent() : new OffreParent();
            $parent->setAgency($agency);
            $parent->setType('LOTISSEMENT');
            $parent->setSubdivision($subdivision);
            $this->em->persist($parent);
        }

        $this->checkRequirements($data, $subdivision , $agency, false);
        $islet = new Islet();
        $islet->setAgency($agency);
        $this->add($islet, $data, $subdivision);
        $this->em->persist($islet);

        foreach ($data->lots as $item) {
            $lot = new Lot();
            $lot
                ->setIslet($islet)
                ->setAgency($agency)
                ->setNumero($item->numero)
                ->setEspace($item->espace)
                ->setEtat($item->espace === false ? Lot::ETAT['DISPONIBLE'] : Lot::ETAT['INDISPONIBLE'])
                ->setSuperficie($item->superficie)
                ->setMontant($item->espace === false ? $item->montant : 0)
            ;
            $this->em->persist($lot);

            if($subdivision && $subdivision->getIsOffre() === 'OUI'){
                $offre = $lot->getOffre() ? $lot->getOffre() : new Offre();
                $offre->setType('LOT');
                $offre->setLot($lot); 
                $offre->setAgency($agency);
                $offre->setParent($parent);
                // $offre->setChambre($data->piece->chambre);
                // $offre->setDouche($data->piece->douche);
                // $offre->setCuisine($data->piece->cuisine);
                // $offre->setSalon($data->piece->salon);
                // $offre->setGarage($data->piece->garage);
                // $offre->setWifi($data->equipement->wifi);
                // $offre->setClim($data->equipement->clim);
                // $offre->setParking($data->equipement->parking);
                // $offre->setPiscine($data->equipement->piscine);
                // $offre->setIncendie($data->equipement->incendie);
                // $offre->setSecurite($data->equipement->securite);
                // $offre->setUrgence($data->equipement->urgence);
                $offre->setVideo($data->video->link);
                $this->em->persist($offre);

                if(isset($data->gallery) && $data->gallery !== null && isset($data->gallery->files) && $data->gallery->files !== null){
                    foreach ($data->gallery->files as $item) {
                        $gallery = new Gallery();
                        $gallery->setOffre($offre);
                        $gallery->setAgency($agency);
                        $this->em->persist($gallery);
            
                        $this->uploaderManager->base64($item, $gallery);
                        $this->em->persist($gallery);
                    }
                }
                if(isset($data->plan) && $data->plan !== null && isset($data->plan->files) && $data->plan->files !== null){
                    foreach ($data->plan->files as $item) {
                        $plan = new Plan();
                        $plan->setOffre($offre);
                        $plan->setAgency($agency);
                        $this->em->persist($plan);
            
                        $this->uploaderManager->base64($item, $plan);
                        $this->em->persist($plan);
                    }
                }
            }
        }

        $this->em->flush();
        return $islet;
    }

    public function data(Object $data, Agency $agency) {
        $islets = [];
        $islet = $this->isletRepository->findOneByUuid($data->entity);
        $row = $islet->getDatas();

        foreach ($row as $key => $item) {
            $islet->removeData($item);
            $this->em->remove($item);
        }

        foreach ($data->coordonnees as $key => $item) {
            $entity = new Data();
            $entity
                ->setIslet($islet)
                ->setAgency($agency)
                ->setLat($item->lat)
                ->setLng($item->lng)
                ->setPoint($item->point)
            ;
            $this->em->persist($entity);
        }
        $islets[] = $islet;
        $this->em->flush();
        return $islets;
    }

    public function update($data, $islet, Agency $agency) 
    {
        /** @var Islet $islet */
        $islet = $this->isletRepository->findOneByUuid($islet);
        $this->checkRequirements($data, $islet->getSubdivision(), $agency, true);

        $this->add($islet, $data, $islet->getSubdivision());
        $this->em->persist($islet);
        $this->em->flush();
        return $islet;
    }

    public function delete($islet, Agency $agency) 
    {
        /** @var Islet $islet */
        $islet = $this->isletRepository->findOneByUuid($islet);
        if ($islet && $islet->getAgency()->getUuid() === $agency->getUuid()) {
            $this->em->remove($islet);
            $this->em->flush();
        } else {
            throw new ExceptionApi("Vous n'etes pas autorisé a supprimé cet ilot.",
                ['msg' => "Vous n'etes pas autorisé a supprimé cet ilot."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function import($data, Agency $agency) {
        foreach ($data as $item) {
            $subdivision = $this->subdivisionRepository->findOneByUuid($item->subdivision);
            if (!$subdivision) {
                throw new ExceptionApi("Ce lotissement est introuvable.", ["msg" => "Ce lotissement est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $check = $this->isletRepository->findOneBy(['numero' => $item->numero, 'subdivision' => $subdivision, 'agency' => $agency]);
            if ($check) {
                throw new ExceptionApi("Un ilot du lotissement ".$subdivision->getNom()." portant le N° ".$item->numero." existe déjà.",
                ['msg' => "Un ilot du lotissement ".$subdivision->getNom()." portant le N° ".$item->numero." existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $islet = new Islet();
            $islet->setAgency($agency);
            $this->add($islet, $item, $subdivision);
            $this->em->persist($islet);
        }
        $this->em->flush();
    }

    public function add($islet, $data, $subdivision) {
        $espace = false;
        if(isset($data->espace))
            $espace = $data->espace === "false" || $data->espace === false ? false : true;
        
        $islet
            ->setSubdivision($subdivision)
            ->setNumero($data->numero)
            ->setSuperficie($data->superficie)
            ->setEspace($espace)
        ;
    }
    
    public function checkRequirements($data, $subdivision, Agency $agency, $etat)
    {
        if (!$subdivision) {
            throw new ExceptionApi("Ce lotissement n'existe pas.", ['msg' => "Ce lotissement n'existe pas."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.",
            ['msg' => 'Vous n\'avez pas accès à cette ressource.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($etat === false) {
            $check = $this->isletRepository->findOneBy(['numero' => $data->numero, 'subdivision' => $subdivision, 'agency' => $agency]);
            if ($check) {
                throw new ExceptionApi("Un ilot du lotissement ".$subdivision->getNom()." portant le N° ".$data->numero." existe déjà.",
                ['msg' => "Un ilot du lotissement ".$subdivision->getNom()." portant le N° ".$data->numero." existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            if (empty($data->lots) || count($data->lots) <= 0) {
                throw new ExceptionApi("Vous devez obligatoirement définir des lots.", ['msg' => "Vous devez obligatoirement définir des lots."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            if (!empty($data->lots)) {
                foreach ($data->lots as $value) {
                    $check = $this->lotRepository->findNumeroExiste($value->numero, $subdivision->getId(), $agency);
                    if ($check) {
                        throw new ExceptionApi("Il existe déjà un lot portant le N° ".$value->numero." pour le lotissement ".$subdivision->getNom(), 
                        ["msg" => "Il existe déjà un lot portant le N° ".$value->numero." pour le lotissement ".$subdivision->getNom()],
                            Response::HTTP_UNPROCESSABLE_ENTITY);
                    }
                }
            }
        }
    }
    
}
