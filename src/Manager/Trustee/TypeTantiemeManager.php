<?php

namespace App\Manager\Trustee;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Trustee\Trustee;
use App\Entity\Trustee\TypeTantieme;

use App\Exception\ExceptionApi;
use App\Manager\Extra\UploaderManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Trustee\TypeTantiemeRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class TypeTantiemeManager
{
    private $em;
    private $trusteeRepository;
    private $typeTantiemeRepository;
    private $agencyRepository;

    public function __construct(
        EntityManagerInterface $em,
        UploaderManager $uploaderManager,
        TrusteeRepository $trusteeRepository,
        AgencyRepository $agencyRepository,
        TypeTantiemeRepository $typeTantiemeRepository
    ) {
        $this->em = $em;
        $this->trusteeRepository = $trusteeRepository;
        $this->agencyRepository = $agencyRepository;
        $this->typeTantiemeRepository = $typeTantiemeRepository;
    }

    /**
     * @return TypeTantieme[]
     */
    public function read(?object $trustee = null) 
    {
        $response = $this->typeTantiemeRepository->findAll();
        $trusteeResponse = [];
        if(isset($trustee) && $trustee != null){
            foreach ($response as $key => $value) {
                foreach ($response[$key]->getTrustees() as $k => $v) {
                    $check = $response[$key]->getTrustees()[$k];
                    if($check->getUuid() == $trustee->getUuid()){
                        $trusteeResponse[] = $response[$key];
                    }
                }
            }
            return $trusteeResponse;
        }
        return array_reverse($response);
    }

    /**
     * @return TypeTantieme
     */
    public function readOne($typeTantiemeUuid = null) 
    {
        return $this->typeTantiemeRepository->findOneByUuid($typeTantiemeUuid);
    }

    /**
     * @param object $data
     * @param TypeTantieme $typeTantieme
     * @return arrTypeTantiemey
     */
    public function create(object $data, $agency)
    {
        $this->checkRequirements($data, null);
        $typeTantieme = new TypeTantieme();
        $this->add($data, $typeTantieme, $agency);
        $this->em->flush();
        return $typeTantieme;
    }

    /**
     * @param TypeTantieme $typeTantieme
     * @param object $data
     * @return Tantieme
     */
    public function add(object $data, TypeTantieme $typeTantieme, $agency): TypeTantieme
    {
        $typeTantieme
            ->setAgency($agency)
            ->setLibelle(isset($data->libelle)?$data->libelle:null)
            ->setStatut((isset($data->reserve) && $data->reserve =='OUI')?"RESERVE":"")
        ;
        
        $this->em->persist($typeTantieme);
        
        return $typeTantieme;
    }
    
    /**
     * @param object $data
     * @return array
     */
    public function addArray(object $data, $agency): array
    {
        $types = [];
        if(isset($data->tantieme) && $data->tantieme != null && $data->tantieme != 'null' && is_array($data->tantieme)){
            foreach ($data->tantieme as $k => $v) {
                $this->checkRequirements($data->tantieme[$k], null);

                $typeTantieme = (isset($data->tantieme[$k]->uuid) && $data->tantieme[$k]->uuid != 'null'  && $data->tantieme[$k]->uuid != '')?
                                            $this->typeTantiemeRepository->findOneByUuid($data->tantieme[$k]->uuid):
                                            new TypeTantieme();
                                            
                if (!isset($typeTantieme) || $typeTantieme == null) {
                    throw new ExceptionApi('Type de tantieme introuvable.',
                        ['msg' => 'Type de tantieme introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
                }                       
                $typeTantieme
                    ->setAgency($agency)
                    ->setLibelle($data->tantieme[$k]->libelle)

                ;

                $this->em->persist($typeTantieme);
                $types[] = $typeTantieme;
            }
        }
        
        return $types;
    }

    /**
     * @param object $data
     * @return TypeTantieme
     */
    public function update($data, $agency)
    {
        $this->checkRequirements($data, null);
        $typeTantieme = $this->typeTantiemeRepository->findOneByUuid($data->uuid);
        $types = $this->add($data, $typeTantieme, $agency);
        $this->em->flush();
        return $types;
    }

    /**
     * @param string $uuid
     * @return void
     */
    public function delete(string $uuid)
    {
        $libelle = null;
        $typeTantieme = $this->typeTantiemeRepository->findOneByUuid($uuid);
        if (!$typeTantieme) {
            throw new ExceptionApi('Type de tantieme introuvable.',
                ['msg' => 'Type de tantieme introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        } 
        if (!$typeTantieme->getIsDelete()) {
            throw new ExceptionApi('Impossible de supprimer un tantieme associé à un ou plusieurs syndics.',
                ['msg' => 'Impossible de supprimer un tantieme associé à un ou plusieurs syndics.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        } 
        $libelle = $typeTantieme->getLibelle();

        $this->em->remove($typeTantieme);
        $this->em->flush();
        return $libelle;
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
    
    public function checkRequirements($data, ?TypeTantieme $typeTantieme)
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

        if(!isset($data->libelle)){
            throw new ExceptionApi('libelle non defini',
                    ['msg' => 'libelle non defini.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }else{
            $type = $this->typeTantiemeRepository
                           ->findOneBy([
                                'libelle' => $data->libelle
                           ]);
            if(TypeVariable::is_not_null($type)){
                throw new ExceptionApi("Le type de tantieme $data->libelle existe déjà pour ce syndic",
                    ['msg' => "Le type de tantieme $data->libelle existe déjà pour ce syndic"], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

    }
}
