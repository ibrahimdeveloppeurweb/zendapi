<?php

namespace App\Manager\Trustee;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Trustee\Trustee;
use App\Entity\Trustee\Infrastructure;
use App\Exception\ExceptionApi;
use App\Manager\Extra\UploaderManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Trustee\InfrastructureRepository;
use App\Repository\Trustee\HouseCoRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Extra\FolderRepository;
use App\Repository\Extra\FileRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class InfrastructureManager
{
    private $em;
    private $type;
    private $uploaderManager;
    private $trusteeRepository;
    private $houseCoRepository;
    private $homeCoRepository;
    private $folderRepository;
    private $fileRepository;
    private $infrastructureRepository;
    private $agencyRepository;

    public function __construct(
        EntityManagerInterface $em,
        TypeVariable $type,
        UploaderManager $uploaderManager,
        TrusteeRepository $trusteeRepository,
        HouseCoRepository $houseCoRepository,
        HomeCoRepository $homeCoRepository,
        AgencyRepository $agencyRepository,
        InfrastructureRepository $infrastructureRepository,
        FolderRepository $folderRepository,
        FileRepository $fileRepository,
        TokenStorageInterface $tokenStorage
    ) {
        $this->em = $em;
        $this->type = $type;
        $this->trusteeRepository = $trusteeRepository;
        $this->agencyRepository = $agencyRepository;
        $this->houseCoRepository = $houseCoRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->uploaderManager = $uploaderManager;
        $this->infrastructureRepository = $infrastructureRepository;
        $this->fileRepository = $fileRepository;
    }

    /**
     * @return Infrastructure[]
     */
    public function read(?object $trustee = null, $agency = null) 
    {
        return array_reverse((isset($trustee) && $trustee != '' && $trustee != null && $trustee != 'null')?
                            $this->infrastructureRepository->findByTrustee($trustee):
                            $this->infrastructureRepository->findBy(["agency" => $agency], ["createdAt" => "DESC"]));
    }

    /**
     * @return Infrastructure
     */
    public function readOne($infrastructureUuid = null) 
    {
        return $this->infrastructureRepository->findOneByUuid($infrastructureUuid);;
    }

    /**
     * @param object $data
     * @param Infrastructure $infrastructure
     * @return Infrastructure
     */
    public function create(object $data)
    {
        $this->checkRequirements($data, null);
        $infrastructure = new Infrastructure();
        $this->add($data, $infrastructure);
        $this->upload($data, $infrastructure, $infrastructure->getAgency());
        $this->em->persist($infrastructure);
        $this->em->flush();
        return $infrastructure;
    }
    
    /**
     * @param Infrastructure $infrastructure
     * @param object $data
     * @return Infrastructure
     */
    public function add(object $data, Infrastructure $infrastructure): Infrastructure
    {
        $houseCo = null;
        $homeCo = null;
        $lotUuid = null;
        $lot = null;

        $trustee = $this->trusteeRepository->findOneByUuid($data->syndic);
        $agency = $this->agency($data, $trustee);

        if(isset($data->lot) && $data->lot != '' && $data->lot != null && $data->lot != 'null') $lotUuid = $data->lot;

        $houseCo = $this->houseCoRepository->findOneByUuid($lotUuid);
        $homeCo = $this->homeCoRepository->findOneByUuid($lotUuid);
        
        if (isset($data->type) && !in_array(strtoupper($data->type), INFRASTRUCTURE::TYPE)) {
            throw new ExceptionApi('Le type '.$data->type.' n\'est pas dans la liste des types d\'infrastructures.',
                ['msg' => 'Le type '.$data->type.' n\'est pas dans la liste des types d\'infrastructures.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        
        if (isset($data->etat) && !in_array(strtoupper($data->etat), INFRASTRUCTURE::ETAT)) {
            throw new ExceptionApi('L\'etat '.$data->etat.' n\'est pas pris en compte.',
                ['msg' => 'L\'etat '.$data->etat.' n\'est pas pris en compte.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $infrastructure
            ->setTrustee($trustee)
            ->setAgency($agency)
            ->setHouseCo($houseCo)
            ->setHomeCo($homeCo)
            ->setNom(isset($data->nom) ? $data->nom : null)
            ->setType(isset($data->type) ? INFRASTRUCTURE::TYPE[strtoupper($data->type)] : null)
            ->setTypeAutre(isset($data->typeAutre) ? strtoupper($data->typeAutre) : null)
            ->setDescription(isset($data->description) ? $data->description : null)
            ->setEtat(isset($data->etat) ? INFRASTRUCTURE::ETAT[strtoupper($data->etat)] : INFRASTRUCTURE::ETAT['EN SERVICE'])
            ->setSuperficie(isset($data->superficie) ? $data->superficie : null)
            ->setHauteur(isset($data->hauteur) ? $data->hauteur : null)
        ;

        $this->em->persist($infrastructure);
        
        return $infrastructure;
    }

    /**
     * @param object $data
     * @param string $infrastructureUuid
     * @return Infrastructure
     */
    public function update($data, string $infrastructureUuid, Request $request=null)
    {
        $infrastructure = $this->infrastructureRepository->findOneByUuid($infrastructureUuid);
        $this->checkRequirements($data, $infrastructure);
        if (!$infrastructure) {
            throw new ExceptionApi('Infrastructure introuvable.',
                ['msg' => 'Infrastructure introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $folderUuid = $infrastructure->getFolder() ? $infrastructure->getFolder()->getUuid() : null;
        $this->add($data, $infrastructure);
        $this->upload($data, $infrastructure, $infrastructure->getAgency());
        if(isset($data->folders)){
            if (count($data->folders) > 0) {
                // supprimer des fichiers dans le dossier du syndic
                foreach ($data->folders as $item) {
                    $file = $this->fileRepository->findOneByUuid($item->uuid);
                    $this->uploaderManager->deleteFile($item->path);
                    $this->em->remove($file);
                }
            } else {
                if ($folderUuid) {
                    // suppression complet du dossier du syndic
                    $this->deleteFolder($infrastructure, $data, $folderUuid);
                } else {
                    // pas de suppression donc liaison du dossier au syndic
                    if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                        $infrastructure->setFolderUuid($data->folderUuid);
                    }
                }
            }
        }
        $this->em->persist($infrastructure);
        $this->em->flush();
        return $infrastructure;
    }

    /**
     * @param string $uuid
     * @return void
     */
    public function delete(string $uuid)
    {
        $code = null;
        $infrastructure = $this->infrastructureRepository->findOneByUuid($uuid);
        if (!$infrastructure) {
            throw new ExceptionApi('Infrastructure introuvable.',
                ['msg' => 'Infrastructure introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        } 
        $code = $infrastructure->getCode();

        $this->em->remove($infrastructure);
        $this->em->flush();
        return $code;
    }

    /**
     * @param object $uuid
     * @param Trustee $trustee
     * @return Agency
     */
    public function agency(object $data, $trustee)
    {
        return ((isset($data->agency) && $data->agency != '' && $data->agency != null && $data->agency != 'null'))?
                    $this->agencyRepository
                         ->findOneByUuid($data->agency):
                    $trustee->getAgency();
    }

    /**
     * Upload de fichier
     * @param object $data
     * @param mixed $entity
     * @return void
     */
    public function upload(object $data, $entity)
    {
        if (isset($data->files)) {
            foreach ($data->files as $item) {
                $this->uploaderManager->create($item, $entity);
            }
        }
    }

    /**
     * Supprimer une fichier
     * @param Infrastructure $infrastructure
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(Infrastructure $infrastructure, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $infrastructure->setFolder(null);
        } else {
            $infrastructure->setFolderUuid($folderUuid);
        }
    }
    
    public function checkRequirements($data, ?Infrastructure $infrastructure)
    {
        $agency = null;
        $trustee = null;
        
        if(isset($data->agency)){
            $agency = $this->agencyRepository
                           ->findOneByUuid($data->agency);
            if(!TypeVariable::is_not_null($agency)){
                throw new ExceptionApi('Agence introuvable',
                    ['msg' => 'Agence introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        if(isset($data->infrastructure)){
            $infrastructure = $this->infrastructureRepository
                                   ->findOneByUuid($data->infrastructure);
            if(!TypeVariable::is_not_null($infrastructure)){
                throw new ExceptionApi('Agence introuvable',
                    ['msg' => 'Infrastructure introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        if(!isset($data->syndic)){
            throw new ExceptionApi('Syndic non defini',
                    ['msg' => 'Syndic non definie.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        else{
            $trustee = $this->trusteeRepository
                           ->findOneByUuid($data->syndic);
            if(!TypeVariable::is_not_null($trustee)){
                throw new ExceptionApi('Syndic introuvable',
                    ['msg' => 'Syndic introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        if(!isset($data->nom)){
            throw new ExceptionApi('nom non defini',
                    ['msg' => 'nom non defini.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if(!isset($data->type)){
            throw new ExceptionApi('type non defini',
                    ['msg' => 'type non defini.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }


        if(!isset($data->hauteur)){
            throw new ExceptionApi('hauteur non definie',
                    ['msg' => 'hauteur non definie.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }


        if(!isset($data->superficie)){
            throw new ExceptionApi('superficie non definie',
                    ['msg' => 'superficie non definie.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        /* Add missing checkongs */
    }
}
