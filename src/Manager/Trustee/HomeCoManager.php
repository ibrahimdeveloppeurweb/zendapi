<?php

namespace App\Manager\Trustee;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Trustee\Trustee;
use App\Entity\Trustee\HouseCo;
use App\Entity\Trustee\HomeCo;
use App\Entity\Client\Owner;
use App\Entity\Client\Tenant;
use App\Entity\Client\House;
use App\Entity\Client\OwnerCo;
use App\Entity\Client\Rental;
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
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerCoRepository;
use App\Repository\Client\RentalRepository;
use App\Repository\Trustee\TantiemeRepository;
use App\Repository\Trustee\TypeTantiemeRepository;
use App\Repository\Extra\FolderRepository;
use App\Repository\Extra\FileRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class HomeCoManager
{
    private $em;
    private $type;
    private $uploaderManager;
    private $trusteeRepository;
    private $houseCoRepository;
    private $homeCoRepository;
    private $fileRepository;
    private $folderRepository;
    private $ownerRepository;
    private $tenantRepository;
    private $agencyRepository;
    private $tantiemeRepository;
    private $typeTantiemeRepository;
    private $houseRepository;
    private $rentalRepository;
    private $ownerCoRepository;

    public function __construct(
        EntityManagerInterface $em,
        TypeVariable $type,
        UploaderManager $uploaderManager,
        TrusteeRepository $trusteeRepository,
        HouseCoRepository $houseCoRepository,
        HomeCoRepository $homeCoRepository,
        OwnerRepository $ownerRepository,
        TenantRepository $tenantRepository,
        TantiemeRepository $tantiemeRepository,
        TypeTantiemeRepository $typeTantiemeRepository,
        HouseRepository $houseRepository,
        RentalRepository $rentalRepository,
        AgencyRepository $agencyRepository,
        FileRepository $fileRepository,
        FolderRepository $folderRepository,
        TokenStorageInterface $tokenStorage,
         OwnerCoRepository $ownerCoRepository
    ) {
        $this->em = $em;
        $this->type = $type;
        $this->trusteeRepository = $trusteeRepository;
        $this->agencyRepository = $agencyRepository;
        $this->houseCoRepository = $houseCoRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->uploaderManager = $uploaderManager;
        $this->ownerRepository = $ownerRepository;
        $this->tenantRepository = $tenantRepository;
        $this->fileRepository = $fileRepository;
        $this->tantiemeRepository = $tantiemeRepository;
        $this->typeTantiemeRepository = $typeTantiemeRepository;
        $this->houseRepository = $houseRepository;
        $this->rentalRepository = $rentalRepository;
        $this->ownerCoRepository = $ownerCoRepository;
    }

    /**
     * @return HomeCo[]
     */
    public function read(?object $trustee = null, ?object $houseCo = null, ?object $owner = null, $agency = null) 
    {
        $response = null;
        if(isset($trustee) && $trustee != '' && $trustee != null && $trustee != 'null'){
           
            $response = $this->homeCoRepository->findByTrustee($trustee);
        }
        else if(isset($houseCo) && $houseCo != '' && $houseCo != null && $houseCo != 'null'){
            $response = $this->homeCoRepository->findByHouseCo($houseCo);
        }
        else if(isset($owner) && $owner != '' && $owner != null && $owner != 'null'){
            $response = $this->homeCoRepository->findByOwnerCo($owner);
        }
        else if($trustee == null && $houseCo == null && $owner == null){
           
            $response = $this->homeCoRepository->findBy(["agency" => $agency], ["createdAt" => "DESC"]);
        }
        return array_reverse($response);
    }

    /**
     * @return HomeCo
     */
    public function readOne($homeCoUuid = null) 
    {
        return $this->homeCoRepository->findOneByUuid($homeCoUuid);;
    }

    /**
     * @param object $data
     * @param HomeCo $homeCo
     * @return HomeCo
     */
    public function create(object $data, ?Request $request=null)
    {
       
        $this->checkRequirements($data, null);
        $homeCo = new HomeCo();
        $this->add($data, $homeCo);
        $this->upload($data, $homeCo, $homeCo->getAgency());
        return $homeCo;
    }
    
    /**
     * @param HomeCo $homeCo
     * @param object $data
     * @return HomeCo
     */
    public function add(object $data, HomeCo $homeCo): HomeCo
    {
       
        $trustee = $this->trusteeRepository->findOneByUuid($data->syndic);
        $agency = $this->agency($data, $trustee);
        $houseCo = null;
        $ownerCo = null;
        $tenant = null;
        if(isset($data->houseCo) && $data->houseCo !== '' && $data->houseCo !== null && $data->houseCo !== 'null') $houseCo = $this->houseCoRepository->findOneByUuid($data->houseCo);
        $ownerCo = (TypeVariable::is_not_null($data->owner))?$this->ownerCoRepository->findOneByUuid($data->owner):null;
        $tenant = (isset($data->tenant) && $data->tenant != null && $data->tenant != 'null')?$this->tenantRepository->findOneByUuid($data->tenant):null;

        $homeCo
            ->setAgency($agency)
            ->setTrustee($trustee)
            ->setHouseCo($houseCo)
            ->setOwnerCo($ownerCo)
            ->setTenant($tenant)
            ->setNom(isset($data->nom)?$data->nom:null)
            ->setNumLot(isset($data->nom)?$data->nom:null)
            ->setEtage(isset($data->etage)?$data->etage:null)
            ->setNumPorte(isset($data->numPorte)?$data->numPorte:null)
            //->setType(isset($data->type)?$data->type:null)
            ->setEntityType('homeCo')
            ->setType("HORIZONTAL")
            ->setCategorie(isset($data->categorie)?$data->categorie:null)
            ->setEtat(isset($data->etat)?$data->etat:null)
            ->setSuperficie(isset($data->superficie)?$data->superficie:null)
            ->setHauteur(isset($data->hauteur)?$data->hauteur:null)
            ->setAltitude(isset($data->altitude)?$data->altitude:null)
            ->setNbrPiece(isset($data->nbrPiece)?$data->nbrPiece:null)
            ->setNbrParking(isset($data->nbrParking)?$data->nbrParking:null)
            ->setSalleEau(isset($data->salleEau)?$data->salleEau:null)
            ->setNbrNiveau(isset($data->nbrNiveau)?$data->nbrNiveau:null)
            ->setPiscine(isset($data->piscine)?$data->piscine:null)
        ;
        $this->em->persist($homeCo);

        if (isset($ownerCo) && $ownerCo instanceof OwnerCo ) {
            $ownerCo
                 ->addHomesCo($homeCo)
                ->setTrustee($trustee)
                ;
            $this->em->persist($ownerCo);
        }
        
        $this->em->persist($ownerCo);
        $this->addTantiemes($data, $homeCo);
        $this->em->flush();
        return $homeCo;
    }

    /**
     * @param array $tantieme
     * @param object $data
     * @return HomeCo
     */
    public function addTantiemes(object $data, HomeCo $homeCo): HomeCo
    {
        $tantiemes = [];
        if(isset($data->tantiemes) && $data->tantiemes != null && $data->tantiemes != []){
            foreach ($data->tantiemes as $k => $v) {
                $this->checkTantiemeRequirements($data->tantiemes[$k]);
                $type = $this->typeTantiemeRepository->findOneByUuid($data->tantiemes[$k]->type);
                $tantieme = (TypeVariable::is_not_null($data->tantiemes[$k]->uuid))?
                                    $this->tantiemeRepository->findOneByUuid($data->tantiemes[$k]->uuid):
                                    new Tantieme;
                
                $tantieme
                    ->setTrustee($homeCo->getTrustee())
                    ->setAgency($homeCo->getTrustee()->getAgency())
                    ->setHomeCo($homeCo)
                    ->setTypeTantieme($type)
                    ->setValeur(isset($data->tantiemes[$k]->valeur)?$data->tantiemes[$k]->valeur:null)
                ;
                $homeCo
                    ->addTantieme($tantieme);
    
                $tantiemes[] = $tantieme;
                $this->em->persist($homeCo);  
                $this->em->persist($tantieme);  
            }
        }
        
        return $homeCo;
    }

    /**
     * @param array $tantieme
     * @param object $data
     */
    public function milliemes(object $data)
    {
        
        if (!isset($data->syndic) || !TypeVariable::is_not_null($data->syndic)) throw new ExceptionApi('Syndic non defini.');
        if (!isset($data->house) || !TypeVariable::is_not_null($data->house)) throw new ExceptionApi('HomeCo non defini.');
        if (!isset($data->owner) || !TypeVariable::is_not_null($data->owner)) throw new ExceptionApi('OwnerCo non defini.');
        if (!isset($data->tantiemes) || !TypeVariable::is_not_null($data->tantiemes)) throw new ExceptionApi('Tantiemes non defini.');

        $syndic = $this->trusteeRepository->findOneByUuid($data->syndic);
        if (!$syndic) throw new ExceptionApi('Syndic introuvable.');
       
        $homeCo = $this->homeCoRepository->findOneByUuid($data->house);
        
        if (!$homeCo) throw new ExceptionApi('HomeCo introuvable.');
        $homeCo->setTrustee($syndic);
       
        $owner = $this->ownerCoRepository->findOneByUuid($data->owner);
        if (!$owner) throw new ExceptionApi('OwnerCo introuvable.');
        $owner
            ->setTrustee($syndic)
        ;
      
        $tantiemes = [];
        foreach ($data->tantiemes as $k => $v) {
            $rental = null;
            if(TypeVariable::is_not_null($v->rental)){ 
                $rental = $this->rentalRepository->findOneByUuid($v->rental);
                if (!$rental) throw new ExceptionApi('Rental introuvable.');
                $rental
                    ->setTrustee($syndic)
                ;
            }
            
            if(TypeVariable::is_not_null($v->owner)) {
                $ownerT = $this->ownerCoRepository->findOneByUuid($data->tantiemes[$k]->owner);
                if (!$ownerT) throw new ExceptionApi('OwnerCo introuvable.');
                $ownerT
                    ->setTrustee($syndic)
                ;
                $rental->setOwnerCo($ownerT);
               
            }
            foreach ($v->options as $i => $u) {
                if(!isset($u->uuid))throw new ExceptionApi('Type de tantieme non defini');
                $type = $this->typeTantiemeRepository->findOneByUuid($u->uuid);
                
                if(!$type)throw new ExceptionApi('Type de tantieme introuvable');

                $valeur = isset($u->valeur) ? (int)$u->valeur : null;
                if (!is_int($valeur) || $valeur <= 0) throw new ExceptionApi('La valeur du tantieme doit être un nombre entier strictement positif.');

                $tantieme = new Tantieme();
                                    
                $tantieme
                    ->setTrustee($syndic)
                    ->setAgency($syndic->getAgency())
                    ->setHomeCo($homeCo)
                    ->setRental($rental)
                    ->setTypeTantieme($type)
                    ->setValeur(isset($u->valeur) ? $u->valeur:null)
                ;
    
                $homeCo->addTantieme($tantieme);
                if ($rental instanceof Rental){ 
                    $ownerT
                        ->setTrustee($syndic)
                    ;
                    $rental
                        ->addTantieme($tantieme)
                    ;
                    $this->em->persist($rental);  
                }
    
                $tantiemes[] = $tantieme;
                $this->em->persist($tantieme);  
            }  
        }
        $this->em->persist($homeCo);  
        $this->em->flush();
        return $tantiemes;
    }

    

    /**
     * @param object $data
     * @param string $homeCoUuid
     * @return HomeCo
     */
    public function update($data, string $homeCoUuid, Request $request=null)
    {
        $homeCo = $this->homeCoRepository->findOneByUuid($homeCoUuid);
        $this->checkRequirements($data, $homeCo);
        if (!$homeCo) {
            throw new ExceptionApi('Lot introuvable.',
                ['msg' => 'Lot introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $folderUuid = $homeCo->getFolder() ? $homeCo->getFolder()->getUuid() : null;
        $this->add($data, $homeCo);
        $this->upload($data, $homeCo, $homeCo->getAgency());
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
                $this->deleteFolder($homeCo, $data, $folderUuid);
            } else {
                // pas de suppression donc liaison du dossier au syndic
                if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                    $homeCo->setFolderUuid($data->folderUuid);
                }
            }
        }
        $this->em->persist($homeCo);
        $this->em->flush();
        $this->uploaderManager->renameFolder($homeCo, $homeCo->getNom());
        return $homeCo;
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
        $homeCo = $this->homeCoRepository->findOneByUuid($uuid);
        if (!$homeCo) {
            throw new ExceptionApi('Lot introuvable.',
                ['msg' => 'Lot introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (!$homeCo->getIsDelete()) {
            throw new ExceptionApi(
                'Impossible de supprimer ce lot.',
                ['msg' => 'Impossible de supprimer ce lot.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $code = $homeCo->getCode();

        $this->em->remove($homeCo);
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
     * @param HomeCo $homeCo
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(HomeCo $homeCo, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $homeCo->setFolder(null);
        } else {
            $homeCo->setFolderUuid($folderUuid);
        }
    }

    public function checkTantiemeRequirements($data)
    {
        if(!isset($data->type))throw new ExceptionApi('Type de tantieme non defini');

        else{
            $tantieme = $this->typeTantiemeRepository
                             ->findOneByUuid($data->type);
            if(!TypeVariable::is_not_null($tantieme))throw new ExceptionApi('Type de Tantieme introuvable');
        }
        if(!isset($data->valeur))throw new ExceptionApi('valeur non defini');
    }

    public function checkTantiemeConfigRequirements($data)
    {

        if(!isset($data->type)){
            throw new ExceptionApi('Type de tantieme non defini',
                    ['msg' => 'Type de tantieme non defini.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        else{
            $tantieme = $this->typeTantiemeRepository
                             ->findOneByUuid($data->type);
            if(!TypeVariable::is_not_null($tantieme)){
                throw new ExceptionApi('Type de Tantieme introuvable',
                    ['msg' => 'Type de Tantieme introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
        if(!isset($data->valeur)){
            throw new ExceptionApi('valeur non defini',
                    ['msg' => 'valeur non defini.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
    
    public function checkRequirements($data, ?HomeCo $homeCo)
    {
        $agency = null;
        $trustee = null;
        $houseCo = null;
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
                    ['msg' => 'Syndic non defini.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        else{
            $trustee = $this->trusteeRepository
                           ->findOneByUuid($data->syndic);
            if(!TypeVariable::is_not_null($trustee)){
                throw new ExceptionApi('Syndic introuvable',
                    ['msg' => 'Syndic introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        if(isset($data->houseCo) && $data->houseCo !== '' && $data->houseCo !== null && $data->houseCo !== 'null'){
            $houseCo = $this->houseCoRepository
                           ->findOneByUuid($data->houseCo);
            if(!TypeVariable::is_not_null($houseCo)){
                throw new ExceptionApi('Lot introuvable',
                    ['msg' => 'Lot introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
        if(!isset($data->type)){
            throw new ExceptionApi('type non defini',
                    ['msg' => 'type non defini.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (!isset($homeCo)) {
            $check = $this->homeCoRepository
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
