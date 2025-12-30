<?php

namespace App\Manager\Trustee;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Trustee\Trustee;
use App\Entity\Trustee\HouseCo;
use App\Entity\Trustee\HomeCo;
use App\Entity\Client\Owner;
use App\Entity\Trustee\Tantieme;
use App\Exception\ExceptionApi;
use App\Manager\Extra\UploaderManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Trustee\HouseCoRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Trustee\TantiemeRepository;
use App\Repository\Trustee\TypeTantiemeRepository;
use App\Repository\Extra\FolderRepository;
use App\Repository\Extra\FileRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class HouseCoManager
{
    private $em;
    private $type;
    private $uploaderManager;
    private $trusteeRepository;
    private $houseCoRepository;
    private $homeCoRepository;
    private $fileRepository;
    private $folderRepository;
    private $agencyRepository;
    private $ownerRepository;
    private $tenantRepository;
    private $tantiemeRepository;
    private $typeTantiemeRepository;

    public function __construct(
        EntityManagerInterface $em,
        TypeVariable $type,
        UploaderManager $uploaderManager,
        TrusteeRepository $trusteeRepository,
        HouseCoRepository $houseCoRepository,
        HomeCoRepository $homeCoRepository,
        AgencyRepository $agencyRepository,
        FileRepository $fileRepository,
        FolderRepository $folderRepository,
        OwnerRepository $ownerRepository,
        TenantRepository $tenantRepository,
        TantiemeRepository $tantiemeRepository,
        TypeTantiemeRepository $typeTantiemeRepository,
        TokenStorageInterface $tokenStorage
    ) {
        $this->em = $em;
        $this->type = $type;
        $this->trusteeRepository = $trusteeRepository;
        $this->agencyRepository = $agencyRepository;
        $this->houseCoRepository = $houseCoRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->ownerRepository = $ownerRepository;
        $this->tenantRepository = $tenantRepository;
        $this->fileRepository = $fileRepository;
        $this->uploaderManager = $uploaderManager;
        $this->tantiemeRepository = $tantiemeRepository;
        $this->typeTantiemeRepository = $typeTantiemeRepository;
    }

    /**
     * @return HouseCo[]
     */
    public function read(?object $trustee = null) 
    {
        return array_reverse(((isset($trustee) && $trustee != null && $trustee != 'null'))?$this->houseCoRepository->findByTrustee($trustee):$this->houseCoRepository->findAll());
    }

    /**
     * @return HouseCo
     */
    public function readOne($houseCoUuid = null) 
    {
        return $this->houseCoRepository->findOneByUuid($houseCoUuid);;
    }

    /**
     * @param object $data
     * @param HouseCo $houseCo
     * @return HouseCo
     */
    public function create(object $data)
    {
        $this->checkRequirements($data, null);
        $houseCo = new HouseCo();
        $this->add($data, $houseCo);
        $this->upload($data, $houseCo, $houseCo->getAgency());
        $this->em->persist($houseCo);
        $this->em->flush();
        return $houseCo;
    }
    
    /**
     * @param HouseCo $houseCo
     * @param object $data
     * @return HouseCo
     */
    public function add(object $data, HouseCo $houseCo): HouseCo
    {
        $trustee = $this->trusteeRepository->findOneByUuid($data->syndic);
        $agency = $this->agency($data, $trustee);
        $numLot = $this->numLot($trustee);
        
        $houseCo
            ->setAgency($agency)
            ->setTrustee($trustee)
            ->setNom(isset($data->nom)?$data->nom:$numLot)
            ->setType(isset($data->type)?$data->type:null)
            ->setEntityType('houseCo')
            ->setEtat(isset($data->etat)?$data->etat:null)
            ->setSuperficie(isset($data->superficie)?$data->superficie:null)
            ->setDistanceEau(isset($data->distanceEau)?$data->distanceEau:null)
            ->setDistanceRoute(isset($data->distanceRoute)?$data->distanceRoute:null)
            ->setHauteur(isset($data->hauteur)?$data->hauteur:null)
            ->setAltitude(isset($data->altitude)?$data->altitude:null)
            ->setNbrAppartements(isset($data->nbrAppartements)?$data->nbrAppartements:null)
            ->setNbrAscenseurs(isset($data->nbrAscenseurs)?$data->nbrAscenseurs:null)
            ->setNumerotation(isset($data->numerotation)?$data->numerotation:null)
            ->setNbrPiece(isset($data->nbrPiece)?$data->nbrPiece:null)
            ->setNbrParking(isset($data->nbrParking)?$data->nbrParking:null)
            ->setSalleEau(isset($data->salleEau)?$data->salleEau:null)
            ->setNbrNiveau(isset($data->nbrNiveau)?$data->nbrNiveau:null)
            ->setAngle(isset($data->angle)?$data->angle:null)
            ->setPresEau(isset($data->presEau)?$data->presEau:null)
            ->setPiedsEau(isset($data->piedsEau)?$data->piedsEau:null)
            ->setBordureVoie(isset($data->bordureVoie)?$data->bordureVoie:null)
            ->setTerreFerme(isset($data->terreFerme)?$data->terreFerme:null)
            ->setBasFond(isset($data->basFond)?$data->basFond:null)
            ->setEcole(isset($data->ecole)?$data->ecole:null)
            ->setMarche(isset($data->marche)?$data->marche:null)
            ->setJardin(isset($data->jardin)?$data->jardin:null)
            ->setPiscine(isset($data->piscine)?$data->piscine:null)
        ;

        $this->em->persist($houseCo);
        $this->em->flush();
        $this->addAppartements($data, $houseCo);
        return $houseCo;
    }

    public function numLot(Trustee $trustee)
    {
        $lots = $this->houseCoRepository
                     ->findBy(['trustee' => $trustee]);
        $num = count($lots)+1;
        return "Immeuble ".$num;
    }

    public function addAppartements($data, $houseCo)
    {
        $checkArray = [];
        foreach ($data->appartements as $k => $v) {
            if(!isset($data->appartements[$k]->lot) || $data->appartements[$k]->lot == null){
                throw new ExceptionApi('Numéro de lot non defini',
                        ['msg' => 'Numéro de lot non defini.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            if(!isset($data->appartements[$k]->owner) || $data->appartements[$k]->owner == null){
                throw new ExceptionApi('Propriétaire non defini',
                        ['msg' => 'Propriétaire non defini.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $o = null;
            $owner = (isset($data->appartements[$k]->owner) && $data->appartements[$k]->owner != null && $data->appartements[$k]->owner != 'null')?$this->ownerRepository->findOneByUuid($data->appartements[$k]->owner):null;
            $tenant = (isset($data->appartements[$k]->tenant) && $data->appartements[$k]->tenant != null && $data->appartements[$k]->tenant != 'null')?$this->tenantRepository->findOneByUuid($data->appartements[$k]->tenant):null;
            if(isset($data->appartements[$k]->uuid) && $data->appartements[$k]->uuid != null)
            {
                    $o = $this->homeCoRepository->findOneByUuid($data->appartements[$k]->uuid);
                    if(!TypeVariable::is_not_null($o)){
                        throw new ExceptionApi('Lot introuvable',
                                ['msg' => 'Lot introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
                    }
            }
            else
            {
                   $o = new HomeCo();
            }

            $o
                ->setNom(isset($data->appartements[$k]->lot)?$data->appartements[$k]->lot:null)
                ->setEtage(isset($data->appartements[$k]->etage)?$data->appartements[$k]->etage:null)
                ->setNumPorte(isset($data->appartements[$k]->porte)?$data->appartements[$k]->porte:null)
                ->setNumLot(isset($data->appartements[$k]->lot)?$data->appartements[$k]->lot:null)
                ->setNbrPiece(isset($data->appartements[$k]->piece)?$data->appartements[$k]->piece:null)
                ->setSuperficie(isset($data->appartements[$k]->superficie)?$data->appartements[$k]->superficie:null)
                ->setType("HORIZONTAL")
                ->setCategorie(isset($data->appartements[$k]->type)?$data->appartements[$k]->type:null)
                ->setEntityType('homeCo')
                ->setHouseCo($houseCo)
                ->setAgency($houseCo->getAgency())
                ->setTrustee($houseCo->getTrustee())
                ->setOwner($owner)
                ->setTenant($tenant)
            ;

            $houseCo->addHomesCo($o);
            $this->em->persist($o);
            if (isset($owner) && $owner instanceof Owner ) {
                $owner
                    ->addHomesCo($o)
                    ->setTrustee($houseCo->getTrustee())
                    ;
                $this->em->persist($owner);
            }
            
            $this->em->persist($owner);
            $this->em->flush();
            $this->addTantiemes($data->syndic, $data->appartements[$k], $o);
            $checkArray[] = $o->getUuid();
        }

        $oldOptions = $houseCo->getHomesCo();
        foreach ($oldOptions as $k => $v) {
            if(!in_array($oldOptions[$k]->getUuid(), $checkArray)){
                $houseCo->removeHomesCo($oldOptions[$k]);
            }
        }
        
    }

    /**
     * @param array $tantieme
     * @param object $data
     * @return array
     */
    public function addTantiemes(string $syndicUuid, object $data, HomeCo $homeCo): array
    {
        $trustee = $this->trusteeRepository->findOneByUuid($syndicUuid);
        $dataT = [];
        if(isset($data->tantieme) && TypeVariable::is_not_null($data->tantieme)){
            $dataT = $data->tantieme;
        }
        else if(isset($data->tantiemes) && TypeVariable::is_not_null($data->tantiemes)){
            $dataT = $data->tantieme;
        }
        else if(!isset($data->tantieme) && !isset($data->tantiemes)){
            $dataT = [];
        }
        
        $tantiemes = [];
        foreach ($dataT as $k => $v) {
            $this->checkTantiemeRequirements($dataT[$k]);
            $type = $this->typeTantiemeRepository->findOneByUuid($dataT[$k]->type);

            $tantieme = (isset($dataT[$k]->uuid) && TypeVariable::is_not_null($dataT[$k]->uuid))?
                                $this->tantiemeRepository->findOneByUuid($dataT[$k]->uuid):
                                new Tantieme;
            if(isset($tantieme) && $tantieme != null)
            {
                $tantieme
                ->setTrustee($trustee)
                ->setAgency($trustee->getAgency())
                ->setHomeCo($homeCo)
                ->setTypeTantieme($type)
                ->setValeur(isset($dataT[$k]->valeur)?$dataT[$k]->valeur:null)
                ;
                $tantiemes[] = $tantieme;
                $this->em->persist($tantieme);  
                $this->em->flush();
            }
            
        }
        
        return $tantiemes;
    }


    /**
     * @param object $data
     * @param string $houseCoUuid
     * @return HouseCo
     */
    public function update($data, string $houseCoUuid)
    {
        $houseCo = $this->houseCoRepository->findOneByUuid($houseCoUuid);
        $this->checkRequirements($data, $houseCo);
        if (!$houseCo) {
            throw new ExceptionApi('Lot introuvable.',
                ['msg' => 'Lot introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $folderUuid = $houseCo->getFolder() ? $houseCo->getFolder()->getUuid() : null;
        $this->add($data, $houseCo);
        $this->upload($data, $houseCo, $houseCo->getAgency());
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
                $this->deleteFolder($houseCo, $data, $folderUuid);
            } else {
                // pas de suppression donc liaison du dossier au syndic
                if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                    $houseCo->setFolderUuid($data->folderUuid);
                }
            }
        }
        $this->em->persist($houseCo);
        $this->em->flush();
        $this->uploaderManager->renameFolder($houseCo, $houseCo->getNom());
        return $houseCo;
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
     * @param string $uuid
     * @return void
     */
    public function delete(string $uuid)
    {
        $code = null;
        $houseCo = $this->houseCoRepository->findOneByUuid($uuid);
        if (!$houseCo) {
            throw new ExceptionApi('Lot introuvable.',
                ['msg' => 'Lot introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        } 

        if (!$houseCo->getIsDelete()) {
            throw new ExceptionApi(
                'Impossible de supprimer ce lot.',
                ['msg' => 'Impossible de supprimer ce lot.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $code = $houseCo->getCode();

        $this->em->remove($houseCo);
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
     * Supprimer une fichier
     * @param HouseCo $houseCo
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(HouseCo $houseCo, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $houseCo->setFolder(null);
        } else {
            $houseCo->setFolderUuid($folderUuid);
        }
    }

    public function checkTantiemeRequirements($data)
    {

        if(!isset($data->type)){
            throw new ExceptionApi('Type de tantieme non defini',
                    ['msg' => 'Type de tantieme non defini.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        else{
            $typeTantieme = $this->typeTantiemeRepository
                             ->findOneByUuid($data->type);
            if(!TypeVariable::is_not_null($typeTantieme)){
                throw new ExceptionApi('Type de Tantieme introuvable',
                    ['msg' => 'Type de Tantieme introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
        if(!isset($data->valeur)){
            throw new ExceptionApi('valeur non defini',
                    ['msg' => 'valeur non defini.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
    
    public function checkRequirements($data, ?HouseCo $houseCo)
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

        if (!isset($houseCo)) {
            $check = $this->houseCoRepository
                      ->findBy(
                         ['nom' => $data->nom, 'trustee' => $trustee]
                      );
            if(isset($check) && $check != [] && $check != null) {
                throw new ExceptionApi(
                    'Un lot avec le même nom existe déjà pour ce syndic',
                    ['msg' => 'Un lot avec le même nom existe déjà pour ce syndic.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
    }
}
