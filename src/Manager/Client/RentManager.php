<?php

namespace App\Manager\Client;

use App\Entity\Client\Rent;
use App\Helpers\DateHelper;
use App\Entity\Admin\Agency;
use App\Entity\Client\Notice;
use App\Entity\Client\Invoice;
use App\Entity\Client\Contract;
use App\Exception\ExceptionApi;
use App\Entity\Client\Terminate;
use App\Entity\Client\OptionNotice;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\RentRepository;
use App\Repository\Client\NoticeRepository;
use App\Repository\Client\InvoiceRepository;
use App\Entity\Client\OptionInvoiceRepayment;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\PenalityRepository;
use App\Repository\Client\TerminateRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionInvoiceRepaymentRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class RentManager
{
    /** @var EntityManagerInterface */
    private $em;
    /** @var User */
    private $user;
    /** @var RentRepository $rentRepository */
    private $rentRepository;
    private $noticeRepository;
    private $invoiceRepository;
    private $contractRepository;
    private $penalityRepository;
    private $terminateRepository;
    private $optionInvoiceRepaymentRepository;
    public function __construct(
        EntityManagerInterface $em,
        RentRepository $rentRepository,
        NoticeRepository $noticeRepository,
        InvoiceRepository $invoiceRepository,
        TokenStorageInterface $tokenStorage,
        ContractRepository $contractRepository,
        PenalityRepository $penalityRepository,
        TerminateRepository $terminateRepository,
        OptionInvoiceRepaymentRepository $optionInvoiceRepaymentRepository
    ) {
        $this->em = $em;
        $this->rentRepository = $rentRepository;
        $this->noticeRepository = $noticeRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->penalityRepository = $penalityRepository;
        $this->contractRepository = $contractRepository;
        $this->terminateRepository = $terminateRepository;
        $this->optionInvoiceRepaymentRepository = $optionInvoiceRepaymentRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @param string $generation
     * @throws ExceptionApi
     * @return void
     */
    public function create(object $data, Agency $agency, string $generation)
    {
        /** @var Contract $contract */
        $contract = $this->contractRepository->findOneByUuid($data->contract);
        foreach ($data->rents as $item) {
            $this->checkRequirements($agency, $item, $contract, null);
            $this->add($item, $contract, $agency, $generation);
        }
        $this->em->flush();
        return $data->rents;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @param string $generation
     * @throws ExceptionApi
     * @return Rent
     */
    public function generate(object $data, Agency $agency, string $generation)
    {
        $contract = $this->contractRepository->findOneByUuid($data->contract);
        $this->checkRequirements($agency, $data, $contract, 'GENERER');
        return $this->add($data, $contract, $agency, $generation);
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function import(object $data, Agency $agency)
    {
        foreach ($data as $item) {
            $contract = $this->contractRepository->findOneByUuid($data->contract);
            $this->checkRequirements($agency, $item, $contract, null);
            $this->add($item, $contract, $agency, Invoice::MODE['AUTO']);
        }
    }

    /**
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        /** @var Rent $rent */
        $rent = $this->rentRepository->findOneByUuid($uuid);
        if ($rent && $rent->getAgency()->getUuid() !== $agency->getUuid()) {
            throw new ExceptionApi(
                "Vous n'etes pas autorisé a supprimé ce loyer.",
                ['msg' => "Vous n'etes pas autorisé a supprimé ce loyer."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!$rent) {
            throw new ExceptionApi("Le loyer est introuvable.",
                ['msg' => "Le loyer est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        /** @var OptionInvoiceRepayment $option */
        $option = $this->optionInvoiceRepaymentRepository->findOneBy(['invoice' => $rent->getInvoice()]);
        if ($option && ($rent->getInvoice()->getEtat() === 'EN COURS' || $rent->getInvoice()->getEtat() === 'SOLDE')) {
            throw new ExceptionApi("Ce loyer ne peut être supprimé, car il a déjà fait l'objet d'un reversement.",
                ['msg' => "Ce loyer ne peut être supprimé, car il a déjà fait l'objet d'un reversement."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($rent);
        $this->em->flush();
    }

    /**
     * @param object $data
     * @param Contract $contract
     * @param Agency $agency
     * @param string $generation
     * @return Rent
     */
    public function add(object $data, Contract $contract, Agency $agency, string $generation): Rent
    {
        $echeance = null;
        $libelle = null;
        $date = null;
        $etat = null;
        $total = 0;
        $mode = $generation === Invoice::MODE['AUTO'] ? Invoice::MODE['AUTO'] : Invoice::MODE['MANUEL'];
        
        if($contract->getPeriodicite() === Contract::PERIODICITE['TRIMESTRIEL'] || $contract->getPeriodicite() === Contract::PERIODICITE['SEMESTRIEL']){
            $mois = $this->checkLibelle($contract->getPeriodicite(), $data->periode, $data->annee);
            $echeance = $this->checkEcheance($contract->getPeriodicite(), $data->periode, $data->annee, $contract->getLimite());
            $date = $this->checkMois($contract->getPeriodicite(), $data->periode, $data->annee);
            $libelle = 'Facture du '.$libelle;

            $this->checkRequimentsTrimestreOrSemestreExist($agency, $contract, $date, $mois);
        } else if($contract->getPeriodicite() === Contract::PERIODICITE['ANNUEL']){
            $mois = 'Loyer annuel de '. (new \DateTime($data->annee))->format('Y');
            $echeance = new \DateTime($contract->getLimite() . '-' . '12' . '-' .(new \DateTime($data->annee))->format('Y'));
            $date = new \DateTime('01'. '-' .'01' . '-' .(new \DateTime($data->annee))->format('Y'));
            $libelle = 'Facture du '.$libelle;

            $this->checkRequimentsAnnuelExist($agency, $contract, $date, $mois);
        }else {
            $month = isset($data->mois) ? $data->mois : $data->rents[0]->mois;
            $echeance = new \DateTime($contract->getLimite() . '-' . (new \DateTime($month))->format('m-Y'));
            $libelle = "Facture du loyer de " . DateHelper::MONTH_FR[(new \DateTime($month))->format('F')] . " " . (new \DateTime($month))->format('Y');

            $mois = ($contract->getPeriodicite() === Contract::PERIODICITE["JOURNALIER"]) ? "Loyer journalier du " . (new \DateTime($month))->format('d') . " " . DateHelper::MONTH_FR[(new \DateTime($month))->format('F')] . "" . (new \DateTime($month))->format('Y') :
                "Loyer de " . DateHelper::MONTH_FR[(new \DateTime($month))->format('F')] . " " . (new \DateTime($month))->format('Y');
            $date = ($contract->getPeriodicite() === Contract::PERIODICITE["JOURNALIER"]) ? new \DateTime($month) : (new \DateTime($month))->format('Y-m') . '-01';
        }
        
        $etat = $this->etatRent($contract, $data, $echeance);

        $total = isset($data->total) ? $data->total : (isset($data->rents[0]->total) ? $data->rents[0]->total : 0);
        $loyer = isset($data->loyer) ? $data->loyer : (isset($data->rents[0]->loyer) ? $data->rents[0]->loyer : 0);
        $charge = isset($data->charge) ? $data->charge : (isset($data->rents[0]->charge) ? $data->rents[0]->charge : 0);

        $rent = new Rent();
        $rent
            ->setAgency($agency)
            ->setContract($contract)
            ->setType(RENT::TYPE['LOYER'])
            ->setMois($mois)
            ->setMontant($total)
            ->setLoyer($loyer)
            ->setCharge($charge);

        $invoice = new Invoice();
        $invoice
            ->setAgency($agency)
            ->setContract($contract)
            ->setType(Invoice::TYPE['LOYER'])
            ->setLibelle($libelle)
            ->setMontant($total)
            ->setEtat($etat)
            ->setRent($rent)
            ->setMontantReversementLoyerNet($loyer)
            ->setMontantReversementCharges($charge)
            ->setEcheance($echeance)
            ->setMontantHt($total)
            ->setGeneration($mode);
        $this->em->persist($invoice);
        $rent->setInvoice($invoice);
            
        if($contract->getPeriodicite() === Contract::PERIODICITE['TRIMESTRIEL'] || $contract->getPeriodicite() === Contract::PERIODICITE['SEMESTRIEL']){
            $invoice->setDate($date);
            $rent
                ->setDate($date)
                ->setTrimestre($data->periode)
            ;
        }else if($contract->getPeriodicite() === Contract::PERIODICITE['ANNUEL']){
            $invoice->setDate($date);
            $rent->setDate($date);
        }else{
            $invoice->setDate(new \DateTime($date));
            $rent->setDate(new \DateTime($date));
        }
        $this->em->persist($rent);
        $invoice->setRent($rent);
        $this->em->persist($invoice);

        $this->genereNotice($agency, $rent, $contract);

        return $rent;
    }

    public function genereNotice($agency, $rent, $contract)
    {
        $paye = 0;
        $impaye = 0;
        $libelle = (
            $contract->getPeriodicite() === Contract::PERIODICITE['JOURNALIER'] || 
            $contract->getPeriodicite() === Contract::PERIODICITE['MENSUEL']
        ) ? "Avis d'écheance du mois de " . DateHelper::MONTH_YEAR($rent->getDate()) : 
        "Avis d'écheance du mois de " . DateHelper::MONTH_YEAR($rent->getDate());

        $check = $this->noticeRepository->findOneBy(['agency' => $agency, 'rent' => $rent, 'libelle' => $libelle]);
        $notice = $check ? $check : new Notice();
        $notice
            ->setLibelle($existe ?? $libelle)
            ->setPaye($rent->getInvoice()->getPaye())
            ->setImpaye($rent->getInvoice()->getImpaye())
            ->setMontant($rent->getInvoice()->getMontant())
            ->setAgency($contract->getAgency())
            ->setContract($contract)
            ->setRent($rent);
        $this->em->persist($notice);

        $opt = new OptionNotice();
        $opt
            ->setType(OptionNotice::TYPE['LOYER'])
            ->setLibelle($rent->getInvoice()->getLibelle())
            ->setMois($rent->getMois())
            ->setInvoice($rent->getInvoice())
            ->setMontant($rent->getInvoice()->getMontant())
            ->setAgency($contract->getAgency())
            ->setQte(1)
            ->setPaye($rent->getInvoice()->getPaye())
            ->setImpaye($rent->getInvoice()->getImpaye())
            ->setNotice($notice)
        ;
        $paye += $rent->getInvoice()->getPaye();
        $impaye += $rent->getInvoice()->getImpaye();
        $invoices = $this->invoiceRepository->findBy(['agency' => $agency, 'contract' => $contract, 'etat' => Invoice::ETAT['IMPAYE'], 'type' => Invoice::TYPE['LOYER']]);

        foreach ($invoices as $invoice) {
            if($invoice && $invoice->getRent() && $invoice->getRent()->getId() !== $rent->getId()){
                $option = new OptionNotice();
                $option
                    ->setType(OptionNotice::TYPE['OPTION'])
                    ->setLibelle($invoice->getLibelle())
                    ->setMois($invoice->getRent()->getMois())
                    ->setInvoice($invoice)
                    ->setMontant($invoice->getMontant())
                    ->setAgency($contract->getAgency())
                    ->setQte(1)
                    ->setPaye($invoice->getPaye())
                    ->setImpaye($invoice->getImpaye())
                    ->setNotice($notice)
                ;
                $this->em->persist($option);
                $paye += $invoice->getPaye();
                $impaye += $invoice->getImpaye();
            }
        }
        $notice
            ->setPaye($paye)
            ->setImpaye($impaye)
            ->setMontant($paye + $impaye);
        // $this->em->persist($opt);
    }

    public function checkRequimentsAnnuelExist($agency, $contract, $date, $mois)
    {
        $rent = $this->rentRepository->findOneBy(['contract' => $contract, 'date' => $date, 'agency' => $agency]);
        if ($rent) {
            throw new ExceptionApi(
                'Le '.$mois. 'existe déjà.',
                ['msg' => 'Le '.$mois. 'existe déjà.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function checkRequimentsTrimestreOrSemestreExist($agency, $contract, $date, $mois)
    {
        $rent = $this->rentRepository->findOneBy(['contract' => $contract, 'date' => $date, 'agency' => $agency]);
        if ($rent) {
            throw new ExceptionApi(
                'Le '.$mois. 'existe déjà.',
                ['msg' => 'Le '.$mois. 'existe déjà.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function checkLibelle($type, $trimestre, $annee)
    {
        $date = new \DateTime($annee);
        $mois = null;
        if($type === 'TRIMESTRIEL'){
            switch ($trimestre) {
                case 'PREMIER':
                    $mois = 'Loyer de Janvier à Mars '. $date->format('Y');
                    break;
                case 'DEUXIEME':
                    $mois = 'Loyer de Avril à Juin '. $date->format('Y');
                    break;
                case 'TROISIEME':
                    $mois = 'Loyer de Juillet à Septembre '. $date->format('Y');
                    break;
                case 'QUATRIEME':
                    $mois = 'Loyer de Octobre à Decembre '. $date->format('Y');
                    break;
            }
        }else if($type === 'SEMESTRIEL'){
            switch ($trimestre) {
                case 'PREMIER':
                    $mois = 'Loyer de Janvier à Juin '. $date->format('Y');
                    break;
                case 'DEUXIEME':
                    $mois = 'Loyer de Juillet à Decembre '. $date->format('Y');
                    break;
            }
        }
        return $mois;
    }

    public function checkEcheance($type, $trimestre, $annee, $limite)
    {
        $date = new \DateTime($annee);
        $mois = null;
        $echeance = null;
        if($type === 'TRIMESTRIEL'){
            switch ($trimestre) {
                case 'PREMIER':
                    $mois = '03';
                    break;
                case 'DEUXIEME':
                    $mois = '06';
                    break;
                case 'TROISIEME':
                    $mois = '09';
                    break;
                case 'QUATRIEME':
                    $mois = '12';
                    break;
            }
        }else if($type === 'SEMESTRIEL'){
            switch ($trimestre) {
                case 'PREMIER':
                    $mois = '06';
                    break;
                case 'DEUXIEME':
                    $mois = '12';
                    break;
            }
        }
        $echeance = new \DateTime($limite . '-' .$mois . '-' .$date->format('Y'));
        return $echeance;
    }

    public function checkMois($type, $trimestre, $annee)
    {
        $date = new \DateTime($annee);
        $mois = null;
        $echeance = null;
        if($type === 'TRIMESTRIEL'){
            switch ($trimestre) {
                case 'PREMIER':
                    $mois = '01';
                    break;
                case 'DEUXIEME':
                    $mois = '04';
                    break;
                case 'TROISIEME':
                    $mois = '7';
                    break;
                case 'QUATRIEME':
                    $mois = '10';
                    break;
            }
        }else if($type === 'SEMESTRIEL'){
            switch ($trimestre) {
                case 'PREMIER':
                    $mois = '01';
                    break;
                case 'DEUXIEME':
                    $mois = '07';
                    break;
            }
        }
        $echeance = new \DateTime('01'. '-' .$mois . '-' .$date->format('Y'));
        return $echeance;
    }

    /**
     * @param Contract $contract
     * @param object $data
     * @return string
     */
    public function etatRent(Contract $contract, object $data, $echeance = null): string
    {
        $etat = '';
        if($contract->getPeriodicite() === Contract::PERIODICITE['TRIMESTRIEL'] || $contract->getPeriodicite() === Contract::PERIODICITE['SEMESTRIEL'] || $contract->getPeriodicite() === Contract::PERIODICITE['ANNUEL']){
            $etat =  Invoice::ETAT[$echeance < new \DateTime('now') ? 'IMPAYE' : 'ATTENTE'];
        } else {
            $mois = isset($data->mois) ? $data->mois : $data->rents[0]->mois;
            $date = new \DateTime($contract->getLimite() . '-' . (new \DateTime($mois))->format('m-Y'));
            $etat =  Invoice::ETAT[$date < new \DateTime('now') ? 'IMPAYE' : 'ATTENTE'];
        }
        
        return $etat;
    }

    /**
     * Validation
     * @param Agency $agency
     * @param object $data
     * @param Contract $contract
     * @param string|null $action
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(Agency $agency, object $data, Contract $contract, ?string $action)
    {
        if (!$contract) {
            throw new ExceptionApi(
                'Ce contrat est introuvable.',
                ['msg' => 'Ce contrat est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if($contract->getPeriodicite() !== Contract::PERIODICITE['TRIMESTRIEL'] && $contract->getPeriodicite() !== Contract::PERIODICITE['SEMESTRIEL'] && $contract->getPeriodicite() !== Contract::PERIODICITE['ANNUEL']){
            if (isset($action) && $action !== 'GENERER' || $action === null) {
                $mois = isset($data->mois) ? $data->mois : $data->rents[0]->mois;
                $date = $contract->getPeriodicite() === Contract::PERIODICITE['JOURNALIER'] ? new \DateTime($mois) : new \DateTime((new \DateTime($mois))->format('Y-m') . '-01');
                $check = $this->rentRepository->findOneBy(['contract' => $contract, 'agency' => $agency, 'date' => $date]);
                if ($check) {
                    throw new ExceptionApi(
                        'Un loyer du mois de ' . $check->getMois() . ' existe déjà.',
                        ['msg' => 'Un loyer du mois de ' . $check->getMois() . ' existe déjà.'],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
                /** @var Terminate $terminate */
                $terminate = $this->terminateRepository->findOneByContract($contract);
                if ($terminate) {
                    throw new ExceptionApi(
                        "Résiliation en cours dont le processus n'a pas encore été aboutir.",
                        ['msg' => "Résiliation en cours dont le processus n'a pas encore été aboutir."],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
        }
    }

    /**
     * @param \DateTime $date
     * @param Contract $contract
     * @param Agency $agency
     * @return Rent|null
     */
    public function checkRentExist(\DateTime $date, Contract $contract, Agency $agency): ?Rent
    {
        $date = $contract->getPeriodicite() === Contract::PERIODICITE['JOURNALIER'] ? $date : new \DateTime($date->format('Y-m') . '-01');
        $check = $this->rentRepository->findOneBy(['contract' => $contract, 'agency' => $agency, 'date' => $date]);
        if (!$check) {
            throw new ExceptionApi(
                "Cet loyer n'existe pas.",
                ['msg' => "Cet loyer n'existe pas."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($check->getAgency() !== $this->user->getAgency()) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à cette ressource.",
                ['msg' => "Vous n'avez pas accès à cette ressource."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $checkPenality = $this->penalityRepository->findOneBy(['rent' => $check]);
        if ($checkPenality) {
            throw new ExceptionApi(
                "Il existe déjà une pénalité lié a ce loyer.",
                ['msg' => "Il existe déjà une pénalité lié a ce loyer."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        return $this->rentRepository->findOneBy(['agency' => $agency, 'date' => $date, 'contract' => $contract]);
    }
}
