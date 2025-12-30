<?php

namespace App\Manager\Client;

use App\Sms\TenantSms;
use App\Entity\Client\Rent;
use App\Entity\Admin\Agency;
use App\Mailing\TenantMailing;
use App\Entity\Client\Invoice;
use App\Entity\Client\Contract;
use App\Entity\Client\Penality;
use App\Exception\ExceptionApi;
use App\Manager\Client\InvoiceManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\RentRepository;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\PenalityRepository;
use Symfony\Component\HttpFoundation\Response;

class PenalityManager
{
    /** @var EntityManagerInterface */
    private $em;
    public $tenantSms;
    private $tenantMailing;
    private $rentRepository;
    private $invoiceManager;
    /** @var PenalityRepository */
    private $penalityRepository;
    private $contractRepository;
    public function __construct(
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        TenantMailing $tenantMailing,
        InvoiceManager $invoiceManager,
        RentRepository $rentRepository,
        PenalityRepository $penalityRepository,
        ContractRepository $contractRepository
    ) {
        $this->em = $em;
        $this->tenantSms = $tenantSms;
        $this->tenantMailing = $tenantMailing;
        $this->invoiceManager = $invoiceManager;
        $this->rentRepository = $rentRepository;
        $this->penalityRepository = $penalityRepository;
        $this->contractRepository = $contractRepository;
    }

    /**
     * Ajouter une pénalité
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Penality
     */
    public function create(object $data, Agency $agency): Penality
    {
        foreach ($data->penalities as $item) {
            /** @var Contract $contract */
            $contract = $this->contractRepository->findOneByUuid($data->contract);
            $date = ($contract->getPeriodicite() === Contract::PERIODICITE["JOURNALIER"]) ? new \DateTime($item->mois) : (new \DateTime($item->mois))->format('Y-m') . '-01';
            $rent = $this->rentRepository->findOneBy(['contract' => $contract, 'date' => new \DateTime($date)]);
            $this->checkRequirements($item, $contract, $rent);

            $penality = new Penality();
            $penality
                ->setAgency($agency)
                ->setRent($rent)
                ->setMois(new \DateTime($item->mois))
                ->setMontant($item->total);

            $this->invoiceManager->createByPenality($agency, $penality, $contract, $item);
            $rent->getInvoice()->setEtat(Invoice::ETAT['IMPAYE']);
            $this->em->persist($rent->getInvoice());
            $this->em->persist($penality);
        }
        $this->em->flush();
        //Envoi d'SMS et MAIL
        $this->tenantMailing->penality($penality);
        $this->tenantSms->penality($penality);
        return $penality;
    }

    /**
     * Supprimer une  pénalité
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        /** @var Penality $penality */
        $penality = $this->penalityRepository->findOneByUuid($uuid);
        if ($penality && $penality->getAgency()->getUuid() === $agency->getUuid()) {
            $this->em->remove($penality);
            $this->em->flush();
            return $penality;
        } else {
            throw new ExceptionApi(
                "Vous n'etes pas autorisé a supprimé cette penalité.",
                ['msg' => "Vous n'etes pas autorisé a supprimé cette penalité."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    /**
     * Validation
     * @param object $item
     * @param Contract $contract
     * @param Rent $rent
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $item, Contract $contract, Rent $rent)
    {
        $day = $contract->getLimite() > 9 ? $contract->getLimite() : '0' . $contract->getLimite();
        $echeance = new \DateTime($day . '-' . (new \DateTime($item->mois))->format('m-Y'));
        if ($echeance > new \DateTime('now')) {
            throw new ExceptionApi(
                "La date limite de paiement n'est pas arrive.",
                ["msg" => "La date limite de paiement n'est pas arrive."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($contract->getEtat() !== Contract::ETAT['ACTIF']) {
            throw new ExceptionApi(
                "Le contrat lie à ce loyer n'est pas actif.",
                ["msg" => "Le contrat lié à ce loyer n'est pas actif."],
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
        if (!$rent) {
            throw new ExceptionApi(
                "Ce loyer n'existe pas.",
                ["msg" => "Ce loyer n'existe pas."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        /** @var Penality $penality */
        $penality = $this->penalityRepository->findOneBy(['rent' => $rent]);
        if ($penality) {
            throw new ExceptionApi(
                "Il existe déjà une pénalité pour ce loyer.",
                ["msg" => "Il existe déjà une pénalité pour ce loyer."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
