<?php

namespace App\Manager\Trustee;

use App\Utils\TypeVariable;
use App\Entity\Trustee\Tantieme;
use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Trustee\TantiemeRepository;
use App\Repository\Trustee\TypeTantiemeRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Client\OwnerRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class TantiemeManager
{
    private $em;
    private $trusteeRepository;
    private $agencyRepository;
    private $ownerRepository;
    private $tantiemeRepository;
    private $typeTantiemeRepository;
    private $homeCoRepository;

    public function __construct(
        EntityManagerInterface $em,
        TrusteeRepository $trusteeRepository,
        AgencyRepository $agencyRepository,
        OwnerRepository $ownerRepository,
        TantiemeRepository $tantiemeRepository,
        TypeTantiemeRepository $typeTantiemeRepository,
        HomeCoRepository $homeCoRepository
    ) {
        $this->em = $em;
        $this->trusteeRepository = $trusteeRepository;
        $this->agencyRepository = $agencyRepository;
        $this->ownerRepository = $ownerRepository;
        $this->tantiemeRepository = $tantiemeRepository;
        $this->typeTantiemeRepository = $typeTantiemeRepository;
        $this->homeCoRepository = $homeCoRepository;
    }

    /**
     * @return Tantieme[]
     */
    public function read(?object $trustee = null, ?object $homeCo = null) 
    {
        $response = [];
        if((isset($trustee) && $trustee != '' && $trustee != null && $trustee != 'null')){
            $response = $this->tantiemeRepository->findByTrustee($trustee);
        } 
        else if((isset($homeCo) && $homeCo != '' && $homeCo != null && $homeCo != 'null')){
            $response = $this->tantiemeRepository->findByHomeCo($homeCo);
        } 
        else {
            $response = $this->tantiemeRepository->findAll();
        } 
        return array_reverse($response);
    }

    /**
     * @return Tantieme
     */
    public function readOne($tantiemeUuid = null) 
    {
        return $this->tantiemeRepository->findOneByUuid($tantiemeUuid);;
    }

    /**
     * @param object $data
     * @return array
     */
    public function create(object $data, ?Request $request=null)
    {
        $this->checkRequirements($data, null);
        $tantieme = new Tantieme();
        $this->add($data, $tantieme);
        $this->em->flush();
        return $tantieme;
    }
    
    /**
     * @param Tantieme $tantieme
     * @param object $data
     * @return Tantieme
     */
    public function add(object $data, Tantieme $tantieme): Tantieme
    {
        $trustee = $this->trusteeRepository->findOneByUuid($data->syndic);
        $type = $this->typeTantiemeRepository->findOneByUuid($data->type);
        $agency = $this->agency($data, $trustee);
        $homeCo = $this->homeCoRepository->findOneByUuid($data->homeCo);

        $tantieme
            ->setTrustee($trustee)
            ->setAgency($agency)
            ->setHomeCo($homeCo)
            ->setTypeTantieme($type)
            ->setValeur(isset($data->valeur)?$data->valeur:null)
        ;
        
        $this->em->persist($tantieme);
        $this->em->flush();
        
        return $tantieme;
    }
    
    /**
     * @param array $tantieme
     * @param object $data
     * @return array
     */
    public function addTantiemes(object $data, array $tantiemes = []): array
    {
        foreach ($data->tantiemes as $k => $v) {
            $this->checkRequirements($data->tantiemes[$k], null);

            $tantieme = (TypeVariable::is_not_null($data->tantiemes[$k]->uuid))?
                                $this->tantiemeRepository->findOneByUuid($data->tantiemes[$k]->uuid):
                                new Tantieme;

            $trustee = $this->trusteeRepository->findOneByUuid($data->tantiemes[$k]->syndic);
            $agency = $this->agency($data->tantiemes[$k], $trustee);
            $owner = $this->ownerRepository->findOneByUuid($data->tantiemes[$k]->owner);

            $check = $this->tantiemeRepository->findOneByOwner($owner);
            if(TypeVariable::is_not_null($check) && $check != $tantieme) throw new ExceptionApi("Le propriétaire ".$owner->getNom()." est déjà associé à un tantieme.",
                                                    ['msg' => "Le propriétaire ".$owner->getNom()." est déjà associé à un tantieme."], Response::HTTP_UNPROCESSABLE_ENTITY);

            $tantieme
                ->setTrustee($trustee)
                ->setAgency($agency)
                ->setOwner($owner)
                ->setTantiemeParticulier(isset($data->tantiemes[$k]->tantiemeParticulier)?$data->tantiemes[$k]->tantiemeParticulier:null)
            ;
            $tantiemes[] = $tantieme;
            $this->em->persist($tantieme);
            $this->em->flush();
        }
        
        return $tantiemes;
    }

    /**
     * @param object $data
     * @param string $tantiemeUuid
     * @return Tantieme
     */
    public function update($data, string $tantiemeUuid, Request $request=null)
    {
        $tantieme = $this->tantiemeRepository->findOneByUuid($tantiemeUuid);
        $this->checkRequirements($data, $tantieme);
        if (!$tantieme) {
            throw new ExceptionApi('Tantieme introuvable.',
                ['msg' => 'Tantieme introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->add($data, $tantieme);
        $this->em->persist($tantieme);
        $this->em->flush();
        return $tantieme;
    }

    /**
     * @param string $uuid
     * @return void
     */
    public function delete(string $uuid)
    {
        $code = null;
        $tantieme = $this->tantiemeRepository->findOneByUuid($uuid);
        if (!$tantieme) {
            throw new ExceptionApi('Tantieme introuvable.',
                ['msg' => 'Tantieme introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        } 
        $code = $tantieme->getCode();

        $this->em->remove($tantieme);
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
    
    
    public function checkRequirements($data, ?Tantieme $tantieme)
    {
        $agency = null;
        $trustee = null;
        $tantieme = null;
        $owner = null;

        if(isset($data->uuid)){
            $tantieme = $this->tantiemeRepository
                           ->findOneByUuid($data->uuid);
            if(!TypeVariable::is_not_null($tantieme)){
                throw new ExceptionApi('Tantieme introuvable',
                    ['msg' => 'Tantieme introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
        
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
        
        if(!isset($data->owner)){
            throw new ExceptionApi('Propriétaire non defini',
                    ['msg' => 'Propriétaire non defini.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        else{
            $owner = $this->ownerRepository
                           ->findOneByUuid($data->owner);
            if(!TypeVariable::is_not_null($owner)){
                throw new ExceptionApi('Propriétaire introuvable',
                    ['msg' => 'Propriétaire introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        if(!isset($data->tantiemeParticulier)){
            throw new ExceptionApi('tantieme particulier non defini',
                    ['msg' => 'tantieme particulier non defini.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

    }
}
