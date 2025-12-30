<?php

namespace App\Manager\Trustee;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Trustee\Trustee;
use App\Entity\Trustee\MandateSyndic;
use App\Entity\Trustee\HomeCo;
use App\Entity\Budget\Budget;
use App\Exception\ExceptionApi;
use App\Manager\Extra\UploaderManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Trustee\MandateSyndicRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Extra\FolderRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class MandateSyndicManager
{
    private $em;
    private $uploaderManager;
    private $trusteeRepository;
    private $homeCoRepository;
    private $folderRepository;
    private $mandateRepository;
    private $agencyRepository;

    public function __construct(
        EntityManagerInterface $em,
        UploaderManager $uploaderManager,
        TrusteeRepository $trusteeRepository,
        HomeCoRepository $homeCoRepository,
        AgencyRepository $agencyRepository,
        MandateSyndicRepository $mandateRepository,
        FolderRepository $folderRepository,
        TokenStorageInterface $tokenStorage
    ) {
        $this->em = $em;
        $this->trusteeRepository = $trusteeRepository;
        $this->agencyRepository = $agencyRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->uploaderManager = $uploaderManager;
        $this->mandateRepository = $mandateRepository;
    }

    /**
     * @return MandateSyndic[]
     */
    public function read(?object $trustee = null, $agency = null) 
    {
        return array_reverse((isset($trustee) && $trustee != '' && $trustee != null && $trustee != 'null')?
                            $this->mandateRepository->findByTrustee($trustee):
                            $this->mandateRepository->findBy(["agency" => $agency], ["createdAt" => "DESC"]));
                           
    }

    /**
     * @return MandateSyndic
     */
    public function readOne($mandateUuid = null) 
    {
        return $this->mandateRepository->findOneByUuid($mandateUuid);;
    }

    /**
     * @param object $data
     * @param MandateSyndic $mandate
     * @return MandateSyndic
     */
    public function create(object $data, ?Request $request=null)
    {
        $this->checkRequirements($data, null);
        $mandate = new MandateSyndic();
        $this->add($data, $mandate);
        $this->em->persist($mandate);
        //$this->uploadManager->upload($mandate, $request);
        $this->em->flush();
        return $mandate;
    }
    
    /**
     * @param MandateSyndic $mandate
     * @param object $data
     * @return MandateSyndic
     */
    public function add(object $data, MandateSyndic $mandate): MandateSyndic
    {
        $trustee = $this->trusteeRepository->findOneByUuid($data->syndic);
        $mandates = $trustee->getMandates();
        foreach ($mandates as $item) {
            if ($item->getEtat() === MandateSyndic::ETAT['VALIDE'] ) {
                throw new ExceptionApi('Ce syndic a déjà un mandat actif.',
                ['msg' => 'Ce syndic a déjà un mandat actif.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
  

        $agency = $this->agency($data, $trustee);
        $mandate
            ->setTrustee($trustee)
            ->setAgency($agency)
            ->setType("SYNDIC")
            ->setIsSigned(isset($data->isSigned) && TypeVariable::is_not_null($data->isSigned) ? $data->isSigned : false)
            ->setHonoraires(isset($data->valeur) ? $data->valeur : null)
            ->setTypeHonoraire(isset($data->honoraire) ? $data->honoraire : null)
            ->setAnneeEx(isset($data->anneeEx) ? $data->anneeEx : null)
            ->setEtat(MandateSyndic::ETAT['BROUILLON'])
            ->setDate(new \DateTime($data->date))
            ->setDateD(new \DateTime($data->dateD))
            ->setDateF(new \DateTime($data->dateF))
            ->setPeriodicite(isset($data->periodicite) ? $data->periodicite : 0)
        ;

        $this->em->persist($mandate);
        
        return $mandate;
    }

    /**
     * @param object $data
     * @param string $mandateUuid
     * @return MandateSyndic
     */
    public function update($data, string $mandateUuid, Request $request=null)
    {
        $mandate = $this->mandateRepository->findOneByUuid($mandateUuid);
        $this->checkRequirements($data, $mandate);
        if (!$mandate) {
            throw new ExceptionApi('Mandat introuvable.',
                ['msg' => 'Mandat introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->add($data, $mandate);
        $this->em->persist($mandate);
        //$this->uploadManager->upload($mandate, $request);
        $this->em->flush();
        return $mandate;
    }

    /**
     * @param string $uuid
     * @return void
     */
    public function validate($data):array
    {
        $row = [];
        foreach ($data->checkedAll as  $item) {

                     /** @var MandateSyndic $mandateSyndic */
        $mandate = $this->mandateRepository->findOneByUuid($item->uuid);
            if(!isset($item->uuid) || $item->uuid == ''){
                throw new ExceptionApi('Mandat non défini',
                        ['msg' => 'Mandat non défini.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
                                 
            if(!TypeVariable::is_not_null($mandate)){
                throw new ExceptionApi('Mandat introuvable',
                        ['msg' => 'Mandat introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            
            if (!$mandate) {
                throw new ExceptionApi('Mandat introuvable.',
                    ['msg' => 'Mandat introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
         
            if($mandate->getEtat() != 'BROUILLON'){
                throw new ExceptionApi('Le Mandat à valider doit être à l\'état de Brouillon',
                        ['msg' => 'Le Mandat à valider doit être à l\'état de Brouillon.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
    
            $mandate
                ->setEtat(MandateSyndic::ETAT['VALIDE'])
            ;
    
            $this->em->persist($mandate);
            $row[] = $mandate;
        }
        $this->em->flush();
            return $row;
       
    }

    /**
     * @param string $uuid
     * @return void
     */
    public function delete(string $uuid)
    {
        $code = null;
        $mandate = $this->mandateRepository->findOneByUuid($uuid);
        if (!$mandate) {
            throw new ExceptionApi('Mandat introuvable.',
                ['msg' => 'Mandat introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        } 

        $trustee =  $mandate->getTrustee();
        $fundsApeals =  $mandate->getTrustee()->getFundsApeals();
      
        foreach($fundsApeals as $item ){
            $trustee->removeFundsApeal($item);
        }

        $code = $mandate->getCode();

        $this->em->remove($mandate);
        $this->em->flush();
        return $code;
    }

    /**
     * Check MandateSyndic State
     * @param MandateSyndic[]  $mandates
     * @return MandateSyndic[] 
     */
    public function checkState($mandates)
    {
        $now = new \DateTime('now');
        // Check states
        foreach ($mandates as $k => $v) {
            if($mandates[$k]->getEtat() == MandateSyndic::ETAT['VALIDE'] && ($mandates[$k]->getDateF() > $now || $mandates[$k]->getDateF() == $now)) 
            {
                $mandates[$k]->setEtat(MandateSyndic::ETAT['RESILIE']);
                $currentBudget = $mandates[$k]->getTrustee()->getCurrentBudget();
                $currentBudget->setStatut(Budget::STATUT['TERMINE']);
                $currentBudget->setEtat(Budget::STATUT['CLOTURE']);
                $this->em->persist($currentBudget);
            }
            $this->em->persist($mandates[$k]);
        }
        
        $this->em->flush();
        return $mandates;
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
    
    public function checkRequirements($data, ?MandateSyndic $mandate)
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
            throw new ExceptionApi('Trustee non defini',
                    ['msg' => 'Trustee non definie.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        else{
            $trustee = $this->trusteeRepository
                           ->findOneByUuid($data->syndic);
            if(!TypeVariable::is_not_null($trustee)){
                throw new ExceptionApi('Syndic introuvable',
                    ['msg' => 'Syndic introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
            $checkMandate = $this->mandateRepository->findOneBy(['trustee' => $trustee, 'anneeEx' => $data->anneeEx]);
               
            /* if(TypeVariable::is_not_null($checkMandate)){
                throw new ExceptionApi('Un mandat '.$data->anneeEx.' est déjà en cours pour ce syndic',
                    ['msg' => 'Un mandat '.$data->anneeEx.' est déjà en cours pour ce syndic.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }  */

        if(!isset($data->date)){
            throw new ExceptionApi('date non definie',
                    ['msg' => 'date non definie.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if(!isset($data->dateD)){
            throw new ExceptionApi('date de début non definie',
                    ['msg' => 'date de début non definie.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if(!isset($data->dateF)){
            throw new ExceptionApi('date de fin non definie',
                    ['msg' => 'date de fin non definie.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            $dateD = new \DateTime($data->dateD);
            $dateF = new \DateTime($data->dateF);

            if($dateF < $dateD){
                throw new ExceptionApi('La date de fin de mandat ne peut pas être inférieure à la date de début du mandat',
                        ['msg' => 'La date de fin de mandat ne peut pas être inférieure à la date de début du mandat.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            if($dateF == $dateD){
                throw new ExceptionApi('La date de fin de mandat ne peut pas être égale à la date de début du mandat',
                        ['msg' => 'La date de fin de mandat ne peut pas être égale à la date de début du mandat.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
        else{
            $dateD = new \DateTime($data->dateD);
            $dateF = new \DateTime($data->dateF);

            if($dateF < $dateD){
                throw new ExceptionApi('La date de fin de mandat ne peut pas être antérieure à la date de début du mandat',
                        ['msg' => 'La date de fin de mandat ne peut pas être antérieure à la date de début du mandat.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            if($dateF == $dateD){
                throw new ExceptionApi('La date de fin de mandat ne peut pas être égale à la date de début du mandat',
                        ['msg' => 'La date de fin de mandat ne peut pas être égale à la date de début du mandat.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        if(!isset($data->periodicite)){
            throw new ExceptionApi('periodicité non definie',
                    ['msg' => 'periodicité non definie.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if(!isset($data->anneeEx)){
            throw new ExceptionApi('Année d\'exercice non definie',
                    ['msg' => 'Année d\'exercice non definie.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if(!isset($data->honoraire)){
            throw new ExceptionApi('Type d\'honoraire non defini',
                    ['msg' => 'Type d\'honoraire non defini.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if(!isset($data->valeur)){
            throw new ExceptionApi('Valeur des honoraires non definie',
                    ['msg' => 'Valeur des honoraires non definie.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        /* Add missing checkongs */
    }
}
