<?php

namespace App\Manager\Trustee;

use App\Entity\Accounting\Operation;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Trustee\Trustee;
use App\Entity\Trustee\TypeTantieme;
use App\Entity\Trustee\FundsApeal;
use App\Entity\Trustee\OptionFundsApeal;
use App\Entity\Trustee\FundsPayment;
use App\Entity\Client\Owner;
use App\Entity\Budget\LoadCategory;

use App\Exception\ExceptionApi;

use Doctrine\ORM\EntityManagerInterface;

use App\Repository\Admin\AgencyRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Trustee\FundsApealRepository;
use App\Repository\Trustee\FundsPaymentRepository;
use App\Repository\Trustee\TypeTantiemeRepository;
use App\Repository\Budget\LoadCategoryRepository;
use App\Repository\Client\TreasuryRepository;
use App\Repository\Client\OwnerRepository;

use App\Repository\Extra\FolderRepository;
use App\Repository\Extra\FileRepository;
use App\Manager\Extra\UploaderManager;
use App\Manager\Trustee\FundsApealManager;
use App\Repository\Accounting\LogRepository;
use App\Repository\Client\OwnerCoRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class FundsPaymentManager
{
    private $em;
    private $type;
    private $agencyRepository;
    private $trusteeRepository;
    private $fundsApealRepository;
    private $fundsPaymentRepository;
    private $fundsInvoiceRepository;
    private $fundsApealManager;
    private $ownerCoRepository;
    private $treasuryRepository;
    private $fileRepository;
    private $folderRepository;
    private $uploaderManager;
    private $logRepository;

    public function __construct(
        EntityManagerInterface $em,
        TypeVariable $type,
        AgencyRepository $agencyRepository,
        TrusteeRepository $trusteeRepository,
        FundsApealRepository $fundsApealRepository,
        OwnerCoRepository $ownerCoRepository,
        FundsPaymentRepository $fundsPaymentRepository,
        FundsApealManager $fundsApealManager,
        TreasuryRepository $treasuryRepository,
        FileRepository $fileRepository,
        FolderRepository $folderRepository,
        UploaderManager $uploaderManager,
        LogRepository $logRepository
    ) {
        $this->em = $em;
        $this->type = $type;
        $this->agencyRepository = $agencyRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->fundsApealRepository = $fundsApealRepository;
        $this->fundsPaymentRepository = $fundsPaymentRepository;
        $this->fundsApealManager = $fundsApealManager;
        $this->treasuryRepository = $treasuryRepository;
        $this->ownerCoRepository = $ownerCoRepository;
        $this->fileRepository = $fileRepository;
        $this->uploaderManager = $uploaderManager;
        $this->logRepository = $logRepository;
    }

    /**
     * @return FundsPayment[]
     */
    public function read(?object $trustee = null, ?object $owner = null, ?object $treasury = null) 
    {
        $response = [];
        if(isset($trustee) && $trustee != '' && $trustee != null && $trustee != 'null'){
            $response = $this->fundsPaymentRepository->findByTrustee($trustee);
        }
        else if(isset($owner) && $owner != '' && $owner != null && $owner != 'null'){
            $response = $this->fundsPaymentRepository->findByOwnerCo($owner);
        }
        else if(isset($treasury) && $treasury != '' && $treasury != null && $treasury != 'null'){
            $response = $this->fundsPaymentRepository->findByTreasury($treasury);
        }
        else{
            $response = $this->fundsPaymentRepository->findAll();
        }
        return array_reverse($response);
    }

    /**
     * @return FundsPayment
     */
    public function readOne($uuid = null) 
    {
        return $this->fundsPaymentRepository->findOneByUuid($uuid);;
    }

    /**
     * @param object $data
     * @param FundsPayment $fundsPayment
     * @return FundsPayment
     */
    public function create(object $data, ?Request $request=null)
    {
        $this->checkRequirements($data, null);
        $fundsPayment = new FundsPayment();
        $this->add($data, $fundsPayment);
        $this->upload($data, $fundsPayment, $fundsPayment->getAgency());
      
        //$this->em->flush();
        return $fundsPayment;
    }
    
    /**
     * @param FundsPayment $fundsPayment
     * @param object $data
     * @return FundsPayment
     */
    public function add(object $data, FundsPayment $fundsPayment): FundsPayment
    {

       
        $funds = [];
        $fundsApeals = [];
        $trustee = $this->trusteeRepository->findOneByUuid($data->syndic);
        $ownerCo = $this->ownerCoRepository->findOneByUuid($data->owner);
        $treasury = $this->treasuryRepository->findOneByUuid($data->treasury);
        $fundsApeal = $this->fundsApealRepository->findOneByUuid($data->fundsApeal);
        
        /* if( $data->montant > $fundsApeal->getReste()){
            throw new ExceptionApi('Le montant du paiement doit être inférieur ou égal ou reste à payer de l\'appel de charges',
                ['msg' => 'Le montant du paiement doit être inférieur ou égal ou reste à payer de l\'appel de charges.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        } */
       

        $agency = $this->agency($data, $trustee);
        $now = new \DateTime('now');
        if (!isset($data->montant) || !is_int($data->montant) || $data->montant <= 0) {
            throw new ExceptionApi('Le montant doit être un entier strictement supérieur à zéro.');
        }
        $montant = (float)$data->montant;
        //Paiement
        $fundsPayment
            ->setAgency($agency)
            ->setTrustee($trustee)
            ->setTreasury($treasury)
            ->setOwnerCo($ownerCo)
            ->setFundsApeal($fundsApeal)
            ->setEtat(FundsPayment::ETAT['BROUILLON'])
            ->setBanque(isset($data->banque)?$data->banque:null)
            ->setNumero(isset($data->numero)?$data->numero:null)
            ->setNumLot($fundsApeal->getNumLot())
            ->setNumOperation($fundsPayment->getCode())
            ->setNumPorte($fundsApeal->getNumPorte())
            ->setLibelle($fundsApeal->getLibelle())
            ->setMontant(round($montant, 2))
            ->setDate(isset($data->date)?new \DateTime($data->date):$now)
            ->setMoyen(isset($data->moyen)?FundsPayment::MOYEN[strtoupper($data->moyen)]:null)
            ->setMoyenAutre(isset($data->moyenAutre)?$data->moyenAutre:null)
        ;


        if(isset($data->log) && $data->log !== null) {
            $log = is_object($data->log) ? $this->logRepository->findOneByUuid($data->log->uuid) :
            $this->logRepository->findOneByUuid($data->log);
            $fundsPayment->setLog($log);
        }
       
        $this->em->persist($fundsPayment);
        $funds[] = $fundsPayment;
        $fundsApeals[] = $fundsApeal;
      
        $check = $this->fundsApealManager->checkState($fundsApeals);
        return $fundsPayment;
    }

    /**
     * Suppression d'un paiement
     * @param string $uuid
     * @return void
     */
    public function delete(string $uuid)
    {
        $payment = $this->fundsPaymentRepository->findOneByUuid($uuid);
        if (!$payment) {
            throw new ExceptionApi(
                'Syndic introuvable.',
                ['msg' => 'Syndic introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (!$payment->getIsDelete()) {
            throw new ExceptionApi(
                'Impossible de supprimer ce syndic.',
                ['msg' => 'Impossible de supprimer ce syndic.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $code = $payment->getCode();

        $this->em->remove($payment);
        $this->em->flush();
        return $code;
    }

    /**
     * @param object $data
     * @param string $uuid
     * @return FundsPayment
     */
    public function update($data, string $uuid, Request $request=null): FundsPayment
    {
        $fundsPayment = $this->fundsPaymentRepository->findOneByUuid($uuid);
        $this->checkRequirements($data, $fundsPayment);
        if (!$fundsPayment) {
            throw new ExceptionApi('Paiement introuvable.',
                ['msg' => 'Paiement introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $folderUuid = $fundsPayment->getFolder() ? $fundsPayment->getFolder()->getUuid() : null;
        $this->add($data, $fundsPayment);
        $this->upload($data, $fundsPayment, $fundsPayment->getAgency());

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
                $this->deleteFolder($fundsPayment, $data, $folderUuid);
            } else {
                // pas de suppression donc liaison du dossier au syndic
                if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                    $fundsPayment->setFolderUuid($data->folderUuid);
                }
            }
        }
        
        $this->em->persist($fundsPayment);
        $this->em->flush();
        $this->uploaderManager->renameFolder($fundsPayment, $fundsPayment->getNom());
        return $fundsPayment;
    }


    /**
     * @param string $uuid
     * @return FundsPayment
     */
    public function validate(string $uuid): FundsPayment
    {
        $fundsPayment = $this->fundsPaymentRepository->findOneByUuid($uuid);
        
        $funds = [];
        if (!$fundsPayment) {
            throw new ExceptionApi('Paiement introuvable.',
                ['msg' => 'Paiement introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($fundsPayment->getEtat() == 'VALIDE') {
            throw new ExceptionApi('Paiement a déjà été validé.',
                ['msg' => 'Paiement a déjà été validé.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        
        $fundsPayment
                ->setEtat(FundsPayment::ETAT['VALIDE'])
            ;
        $apeal = $fundsPayment->getFundsApeal();
       

        $apeal
                ->setPayer((float) $apeal->getPayer() + (float) $fundsPayment->getMontant())
                ->setReste((float) $apeal->getReste() - (float) $fundsPayment->getMontant())
            ;

        if($apeal->getReste() <= 0) $apeal->setEtat(FundsApeal::ETAT['PAYER']);
       
        $this->createAccountingOperation($fundsPayment, $fundsPayment->getAgency());
        
        $this->em->persist($fundsPayment);
        $funds[] = $apeal;
        //$this->fundsApealManager->checkState($funds, false);
        $this->em->persist($apeal);
        $this->em->flush();
        return $fundsPayment;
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
     * @param Trustee $trustee
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(Trustee $trustee, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $trustee->setFolder(null);
        } else {
            $trustee->setFolderUuid($folderUuid);
        }
    }

    public function createAccountingOperation($fundsPayment, $agency) {
        $owner = $fundsPayment->getOwnerCo();
        $treasury = $fundsPayment->getTreasury();
        $creditedAccount = $owner->getAccount() ? $owner->getAccount() : null;
        $auxiliaryC = $owner->getAuxiliary() ? $owner->getAuxiliary() : null;
        $debitedAccount = $treasury->getAccount() ? $treasury->getAccount() : null;
        $auxiliaryD = $treasury->getAuxiliary() ? $treasury->getAuxiliary() : null;
       
        $log = $fundsPayment->getLog();

        // if ($creditedAccount && $debitedAccount && $log) {
            $operationC = new Operation();
            $operationD = new Operation();
            $operationC
                ->setCreditedAccount($creditedAccount)
                ->setCreditedAmount($fundsPayment->getMontant())
                ->setLog($log)
                ->setDateOp($fundsPayment->getDate())
                ->setLibelle($fundsPayment->getLibelle())
                ->setMode($fundsPayment->getMoyen())
                ->setAuxiliaryC($auxiliaryC)
                ->setAgency($agency)
                ->setTrustee($fundsPayment->getTrustee())
            ;
            $operationD
                ->setDebitedAccount($debitedAccount)
                ->setDebitedAmount($fundsPayment->getMontant())
                ->setLog($log)
                ->setDateOp($fundsPayment->getDate())
                ->setLibelle($fundsPayment->getLibelle())
                ->setMode($fundsPayment->getMoyen())
                ->setAuxiliaryD($auxiliaryD)
                ->setAgency($agency)
                ->setTrustee($fundsPayment->getTrustee())
            ;
           
            $this->em->persist($operationC);
            $this->em->persist($operationD);
        // }
    }
    
    public function checkRequirements($data, ?FundsPayment $fundsPayment)
    {
        $agency = null;
        $trustee = null;
        $houseCo = null;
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
        if(!isset($data->fundsApeal)){
            throw new ExceptionApi('Appel de fonds non defini',
                    ['msg' => 'Appel de fonds non defini.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        else{
            $fundsApeal = $this->fundsApealRepository
                               ->findOneByUuid($data->fundsApeal);
            if(!isset($fundsApeal) || !TypeVariable::is_not_null($fundsApeal)){
                throw new ExceptionApi('Appel de fonds introuvable',
                    ['msg' => 'Appel de fonds introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
        if(!isset($data->montant)){
            throw new ExceptionApi('Montant defini',
                    ['msg' => 'Montant defini.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }else if((float) $data->montant == 0 || (float) $data->montant == null || (float) $data->montant < 0){
            throw new ExceptionApi('Le montant doit être un nombre positif',
                    ['msg' => 'Le montant doit être un nombre positif'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if(!isset($data->date)){
            throw new ExceptionApi('Date definie',
                    ['msg' => 'Date definie.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if(!isset($data->treasury)){
            /* throw new ExceptionApi('Aucune caisse n\'a été définie pour ce paiement',
                    ['msg' => 'Aucune caisse n\'a été définie pour ce paiement.'], Response::HTTP_UNPROCESSABLE_ENTITY); */
        }

    }
}
