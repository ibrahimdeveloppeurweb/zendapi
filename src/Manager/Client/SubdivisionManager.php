<?php

namespace App\Manager\Client;

use App\Entity\Admin\Agency;
use App\Entity\Client\Data;
use App\Entity\Client\Lot;
use App\Entity\Client\Islet;
use App\Entity\Client\Offre;
use App\Exception\ExceptionApi;
use App\Entity\Client\Subdivision;
use App\Manager\Extra\UploaderManager;
use App\Repository\Client\DataRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\FileRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\SubdivisionRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class SubdivisionManager
{
    private $em;
    /** @var User */
    private $user;
    private $dataRepository;
    private $fileRepository;
    private $uploaderManager;
    private $subdivisionRepository;
    public function __construct(
        EntityManagerInterface $em,
        DataRepository $dataRepository,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        TokenStorageInterface $tokenStorage,
        SubdivisionRepository $subdivisionRepository
    )
    {
        $this->em = $em;
        $this->dataRepository = $dataRepository;
        $this->fileRepository = $fileRepository;
        $this->uploaderManager = $uploaderManager;
        $this->subdivisionRepository = $subdivisionRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, Agency $agency) {
        $this->checkRequirements($data, $agency, false);
        $subdivision = new Subdivision();
        $subdivision
            ->setAgency($agency)
            ->setFolderUuid($data->folderUuid)
        ;
        $this->add($subdivision, $data);
        $this->em->persist($subdivision);

        $numLot = 0;
        foreach ($data->islets as $ilot) {
            $islet = new Islet();
            $islet
                ->setSubdivision($subdivision)
                ->setAgency($agency)
                ->setNumero($ilot->numero)
                ->setSuperficie($ilot->superficieI)
                ->setEspace($ilot->espace)
            ;
            $this->em->persist($islet);
            for ($i=1; $i <= $ilot->nbrLot; $i++) {
                $numLot++;
                $lot = new Lot();
                $lot
                    ->setIslet($islet)
                    ->setAgency($agency)
                    ->setNumero($numLot)
                    ->setEspace($ilot->espace)
                    ->setEtat($ilot->espace === false ? Lot::ETAT['DISPONIBLE'] : Lot::ETAT['INDISPONIBLE'])
                    ->setSuperficie($ilot->superficie)
                    ->setMontant($ilot->espace === false ? $ilot->montant : 0)
                ;
                $this->em->persist($lot);
            }
        }
        
        $this->upload($data, $subdivision);
        $this->em->flush();        
        return $subdivision;
    }

    public function data(Object $data, Agency $agency) {
        $subdivision = $this->subdivisionRepository->findOneByUuid($data->entity);
        foreach ($data->coordonnees as $key => $item) {
            $data = new Data();
            $data
                ->setAgency($agency)
                ->setLat($item->lat)
                ->setLng($item->lng)
                ->setSubdivision($subdivision)
                ->setPoint($item->point)
            ;
            $this->em->persist($data);
        }
        
        $this->em->flush();        
        return $subdivision;
    }

    public function update($data, $subdivision, Agency $agency) 
    {
        $this->checkRequirements($data, $agency, true);
        /** @var Subdivision $subdivision */
        $subdivision = $this->subdivisionRepository->findOneByUuid($subdivision);
        $folderUuid = $subdivision->getFolder() ? $subdivision->getFolder()->getUuid() : null; 
        $this->add($subdivision, $data);
        $this->upload($data, $subdivision);
        if (count($data->folders) > 0) {
            // supprimer des fichiers dans le dossier de la lotissement
            foreach ($data->folders as $item) {
                $file = $this->fileRepository->findOneByUuid($item->uuid);
                $this->uploaderManager->deleteFile($item->path);
                $this->em->remove($file);
            }
        }else {
            if ($folderUuid) {
                // suppression complet du dossier de la lotissement
                $this->deleteFolder($subdivision, $data, $folderUuid);
            }else { 
                // pas de suppression donc liaison du dossier de la lotissement
                if (isset($data->folderUuid) && $data->folderUuid !==null && $data->folderUuid !== "DELETE") {
                    $subdivision->setFolderUuid($data->folderUuid);
                }
            }
        }
        $this->em->persist($subdivision);
        $this->em->flush();
        return $subdivision;
    }

    public function deleteFolder($subdivision, $data, $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $subdivision->setFolder(null);
        }else {
            $subdivision->setFolderUuid($folderUuid);
        }
    }

    public function delete($subdivision, Agency $agency)
    {
        $subdivision = $this->subdivisionRepository->findOneByUuid($subdivision);
        if ($subdivision && $subdivision->getAgency()->getUuid() === $agency->getUuid()) {
            $this->em->remove($subdivision);
            $this->em->flush();
        } else {
            throw new ExceptionApi("Vous n'etes pas autorisé a supprimé ce lotissement.",
                ['msg' => "Vous n'etes pas autorisé a supprimé ce lotissement."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function import($data, Agency $agency) {
        foreach ($data as $item) {
            $check = $this->subdivisionRepository->findOneBy(['nom' => $item->nom, 'agency' => $agency]);
            if ($check) {
                throw new ExceptionApi("Un lotissement portant le nom ".$item->nom." existe déjà.",
                ['msg' => "Un lotissement portant le nom ".$item->nom." existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $subdivision = new Subdivision();
            $subdivision->setAgency($agency);
            $this->add($subdivision, $item);
            $this->em->persist($subdivision);
        }
        $this->em->flush();
    }

    public function add($subdivision, $data) {
        $subdivision
            ->setDate(new \DateTime($data->date))
            ->setNom($data->nom)
            ->setIsOffre(isset($data->isOffre) ? $data->isOffre : 'NON')
            ->setDateOffre(isset($data->dateOffre) ? new \DateTime($data->dateOffre) : null)
            ->setType(isset($data->type) ? Subdivision::TYPE[$data->type] : null)
            ->setEtat(isset($data->etat) ? Subdivision::ETAT[$data->etat] : Subdivision::ETAT['DISPONIBLE'])
            ->setVille($data->ville)
            ->setCommune($data->commune)
            ->setQuartier($data->quartier)
            ->setLng(isset($data->lng) ? $data->lng : null)
            ->setLat(isset($data->lat) ? $data->lat : null)
            ->setHectare(isset($data->hectare) ? $data->hectare : null)
            ->setAre(isset($data->are) ? $data->are : null)
            ->setCentiare(isset($data->centiare) ? $data->centiare : null)
            ->setFolderUuid(isset($data->folderUuid) ? $data->folderUuid : null)
        ;
        if($data->isOffre === 'OUI'){
            $offre = $subdivision->getOffre() ? $subdivision->getOffre() : new Offre();
            $offre
                ->setType('LOTISSEMENT')
                ->setSubdivision($subdivision)
                ->setAgency($subdivision->getAgency())
            ;
            $this->em->persist($offre);
            $this->em->persist($subdivision);
        }
    }

    public function upload($data, $entity)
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
    
    public function checkRequirements($data, Agency $agency, $etat)
    {
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.",
            ['msg' => 'Vous n\'avez pas accès à cette ressource.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($etat === false) {
            $check = $this->subdivisionRepository->findOneBy(['nom' => $data->nom, 'agency' => $agency]);
            if ($check) {
                throw new ExceptionApi("Un lotissement portant ce nom existe déjà.",
                ['msg' => 'Un lotissement portant ce nom existe déjà.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            if (empty($data->islets) || count($data->islets) <= 0) {
                throw new ExceptionApi("Vous devez obligatoirement définir des ilots.", ['msg' => "Vous devez obligatoirement définir des ilots."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
    }
}