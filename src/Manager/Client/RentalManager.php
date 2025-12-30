<?php

namespace App\Manager\Client;

use App\Entity\Extra\File;
use App\Entity\Admin\Agency;
use App\Entity\Client\BlockHouse;
use App\Entity\Client\House;
use App\Entity\Client\Rental;
use App\Exception\ExceptionApi;
use App\Manager\Extra\UploaderManager;
use App\Repository\Client\BlockHouseRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\FileRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\RentalRepository;
use Symfony\Component\HttpFoundation\Response;

class RentalManager
{
    private $em;
    private $fileRepository;
    private $blockRepository;
    private $houseRepository;
    private $uploaderManager;
    private $rentalRepository;
    public function __construct(
        EntityManagerInterface $em,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        HouseRepository $houseRepository,
        RentalRepository $rentalRepository,
        BlockHouseRepository $blockRepository
    ) {
        $this->em = $em;
        $this->fileRepository = $fileRepository;
        $this->blockRepository = $blockRepository;
        $this->uploaderManager = $uploaderManager;
        $this->houseRepository = $houseRepository;
        $this->rentalRepository = $rentalRepository;
    }

    public function create(object $data, Agency $agency)
    {
        /** @var House $house */
        $house = $this->houseRepository->findOneByUuid($data->house);
        $this->checkRequirements($data, $house, $agency);
        $rental = new Rental();
        $rental
            ->setAgency($agency)
            ->setHouse($house)
            ->setEtat(Rental::ETAT['DISPONIBLE'])
            ->setFolderUuid($data->folderUuid);
        $this->add($data, $rental);
        $this->em->persist($rental);
        $this->upload($data, $rental, $agency);
        $this->em->flush();
        return $rental;
    }

    public function addBlock(object $data, Agency $agency)
    {
        /** @var House $house */
        $house = $this->houseRepository->findOneByUuid($data->house);
        $block = $this->blockRepository->findOneByUuid($data->block);
        if (!empty($data->rentals)) {
            foreach ($data->rentals as $item) {
                $rental = new Rental();
                $rental
                    ->setAgency($agency)
                    ->setHouse($house)
                    ->setBlockHouse($block)  // Associer au bloc correspondant
                    ->setType($item->type)
                    ->setPasPorte($item->pasPorte)
                    ->setPorte($item->porte)
                    ->setMontant($item->montant)
                    ->setCharge($item->charge)
                    ->setTotal($item->total)
                    ->setPiece($item->piece)
                    ->setEtat(Rental::ETAT['DISPONIBLE'])
                    ->setSuperficie($item->superficie);
                $this->em->persist($rental);
            }
        }
        $this->em->flush();
        return $rental;
    }

    public function import(object $data, Agency $agency)
    {
        foreach ($data as $item) {
            /** @var House $house */
            $house = $this->houseRepository->findOneByUuid($item->house);
            $this->checkRequirements($item, $house, $agency);
            $rental = new Rental();
            $rental
                ->setAgency($agency)
                ->setHouse($house)
                ->setEtat(Rental::ETAT['DISPONIBLE'])
                ->setFolderUuid(isset($item->folderUuid) ? $item->folderUuid : null);
            $this->add($item, $rental);
            $this->em->persist($rental);
        }
        $this->em->flush();
    }
    /**
     * Crée un tableau de locatives avec prise en compte des blocs
     * 
     * @param House $house
     * @param object $data
     * @param Agency $agency
     * @param array $blockMap Mapping des indices de blocs vers leurs libellés
     * @return void
     */
    public function createArrayWithBlocks(House $house, object $data, Agency $agency, BlockHouse $block): void
    {
        if (!empty($data->rentals)) {
            foreach ($data->rentals as $item) {
                $rental = new Rental();
                $rental
                    ->setAgency($agency)
                    ->setHouse($house)
                    ->setBlockHouse($block)  // Associer au bloc correspondant
                    ->setType($item->type)
                    ->setPasPorte($item->pasPorte)
                    ->setPorte($item->porte)
                    ->setMontant($item->montant)
                    ->setCharge($item->charge)
                    ->setTotal($item->total)
                    ->setPiece($item->piece)
                    ->setSuperficie($item->superficie);

                // if (isset($item->niveau)) {
                //     $rental->setNiveau($item->niveau);
                // }

                $this->em->persist($rental);
            }
        }
    }

    public function createArray(House $house, object $data, Agency $agency)
    {
        $this->checkRequirements($data, $house, $agency);
        foreach ($data->rentals as $item) {
            $rental = new Rental();
            $rental
                ->setAgency($agency)
                ->setHouse($house)
                ->setEtat(Rental::ETAT['DISPONIBLE']);
            $this->add($item, $rental);
        }
    }

    public function add(object $item, Rental $rental)
    {
        $rental
            ->setType($item->type)
            ->setPorte($item->porte)
            ->setEtage(isset($item->etage) ? $item->etage : null)
            ->setPasPorte(isset($item->pasPorte) ? $item->pasPorte : null)
            ->setSuperficie(isset($item->superficie) ? $item->superficie : null)
            ->setPiece($item->piece)
            ->setMontant($item->montant)
            ->setCharge($item->charge)
            // ->setEtage($item->niveau)
            ->setTotal($item->montant + $item->charge);
        $this->em->persist($rental);
    }

    public function update(object $data, string $uuid)
    {
        /** @var Rental $rental */
        $rental = $this->rentalRepository->findOneByUuid($uuid);
        $folderUuid = $rental->getFolder() ? $rental->getFolder()->getUuid() : null;
        $this->add($data, $rental);
        $rental->setFolderUuid($data->folderUuid);
        $this->upload($data, $rental, $rental->getAgency());
        if (count($data->folders) > 0) {
            // supprimer des fichiers dans le dossier de la locative
            foreach ($data->folders as $item) {
                /** @var File $file */
                $file = $this->fileRepository->findOneByUuid($item->uuid);
                $this->uploaderManager->deleteFile($item->path);
                $this->em->remove($file);
            }
        } else {
            if ($folderUuid) {
                // suppression complet du dossier r de la locative
                $this->deleteFolder($rental, $data, $folderUuid);
            } else {
                // pas de suppression donc liaison du dossier r de la locative
                if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                    $rental->setFolderUuid($data->folderUuid);
                }
            }
        }
        $this->em->persist($rental);
        $this->em->flush();
        return $rental;
    }

    public function deleteFolder(Rental $rental, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $rental->setFolder(null);
        } else {
            $rental->setFolderUuid($folderUuid);
        }
    }

    public function delete(string $uuid)
    {
        /** @var Rental $rental */
        $rental = $this->rentalRepository->findOneByUuid($uuid);
        if ($rental) {
            $this->em->remove($rental);
            $this->em->flush();
        } else {
            throw new ExceptionApi(
                "La locative que vous essayez de supprimer n'existe pas.",
                ['msg' => "La locative que vous essayez de supprimer n'existe pas."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function upload($data, $entity, $agency)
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

    public function checkRequirements(object $data, House $house, Agency $agency)
    {
        $libelle = "";
        $tab = [];
        $i = 0;
        if (!empty($data->rentals)) {
            foreach ($data->rentals as $item) {
                $tab[] = $item->porte;
            }
        } else {
            $tab[] = $data->porte;
        }
        foreach ($tab as $item) {
            /** @var Rental $check */
            $check = $this->rentalRepository->findOneBy(['house' => $house, 'porte' => $item, 'agency' => $agency]);
            if ($check) {
                $point = ($i === count($tab)) ? "" : ", ";
                $libelle .= $check->getPorte() . $point;
                $i++;
            }
        }
        /** @var Rental[] $checks */
        $checks = $this->rentalRepository->findBy(['house' => $house, 'porte' => $tab, 'agency' => $agency]);
        if ($checks) {
            throw new ExceptionApi(
                "Il existe déjà une locative avec le N° de porte $libelle.",
                ['msg' => "Il existe déjà une locative avec le N° de porte $libelle."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
