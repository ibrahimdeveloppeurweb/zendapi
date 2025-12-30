<?php

namespace App\Manager\Client;

use App\Entity\Client\Home;
use App\Entity\Client\Plan;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Offre;
use App\Entity\Client\Gallery;
use App\Entity\Client\Building;
use App\Entity\Client\HomeType;
use App\Exception\ExceptionApi;
use App\Entity\Client\Promotion;
use App\Entity\Client\OffreParent;
use App\Manager\Extra\UploaderManager;
use App\Repository\Extra\FileRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\HomeRepository;
use App\Repository\Client\HomeTypeRepository;
use App\Repository\Client\PromotionRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class PromotionManager
{
    private $em;
    /** @var User */
    private $user;
    private $fileRepository;
    private $homeRepository;
    private $uploaderManager;
    private $homeTypeRepository;
    private $promotionRepository;
    public function __construct(
        EntityManagerInterface $em,
        FileRepository $fileRepository,
        HomeRepository $homeRepository,
        UploaderManager $uploaderManager,
        TokenStorageInterface $tokenStorage,
        HomeTypeRepository $homeTypeRepository,
        PromotionRepository $promotionRepository
    ) {
        $this->em = $em;
        $this->fileRepository = $fileRepository;
        $this->homeRepository = $homeRepository;
        $this->uploaderManager = $uploaderManager;
        $this->homeTypeRepository = $homeTypeRepository;
        $this->promotionRepository = $promotionRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Ajouter une promotion
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Promotion
     */
    public function create(object $data, Agency $agency): Promotion
    {
        $this->checkRequirements($data, $agency, false);
        $promotion = new Promotion();
        $promotion
            ->setAgency($agency)
            ->setFolderUuid($data->folderUuid)
        ;
        if (isset($data->parent)) {
           $parent = $this->promotionRepository->findOneByUuid($data->parent);
           $promotion->setParent($parent);
        }
        $this->add($promotion, $data);
        $this->em->persist($promotion);
        if(isset($data->isOffre) && $data->isOffre && $data->isOffre === 'OUI'){
            $parent = $promotion->getOffreParent() ? $promotion->getOffreParent() : new OffreParent();
            $parent->setAgency($agency);
            $parent->setType('PROMOTION');
            $parent->setPromotion($promotion);
            $this->em->persist($parent);
        }
        
        // De type A ajout des maisons
        foreach ($data->homes as $item) {
            /** @var HomeType $type */
            $type = $this->homeTypeRepository->findOneByUuid($item->type);
            $home = new Home();
            $home
                ->setAgency($agency)
                ->setPromotion($promotion)
                ->setType($type)
                ->setIlot($item->ilot)
                ->setLot($item->lot)
                ->setMontant($item->montant)
                ->setSuperficie($item->superficie)
                ->setFolderUuid($data->folderUuid)
            ;
            $this->em->persist($home);

            if(isset($data->isOffre) && $data->isOffre && $data->isOffre === 'OUI'){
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
        // De type C ajout des batiment ou immeuble
        foreach ($data->buildings as $row) {
            $building = new Building();
            $building
                ->setAgency($agency)
                ->setPromotion($promotion)
                ->setLibelle($row->libelle)
                ->setNiveau($row->niveau)
                ->setSuperficie($row->superficie)
            ;
            $this->em->persist($building);
        }
        $this->upload($data, $promotion);
        
        $this->em->flush();        
        return $promotion;
    }

    /**
     * Modifier une promotion
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Promotion
     */
    public function update(object $data, string $uuid, Agency $agency): Promotion
    {
        $this->checkRequirements($data, $agency, true);
        /** @var Promotion $promotion */
        $promotion = $this->promotionRepository->findOneByUuid($uuid);
        if (isset($data->parent)) {
            $parent = $this->promotionRepository->findOneByUuid($data->parent);
            $promotion->setParent($parent);
         }
        $folderUuid = $promotion->getFolder() ? $promotion->getFolder()->getUuid() : null; 
        $this->add($promotion, $data);
        $this->upload($data, $promotion);
        if (count($data->folders) > 0) {
            // supprimer des fichiers dans le dossier de la promotion
            foreach ($data->folders as $item) {
                $file = $this->fileRepository->findOneByUuid($item->uuid);
                $this->uploaderManager->deleteFile($item->path);
                $this->em->remove($file);
            }
        }else {
            if ($folderUuid) {
                // suppression complet du dossier de la promotion
                $this->deleteFolder($promotion, $data, $folderUuid);
            }else { 
                // pas de suppression donc liaison du dossier de la promotion
                if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                    $promotion->setFolderUuid($data->folderUuid);
                }
            }
        }
        $this->em->persist($promotion);
        $this->em->flush();       
        return $promotion;
    }

    /**
     * Supprimer un dossier
     * @param Promotion $promotion
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(Promotion $promotion, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $promotion->setFolder(null);
        }else {
            $promotion->setFolderUuid($folderUuid);
        }
    }

    /**
     * Importer une promotion
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function import($data, Agency $agency)
    {
        foreach ($data as $key => $item) {
            $this->checkRequirementsPromotion($item, $agency, $key);

            $check = $this->promotionRepository->findOneBy(['libelle' => $item->libelle, 'agency' => $agency]);
            if ($check) {
                throw new ExceptionApi("Une promotion immobilière portant ce nom ".$check->getLibelle()." existe déjà.",
                ['msg' => "Une promotion immobilière portant ce nom ".$check->getLibelle()." existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
            } 
            $promotion = new Promotion();
            $promotion->setAgency($agency);
            $this->add($promotion, $item);
            $this->em->persist($promotion);
        }
        $this->em->flush();  
    }

    /**
     * Supprimer une promotion
     * @param string $uuid
     * @param Agency $agency
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        /** @var Promotion $promotion */
        $promotion = $this->promotionRepository->findOneByUuid($uuid);
        if (!$promotion) {
            throw new ExceptionApi("La promotion est introuvable.",
                ['msg' => "La promotion est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($promotion && $promotion->getAgency()->getUuid() !== $agency->getUuid()) {
            throw new ExceptionApi("Vous n'etes pas autorisé a supprimé cette promotion.",
                ['msg' => "Vous n'etes pas autorisé a supprimé cette promotion."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        /** @var Home[] $homes */
        $homes = $this->homeRepository->findIndisponible($agency, $promotion);
        if($homes && count($homes) > 0) {
            throw new ExceptionApi("Désolé, vous ne pouvez supprimer cette promotion cas certains maisons / appartements, ont été réservé(s) ou vendu(s).",
                ['msg' => "Désolé, vous ne pouvez supprimer cette promotion cas certains maisons / appartements, ont été réservé(s) ou vendu(s)."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $this->em->remove($promotion);
        $this->em->flush();
    }

    /**
     * Add function
     * @param Promotion $promotion
     * @param object $data
     * @return void
     */
    public function add(Promotion $promotion, object $data)
    {
        $promotion
            ->setIsOffre(isset($data->isOffre) ? $data->isOffre : 'NON')
            ->setDateOffre(isset($data->dateOffre) ? new \DateTime($data->dateOffre) : null)
            ->setDate(isset($data->date) ? new \DateTime($data->date) : null)
            ->setLibelle($data->libelle)
            ->setEtat(isset($data->etat) ? Promotion::ETAT[$data->etat] : Promotion::ETAT['DISPONIBLE'])
            ->setType(isset($data->type) ? Promotion::TYPE[$data->type] : Promotion::TYPE['TYPE_A'])
            ->setSuperficie($data->superficie)
            ->setVille($data->ville)
            ->setCommune($data->commune)
            ->setQuartier($data->quartier)
            ->setLng(isset($data->lng) ? $data->lng : null)
            ->setLat(isset($data->lat) ? $data->lat : null)
            ->setSurfaceBati($data->surfaceBati)
            ->setMontantCr($data->montantCr)
            ->setMontantCc($data->montantCc)
            ->setMontantAdmin($data->montantAdmin)
            ->setMontantVrd($data->montantVrd)
        ;
    }

    /**
     * Uploader un ou plusieurs fichiers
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
        foreach ($data->files as $item) {
            $this->uploaderManager->create($item, $entity);
        }
    }

    /**
     * Validation
     * @param object $data
     * @param Agency $agency
     * @param boolean $etat
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirementsPromotion($data, Agency $agency, $i)
    {
        $i++;
        $check = $this->promotionRepository->findOneBy(['libelle' => $data->libelle, 'agency' => $agency]);
        if ($check) {
            throw new ExceptionApi("Une promotion immobilière portant ce nom existe déjà. : Ligne ". $i,
            ['msg' => "Une promotion immobilière portant ce nom existe déjà. : Ligne ". $i], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        
        if (!isset($data->libelle) || (isset($data->libelle) && !TypeVariable::is_not_null($data->libelle))) {
            throw new ExceptionApi("Veuillez renseigner le libellé de la promotion. : Ligne ". $i,
            ['msg' => "Veuillez renseigner le libellé de la promotion. : Ligne ". $i], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!isset($data->superficie) || (isset($data->superficie) && !TypeVariable::is_not_null($data->superficie))) {
            throw new ExceptionApi("Veuillez renseigner la superficie  de la promotion. : Ligne ". $i,
            ['msg' => "Veuillez renseigner la superficie de la promotion. : Ligne ". $i], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!isset($data->surfaceBati) || (isset($data->surfaceBati) && !TypeVariable::is_not_null($data->surfaceBati))) {
            throw new ExceptionApi("Veuillez renseigner la surface bati de la promotion. : Ligne ". $i,
            ['msg' => "Veuillez renseigner la surface bati de la promotion. : Ligne ". $i], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!isset($data->montantCr) || (isset($data->montantCr) && !TypeVariable::is_not_null($data->montantCr))) {
            throw new ExceptionApi("Veuillez renseigner le coût de revient de la promotion. : Ligne ". $i,
            ['msg' => "Veuillez renseigner le coût de revient de la promotion. : Ligne ". $i], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!isset($data->montantCc) || (isset($data->montantCc) && !TypeVariable::is_not_null($data->montantCc))) {
            throw new ExceptionApi("Veuillez renseigner le coût de construction  de la promotion. : Ligne ". $i,
            ['msg' => "Veuillez renseigner le coût de construction de la promotion. : Ligne ". $i], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!isset($data->montantVrd) || (isset($data->montantVrd) && !TypeVariable::is_not_null($data->montantVrd))) {
            throw new ExceptionApi("Veuillez renseigner le coût de construction VRD de la promotion. : Ligne ". $i,
            ['msg' => "Veuillez renseigner le coût de construction VRD de la promotion. : Ligne ". $i], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!isset($data->montantAdmin) || (isset($data->montantAdmin) && !TypeVariable::is_not_null($data->montantAdmin))) {
            throw new ExceptionApi("Veuillez renseigner le coût administratif  VRD de la promotion. : Ligne ". $i,
            ['msg' => "Veuillez renseigner le coût de administratif de la promotion. : Ligne ". $i], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!isset($data->date) || (isset($data->date) && !TypeVariable::is_not_null($data->date))) {
            throw new ExceptionApi("Veuillez renseigner la date de la promotion. : Ligne ". $i,
            ['msg' => "Veuillez renseigner le coût la date de la promotion. : Ligne ". $i], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!isset($data->ville) || (isset($data->ville) && !TypeVariable::is_not_null($data->ville))) {
            throw new ExceptionApi("Veuillez renseigner la ville de la promotion. : Ligne ". $i,
            ['msg' => "Veuillez renseigner le coût la ville de la promotion. : Ligne ". $i], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!isset($data->commune) || (isset($data->commune) && !TypeVariable::is_not_null($data->commune))) {
            throw new ExceptionApi("Veuillez renseigner la commune de la promotion. : Ligne ". $i,
            ['msg' => "Veuillez renseigner le coût la commune de la promotion. : Ligne ". $i], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!isset($data->quartier) || (isset($data->quartier) && !TypeVariable::is_not_null($data->quartier))) {
            throw new ExceptionApi("Veuillez renseigner le quartier de la promotion. : Ligne ". $i,
            ['msg' => "Veuillez renseigner le coût le quartier de la promotion. : Ligne ". $i], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!isset($data->type) || (isset($data->type) && !TypeVariable::is_not_null($data->type))) {
            throw new ExceptionApi("Veuillez renseigner le type de la promotion. : Ligne ". $i,
            ['msg' => "Veuillez renseigner le coût le type de la promotion. : Ligne ". $i], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

    }

    /**
     * Validation
     * @param object $data
     * @param Agency $agency
     * @param boolean $etat
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency, bool $etat)
    {
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.",
            ['msg' => "Vous n'avez pas accès à cette ressource."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if($etat === false){
            $check = $this->promotionRepository->findOneBy(['libelle' => $data->libelle, 'agency' => $agency]);
            if ($check) {
                throw new ExceptionApi("Une promotion immobilière portant ce nom existe déjà.",
                ['msg' => 'Une promotion immobilière portant ce nom existe déjà.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            // if ($data->type === "TYPE_A" && empty($data->homes) && count($data->homes) <= 0) {
            //     throw new ExceptionApi("Vous devez obligatoirement définir des maisons.", ['msg' => "Vous devez obligatoirement définir des maisons."], Response::HTTP_UNPROCESSABLE_ENTITY);
            // }
            if ($data->type === 'TYPE_B' && empty($data->buildings) && count($data->buildings) <= 0) {
                throw new ExceptionApi("Vous devez obligatoirement définir des bâtiments ou immeuble.", ["msg" => "Vous devez obligatoirement définir des bâtiments ou immeuble."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
    }
}