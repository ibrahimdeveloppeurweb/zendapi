<?php

namespace App\Manager\Client;

use App\Entity\Client\GroupedContract;
use App\Utils\Constants;
use App\Helpers\DateHelper;
use App\Entity\Client\Rent;
use App\Entity\Client\Notice;
use App\Entity\Client\Invoice;
use App\Entity\Client\Contract;
use App\Exception\ExceptionApi;
use App\Entity\Client\OptionNotice;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\NoticeRepository;
use App\Repository\Client\InvoiceRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionNoticeRepository;
use App\Repository\Client\PenalityRepository;

class NoticeManager
{
    private $em;
    private $noticeRepository;
    private $invoiceRepository;
    private $optionNoticeRepository;
    private $penalityRepository;
    public function __construct(
        EntityManagerInterface $em,
        NoticeRepository $noticeRepository,
        InvoiceRepository $invoiceRepository,
        OptionNoticeRepository $optionNoticeRepository,
        PenalityRepository $penalityRepository
    )
    {
        $this->em = $em;
        $this->noticeRepository = $noticeRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->optionNoticeRepository = $optionNoticeRepository;
        $this->penalityRepository = $penalityRepository;
    }

    /**
     * Ajout d'un avis d'echeance
     * @param object $data
     * @param Rent $rent
     * @param Contract $contract
     * @param float $paye
     * @param float $impaye
     * @param Notice|null $existe
     * @return Notice
     */
    public function create(object $data, ?Rent $rent, Contract $contract, float $paye, float $impaye, ?Notice $existe = null)
    {
        $total = $paye + $impaye;
        $libelle = (
            $contract->getPeriodicite() === Contract::PERIODICITE['JOURNALIER'] ||
            $contract->getPeriodicite() === Contract::PERIODICITE['MENSUEL']
        ) ? "Avis d'écheance du mois de " . DateHelper::MONTH_YEAR($rent->getDate()) :
            "Avis d'écheance du mois de " . DateHelper::MONTH_YEAR($rent->getDate());
        //"Avis d'écheance du mois de " . DateHelper::MONTH_YEAR($rent->getDate()) . " au mois de ". DateHelper::MONTH_YEAR($rent->getDate()->modify("+".Constants::PERIODICITE[$contract->getPeriodicite()]." month"))
        $notice = $existe ? $existe : new Notice();
        $notice
            ->setLibelle($existe ?? $libelle)
            ->setPaye($paye)
            ->setImpaye($impaye)
            ->setMontant($total)
            ->setAgency($contract->getAgency())
            ->setContract($contract)
            ->setRent($contract->getPeriodicite() === Contract::PERIODICITE['JOURNALIER'] || $contract->getPeriodicite() === Contract::PERIODICITE['MENSUEL'] ? $rent : null);
        $this->em->persist($notice);
        // dump($notice->getLibelle(), $notice->getRent());

        //En cas de contrat de type type TRIMESTRIEL, SEMESTRIEL et ANNUEL
        //On enregistre les factures de loyer successive en option de type LOYER
        if(
            $contract->getPeriodicite() === Contract::PERIODICITE['TRIMESTRIEL'] ||
            $contract->getPeriodicite() === Contract::PERIODICITE['SEMESTRIEL'] ||
            $contract->getPeriodicite() === Contract::PERIODICITE['ANNUEL']
        ) {
            $loyer = new OptionNotice();
            $loyer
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
            $this->em->persist($loyer);
            // dump("LOYER: " . $rent->getMois() . " | Contrat: ". $contract->getId());
        }
        $datas[] = $notice;

        foreach ($data->invoices as $val) {
            /** @var Invoice $invoice */
            $invoice = $this->invoiceRepository->findOneByUuid($val);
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
            // dump("OPTION: " . $rent->getMois());
        }
        // dump($data->invoices);
        return $notice;
    }

    /**
     * Ajout d'un avis d'echeance
     * @param object $data
     * @param Rent $rent
     * @param Contract $contract
     * @param float $paye
     * @param float $impaye
     * @param Notice|null $existe
     * @return Notice
     */
    public function createG(object $data, ?Rent $rent, GroupedContract $contract, float $paye, float $impaye, ?Notice $existe = null)
    {
        $total = $paye + $impaye;
        $libelle = (
            $contract->getPeriodicite() === GroupedContract::PERIODICITE['JOURNALIER'] ||
            $contract->getPeriodicite() === GroupedContract::PERIODICITE['MENSUEL']
        ) ? "Avis d'écheance du mois de " . DateHelper::MONTH_YEAR($rent->getDate()) :
            "Avis d'écheance du mois de " . DateHelper::MONTH_YEAR($rent->getDate());
        //"Avis d'écheance du mois de " . DateHelper::MONTH_YEAR($rent->getDate()) . " au mois de ". DateHelper::MONTH_YEAR($rent->getDate()->modify("+".Constants::PERIODICITE[$contract->getPeriodicite()]." month"))
        $notice = $existe ? $existe : new Notice();
        $notice
            ->setLibelle($existe ?? $libelle)
            ->setPaye($paye)
            ->setImpaye($impaye)
            ->setMontant($total)
            ->setAgency($contract->getAgency())
            ->setGroupedContract($contract)
            ->setRent($contract->getPeriodicite() === GroupedContract::PERIODICITE['JOURNALIER'] || $contract->getPeriodicite() === GroupedContract::PERIODICITE['MENSUEL'] ? $rent : null);
        $this->em->persist($notice);
        // dump($notice->getLibelle(), $notice->getRent());

        //En cas de contrat de type type TRIMESTRIEL, SEMESTRIEL et ANNUEL
        //On enregistre les factures de loyer successive en option de type LOYER
        if(
            $contract->getPeriodicite() === GroupedContract::PERIODICITE['TRIMESTRIEL'] ||
            $contract->getPeriodicite() === GroupedContract::PERIODICITE['SEMESTRIEL'] ||
            $contract->getPeriodicite() === GroupedContract::PERIODICITE['ANNUEL']
        ) {
            $loyer = new OptionNotice();
            $loyer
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
            $this->em->persist($loyer);
            // dump("LOYER: " . $rent->getMois() . " | Contrat: ". $contract->getId());
        }
        $datas[] = $notice;

        foreach ($data->invoices as $val) {
            /** @var Invoice $invoice */
            $invoice = $this->invoiceRepository->findOneByUuid($val);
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
            // dump("OPTION: " . $rent->getMois());
        }
        // dump($data->invoices);
        return $notice;
    }

    /**
     * Ajout d'un avis d'echeance trimestriel
     * @param object $data
     * @param Rent $rent
     * @param Contract $contract
     * @param float $paye
     * @param float $impaye
     * @param Notice|null $existe
     * @return Notice
     */
    public function createT(object $data, ?Rent $rent, Contract $contract, float $paye, float $impaye, $periode)
    {
        $total = 0;
        $libelle = "Avis d'écheance de la période de ".$periode;
        //CHECKING
        //$check = $this->checkNotice($contract, $libelle, Notice::TYPE['TRIMESTRIEL']);
        // ENREGISTREMENT DE LA NOTICE
        $notice = New Notice();

        $notice
            ->setLibelle($libelle)
            ->setPeriode($periode)
            ->setType(Notice::TYPE['TRIMESTRIEL'])
            ->setPaye($paye)
            ->setImpaye($impaye)
            ->setMontant($data->total)
            ->setAgency($contract->getAgency())
            ->setContract($contract)
            ->setRent($rent)
        ;

        // ENREGISTREMENT DES OPTIONS
        dump($notice->getLibelle());
        // ENREGISTREMENT DES FACTURES
        $this->em->persist($notice);
        $this->em->flush();
        return $notice;
    }

    public function checkNotice($contract, $libelle, $type)
    {
        $notice = $this->noticeRepository->findOneBy([
            'contract' => $contract,
            'libelle' => $libelle,
            'type' => $type
        ]);

        return $notice;
    }

    /**
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid)
    {
        $notice = $this->noticeRepository->findOneByUuid($uuid);
        if (!$notice) {
            throw new ExceptionApi(
                "L'avis d'echéance est introuvable.",
                ['msg' => "L'avis d'echéance est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        /** @var Rent $rent */
        $rent = $notice->getRent();
        if ($rent && $rent->getInvoice() && $rent->getInvoice()->getEtat() !== Invoice::ETAT['SOLDE'] && count($rent->getInvoice()->getPayments()) > 0) {
            throw new ExceptionApi(
                "Cet avis d'echéance ne peut être supprimé, car le loyer lié à cet avis d'echéance.",
                ['msg' => "L'avis d'echéance est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($notice);
        $this->em->flush();
    }

    /**
     * @param Notice $notice
     * @throws ExceptionApi
     * @return void
     */
    public function noticeData($notice)
    {
        $rent = $notice && $notice->getRent() ?  $notice->getRent() : null;
        $invoiceNotices = [];
        $optionsNotices = [];
        if($rent){
            $n = new \stdClass();
            $n->mois = $rent->getMois();
            $n->montant = $rent->getInvoice()->getMontant();
            $n->paye = $rent->getInvoice()->getPaye();
            $n->impaye = $rent->getInvoice()->getImpaye();

            $mois = \explode(' de ', $rent->getMois())[1];
            $invoiceNotices[] = $n;

            $p = $this->penalityRepository->findOneByRent($notice->getRent());
            $invoiceP = ($p && $p !== null)?$p->getInvoice():null;

            if($invoiceP && $invoiceP !== null){
                $ip = new \stdClass();
                $ip->mois = "Pénalité de ".$mois;
                $ip->montant = $invoiceP->getMontant();
                $ip->paye = $invoiceP->getPaye();
                $ip->impaye = $invoiceP->getImpaye();

                $invoiceNotices[] = $ip;
            }
            $optionsNotices = $this->optionNoticeRepository->findBy(['notice' => $notice],['id' => 'DESC']);
            foreach ($optionsNotices as $k => $v) {
                if ($v->getDeletedAt() === null) {
                    $invoice = $v->getInvoice();
                    $mois = $invoice->getRent() ? $invoice->getRent()->getMois() : $invoice->getPenality()->getLibelle();
                    $o = new \stdClass();
                    $o->mois = $mois;
                    $o->montant = $invoice->getMontant();
                    $o->paye = $invoice->getPaye();
                    $o->impaye = $invoice->getImpaye();
                    $invoiceNotices[] = $o;
                    // $p1 = $this->penalityRepository->findOneByRent($v->getNotice()->getRent());
                    $p1 = $this->penalityRepository->findOneByRent($invoice->getRent());

                    $invoiceP1 = ($p1 && $p1 !== null)?$p1->getInvoice():null;
                    $mois = \explode(' de ', $mois)[1];
                    if($p1 && $p1 !== null){
                        $ip1 = new \stdClass();
                        $ip1->mois = "Pénalité de ".$mois;
                        $ip1->montant = $invoiceP1->getMontant();
                        $ip1->paye = $invoiceP1->getPaye();
                        $ip1->impaye = $invoiceP1->getImpaye();

                        $invoiceNotices[] = $ip1;
                    }
                }
            }

        }
        return $invoiceNotices;
    }
}
