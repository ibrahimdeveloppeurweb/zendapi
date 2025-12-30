<?php

namespace App\Manager\Client;

use App\Sms\OwnerSms;
use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\House;
use App\Entity\Client\ImpotFoncier;
use App\Mailing\OwnerMailing;
use App\Entity\Client\Mandate;
use App\Entity\Client\YearImpotFoncier;
use App\Exception\ExceptionApi;
use App\Manager\Extra\UploaderManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\ImpotFoncierRepository;
use App\Repository\Extra\FolderRepository;
use App\Repository\Client\MandateRepository;
use App\Repository\Client\YearImpotFoncierRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class MandateManager
{
    private $em;
    /** @var User $user */
    private $user;
    private $ownerSms;
    private $ownerMailing;
    private $yearRepository;
    private $impotRepository;
    private $uploaderManager;
    private $houseRepository;
    private $folderRepository;
    private $mandateRepository;
    public function __construct(
        OwnerSms $ownerSms,
        EntityManagerInterface $em,
        OwnerMailing $ownerMailing,
        UploaderManager $uploaderManager,
        HouseRepository $houseRepository,
        FolderRepository $folderRepository,
        TokenStorageInterface $tokenStorage,
        MandateRepository $mandateRepository,
        ImpotFoncierRepository $impotRepository,
        YearImpotFoncierRepository $yearRepository
    ) {
        $this->em = $em;
        $this->ownerSms = $ownerSms;
        $this->ownerMailing = $ownerMailing;
        $this->yearRepository = $yearRepository;
        $this->houseRepository = $houseRepository;
        $this->impotRepository = $impotRepository;
        $this->uploaderManager = $uploaderManager;
        $this->folderRepository = $folderRepository;
        $this->mandateRepository = $mandateRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }
    /**
     * @param object $data
     * @param Agency $agency
     * @return Mandate
     */
    public function create(object $data, Agency $agency)
    {
        /** @var House $house */
        $house = $this->houseRepository->findOneByUuid($data->house);
        $mandate = new Mandate();
        $mandate = $this->add($mandate ,$house, $data, $agency);
         $this->em->persist($mandate);
        $this->em->flush();
        return $mandate;
    }
    /**
     * @param object $data
     * @param Agency $agency
     * @return array
     */
    public function import(object $data, Agency $agency): array
    {
        $mandates = [];
        foreach ($data as $item) {
            $house = $this->houseRepository->findOneByUuid($item->house);
            $mandates[] = $this->add($house, $item, $agency);
        }
        $this->em->flush();
        return $mandates;
    }
    /**
     * @param House $house
     * @param object $item
     * @param Agency $agency
     * @return Mandate
     */
    public function add( Mandate $mandate ,House $house, object $item, Agency $agency): Mandate
    {
       
       
        if ($item->type === Mandate::TYPE['LOCATION']) {
           
            $mandate
                ->setHouse($house)
                ->setAgency($agency)
                ->setDateP($item->dateP)
                ->setTacite(isset($item->tacite) && TypeVariable::is_not_null($item->tacite) ? $item->tacite : false)
                ->setIsSigned($item->isSigned)
                ->setLimiteR(isset($item->limiteR) && TypeVariable::is_not_null($item->limiteR) ? $item->limiteR : 0)
                ->setType(Mandate::TYPE[$item->type])
                ->setDate(new \DateTime($item->date))
                ->setDateD(new \DateTime($item->dateD))
                ->setDateF(new \DateTime($item->dateF))
                ->setTaxe(Mandate::AGENCE_OR_OWNER[$item->taxe])
                ->setCharge(Mandate::AGENCE_OR_OWNER[$item->charge])
                ->setPeriodicite(isset($item->periodicite) && TypeVariable::is_not_null($item->periodicite) ? Mandate::PERIODICITE[$item->periodicite] : null )
                ->setPeriodiciteR(isset($item->periodiciteR) && TypeVariable::is_not_null($item->periodiciteR) ? Mandate::PERIODICITE[$item->periodiciteR] : null)
                ->setFacturation(Mandate::FACTURATION[$item->facturation])
                ->setCommission($item->commission > 0 ? $item->commission : 0)
                ->setTaxeCommission(Mandate::TAXE[$item->taxeCommission])
                ->setMontantGarantie($item->montantGarantie > 0 ? $item->montantGarantie : 0)
                ->setPartCharge($item->partCharge > 0 ? $item->partCharge : 0)
                ->setIsSigned(isset($item->isSigned) && TypeVariable::is_not_null($item->isSigned) ? $item->isSigned : false);
               
                if ( isset($item->prcCommFoncier) && TypeVariable::is_not_null($item->prcCommFoncier)) 
                    $mandate->setPrcCommFoncier($item->prcCommFoncier > 0 ? $item->prcCommFoncier : 0);
                if ( isset($item->tvaCommissionCharge)  && TypeVariable::is_not_null($item->tvaCommissionCharge))
                    $mandate->setTvaCommissionCharge(Mandate::AGENCE_OR_OWNER[$item->tvaCommissionCharge]);

                // if ( isset($item->mensualites) && TypeVariable::is_not_null($item->mensualites)) {
                //     foreach ($item->mensualites as $key => $row) {
                //         $check = $this->yearRepository->findBy(["annee" => $row->annee]);
                //         $year = $check ? $check : new YearImpotFoncier();
                //         $year
                //             ->setMandat($mandate)
                //             ->setAnnee($row->annee)
                //             ->setAgency($agency)
                //             ->setMontant($row->montant);
                //         $this->em->persist($year);

                //         foreach ($row->periodes as $el) {
                //             $dateD = new \DateTime($el->dateD);
                //             $dateF = new \DateTime($el->dateF);

                //             $check = $this->impotRepository->findCheckExist($agency, $mandate, $dateD, $dateF);
                //             $oldMontant = $check ? $check->getMontant() : 0;

                //             $impot = $check ? $check : new ImpotFoncier();
                //             $impot
                //                 ->setYear($year)
                //                 ->setDateD($dateD)
                //                 ->setDateF($dateF)
                //                 ->setAgency($agency)
                //                 ->setPeriode($el->periode)
                //                 ->setMontant($el->montant);
                //             if ($check) {
                //                 $impot->setEtat($el->montant > $oldMontant ? ImpotFoncier::ETAT['EN COURS'] : $check->getEtat());
                //             }
                //             $this->em->persist($impot);
                            
                //         }
                //     }
                // }
            

            
        }else{

        }
        return $mandate;
    }
    /**
     * @param object $data
     * @param string $mandate
     * @return Mandate
     */
    public function update(object $data, string $uuid, Agency $agency)
    {
   
        /** @var Mandate $mandate */
        $mandate = $this->mandateRepository->findOneByUuid($uuid);
       
        $house = $this->houseRepository->findOneByUuid($data->house);
        $mandate = $this->add( $mandate,$house, $data,$agency);
       
        // if ($mandate->getEtat() !== Mandate::ETAT['INVALIDE']) {
        //     throw new \Exception('Impossible de modifier un mandat ' . $mandate->getEtat());
        // }
        // if (!$this->isUserAllowed($mandate)) {
        //     throw new \Exception('Vous n\'avez pas les accès pour modifier ce mandat.');
        // }
     
        $this->em->persist($mandate);
        $this->em->flush();
        return $mandate;
    }
    /**
     * @param object $data
     * @return void
     */
    public function signed(object $data)
    {
        /** @var Mandate $mandate */
        $mandate = $this->mandateRepository->findOneByUuid($data->mandate);
        if (!$mandate) {
            throw new ExceptionApi(
                "Ce mandat est introuvable.",
                ['msg' => "Ce mandat est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $signed = $this->folderRepository->findOneByUuid($data->folderUuid);
        $mandate
            ->setSigned($signed)
            ->setSignedUuid(isset($data->folderUuid) ? $data->folderUuid : null);
        $this->em->persist($mandate);
        if (isset($data->files) && $data->files)
            foreach ($data->files as $item) {
                $this->uploaderManager->signed($item, $mandate);
            }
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
           
                  /** @var Mandate $mandate */
        $mandate = $this->mandateRepository->findOneByUuid($item->uuid);
        if (!$mandate instanceof Mandate) {
            throw new ExceptionApi(
                "Ce mandat est introuvable.",
                ['msg' => "Ce mandat est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!$this->isUserAllowed($mandate)) {
            throw new \Exception('Vous n\'avez pas les accès pour modifier ce mandat.');
        }
        if ($mandate->getEtat() !== Mandate::ETAT['INVALIDE']) {
            throw new \Exception('Impossible de valider un mandat valide ou résilié.');
        }
        if ($mandate->getHouse() && $mandate->getEtat() === Mandate::ETAT['VALIDE']) {
            throw new \Exception('Le bien lié à ce mandat possède déjà un mandat valide.');
        }
        $house = $mandate->getHouse();
        $house->setMandate($mandate);
        $this->em->persist($house);
        $mandate->setEtat(Mandate::ETAT['VALIDE']);
        $this->em->persist($mandate);
            $row[] = $mandate;
        }

        $this->em->flush();
            //Envoi d'SMS et MAIL
            // foreach ($row as $mandate) {
            //     $this->ownerSms->mandate($mandate);
            //     $this->ownerMailing->mandate($mandate);
            // }
            return $row;
       
    }

    /**
     * @param string $uuid
     * @return void
     */
    public function delete(string $uuid)
    {
        /** @var Mandate $mandate */
        $mandate = $this->mandateRepository->findOneBy(['uuid' => $uuid]);
        if (!$mandate instanceof Mandate) {
            throw new NotFoundHttpException('Mandat introuvable');
        }
        if (!$this->isUserAllowed($mandate)) {
            throw new \Exception('Vous n\'avez pas les accès pour modifier ce mandat.');
        }
        $house = $mandate->getHouse();
        $house->setMandate(null);
        $this->em->persist($house);
        $this->em->remove($mandate);
        $this->em->flush();
    }
    /**
     * @param Mandate $mandate
     * @return boolean
     */
    public function isUserAllowed(Mandate $mandate)
    {
        return $this->user->getAgency() === $mandate->getAgency();
    }
}