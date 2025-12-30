<?php

namespace App\Manager\Client;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Attribuate;
use App\Entity\Client\BlockHouse;
use App\Entity\Client\House;
use App\Entity\Client\Offre;
use App\Exception\ExceptionApi;
use App\Manager\Client\RentalManager;
use App\Manager\Extra\UploaderManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\AttribuateRepository;
use App\Repository\Client\HomeTypeRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\FileRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\TypeBienRepository;
use Symfony\Component\HttpFoundation\Response;


class HouseManager
{
    private $em;
    private $rentalManager;
    private $userRepository;
    private $fileRepository;
    private $houseRepository;
    private $uploaderManager;
    private $ownerRepository;
    private $attribuateRepository;
    private $typeBienRepository;
    public function __construct(
        EntityManagerInterface $em,
        RentalManager $rentalManager,
        UserRepository $userRepository,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        HouseRepository $houseRepository,
        OwnerRepository $ownerRepository,
        AttribuateRepository $attribuateRepository,
        TypeBienRepository $typeBienRepository
    ) {
        $this->em = $em;
        $this->rentalManager = $rentalManager;
        $this->userRepository = $userRepository;
        $this->fileRepository = $fileRepository;
        $this->houseRepository = $houseRepository;
        $this->uploaderManager = $uploaderManager;
        $this->ownerRepository = $ownerRepository;
        $this->attribuateRepository = $attribuateRepository;
        $this->typeBienRepository = $typeBienRepository;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return House
     */
    public function create(object $data, Agency $agency): House
    {

        $this->checkRequirements($data, $agency);
        $owner = $this->ownerRepository->findOneByUuid($data->owner_id);
        $house = new House();
        $house
            ->setAgency($agency)
            ->setOwner($owner)
            ->setIsBlock(isset($data->isBlock) ? $data->isBlock : false)
            ->setNbrLocative($data->disponible === 'LOCATION' ? $data->nbrLocative : null)
            ->setDateApprobation((!empty($data->approuve) && $data->approuve) ? new \DateTime($data->dateApprobation) : null)
            ->setFolderUuid($data->folderUuid)
        ;
        $this->add($house, $data);

        if (isset($data->users)) {
            foreach ($data->users as $item) {
                $user = $this->userRepository->findOneByUuid($item->uuid);
                $attri = new Attribuate();
                $attri
                    ->setUser($user)
                    ->setHouse($house)
                    ->setAgency($agency)
                ;
                $this->em->persist($attri);
            }
        }
        $this->em->persist($house);
        // Gestion des blocs de maison si mode bloc activé
        if (isset($data->isBlock) && $data->isBlock === true && isset($data->blocks) && count($data->blocks) > 0) {
            foreach ($data->blocks as $blockData) {
                $block = new BlockHouse();
                $block
                    ->setLibelle($blockData->libelle)
                    ->setType($blockData->type)
                    ->setLoyer($blockData->montant)
                    ->setCharge($blockData->charge)
                    ->setNbLocatives($blockData->nbrLocative)
                    ->setNbPieces($blockData->piece)
                    ->setHouse($house);

                $this->em->persist($block);
            }

            // Si les locations sont déjà définies, nous les associons à leurs blocs respectifs
            if (!empty($data->rentals) && count($data->rentals) > 0) {
                // Créer une map des blocs par index pour pouvoir les retrouver facilement
                $blockMap = [];
                $i = 0;
                foreach ($data->blocks as $blockIndex => $blockData) {
                    $blockMap[$i] = $blockData->libelle;
                    $i++;
                }

                // Modification de la création des locatives pour prendre en compte les blocs
                $this->rentalManager->createArrayWithBlocks($house, $data, $agency, $block);
            }
        } else {
            // Comportement existant pour les locatives sans bloc
            if (!empty($data->rentals) && count($data->rentals) > 0) {
                $this->rentalManager->createArray($house, $data, $agency);
            }
        }

        $this->upload($data, $house, $agency);
        $this->em->flush();
        return $house;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return House
     */
    public function attribution(object $data, Agency $agency)
    {
        if (isset($data->users) && count($data->users) <= 0) {
            throw new ExceptionApi(
                'Veuillez selectionner au moins un agent.',
                ['msg' => 'Veuillez selectionner au moins un agent.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        foreach ($data->house as $key) {
            $house = $this->houseRepository->findOneByUuid($key);
            if (isset($data->users)) {
                foreach ($data->users as $item) {
                    $user = $this->userRepository->findOneByUuid($item->uuid);
                    $attri = new Attribuate();
                    $attri
                        ->setUser($user)
                        ->setHouse($house)
                        ->setAgency($agency)
                    ;
                    $this->em->persist($attri);
                }
            }
        }
        $this->em->flush();
        return $house;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return House
     */
    public function retirer(object $data, Agency $agency)
    {
        $house = $this->houseRepository->findOneByUuid($data->house);
        if (isset($data->users) && count($data->users) <= 0) {
            throw new ExceptionApi(
                'Veuillez selectionner au moins un agent.',
                ['msg' => 'Veuillez selectionner au moins un agent.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (isset($data->users)) {
            foreach ($data->users as $item) {
                if ($item->checked == true) {
                    $attri = $this->attribuateRepository->findOneByUuid($item->uuid);
                    $this->em->remove($attri);
                }
            }
        }
        $this->em->flush();
        return $house;
    }


    /**
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function import(object $data, Agency $agency)
    {
        foreach ($data as $item) {
            /** @var ?Owner $owner */
            $owner = $this->ownerRepository->findOneByUuid($item->owner);
            /** @var House $check */
            $check = $this->houseRepository->findOneBy(['agency' => $agency, 'nom' => $item->nom, 'owner' => $owner]);
            if ($check) {
                throw new ExceptionApi(
                    'Un bien de ce nom existe déjà.',
                    ['msg' => 'Un bien de ce nom existe déjà.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            $house = new House();
            $house
                ->setAgency($agency)
                ->setOwner($owner)
            ;
            $this->add($house, $item);
            $this->em->persist($house);
        }
        $this->em->flush();
    }

    /**
     * @param object $data
     * @param string $house
     * @return House
     */
    public function update(object $data, string $house): House
    {
        /** @var House $house */
        $house = $this->houseRepository->findOneByUuid($house);
        $folderUuid = $house->getFolder() ? $house->getFolder()->getUuid() : null;
        $this->add($house, $data);
        $this->upload($data, $house, $house->getAgency());
        if (count($data->folders) > 0) {
            // supprimer des fichiers dans le dossier du bien
            foreach ($data->folders as $item) {
                $file = $this->fileRepository->findOneByUuid($item->uuid);
                $this->uploaderManager->deleteFile($item->path);
                $this->em->remove($file);
            }
        } else {
            if ($folderUuid) {
                // suppression complet du dossier du bien
                $this->deleteFolder($house, $data, $folderUuid);
            } else {
                // pas de suppression donc liaison du dossier au bien
                if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                    $house->setFolderUuid($data->folderUuid);
                }
            }
        }
        $this->em->persist($house);
        $this->em->flush();
        return $house;
    }

    /**
     * @param string $uuid
     * @param Agency $agency
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        /** @var House $house */
        $house = $this->houseRepository->findOneByUuid($uuid);
        if ($house && $house->getAgency()->getUuid() === $agency->getUuid()) {
            $mandate = $house->getMandate();
            if ($mandate) {
                $this->em->remove($mandate);
            }
            // dddddd
            $this->em->remove($house);
            $this->em->flush();
        } else {
            throw new ExceptionApi(
                "Vous n'etes pas autorisé a supprimé ce bien.",
                ['msg' => "Vous n'etes pas autorisé a supprimé ce bien."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    /**
     * @param House $house
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(House $house, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $house->setFolder(null);
        } else {
            $house->setFolderUuid($folderUuid);
        }
    }

    /**
     * @param object $data
     * @param [type] $entity
     * @return void
     */
    public function upload(object $data, $entity)
    {
        if (count($data->files) === 0) {
            if ($entity->getPhoto()) {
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
     * @param House $house
     * @param object $data
     * @return void
     */

    public function add(House $house, object $data)
    {

        if (isset($data->typeBien) && $data->typeBien) {
            $typeBien = $this->typeBienRepository->findOneByUuid($data->typeBien);
        }
        $house
            ->setNom($data->nom)
            ->setType($data->type)
            ->setAutreType(isset($data->autreType) ? $data->autreType : null)
            ->setDisponible($data->disponible)
            ->setVille($data->ville)
            ->setCommune($data->commune)
            ->setDescription(isset($data->description) ? $data->description : null)
            ->setQuartier($data->quartier)
            ->setLng(isset($data->lng) ? $data->lng : null)
            ->setLat(isset($data->lat) ? $data->lat : null)
            ->setLot(isset($data->lot) ? $data->lot : null)
            ->setIlot(isset($data->ilot) ? $data->ilot : null)
            // ->setIsOffre(isset($data->isOffre) ? $data->isOffre : 'NON')
            // ->setDateOffre(isset($data->dateOffre) ? new \DateTime($data->dateOffre) : null)
            ->setDomaine(isset($data->disponible) && TypeVariable::is_not_null($data->disponible) && $data->disponible === 'VENTE' ? $data->domaine : null)
            ->setEtat(isset($data->disponible) && TypeVariable::is_not_null($data->disponible) && $data->disponible === 'VENTE' ? House::ETAT['DISPONIBLE'] : null)
            ->setNumTitre(isset($data->titre) && TypeVariable::is_not_null($data->titre) && $data->titre === true ? $data->numTitre : null)
            ->setOptionTitre(isset($data->titre) && TypeVariable::is_not_null($data->titre) && $data->titre === true ? $data->optionTitre : null)
            ->setVillage(isset($data->village) ? $data->village : null)
            ->setApprouve(isset($data->disponible) && $data->disponible === 'VENTE' ? $data->approuve : null)
            ->setNumApprobation(isset($data->approuve) && TypeVariable::is_not_null($data->approuve) ? $data->numApprobation : null)
            ->setSuperficie(isset($data->superficie) && TypeVariable::is_not_null($data->superficie) ? $data->superficie : null)
            ->setDistanceEau(isset($data->distanceEau) && TypeVariable::is_not_null($data->distanceEau) ? $data->distanceEau : null)
            ->setDistanceRoute(isset($data->bordureVoie) && TypeVariable::is_not_null($data->bordureVoie) ? $data->distanceRoute : null)
            ->setHauteur(isset($data->hauteur) ? $data->hauteur : null)
            ->setAltitude(isset($data->altitude) ? $data->altitude : null)
            ->setNumerotation(isset($data->disponible) && TypeVariable::is_not_null($data->disponible) && $data->disponible === 'LOCATION' ? $data->numerotation : null)
            ->setNbrParking(isset($data->disponible) && TypeVariable::is_not_null($data->disponible) && $data->disponible === 'VENTE' ? $data->nbrParking : null)
            ->setNbrNiveau(isset($data->disponible) && TypeVariable::is_not_null($data->disponible) && $data->disponible === 'VENTE' ? $data->nbrNiveau : null)
            ->setSalleEau(isset($data->salleEau) ? $data->salleEau : 0)
            ->setAngle(isset($data->angle) ? $data->angle : false)
            ->setPresEau(isset($data->presEau) ? $data->presEau : false)
            ->setTerreFerme(isset($data->terreFerme) ? $data->terreFerme : false)
            ->setBornage(isset($data->disponible) && TypeVariable::is_not_null($data->disponible) && $data->disponible === 'VENTE' ? $data->bornage : null)
            ->setPiedsEau(isset($data->piedsEau) ? $data->piedsEau : false)
            ->setBordureVoie(isset($data->bordureVoie) ? $data->bordureVoie : false)
            ->setBasFond(isset($data->basFond) ? $data->basFond : false)
            ->setEcole(isset($data->ecole) ? $data->ecole : false)
            ->setMarche(isset($data->marche) ? $data->marche : false)
            ->setTitre(isset($data->disponible) && TypeVariable::is_not_null($data->disponible) && $data->disponible === 'VENTE' ? $data->titre : null)
            ->setViabilisation(isset($data->disponible) && TypeVariable::is_not_null($data->disponible) && $data->disponible === 'VENTE' ? $data->viabilisation : null)
            ->setPiscine(isset($data->disponible) && TypeVariable::is_not_null($data->disponible) && $data->disponible === 'VENTE' ? $data->piscine : null)
            ->setJardin(isset($data->disponible) && TypeVariable::is_not_null($data->disponible) && $data->disponible === 'VENTE' ? $data->jardin : null)
            ->setValeur(isset($data->valeur) ? $data->valeur : 0)
            ->setNbrPiece(isset($data->nbrPiece) ? $data->nbrPiece : null)
            ->setUpdatedAt(new \DateTime())
            ->setNumCie(isset($data->numCie) ? $data->numCie : null)
            ->setNumSodeci(isset($data->numSodeci) ? $data->numSodeci : null)
            ->setTypeBien(isset($typeBien) ? $typeBien : null)
        ;
        // if($data->isOffre === 'OUI'){
        //     $offre = $house->getOffre() ? $house->getOffre() : new Offre();
        //     $offre
        //         ->setType('LOTISSEMENT')
        //         ->setHouse($house)
        //         ->setAgency($house->getAgency())
        //     ;
        //     $this->em->persist($offre);
        //     $this->em->persist($house);
        // }
        return $house;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency)
    {
        /** @var Owner $owner */
        $owner = $this->ownerRepository->findOneByUuid($data->owner_id);
        if (!$owner) {
            throw new ExceptionApi(
                'Ce propriétaire n\'existe pas.',
                ['msg' => 'Ce propriétaire n\'existe pas.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($owner->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous ne pouvez pas avoir accès aux données de ce propriétaire.",
                ["msg" => "Vous ne pouvez pas avoir accès aux données de ce propriétaire."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        /** @var House $check */
        $check = $this->houseRepository->findOneBy(['agency' => $agency, 'nom' => $data->nom, 'owner' => $owner]);
        if ($check) {
            throw new ExceptionApi(
                'Un bien de ce nom existe déjà.',
                ['msg' => 'Un bien de ce nom existe déjà.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
