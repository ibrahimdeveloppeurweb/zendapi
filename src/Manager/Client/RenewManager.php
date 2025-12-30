<?php

namespace App\Manager\Client;

use App\Sms\TenantSms;
use App\Entity\Admin\Agency;
use App\Entity\Client\Renew;
use App\Mailing\TenantMailing;
use App\Entity\Client\Invoice;
use App\Entity\Client\Contract;
use App\Exception\ExceptionApi;
use App\Entity\Client\OptionInvoice;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\RenewRepository;
use App\Repository\Client\ContractRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionInvoiceRepository;

class RenewManager
{
    /** @var EntityManagerInterface $em */
    private $em;
    public $tenantSms;
    private $tenantMailing;
    private $renewRepository;
    private $optionRepository;
    private $contractRepository;
    public function __construct(
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        TenantMailing $tenantMailing,
        RenewRepository $renewRepository,
        ContractRepository $contractRepository,
        OptionInvoiceRepository $optionRepository
    ) {
        $this->em = $em;
        $this->tenantSms = $tenantSms;
        $this->tenantMailing = $tenantMailing;
        $this->renewRepository = $renewRepository;
        $this->optionRepository = $optionRepository;
        $this->contractRepository = $contractRepository;
    }

    /**
     * Ajouter un renouvellement de contrat
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Renew
     */
    public function create(object $data, Agency $agency): Renew
    {
        /** @var Contract $contract */
        $contract = $this->contractRepository->findOneByUuid($data->contract);
        $this->checkRequirements($data, $contract, $agency);

        //FACTURE DE RENOUVELLEMENT
        $jour = ((int)$data->limite < 10) ? '0' . $data->limite : $data->limite;
        $echeance = new \DateTime($jour . '-' . (new \DateTime('now'))->format('m-Y'));

        $invoice = new Invoice();
        $invoice
            ->setAgency($agency)
            ->setContract($contract)
            ->setType(Invoice::TYPE['RENOUVELLEMENT'])
            ->setEtat(Invoice::ETAT['IMPAYE'])
            ->setDate(new \DateTime('now'))
            ->setEcheance($echeance)
            ->setMontant($data->montant)
            ->setMontantHt($data->montantHt)
            ->setMontantTva($data->montantTva)
            ->setMontantRemise($data->montantRemise)
            ->setLibelle("Facture de renouvellement du " . $contract->getLibelle());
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
        $renew = new Renew();
        $renew
            ->setAgency($agency)
            ->setContract($contract)
            ->setInvoice($invoice);
        $this->add($data, $renew);
        $this->em->persist($renew);
        $this->em->flush();
        return $renew;
    }

    /**
     * Modifier un renouvellement de contrat
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function update(object $data, string $uuid, Agency $agency)
    {
        /** @var Renew $renew */
        $renew = $this->renewRepository->findOneByUuid($uuid);
        $this->checkRequirements($data, $renew->getContract(), $agency, $renew);
        if ($renew->getEtat() !== Renew::ETAT['ACTIF']) {
            $this->add($data, $renew);
            $invoice = $renew->getInvoice();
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
            //OPTOPNS DE LA FACTURE
            if (!empty($data->options)) {
                foreach ($data->options as $item) {
                    $check = $this->optionRepository->findOneByUuid($item->uuid);
                    $options = ($check !== null) ? $check : new OptionInvoice();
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
            }
            $this->em->persist($renew);
            $this->em->flush();
            return $renew;
        } else {
            throw new ExceptionApi(
                "Cet renouvellement a été déja activé.",
                ["msg" => "Cet renouvellement a été déja activé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    /**
     * Valider un renouvellement de contrat
     * @param string $uuid
     * @throws ExceptionApi
     * @return Renew
     */
    public function activate( $data):array
    {
        $row = [];
        foreach ($data->checkedAll as  $item) {            
            /** @var Renew $renew */
            $renew = $this->renewRepository->findOneByUuid($item->uuid);
            if ($renew && $renew->getEtat() !== Renew::ETAT['ACTIF']) {
                $contract = $renew->getContract();
                if ($contract->getEtat() !== Contract::ETAT['ACTIF']) {
                    throw new ExceptionApi(
                        "Le contrat du renouvellement n'est pas actif. Veuillez l'activer.",
                        ["msg" => "Le contrat du renouvellement n'est pas actif. Veuillez l'activer."],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
                //On recupere le precedent renouvellement actif dans le but de le passer a resilier
                $renewOld = $this->renewRepository->findOneBy(['etat' => Renew::ETAT['ACTIF'], 'contract' => $contract]);
                if ($renewOld) {
                    $renewOld->setEtat(Renew::ETAT['EXPIRER']);
                    $this->em->persist($renewOld);
                }
    
                $loyerCharge = $renew->getLoyer() + $renew->getCharge();
                $contract
                    ->setLoyer($renew->getLoyer())
                    ->setCharge($renew->getCharge())
                    ->setLoyerCharge($loyerCharge)
                    ->setLimite($renew->getLimite())
                    ->setPrcRetard($renew->getPrcRetard())
                    ->setDateFin($renew->getDateFin());
                $this->em->persist($contract);

                $rental = $contract->getRental();
                $rental->setCharge($renew->getCharge());
                $rental->setMontant($renew->getLoyer());
                $rental->setTotal($renew->getLoyer() + $renew->getCharge());
    
                $renew->setEtat(Renew::ETAT['ACTIF']);
                $this->em->persist($renew);
                $row[] = $renew;
               
            } else {
                throw new ExceptionApi(
                    "Cet renouvellement a déja été activé.",
                    ["msg" => "Cet renouvellement a déja été activé."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
           
        }
        $this->em->flush();
        //Envoi d'SMS et MAIL
        foreach ($row as $renew) {
            $this->tenantMailing->renew($renew);
            $this->tenantSms->renew($renew);
        }
       
        return $row;
     
  
    }

    /**
     * Supprimer un  renouvellement de contrat
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid)
    {
        /** @var Renew $renew */
        $renew = $this->renewRepository->findOneByUuid($uuid);
        if (!$renew) {
            throw new ExceptionApi(
                "Cet renouvellement est introuvable.",
                ["msg" => "Cet renouvellement est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($renew);
        $this->em->flush();
    }

    /**
     * Add fonction
     * @param object $data
     * @param Renew $renew
     * @return void
     */
    public function add(object $data, Renew $renew)
    {
        $renew
            ->setLoyer($data->loyer)
            ->setEtat(Renew::ETAT['INACTIF'])
            ->setCharge($data->charge)
            ->setLimite($data->limite)
            ->setPrcRetard($data->prcRetard)
            ->setDateFin(new \DateTime($data->dateFin))
            ->setDate(new \DateTime($data->date))
            ->setPLoyer($data->pLoyer)
            ->setPCharge($data->pCharge)
            ->setPLimite($data->pLimite)
            ->setPPrcRetard($data->pPrcRetard)
            ->setPDateFin(new \DateTime($data->pDatefin));
    }

    /**
     * Validation
     * @param object $data
     * @param Contract $contract
     * @param Agency $agency
     * @param Renew|null $renew
     * @return void
     */
    public function checkRequirements(object $data, Contract $contract, Agency $agency, Renew $renew = null)
    {
        /** @var Renew $check */
        $check = $this->renewRepository->findOneBy(['etat' => Renew::ETAT['INACTIF'], 'contract' => $contract, 'agency' => $agency]);
        if ($check && !$renew) {
            throw new ExceptionApi(
                "Cet contrat à déja un renouvellement en attente d'activation. Veuillez l'activer.",
                ["msg" => "Cet contrat à déja un renouvellement en attente d'activation. Veuillez l'activer."],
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
