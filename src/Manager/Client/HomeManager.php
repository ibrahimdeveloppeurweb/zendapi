<?php

namespace App\Manager\Client;

use App\Entity\Client\Home;
use App\Entity\Admin\Agency;
use App\Entity\Client\Gallery;
use App\Entity\Client\HomeType;
use App\Entity\Client\Offre;
use App\Entity\Client\OffreParent;
use App\Entity\Client\Plan;
use App\Exception\ExceptionApi;
use App\Manager\Extra\UploaderManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\FileRepository;
use App\Repository\Client\HomeRepository;
use App\Repository\Client\HomeTypeRepository;
use App\Repository\Client\PromotionRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionHouseRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class HomeManager
{
    private $em;
    /** @var User */
    private $user;
    private $homeRepository;
    private $fileRepository;
    private $uploaderManager;
    private $homeTypeRepository;
    private $promotionRepository;
    private $optionHouseRepository;
    public function __construct(
        EntityManagerInterface $em,
        FileRepository $fileRepository,
        HomeRepository $homeRepository,
        UploaderManager $uploaderManager,
        TokenStorageInterface $tokenStorage,
        HomeTypeRepository $homeTypeRepository,
        PromotionRepository $promotionRepository,
        OptionHouseRepository $optionHouseRepository
    )
    {
        $this->em = $em;
        $this->fileRepository = $fileRepository;
        $this->homeRepository = $homeRepository;
        $this->uploaderManager = $uploaderManager;
        $this->homeTypeRepository = $homeTypeRepository;
        $this->promotionRepository = $promotionRepository;
        $this->optionHouseRepository = $optionHouseRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Ajouter une maison
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Home[]
     */
    public function create(object $data, Agency $agency)
    {
        
        $this->checkRequirements($data, $agency, false);
        $promotion = $this->promotionRepository->findOneByUuid($data->promotion);
        if($promotion && $promotion->getIsOffre() === 'OUI'){
            $parent = $promotion->getOffreParent() ? $promotion->getOffreParent() : new OffreParent();
            $parent->setAgency($agency);
            $parent->setType('PROMOTION');
            $parent->setPromotion($promotion);
            $this->em->persist($parent);
        }
        foreach ($data->maisons as $item) {
            /** @var HomeType $type */
            $type = $this->homeTypeRepository->findOneByUuid($item->type);
            $home = new Home();
            $home
                ->setAgency($agency)
                ->setPromotion($promotion)
            ;            
            $this->add($home, $item, $type);
                
            if($promotion && $promotion->getIsOffre() === 'OUI'){
                $offre = $home->getOffre() ? $home->getOffre() : new Offre();
                $offre->setType('MAISON');
                $offre->setHome($home); 
                $offre->setAgency($agency);
                $offre->setParent($parent);
                $offre->setChambre($data->piece->chambre);
                $offre->setDouche($data->piece->douche);
                $offre->setCuisine($data->piece->cuisine);
                $offre->setSalon($data->piece->salon);
                $offre->setGarage($data->piece->garage);
                $offre->setWifi($data->equipement->wifi);
                $offre->setClim($data->equipement->clim);
                $offre->setParking($data->equipement->parking);
                $offre->setPiscine($data->equipement->piscine);
                $offre->setIncendie($data->equipement->incendie);
                $offre->setSecurite($data->equipement->securite);
                $offre->setUrgence($data->equipement->urgence);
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
                $this->em->persist($offre);
            }
        }
        $this->em->flush();
        return $promotion->getHomes();
    }

    /**
     * Modifier une maison
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Home
     */
    public function update(object $data, string $uuid, Agency $agency): Home
    {
        $this->checkRequirements($data, $agency, true);
        /** @var HomeType $type */
        $type = $this->homeTypeRepository->findOneByUuid($data->type);
        /** @var Home $home */
        $home = $this->homeRepository->findOneByUuid($uuid);

        $this->add($home, $data, $type);
        $this->upload($data, $home);
        $folderUuid = $home->getFolder() ? $home->getFolder()->getUuid() : null;
        if (isset($data->folders) && count($data->folders) > 0) {
            foreach ($data->folders as $item) {
                $file = $this->fileRepository->findOneByUuid($item->uuid);
                $this->uploaderManager->deleteFile($item->path);
                $this->em->remove($file);
            }
        } else {
            if ($folderUuid) {
                $this->deleteFolder($home, $data, $folderUuid);
            } else {
                if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                    $home->setFolderUuid($data->folderUuid);
                }
            }
        }
        $this->em->flush();
        return $home;
    }

    /**
     * Importer une maison
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function import(object $data, Agency $agency)
    {
        foreach ($data as $item) {
            $type = $this->homeTypeRepository->findOneByUuid($item->type);
            $promotion = $this->promotionRepository->findOneByUuid($item->promotion);
            if (!$promotion) {
                throw new ExceptionApi("Cette promotion est introuvable.", ["msg" => "Cette promotion est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            if (!$type) {
                throw new ExceptionApi("Le type de maison est introuvable.", ["msg" => "Le type de maison est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $check = $this->homeRepository->findOneBy(['ilot' => $item->ilot, 'lot' => $item->lot, 'promotion' => $promotion, 'agency' => $agency]);
            if ($check) {
                throw new ExceptionApi("Une maison avec le N° de Lot .".$check->getLot()." existe déjà pour la promotion ".$promotion->getLibelle().".", 
                ["msg" => "Une maison avec le N° de Lot .".$check->getLot()." existe déjà pour la promotion ".$promotion->getLibelle()."."],
                    Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $home= new Home();
            $home
                ->setPromotion($promotion)         
                ->setAgency($agency)
            ;         
            $this->add($home, $item, $type);
        }
        $this->em->flush();
    }

    /**
     * Fonction Add
     * @param Home $home
     * @param object $data
     * @param HomeType $type
     * @return void
     */
    public function add(Home $home, object $data, HomeType $type) {
        $home
            ->setType($type)
            ->setIlot(isset($data->ilot) ? $data->ilot : null)
            ->setLot(isset($data->lot) ? $data->lot : null)
            ->setMontant(isset($data->montant) ? $data->montant : 0)
            ->setSuperficie(isset($data->superficie) ? $data->superficie : 0)
            ->setPhotoUuid(isset($data->photoUuid) ? $data->photoUuid : null)
            ->setFolderUuid(isset($data->folderUuid) ? $data->folderUuid : null)
            ->setLabel(isset($data->label) ? $data->label : null)
        ;
        $this->em->persist($home);
    }

    /**
     * Supprimer une maison
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi("Vous n'etes pas autorisé a supprimer cette maison.",
                ['msg' => "Vous n'etes pas autorisé a supprimer cette maison."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        /** @var Home $home */
        $home = $this->homeRepository->findOneByUuid($uuid);
        /** @var OptionHouse $option */
        $option = $this->optionHouseRepository->findOneBy(['home' => $home]);
        if ($option) {
            throw new ExceptionApi("Vous ne pouvez supprimer cette maison cas elle a fait l'objet d'une ouverture de dossier.",
                ['msg' => "Vous ne pouvez supprimer cette maison cas elle a fait l'objet d'une ouverture de dossier."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->remove($home);
        $this->em->flush();
    }

    /**
     * Upload d'image
     * @param object $data
     * @param mixed $entity
     * @return void
     */
    public function upload(object $data, $entity)
    {
        if(count($data->files) === 0 ){
            if($entity->getPhoto()){
                $src = $entity->getPhoto()->getSrc();
                $entity->setPhoto(null);
                $file = $this->fileRepository->findOneBySrc($src);
                $path = __DIR__ . '/../../../public/' . $entity->getFolderPath() . $src;
                if (file_exists($path)) 
                @unlink($path);
                $this->em->remove($file);
            }
        }
        if (isset($data->files) && $data->files) {
            foreach ($data->files as $item) {
                $this->uploaderManager->create($item, $entity);
            }
        }
    }

    /**
     * @param Home $home
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(Home $home, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $home->setFolder(null);
        } else {
            $home->setFolderUuid($folderUuid);
        }
    }

    /**
     * Validation
     * @param object $data
     * @param Agency $agency
     * @param boolean $etat
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency, bool $etat)
    {
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.", ["msg" => "Vous n'avez pas accès à cette ressource."],
            Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $check = $this->promotionRepository->findOneByUuid($data->promotion);
        if (!$check) {
            throw new ExceptionApi("Cette promotion est introuvable.", ["msg" => "Cette promotion est introuvable."],
            Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($etat === false) {
            if (empty($data->maisons)) {
                throw new ExceptionApi("Vous ne pouvez effectuer d'enrégistrement de maison sans préciser les ligne d'enregistrement.", 
                ["msg" => "Vous ne pouvez effectuer d'enrégistrement de maison sans préciser les ligne d'enregistrement."],
                    Response::HTTP_UNPROCESSABLE_ENTITY);
            }        
            foreach ($data->maisons as $maison) {
                $home = $this->homeRepository->findOneBy(['lot' => $maison->lot, 'promotion' => $check, 'agency' => $agency]);
                if ($home) {
                    throw new ExceptionApi("Une maison avec le N° de Lot .".$home->getLot()." existe déjà.", ["msg" => "Une maison avec le N° de Lot .".$home->getLot()." existe déjà."],
                        Response::HTTP_UNPROCESSABLE_ENTITY);
                }
            }
        }
        if ($etat === true) {
            if (empty($data)) {
                throw new ExceptionApi("Vous ne pouvez effectuer d'enrégistrement de maison sans préciser les ligne d'enregistrement.", 
                ["msg" => "Vous ne pouvez effectuer d'enrégistrement de maison sans préciser les ligne d'enregistrement."],
                    Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
    }
}