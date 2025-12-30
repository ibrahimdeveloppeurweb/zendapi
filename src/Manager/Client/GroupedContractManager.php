<?php

namespace App\Manager\Client;

use App\Entity\Client\GroupedContract;
use App\Repository\Client\GroupedContractRepository;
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
use App\Entity\Client\Deadline;
use App\Entity\Client\OptionInvoice;
use App\Manager\Extra\UploaderManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Manager\Client\ContraintManager;
use App\Repository\Extra\FolderRepository;
use App\Repository\Client\RentalRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\DeadlineRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionInvoiceRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class GroupedContractManager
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
    /** @var GroupedContractRepository */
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
        GroupedContractRepository $contractRepository,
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
     * @return GroupedContract
     */
    public function create(object $data, Agency $agency)
    {

        $this->checkRequirements($data, $agency, false);
        /** @var Tenant $tenant */
        $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
        $rentals = [];
        if (isset($data->rentals) && is_array($data->rentals) && count($data->rentals) > 0) {
            foreach ($data->rentals as $uuid) {
                $rental = $this->rentalRepository->findOneByUuid($uuid);
                if($rental) {
                    $rental->setEtat(Rental::ETAT['RESERVE']);
                    $this->em->persist($rental);
                    $rentals[] = $rental;
                }
            }
        }
        $jour = ((int)$data->limite < 10) ? '0' . $data->limite : $data->limite;

        //CONTRACT
        $contract = new GroupedContract();
        $contract
            ->setAgency($agency)
            ->setTenant($tenant)
            ->setEtat(GroupedContract::ETAT['INACTIF'])
            ->setModePaiement((isset($data->modePaiement) && \in_array(\strtoupper($data->modePaiement), GroupedContract::MODE_PAIEMENT))?GroupedContract::MODE_PAIEMENT[\strtoupper($data->modePaiement)]:GroupedContract::MODE_PAIEMENT['AVANT_CONSOMMATION']);

        if($rentals && count($rentals) > 0) {
            foreach ($rentals as $rental) {
                $contract->addRental($rental);
            }
        }

        $this->add($data, $contract);
        $this->em->persist($contract);


        //FACTURE D'ENTREE
        $echeance = new \DateTime($jour . '-' . (new \DateTime($data->dateEntr))->format('m-Y'));
        $etat = $this->etat($echeance);
        $libelle = "Facture d'entrée du " . $rentals[0]->getHouse()->getNom();
        if ($rentals && count($rentals) > 0) {
            $portes = [];
            foreach ($rentals as $rental) {
                $portes[] = 'Porte N°' . $rental->getPorte();
            }
            $libelle .= ' ' . implode(' - ', $portes);
        }
        $invoice = new Invoice();
        $invoice
            ->setAgency($agency)
            ->setGroupedContract($contract)
            ->setType(Invoice::TYPE['ENTREE'])
            ->setEtat(Invoice::ETAT[$etat])
            ->setDate(new \DateTime($data->dateEntr))
            ->setEcheance($echeance)
            ->setMontant($data->montant)
            ->setMontantHt($data->montantHt)
            ->setMontantTva($data->montantTva)
            ->setMontantRemise($data->montantRemise)
            ->setLibelle($libelle);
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

        if (!empty($data->rents)) {
            //CAS DES LOYERS PRECEDENTS
            foreach ($data->rents as $item) {
                if ($item->type === Rent::TYPE['AVANCE']) { //LOYER AVANCE
                    $this->addRent($item, $data, $jour, $contract, $agency, true);
                } elseif ($item->type === Rent::TYPE['LOYER']) { //LOYER PRECEDENT
                    $this->addRent($item, $data, $jour, $contract, $agency, true);
                }
            }
        }

        $this->em->flush();
        return $contract;
    }

    /**
     * @param object $data
     * @param GroupedContract $contract
     * @param Agency $agency
     * @return GroupedContract
     */
    public function update(object $data,  $contract, Agency $agency): GroupedContract
    {
        $this->checkRequirements($data, $agency, true);
        /** @var GroupedContract $contract */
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

        $this->em->flush();
        return $contract;
    }

    /**
     * @param string $uuid
     * @throws ExceptionApi
     * @return GroupedContract[]
     */
    public function activate($data): array
    {
        $row = [];
        foreach ($data->checkedAll as  $item) {
            /** @var GroupedContract $contract */
            $contract = $this->contractRepository->findOneByUuid($item->uuid);
            if (!$contract) {
                throw new ExceptionApi('Contrat introuvable');
            }
            if ($contract->getEtat() !== GroupedContract::ETAT['INACTIF']) {
                throw new ExceptionApi('Impossible d\'activer un contrat ' . strtolower($contract->getEtat()));
            }

            $rentals = $contract->getRentals();
            if ($rentals && count($rentals) > 0) {
                foreach ($rentals as $rental) {
                    $rental->setEtat(Rental::ETAT['OCCUPE']);
                    $this->em->persist($rental);
                }
            }
            $contract->setEtat(GroupedContract::ETAT['ACTIF']);
            $this->em->persist($contract);
            $row[] = $contract;
        }
        $this->em->flush();
        //Envoi d'SMS et MAIL
        /*foreach ($row as $contract) {
            $this->tenantMailing->contract($contract);
            $this->tenantSms->contrat($contract);
        }*/
        return $row;
    }

    /**
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid): GroupedContract
    {
        /** @var GroupedContract $contract */
        $contract = $this->contractRepository->findOneByUuid($uuid);
        if (!$contract) {
            throw new ExceptionApi(
                'Contrat introuvable',
                ["msg" => 'Contrat introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $rentals = $contract->getRentals();
        if ($rentals && count($rentals) > 0) {
            foreach ($rentals as $rental) {
                $rental->setEtat(Rental::ETAT['DISPONIBLE'])
                    ->setGroupedContract(null);
                $this->em->persist($rental);
            }
        }
        $this->em->remove($contract);
        $this->em->flush();
        return $contract;
    }

    /**
     * @param mixed $item
     * @param object $data
     * @param string $jour
     * @param GroupedContract $contract
     * @param Agency $agency
     * @param boolean $etat
     * @return void
     */
    public function addRent($item, object $data, string $jour, GroupedContract $contract, Agency $agency, bool $etat)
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
            ->setGroupedContract($contract)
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
            ->setGroupedContract($contract)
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
     * @param GroupedContract $contract
     * @return void
     */
    public function add(object $item, GroupedContract $contract)
    {
        $contract
            ->setIsSigned(isset($item->isSigned) && TypeVariable::is_not_null($item->isSigned) ? $item->isSigned : false)
            ->setPasPorte(isset($item->pasPorte) && TypeVariable::is_not_null($item->pasPorte) ? $item->pasPorte : 0)
            ->setPeriodicite(GroupedContract::PERIODICITE[$item->periodicite])
            ->setType(GroupedContract::TYPE[$item->type])
            ->setRenouveler($item->renouveler)
            ->setLoyer($item->loyer)
            ->setCharge($item->charge)
            ->setLoyerCharge($item->loyerCharge)
            ->setPrcRetard($item->prcRetard)
            ->setMontant($item->montant)
            ->setLimite($item->limite)
            ->setDateSign(new \DateTime($item->dateSign))
            ->setDateEntr(new \DateTime($item->dateEntr))
            ->setDateEcheance(new \DateTime($item->dateEcheance))
            ->setDateFin(new \DateTime($item->dateFin));
        $this->em->persist($contract);
    }

    /**
     * @param object $data
     * @throws ExceptionApi
     * @return GroupedContract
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
        $contract
            ->setSigned($signed)
            ->setSignedUuid(isset($data->folderUuid) ? $data->folderUuid : null);
        $this->em->persist($contract);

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
        if (isset($data->rentals)) {
            foreach ($data->rentals as $uuid) {
                $rental = $this->rentalRepository->findOneBy(['uuid' => $uuid, 'agency' => $agency]);
                if ($up === false && $rental->getEtat() === Rental::ETAT['INDISPONIBLE']) {
                    throw new ExceptionApi(
                        "Cette locative: Nª" . $rental->getPorte() . " n'est plus sous la coupole de votre agence pour cause de résiliation.",
                        ["msg" => "Cette locative: Nª" . $rental->getPorte() . " n'est plus sous la coupole de votre agence pour cause de résiliation."],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
                if ($up === false && $rental->getEtat() !== Rental::ETAT['DISPONIBLE']) {
                    throw new ExceptionApi(
                        "Impossible de créer un contrat avec une locative occupée. Locative: Nª" . $rental->getPorte(),
                        ["msg" => "Impossible de créer un contrat avec une locative occupée. Locative: Nª" . $rental->getPorte()],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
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
        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à ces données.",
                ["msg" => "Vous n'avez pas accès à ces données."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
