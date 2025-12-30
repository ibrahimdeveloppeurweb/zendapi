<?php

namespace App\Manager\Client;

use App\Sms\TenantSms;
use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Helpers\DateHelper;
use App\Entity\Client\Rent;
use App\Entity\Admin\Agency;
use App\Entity\Client\Rental;
use App\Entity\Client\Tenant;
use App\Mailing\TenantMailing;
use App\Entity\Client\Invoice;
use App\Entity\Client\Payment;
use App\Exception\ExceptionApi;
use App\Entity\Client\Contract;
use App\Entity\Client\Deadline;
use App\Entity\Client\OptionInvoice;
use App\Manager\Extra\UploaderManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Manager\Client\ContraintManager;
use App\Repository\Extra\FolderRepository;
use App\Repository\Client\RentalRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\DeadlineRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionInvoiceRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ContractManager
{
    /** @var EntityManagerInterface */
    private $em;
    /** @var User */
    private $user;
    public $tenantSms;
    private $tenantMailing;
    private $uploaderManager;
    private $contraintManager;
    private $folderRepository;
    /** @var RentalRepository */
    private $rentalRepository;
    /** @var TenantRepository */
    private $tenantRepository;
    /** @var OptionInvoiceRepository */
    private $optionRepository;
    /** @var InvoiceRepository */
    private $invoiceRepository;
    /** @var ContractRepository */
    private $contractRepository;
    /** @var DeadlineRepository */
    private $deadlineRepository;
    public function __construct(
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        TenantMailing $tenantMailing,
        UploaderManager $uploaderManager,
        FolderRepository $folderRepository,
        TenantRepository $tenantRepository,
        RentalRepository $rentalRepository,
        ContraintManager $contraintManager,
        TokenStorageInterface $tokenStorage,
        InvoiceRepository $invoiceRepository,
        ContractRepository $contractRepository,
        DeadlineRepository $deadlineRepository,
        OptionInvoiceRepository $optionRepository
    ) {
        $this->em = $em;
        $this->tenantSms = $tenantSms;
        $this->tenantMailing = $tenantMailing;
        $this->uploaderManager = $uploaderManager;
        $this->folderRepository = $folderRepository;
        $this->contraintManager = $contraintManager;
        $this->tenantRepository = $tenantRepository;
        $this->rentalRepository = $rentalRepository;
        $this->optionRepository = $optionRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->contractRepository = $contractRepository;
        $this->deadlineRepository = $deadlineRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Contract
     */
    public function create(object $data, Agency $agency)
    {

        $this->checkRequirements($data, $agency, false);
        /** @var Tenant $tenant */
        $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
        /** @var Rental $rental */
        $rental = $this->rentalRepository->findOneByUuid($data->rental);
        $rental->setEtat(Rental::ETAT['RESERVE']);
        $this->em->persist($rental);
        $jour = ((int)$data->limite < 10) ? '0' . $data->limite : $data->limite;

        if ($rental) {
            $pasPorte = isset($item->pasPorte) && TypeVariable::is_not_null($item->pasPorte) ? $item->pasPorte : $rental->getPasPorte();
            $rental->setPasPorte($pasPorte);
            $this->em->persist($rental);
        }

        //CONTRACT
        $contract = new Contract();
        $contract
            ->setAgency($agency)
            ->setRental($rental)
            ->setTenant($tenant)
            ->setEtat(Contract::ETAT['INACTIF'])
            ->setModePaiement((isset($data->modePaiement) && \in_array(\strtoupper($data->modePaiement), Contract::MODE_PAIEMENT))?Contract::MODE_PAIEMENT[\strtoupper($data->modePaiement)]:Contract::MODE_PAIEMENT['AVANT_CONSOMMATION']);
        $this->add($data, $contract);
        $this->em->persist($contract);


        //FACTURE D'ENTREE
        $echeance = new \DateTime($jour . '-' . (new \DateTime($data->dateEntr))->format('m-Y'));
        $etat = $this->etat($echeance);
        $invoice = new Invoice();
        $advanceMonths = [];
        if (!empty($data->rents)) {
            foreach ($data->rents as $item) {
                if (isset($item->type) && $item->type === Rent::TYPE['AVANCE'] && !empty($item->date)) {
                    $dateM = new \DateTime($item->date);
                    $advanceMonths[] = DateHelper::MONTH_FR[$dateM->format('F')] . ' ' . $dateM->format('Y');
                }
            }
        }
        if (empty($advanceMonths) && isset($data->moisAvance) && (int)$data->moisAvance > 0) {
            $startDate = (new \DateTime('01-' . (new \DateTime($data->dateEntr))->format('m-Y')));
            for ($i = 0; $i < (int)$data->moisAvance; $i++) {
                $advanceMonths[] = DateHelper::MONTH_FR[$startDate->format('F')] . ' ' . $startDate->format('Y');
                $startDate->modify('+1 month');
            }
        }
        if ($advanceMonths) {
            $advanceMonths = array_unique($advanceMonths);
            $monthsLabel = ' pour les mois de ' . implode(', ', $advanceMonths);
        } else {
            $monthsLabel = '';
        }

        $invoice
            ->setAgency($agency)
            ->setContract($contract)
            ->setType(Invoice::TYPE['ENTREE'])
            ->setEtat(Invoice::ETAT[$etat])
            ->setDate(new \DateTime($data->dateEntr))
            ->setEcheance($echeance)
            ->setMontant($data->montant)
            ->setMontantHt($data->montantHt)
            ->setMontantTva($data->montantTva)
            ->setMontantRemise($data->montantRemise)
            ->setLibelle("Facture d'entrée du " . $rental->getHouse()->getNom() . ' Porte N°' . $rental->getPorte() . $monthsLabel);
        $this->em->persist($invoice);

        //OPTIONS DE LA FACTURE
        if (!empty($data->options)) {
            foreach ($data->options as $item) {
                $option = new OptionInvoice();
                $option
                    ->setAgency($agency)
                    ->setInvoice($invoice)
                    ->setLibelle($item->libelle)
                    ->setPrix($item->prix)
                    ->setQte($item->qte)
                    ->setTva($item->tva)
                    ->setRemise($item->remise)
                    ->setTotal($item->total);
                $this->em->persist($option);
            }
        }

        //ECHEANCIER DU MORATOIRE
        if (!empty($data->deadlines) && $data->moratoire && $data->nbrMoratoire > 0) {
            foreach ($data->deadlines as $item) {
                $etatD = $this->etat(new \DateTime($item->date));
                $deadline = new Deadline();
                $deadline
                    ->setAgency($agency)
                    ->setDate(new \DateTime($item->date))
                    ->setMontant($item->montant)
                    ->setEtat(Deadline::ETAT[$etatD])
                    ->setInvoice($invoice);
                $this->em->persist($deadline);
            }
        }

        if (!empty($data->rents)) {
            //CAS DES LOYERS PRECEDENTS
            foreach ($data->rents as $item) {
                if ($item->type === Rent::TYPE['AVANCE']) { //LOYER AVANCE
                    $this->addRent($item, $data, $jour, $contract, $agency, true);
                } elseif ($item->type === Rent::TYPE['LOYER']) { //LOYER PRECEDENT
                    $this->addRent($item, $data, $jour, $contract, $agency, true);
                }
            }
        } elseif (empty($data->rents) && $data->moisAvance > 0) {
            for ($i = 1; $i <= $data->moisAvance; $i++) {
                $this->addRent($i, $data, $jour, $contract, $agency, false);
            }
        }
        $this->em->flush();
        return $contract;
    }

    /**
     * @param object $data
     * @param Contract $contract
     * @param Agency $agency
     * @return Contract
     */
    public function update(object $data,  $contract, Agency $agency): Contract
    {
        $this->checkRequirements($data, $agency, true);
        /** @var Contract $contract */
        $contract = $this->contractRepository->findOneByUuid($contract);
        /** @var Invoice $invoice */
        $invoice = $this->invoiceRepository->findOneBy(['contract' => $contract, 'type' => Invoice::TYPE['ENTREE']]);
        $this->add($data, $contract);

        $invoice
            ->setMontant($data->montant)
            ->setMontantHt($data->montantHt)
            ->setMontantTva($data->montantTva)
            ->setMontantRemise($data->montantRemise);
        $this->em->persist($invoice);

        foreach ($invoice->getOptions() as $key => $value) {
            $uuidO[] = !empty($data->options[$key]->uuid) ? $data->options[$key]->uuid : null;
            if ($uuidO !== null) {
                if (!in_array($value->getUuid(), $uuidO)) {
                    $this->em->remove($value);
                }
            } else {
                $this->em->remove($value);
            }
        }

        foreach ($invoice->getDeadlines() as $key => $value) {
            $uuidD[] = !empty($data->deadlines[$key]->uuid) ? $data->deadlines[$key]->uuid : null;
            if ($uuidD !== null) {
                if (!in_array($value->getUuid(), $uuidD)) {
                    $this->em->remove($value);
                }
            } else {
                $this->em->remove($value);
            }
        }

        //OPTOPNS DE LA FACTURE
        if (!empty($data->options)) {
            foreach ($data->options as $item) {
                $check = $this->optionRepository->findOneByUuid($item->uuid);
                $option = ($check !== null) ? $check : new OptionInvoice();
                $option
                    ->setAgency($agency)
                    ->setInvoice($invoice)
                    ->setLibelle($item->libelle)
                    ->setPrix($item->prix)
                    ->setQte($item->qte)
                    ->setTva($item->tva)
                    ->setRemise($item->remise)
                    ->setTotal($item->total);
                $this->em->persist($option);
            }
        }

        //ECHEANCIER DU MORATOIRE
        if (!empty($data->deadlines) && $data->moratoire && $data->nbrMoratoire > 0) {
            foreach ($data->deadlines as $item) {
                if ($item->montant > 0) {
                    $etatD = $this->etat(new \DateTime($item->date));
                    $check = $this->deadlineRepository->findOneByUuid($item->uuid);
                    $deadline = ($check !== null) ? $check : new Deadline();
                    $deadline
                        ->setDate(new \DateTime($item->date))
                        ->setMontant($item->montant)
                        ->setEtat(Deadline::ETAT[$etatD])
                        ->setInvoice($invoice);
                    $this->em->persist($deadline);
                }
            }
        }

        $this->em->flush();
        return $contract;
    }

    /**
     * @param string $uuid
     * @throws ExceptionApi
     * @return Contract[]
     */
    public function activate($data): array
    {
        $row = [];
        foreach ($data->checkedAll as  $item) {
            /** @var Contract $contract */
            $contract = $this->contractRepository->findOneByUuid($item->uuid);
            if (!$contract) {
                throw new ExceptionApi('Contrat introuvable');
            }
            if ($contract->getEtat() !== Contract::ETAT['INACTIF']) {
                throw new ExceptionApi('Impossible d\'activer un contrat ' . strtolower($contract->getEtat()));
            }
            $contract->getRental()->setEtat(Rental::ETAT['OCCUPE']);
            $contract->setEtat(Contract::ETAT['ACTIF']);
            $this->em->persist($contract);
            $row[] = $contract;
        }
        $this->em->flush();
        //Envoi d'SMS et MAIL
        foreach ($row as $contract) {
            $this->tenantMailing->contract($contract);
            $this->tenantSms->contrat($contract);
        }
        return $row;
    }

    /**
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid)
    {
        /** @var Contract $contract */
        $contract = $this->contractRepository->findOneByUuid($uuid);
        if (!$contract) {
            throw new ExceptionApi(
                'Contrat introuvable',
                ["msg" => 'Contrat introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $contract->getRental()->setEtat(Rental::ETAT['DISPONIBLE']);
        $this->em->remove($contract);
        $this->em->flush();
        return $contract;
    }

    /**
     * @param mixed $item
     * @param object $data
     * @param string $jour
     * @param Contract $contract
     * @param Agency $agency
     * @param boolean $etat
     * @return void
     */
    public function addRent($item, object $data, string $jour, Contract $contract, Agency $agency, bool $etat)
    {
        if ($etat) {
            $echeance = new \DateTime($jour . '-' . (new \DateTime($item->date))->format('m-Y'));
            $mois = $item->mois;
            $type = $item->type;
            $date = new \DateTime($item->date);
            $charge = $item->charge;
            $loyer = $item->loyer;
            $total = $item->total;
            $label = $item->type === Rent::TYPE['LOYER'] ? "loyer" : "loyer avance";
            $libelle = "Facture du " . $label . " de " . DateHelper::MONTH_FR[$date->format('F')] . " " . $date->format('Y');
        } else {
            $date = (new \DateTime('01-' . (new \DateTime($data->dateEntr))->format('m-Y')))->modify('+' . $item . ' month');
            $echeance = new \DateTime($jour . '-' . $date->format('m-Y'));
            $mois = "Loyer de " . DateHelper::MONTH_FR[$date->format('F')] . " " . $date->format('Y');
            $charge = $data->charge;
            $loyer = $data->loyer;
            $total = $data->loyerCharge;
            $type = Rent::TYPE['AVANCE'];
            $libelle = "Facture du loyer avance de " . DateHelper::MONTH_FR[$date->format('F')] . " " . $date->format('Y');
        }
        $etat = $this->etat($echeance);

        $rent = new Rent();
        $rent
            ->setAgency($agency)
            ->setContract($contract)
            ->setType(Rent::TYPE[$type])
            ->setMois($mois)
            ->setDate($date)
            ->setCharge($charge)
            ->setLoyer($loyer)
            ->setMontant($total);
        $this->em->persist($rent);
        //LA FACTURE LIEE AU LOYER
        $invoiceRent = new Invoice();
        $invoiceRent
            ->setAgency($agency)
            ->setContract($contract)
            ->setRent($rent)
            ->setType(Invoice::TYPE['LOYER'])
            ->setEtat(Invoice::ETAT[$etat])
            ->setDate($date)
            ->setEcheance($echeance)
            ->setMontant($total)
            ->setMontantHt($total)
            ->setLibelle($libelle);
        $this->em->persist($invoiceRent);

        //EFFECTUER UN PAIMENT EN CAS DE PAIEMENT
        if ($etat && $type === Rent::TYPE['LOYER'] && $item->verse > 0) {
            $payment = new Payment();
            $payment
                ->setAgency($agency)
                ->setInvoice($invoiceRent)
                ->setMontant($item->verse)
                ->setMode(Payment::MODE['ESPECE'])
                ->setDate($date)
                ->setEffectue(Payment::EFFECTUE['LUI MEME'])
                ->setEtat(Payment::ETAT['INVALIDE'])
                ->setTiers($contract->getTenant()->getNom());
            $this->em->persist($payment);
        }
    }

    /**
     * @param object $item
     * @param Contract $contract
     * @return void
     */
    public function add(object $item, Contract $contract)
    {
        $contract
            ->setIsSigned(isset($item->isSigned) && TypeVariable::is_not_null($item->isSigned) ? $item->isSigned : false)
            ->setPasPorte(isset($item->pasPorte) && TypeVariable::is_not_null($item->pasPorte) ? $item->pasPorte : 0)
            ->setNbrMoratoire($item->nbrMoratoire)
            ->setPeriodicite(Contract::PERIODICITE[$item->periodicite])
            ->setCautionReverser(Contract::CAUTION[$item->cautionReverser])
            ->setType(Contract::TYPE[$item->type])
            ->setMoratoire($item->moratoire)
            ->setRenouveler($item->renouveler)
            ->setLoyer($item->loyer)
            ->setCharge($item->charge)
            ->setLoyerCharge($item->loyerCharge)
            ->setPrcRetard($item->prcRetard)
            ->setCaution($item->caution)
            ->setAvance($item->avance)
            ->setMontant($item->montant)
            ->setMoisCaution($item->moisCaution)
            ->setMoisAvance($item->moisAvance)
            ->setLimite($item->limite)
            ->setDateSign(new \DateTime($item->dateSign))
            ->setDateEntr(new \DateTime($item->dateEntr))
            ->setDateEcheance(new \DateTime($item->dateEcheance))
            ->setDateE(isset($item->dateE) && TypeVariable::is_not_null($item->dateE) ? new \DateTime($item->dateE) : null)
            ->setDateF(isset($item->dateFa) && TypeVariable::is_not_null($item->dateFa) ? new \DateTime($item->dateFa) : null)
            ->setDateFin(new \DateTime($item->dateFin));
        $this->em->persist($contract);
    }

    /**
     * @param object $data
     * @throws ExceptionApi
     * @return Contract
     */
    public function signed(object $data)
    {
        $contract = $this->contractRepository->findOneByUuid($data->contract);
        if (!$contract) {
            throw new ExceptionApi(
                "Ce contrat est introuvable.",
                ["msg" => "Ce contrat est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $signed = $this->folderRepository->findOneByUuid($data->folderUuid);
        $oldPath = [];
        // foreach ($signed->getFiles() as $key => $value) {
        //     array_push($oldPath, $value->getFullPath());
        // }
        $contract
            ->setSigned($signed)
            ->setSignedUuid(isset($data->folderUuid) ? $data->folderUuid : null);
        $this->em->persist($contract);

        // if(count($data->files) > 0){
        //     if (isset($data->files) && $data->files) {
        //         foreach ($data->files as $item) {
        //             $this->uploaderManager->signed($item, $contract);
        //         }
        //     }
        // }else {
        //     $contract
        //         ->setSigned(null)
        //         ->setSignedUuid(null);

        //     $this->em->remove($signed);

        // }
        $this->em->flush();

        foreach ($oldPath as $key => $item) {
            // suppresion de l'ancien image background
            if($item){
                $this->uploaderManager->deleteFile($item);
            }
        }
        return $contract;
    }

    /**
     * @param object $data
     * @param [type] $entity
     * @return void
     */
    public function upload(object $data, $entity)
    {
        if (isset($data->files) && $data->files)
            foreach ($data->files as $item) {
                $this->uploaderManager->create($item, $entity);
            }
    }

    /**
     * @param \DateTime $echeance
     * @return string
     */
    public function etat(\DateTime $echeance): string
    {
        $etat = 'ATTENTE';
        $date = new \DateTime('now');
        if ($echeance < $date) {
            $etat = 'IMPAYE';
        }
        return $etat;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @param boolean $up
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency, bool $up)
    {
        $this->contraintManager->contract($agency);
        $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
        if (!$tenant) {
            throw new ExceptionApi(
                "Ce locataire n'existe pas.",
                ["msg" => "Ce locataire n'existe pas."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($tenant->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous ne pouvez pas avoir accès aux données de ce locataire.",
                ["msg" => "Vous ne pouvez pas avoir accès aux données de ce locataire."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $rental = $this->rentalRepository->findOneBy(['uuid' => $data->rental, 'agency' => $agency]);
        if ($up === false && $rental->getEtat() === Rental::ETAT['INDISPONIBLE']) {
            throw new ExceptionApi(
                "Cette locative n'est plus sous la coupole de votre agence pour cause de résiliation.",
                ["msg" => "Cette locative n'est plus sous la coupole de votre agence pour cause de résiliation."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($up === false && $rental->getEtat() !== Rental::ETAT['DISPONIBLE']) {
            throw new ExceptionApi(
                "Impossible de créer un contrat avec une locative occupée",
                ["msg" => "Impossible de créer un contrat avec une locative occupée."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($data->moratoire === true && empty($data->deadlines)) {
            throw new ExceptionApi(
                "Vous devez obligatoirement définir un éhéancier de paiement en cas de moratoire.",
                ["msg" => "Vous devez obligatoirement définir un éhéancier de paiement en cas de moratoire."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!empty($data->options)) {
            foreach ($data->options as $value) {
                if (!$value->libelle || $value->prix < 0 || $value->qte <= 0 || $value->tva < 0 || $value->remise < 0) {
                    throw new ExceptionApi(
                        "Vous devez obligatoirement définir des libellés et des montants pour vos options de factures.",
                        ["msg" => "Vous devez obligatoirement définir des libellés et des montants pour vos options de factures."],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
        }
        if (!empty($data->deadlines)) {
            foreach ($data->deadlines as $value) {
                if (!$value->date || $value->montant <= 0) {
                    throw new ExceptionApi(
                        "Vous devez obligatoirement définir des dates et montants pour l'écheancier.",
                        ["msg" => "Vous devez obligatoirement définir des dates et montants pour l'écheancier."],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
        }
        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à ces données.",
                ["msg" => "Vous n'avez pas accès à ces données."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
