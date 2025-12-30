<?php

namespace App\Manager\Client;

use App\Sms\TenantSms;
use App\Helpers\DateHelper;
use App\Entity\Admin\Agency;
use App\Entity\Client\Invoice;
use App\Exception\ExceptionApi;
use App\Entity\Client\Contract;
use App\Entity\Client\Penality;
use App\Entity\Client\OptionInvoice;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\ContractRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionInvoiceRepository;

class InvoiceManager
{
    private $em;
    public $tenantSms;
    private $optionRepository;
    private $invoiceRepository;
    private $contractRepository;
    public function __construct(
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        InvoiceRepository $invoiceRepository,
        ContractRepository $contractRepository,
        OptionInvoiceRepository $optionRepository
    ) {
        $this->em = $em;
        $this->tenantSms = $tenantSms;
        $this->optionRepository = $optionRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->contractRepository = $contractRepository;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return Invoice
     */
    public function create(object $data, Agency $agency): Invoice
    {
        $contract = $this->contractRepository->findOneByUuid($data->contract);
        $this->checkRequirements($contract, $data);
        $etat = $this->etat(new \DateTime($data->echeance));

        $invoice = new Invoice();
        $invoice
            ->setAgency($agency)
            ->setContract($contract)
            ->setEtat(Invoice::ETAT[$etat])
            ->setType(Invoice::TYPE['AUTRE'])
            ->setLibelle($data->libelle)
            ->setDate(new \DateTime($data->date))
            ->setEcheance(new \DateTime($data->echeance))
            ->setMontant($data->montant)
            ->setMontantHt($data->montantHt)
            ->setMontantRemise($data->montantRemise)
            ->setMontantTva($data->montantTva);
        foreach ($data->options as $item) {
            $option = new OptionInvoice();
            $this->addOptions($item, $option, $invoice, $agency);
            $this->em->persist($option);
        }

        $this->em->persist($invoice);
        $this->em->flush();

        $this->tenantSms->facture($invoice);
        $this->tenantSms->unPaidRent($invoice);
        return $invoice;
    }

    /**
     * @param Agency $agency
     * @param Penality $penality
     * @param Contract $contract
     * @param object $item
     * @return void
     */
    public function createByPenality(Agency $agency, Penality $penality, Contract $contract, object $item)
    {
        $limite = $contract->getLimite() > 9 ? $contract->getLimite() : '0' . $contract->getLimite();
        $echeance = new \DateTime($limite  . '-' . (new \DateTime($item->mois))->format('m-Y'));
        $etat = $this->etat($echeance);
        $invoice = new Invoice();
        $invoice
            ->setAgency($agency)
            ->setContract($contract)
            ->setPenality($penality ? $penality : null)
            ->setType(Invoice::TYPE['PENALITE'])
            ->setLibelle("Facture de pénalité du loyer de " . DateHelper::MONTH_YEAR(new \DateTime($item->mois)))
            ->setDate(new \DateTime())
            ->setMontant($item->total)
            ->setEtat(Invoice::ETAT[$etat])
            ->setEcheance($echeance)
            ->setMontantHt($item->total);
        $this->em->persist($invoice);
    }

    /**
     * @param object $item
     * @param OptionInvoice $options
     * @param Invoice $invoice
     * @param Agency $agency
     * @return void
     */
    public function addOptions(object $item, OptionInvoice $options, Invoice $invoice, Agency $agency)
    {
        $options
            ->setAgency($agency)
            ->setInvoice($invoice)
            ->setLibelle($item->libelle)
            ->setQte($item->qte)
            ->setTva($item->tva)
            ->setRemise($item->remise)
            ->setPrix($item->prix)
            ->setTotal($item->total);
        $this->em->persist($options);
    }

    /**
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @return Invoice
     */
    public function update(object $data, string $uuid, Agency $agency): Invoice
    {
        $invoice = $this->invoiceRepository->findOneByUuid($uuid);
        $this->checkRequirements($invoice->getContract(), $data);
        if (count($invoice->getPayments()) > 0) {
            throw new ExceptionApi(
                "Un payment existe déjà sur cette facture.",
                ['msg' => "Un payment existe déjà sur cette facture."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $invoice
            ->setMontant($data->montant)
            ->setMontantHt($data->montantHt)
            ->setMontantTva($data->montantTva)
            ->setMontantRemise($data->montantRemise);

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

        //OPTOPNS DE LA FACTURE
        if (!empty($data->options)) {
            foreach ($data->options as $item) {
                $check = $this->optionRepository->findOneByUuid($item->uuid);
                $option = ($check !== null) ? $check : new OptionInvoice();
                $this->addOptions($item, $option, $invoice, $agency);
            }
        }
        $this->em->persist($invoice);
        $this->em->flush();
        return $invoice;
    }

    /**
     * @param string $uuid
     * @return void
     */
    public function delete(string $uuid)
    {
        $invoice = $this->invoiceRepository->findOneByUuid($uuid);
        if (!$invoice) {
            throw new ExceptionApi(
                "La facture est introuvable.",
                ['msg' => "La facture est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        foreach ($invoice->getNotices() as  $value) {
            $notice = $value->getNotice();
            $this->em->remove($notice);
       }
        $this->em->remove($invoice);
        $this->em->flush();
    }

    /**
     * @param \DateTime $echeance
     * @return string
     */
    public function etat(\DateTime $echeance): string
    {
        return ($echeance > new \DateTime('now')) ? 'IMPAYE' : 'ATTENTE';
    }

    /**
     * @param Contract $contract
     * @param object $data
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(Contract $contract, object $data)
    {
        if ($contract->getEtat() !== Contract::ETAT['ACTIF']) {
            throw new ExceptionApi(
                "Le contrat selectionner est inactif.",
                ['msg' => "Le contrat selectionner est inactif."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($contract->getTerminate() !== null) {
            throw new ExceptionApi(
                "Résiliation en cours dont le processus n'a pas encore été aboutir.",
                ['msg' => "Résiliation en cours dont le processus n'a pas encore été aboutir."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!empty($data->options)) {
            foreach ($data->options as $value) {
                if (!$value->libelle || $value->prix <= 0 || $value->qte <= 0 || $value->tva < 0 || $value->remise < 0) {
                    throw new ExceptionApi(
                        "Vous devez obligatoirement définir des libellés et des montants pour vos options de factures.",
                        ["msg" => "Vous devez obligatoirement définir des libellés et des montants pour vos options de factures."],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
        }
    }
}
