<?php

namespace App\Manager\Client;

use App\Entity\Client\GroupedContract;
use App\Helpers\DateHelper;
use App\Entity\Client\Rent;
use App\Entity\Admin\Agency;
use App\Entity\Client\Invoice;
use App\Entity\Client\Contract;
use App\Entity\Client\OptionInvoiceRepayment;
use App\Exception\ExceptionApi;
use App\Entity\Client\Terminate;
use App\Repository\Client\GroupedContractRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\RentRepository;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\OptionInvoiceRepaymentRepository;
use App\Repository\Client\PenalityRepository;
use App\Repository\Client\TerminateRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class OldRentManager
{
    /** @var EntityManagerInterface */
    private $em;
    /** @var User */
    private $user;
    /** @var RentRepository $rentRepository */
    private $rentRepository;
    private $contractRepository;
    private $penalityRepository;
    private $terminateRepository;
    private $optionInvoiceRepaymentRepository;
    private $groupedContractRepository;
    public function __construct(
        EntityManagerInterface $em,
        RentRepository $rentRepository,
        TokenStorageInterface $tokenStorage,
        ContractRepository $contractRepository,
        PenalityRepository $penalityRepository,
        TerminateRepository $terminateRepository,
        OptionInvoiceRepaymentRepository $optionInvoiceRepaymentRepository,
        GroupedContractRepository $groupedContractRepository
    ) {
        $this->em = $em;
        $this->rentRepository = $rentRepository;
        $this->penalityRepository = $penalityRepository;
        $this->contractRepository = $contractRepository;
        $this->terminateRepository = $terminateRepository;
        $this->optionInvoiceRepaymentRepository = $optionInvoiceRepaymentRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
        $this->groupedContractRepository = $groupedContractRepository;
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
     * @param string $generation
     * @throws ExceptionApi
     * @return Rent
     */
    public function generateG(object $data, Agency $agency, string $generation)
    {
        $contract = $this->groupedContractRepository->findOneByUuid($data->contract);
        $this->checkRequirementsG($agency, $data, $contract, 'GENERER');
        return $this->addG($data, $contract, $agency, $generation);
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
        if ($option) {
            throw new ExceptionApi("Ce loyer ne peut être supprimé, car il a déjà fait l'object d'un reversement.",
                ['msg' => "Ce loyer ne peut être supprimé, car il a déjà fait l'object d'un reversement."],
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
        
        if($contract->getPeriodicite() === Contract::PERIODICITE['TRIMESTRIEL']){
            $libelle = "Facture du loyer de ".$data->mois;
            $l = $contract->getLimite();
            $m = ['1'=>'01', '2'=>'04', '3'=>'07', '4'=>'10'];
            $echeance = new \DateTime($l."-".$m[$data->index > 0 ? $data->index : '1']."-".$data->year);
            $date = (new \DateTime("01-".$m[$data->index > 0 ? $data->index : '1']."-".$data->year))->format('Y-m-d');
            $mois = "Loyer de ".$data->mois;
        } else {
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

        $invoice = new Invoice();
        $invoice
            ->setAgency($agency)
            ->setContract($contract)
            ->setType(Invoice::TYPE['LOYER'])
            ->setLibelle($libelle)
            ->setDate(new \DateTime($date))
            ->setMontant($total)
            ->setEtat($etat)
            ->setEcheance($echeance)
            ->setMontantHt($total)
            ->setGeneration($mode);
        $this->em->persist($invoice);
        $rent = new Rent();
        $rent
            ->setAgency($agency)
            ->setContract($contract)
            ->setType(RENT::TYPE['LOYER'])
            ->setMois($mois)
            ->setDate(new \DateTime($date))
            ->setMontant($total)
            ->setLoyer($loyer)
            ->setInvoice($invoice)
            ->setCharge($charge);
        $this->em->persist($rent);

        $invoice->setRent($rent);
        $this->em->persist($invoice);

        return $rent;
    }

    /**
     * @param object $data
     * @param Contract $contract
     * @param Agency $agency
     * @param string $generation
     * @return Rent
     */
    public function addG(object $data, GroupedContract $contract, Agency $agency, string $generation): Rent
    {
        $echeance = null;
        $libelle = null;
        $date = null;
        $etat = null;
        $total = 0;
        $mode = $generation === Invoice::MODE['AUTO'] ? Invoice::MODE['AUTO'] : Invoice::MODE['MANUEL'];

        if($contract->getPeriodicite() === GroupedContract::PERIODICITE['TRIMESTRIEL']){
            $libelle = "Facture du loyer de ".$data->mois;
            $l = $contract->getLimite();
            $m = ['1'=>'01', '2'=>'04', '3'=>'07', '4'=>'10'];
            $echeance = new \DateTime($l."-".$m[$data->index > 0 ? $data->index : '1']."-".$data->year);
            $date = (new \DateTime("01-".$m[$data->index > 0 ? $data->index : '1']."-".$data->year))->format('Y-m-d');
            $mois = "Loyer de ".$data->mois;
        } else {
            $month = isset($data->mois) ? $data->mois : $data->rents[0]->mois;
            $echeance = new \DateTime($contract->getLimite() . '-' . (new \DateTime($month))->format('m-Y'));
            $libelle = "Facture du loyer de " . DateHelper::MONTH_FR[(new \DateTime($month))->format('F')] . " " . (new \DateTime($month))->format('Y');

            $mois = ($contract->getPeriodicite() === Contract::PERIODICITE["JOURNALIER"]) ? "Loyer journalier du " . (new \DateTime($month))->format('d') . " " . DateHelper::MONTH_FR[(new \DateTime($month))->format('F')] . "" . (new \DateTime($month))->format('Y') :
                "Loyer de " . DateHelper::MONTH_FR[(new \DateTime($month))->format('F')] . " " . (new \DateTime($month))->format('Y');
            $date = ($contract->getPeriodicite() === Contract::PERIODICITE["JOURNALIER"]) ? new \DateTime($month) : (new \DateTime($month))->format('Y-m') . '-01';
        }

        $etat = $this->etatRentG($contract, $data, $echeance);

        $total = isset($data->total) ? $data->total : (isset($data->rents[0]->total) ? $data->rents[0]->total : 0);
        $loyer = isset($data->loyer) ? $data->loyer : (isset($data->rents[0]->loyer) ? $data->rents[0]->loyer : 0);
        $charge = isset($data->charge) ? $data->charge : (isset($data->rents[0]->charge) ? $data->rents[0]->charge : 0);

        $invoice = new Invoice();
        $invoice
            ->setAgency($agency)
            ->setGroupedContract($contract)
            ->setType(Invoice::TYPE['LOYER'])
            ->setLibelle($libelle)
            ->setDate(new \DateTime($date))
            ->setMontant($total)
            ->setEtat($etat)
            ->setEcheance($echeance)
            ->setMontantHt($total)
            ->setGeneration($mode);
        $this->em->persist($invoice);
        $rent = new Rent();
        $rent
            ->setAgency($agency)
            ->setGroupedContract($contract)
            ->setType(RENT::TYPE['LOYER'])
            ->setMois($mois)
            ->setDate(new \DateTime($date))
            ->setMontant($total)
            ->setLoyer($loyer)
            ->setInvoice($invoice)
            ->setCharge($charge);
        $this->em->persist($rent);

        $invoice->setRent($rent);
        $this->em->persist($invoice);

        return $rent;
    }

    /**
     * @param Contract $contract
     * @param object $data
     * @return string
     */
    public function etatRent(Contract $contract, object $data, $echeance = null): string
    {
        $etat = '';
        if($contract->getPeriodicite() === Contract::PERIODICITE['TRIMESTRIEL']){
            $etat =  Invoice::ETAT[$echeance < new \DateTime('now') ? 'IMPAYE' : 'ATTENTE'];
        } else {
            $mois = isset($data->mois) ? $data->mois : $data->rents[0]->mois;
            $date = new \DateTime($contract->getLimite() . '-' . (new \DateTime($mois))->format('m-Y'));
            $etat =  Invoice::ETAT[$date < new \DateTime('now') ? 'IMPAYE' : 'ATTENTE'];
        }

        return $etat;
    }

    /**
     * @param Contract $contract
     * @param object $data
     * @return string
     */
    public function etatRentG(GroupedContract $contract, object $data, $echeance = null): string
    {
        $etat = '';
        if($contract->getPeriodicite() === GroupedContract::PERIODICITE['TRIMESTRIEL']){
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

    /**
     * Validation
     * @param Agency $agency
     * @param object $data
     * @param Contract $contract
     * @param string|null $action
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirementsG(Agency $agency, object $data, GroupedContract $contract, ?string $action)
    {
        if (!$contract) {
            throw new ExceptionApi(
                'Ce contrat est introuvable.',
                ['msg' => 'Ce contrat est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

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