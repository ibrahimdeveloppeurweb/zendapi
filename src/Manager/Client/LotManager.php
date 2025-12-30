<?php

namespace App\Manager\Client;

use App\Entity\Client\Lot;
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
use App\Repository\Client\OptionHouseRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class LotManager
{
    private $em;
    /** @var User */
    private $user;
    private $lotRepository;
    private $isletRepository;
    private $uploaderManager;
    private $optionHouseRepository;
    public function __construct(
        EntityManagerInterface $em,
        LotRepository $lotRepository,
        IsletRepository $isletRepository,
        UploaderManager $uploaderManager,
        TokenStorageInterface $tokenStorage,
        OptionHouseRepository $optionHouseRepository
    ) {
        $this->em = $em;
        $this->lotRepository = $lotRepository;
        $this->isletRepository = $isletRepository;
        $this->uploaderManager = $uploaderManager;
        $this->optionHouseRepository = $optionHouseRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, Agency $agency) {
        $row = [];
        $islet = $this->isletRepository->findOneByUuid($data->islet);
        if($islet && $islet->getSubdivision() && $islet->getSubdivision()->getIsOffre() === 'OUI'){
            $parent = $islet->getSubdivision()->getOffreParent() ? $islet->getSubdivision()->getOffreParent() : new OffreParent();
            $parent->setAgency($agency);
            $parent->setType('LOTISSEMENT');
            $parent->setSubdivision($islet->getSubdivision());
            $this->em->persist($parent);
        }
        $this->checkRequirements($data, $islet, $agency, false);

        foreach ($data->lots as $item) {
            $lot = new Lot();
            $lot
                ->setAgency($agency)
                ->setIslet($islet)
                ->setNumero($item->numero)
                ->setSuperficie($item->superficie)
                ->setMontant($item->espace === false ? $item->montant : 0)
                ->setEtat($item->espace === false ? Lot::ETAT['DISPONIBLE'] : Lot::ETAT['INDISPONIBLE'])
                ->setEspace($item->espace)
            ;
            $this->em->persist($lot);

            if($islet && $islet->getSubdivision() && $islet->getSubdivision()->getIsOffre() === 'OUI'){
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
                // $offre->setVideo($data->video->link);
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
            $row[] = $lot;
        }
        
        $this->em->flush();
        return $row;
    }

    public function data(Object $data, Agency $agency) {
        $lots = [];
        $lot = $this->lotRepository->findOneByUuid($data->entity);
        $row = $lot->getDatas();

        foreach ($row as $key => $item) {
            $lot->removeData($item);
            $this->em->remove($item);
        }

        foreach ($data->coordonnees as $key => $item) {
            $entity = new Data();
            $entity
                ->setLot($lot)
                ->setAgency($agency)
                ->setLat($item->lat)
                ->setLng($item->lng)
                ->setPoint($item->point)
            ;
            $this->em->persist($entity);
        }
        $lots[] = $lot;
        $this->em->flush();
        return $lots;
    }

    public function update($data, $lot, Agency $agency) {
        /** @var Lot $lot */  
        $lot = $this->lotRepository->findOneByUuid($lot);
        $this->checkRequirements($data, $lot->getIslet(), $agency, true);
        $lot
            ->setNumero($data->numero)
            ->setSuperficie($data->superficie)
            ->setMontant($data->espace === false ? $data->montant : 0)
            ->setEspace($data->espace)
        ;
        $this->em->persist($lot);
        $this->em->flush();
        return $lot;   
    }

    public function delete($lot, Agency $agency) {
        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi("Vous n'etes pas autorisé a supprimer cette maison.",
                ['msg' => "Vous n'etes pas autorisé a supprimer cette maison."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        /** @var Lot $lot */
        $lot = $this->lotRepository->findOneByUuid($lot);
        $folder = $this->optionHouseRepository->findOneBy(['lot' => $lot]);
        if ($folder) {
            throw new ExceptionApi("Vous ne pouvez supprimer ce lot cas il a fait l'objet d'une ouverture de dossier.",
                ['msg' => "Vous ne pouvez supprimer ce lot cas il a fait l'objet d'une ouverture de dossier."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->remove($lot);
        $this->em->flush();
    }

    public function import($data, Agency $agency) {
        foreach ($data as $item) {
            $islet = $this->isletRepository->findOneByUuid($item->islet);
            if (!$islet) {
                throw new ExceptionApi("Cet ilot est introuvable.", ["msg" => "Cet ilot est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $check = $this->lotRepository->findOneBy(['numero' => $item->numero, 'islet' => $islet, 'agency' => $agency]);
            if ($check) {
                throw new ExceptionApi("Un lot concernant l'ilot ".$islet->getNumero()." portant le N° ".$item->numero." existe déjà.",
                ['msg' => "Un lot concernant l'ilot ".$islet->getNumero()." portant le N° ".$item->numero." existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $lot = new Lot();
            $lot->setAgency($agency);
            $this->add($lot, $item, $islet);
            $this->em->persist($lot);
        }
        $this->em->flush();
    }

    public function add($lot, $data, $islet) {
        $espace = false;
        if(isset($data->espace))
            $espace = $data->espace === "false" || $data->espace === false ? false : true;
        
        $lot
            ->setIslet($islet)
            ->setNumero($data->numero)
            ->setSuperficie($data->superficie)
            ->setMontant($espace === false ? $data->montant : 0)
            ->setEtat($espace === false ? Lot::ETAT['DISPONIBLE'] : Lot::ETAT['INDISPONIBLE'])
            ->setEspace($espace)
        ;
    }
    
    public function checkRequirements($data, $islet, Agency $agency, $etat)
    {
        if (!$islet) {
            throw new ExceptionApi("Cet ilot n'existe pas.", ['msg' => "Cet ilot n'existe pas."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.",
            ['msg' => 'Vous n\'avez pas accès à cette ressource.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($etat === false) {
            if (empty($data->lots) || count($data->lots) <= 0) {
                throw new ExceptionApi("Vous devez obligatoirement définir des lots.", ['msg' => "Vous devez obligatoirement définir des lots."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            if (!empty($data->lots)) {
                foreach ($data->lots as $value) {
                    $check = $this->lotRepository->findNumeroExiste($value->numero, $islet->getSubdivision()->getId(), $agency);
                    if ($check) {
                        throw new ExceptionApi("Il existe déjà un lot portant le N° ".$value->numero." pour le lotissement ".$islet->getSubdivision()->getNom(), 
                        ["msg" => "Il existe déjà un lot portant le N° ".$value->numero." pour le lotissement ".$islet->getSubdivision()->getNom()],
                            Response::HTTP_UNPROCESSABLE_ENTITY);
                    }
                }
            }
        }
    }
    
}
