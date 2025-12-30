<?php

namespace App\Manager\Client;

use App\Sms\TenantSms;
use App\Entity\Admin\Agency;
use App\Entity\Client\Rental;
use App\Entity\Client\Invoice;
use App\Mailing\TenantMailing;
use App\Exception\ExceptionApi;
use App\Entity\Client\Contract;
use App\Entity\Client\Terminate;
use App\Entity\Client\OptionDeduct;
use App\Entity\Client\OptionReturn;
use App\Entity\Client\OptionInvoice;
use App\Entity\Client\Tenant;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\TerminateRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionDeductRepository;
use App\Repository\Client\OptionReturnRepository;
use App\Repository\Client\OptionInvoiceRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class TerminateManager
{
    private $em;
    /** @var User */
    private $user;
    public $tenantSms;
    private $tenantMailing;
    /** @var InvoiceManager */
    private $invoiceManager;
    private $optionRepository;
    private $contractRepository;
    private $terminateRepository;
    private $optionReturnRepository;
    private $optionDeductRepository;
    public function __construct(
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        TenantMailing $tenantMailing,
        InvoiceManager $invoiceManager,
        TokenStorageInterface $tokenStorage,
        ContractRepository $contractRepository,
        TerminateRepository $terminateRepository,
        OptionInvoiceRepository $optionRepository,
        OptionReturnRepository $optionReturnRepository,
        OptionDeductRepository $optionDeductRepository
    ) {
        $this->em = $em;
        $this->tenantSms = $tenantSms;
        $this->tenantMailing = $tenantMailing;
        $this->invoiceManager = $invoiceManager;
        $this->optionRepository = $optionRepository;
        $this->contractRepository = $contractRepository;
        $this->terminateRepository = $terminateRepository;
        $this->optionDeductRepository = $optionDeductRepository;
        $this->optionReturnRepository = $optionReturnRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return Terminate
     */
    public function create(object $data, Agency $agency, ?bool $flush = true)
    {
        $this->checkRequirements($data, $agency, true);
        /** @var Contract $contract */
        $contract = $this->contractRepository->findOneByUuid($data->contract);
        $montant = $data->montant < 0 ? (-1 * $data->montant) : $data->montant;
        $terminate = new Terminate();
        $terminate
            ->setContract($contract)
            ->setAgency($agency);
        $this->add($terminate, $data, $montant);
        $this->em->persist($terminate);

        //OPTIONS A RETOURNER
        if (isset($data->returns)) {
            foreach ($data->returns as $item) {
                $return = new OptionReturn();
                $return
                    ->setAgency($agency)
                    ->setTerminate($terminate)
                    ->setLibelle($item->libelle)
                    ->setPrix($item->prix);
                $this->em->persist($return);
            }
        }
        //OPTIONS DE DEDUCTION
        if (isset($data->deducts)) {
            foreach ($data->deducts as $item) {
                $deduct = new OptionDeduct();
                $deduct
                    ->setAgency($agency)
                    ->setTerminate($terminate)
                    ->setLibelle($item->libelle)
                    ->setPrix($item->prix);
                $this->em->persist($deduct);
            }
        }

        $etat = $this->invoiceManager->etat(new \DateTime($data->echeance));
        $invoice = new Invoice();
        $invoice
            ->setLibelle('Facture de résiliation du contrat N°' . $contract->getCode())
            ->setAgency($agency)
            ->setContract($contract)
            ->setTerminate($terminate)
            ->setType(Invoice::TYPE['RESILIATION'])
            ->setEtat(Invoice::ETAT[$etat])
            ->setDate(new \DateTime($data->date))
            ->setEcheance(new \DateTime($data->echeance))
            ->setMontant($montant)
            ->setMontantHt($data->montantHt)
            ->setMontantRemise($data->montantRemise)
            ->setMontantTva($data->montantTva);
        $this->em->persist($invoice);

        if (isset($data->options)) {
            foreach ($data->options as $item) {
                $option = new OptionInvoice();
                $option
                    ->setAgency($agency)
                    ->setInvoice($invoice)
                    ->setLibelle($item->libelle)
                    ->setQte($item->qte)
                    ->setTva($item->tva)
                    ->setRemise($item->remise)
                    ->setPrix($item->prix)
                    ->setTotal($item->total);
                $this->em->persist($option);
            }
        }
        if (isset($flush) && $flush === true) {
            $this->em->flush();
        }
        return $terminate;
    }

    /**
     * @param object $data
     * @param Terminate $terminate
     * @param Agency $agency
     * @return Terminate
     */
    public function update(object $data, Terminate $terminate, Agency $agency)
    {
        $this->checkRequirements($data, $agency, false);
        /** @var Terminate $terminate */
        $terminate = $this->terminateRepository->findOneByUuid($terminate);
        $montant = $data->montant < 0 ? (-1 * $data->montant) : $data->montant;
        $this->add($terminate, $data, $montant);
        $this->em->persist($terminate);

        //OPTIONS A RETOURNER
        foreach ($data->returns as $item) {
            /** @var OptionReturn $return */
            $return = $this->optionReturnRepository->findOneByUuid($item->uuid);
            $return
                ->setAgency($agency)
                ->setTerminate($terminate)
                ->setLibelle($item->libelle)
                ->setPrix($item->prix);
            $this->em->persist($return);
        }
        //OPTIONS DE DEDUCTION
        foreach ($data->deducts as $item) {
            /** @var OptionDeduct $deduct */
            $deduct = $this->optionDeductRepository->findOneByUuid($item->uuid);
            $deduct
                ->setAgency($agency)
                ->setTerminate($terminate)
                ->setLibelle($item->libelle)
                ->setPrix($item->prix);
            $this->em->persist($deduct);
        }

        $etat = $this->invoiceManager->etat(new \DateTime($data->echeance));
        $invoice = $terminate->getInvoice();
        $invoice
            ->setEtat(Invoice::ETAT[$etat])
            ->setDate(new \DateTime($data->date))
            ->setEcheance(new \DateTime($data->echeance))
            ->setMontant($montant)
            ->setMontantHt($data->montantHt)
            ->setMontantRemise($data->montantRemise)
            ->setMontantTva($data->montantTva);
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

        //OPTIONS DE LA FACTURE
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
        return $terminate;
    }

    /**
     * @param string $uuid
     * @return Terminate[]
     */
 
    public function activate( $data):array
    {
        $row = [];
        foreach ($data->checkedAll as  $item) {
          /** @var Terminate $terminate */
        $terminate = $this->terminateRepository->findOneByUuid($item->uuid);
        $contract = $terminate->getContract();
    
        if (!$terminate) {
            throw new ExceptionApi(
                'Résiliation de contrat introuvable',
                ['msg' => 'Résiliation de contrat introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!$contract) {
            throw new ExceptionApi(
                'Le contrat concernant la résilition est introuvable',
                ['msg' => 'Le contrat concernant la résilition est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($terminate->getAgency() !== $this->user->getAgency()) {
            throw new ExceptionApi(
                'Vous n\'avez pas accès à cette ressource',
                ['msg' => 'Vous n\'avez pas accès à cette ressource'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($contract->getEtat() !== Contract::ETAT['ACTIF']) {
            throw new ExceptionApi(
                'Impossible de résilier un contrat reservé ou déja résilié',
                ['msg' => "Il existe déjà une résiliation sur ce contrat."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $terminate->setEtat(Terminate::ETAT['VALIDE']);
        $contract->setEtat(Contract::ETAT['RESILIE']);
        $contract->getRental()->setEtat(Rental::ETAT['DISPONIBLE']);

        $tenant = $contract->getTenant();

        // 🔍 Vérifier s’il reste un contrat ACTIF
        $hasActiveContract = false;

        foreach ($tenant->getContracts() as $c) {
            if ($c->getEtat() === Contract::ETAT['ACTIF']) {
                $hasActiveContract = true;
                break;
            }
        }

        // 📦 Archivage du locataire
        if (!$hasActiveContract) {
            $tenant->setArchive(Tenant::ARCHIVE['OUI']);
            // ou : $tenant->setArchived(true);
        }
       
       
        $row[] = $terminate;
        }
        $this->em->flush();
        //Envoi d'SMS et MAIL
        foreach ($row as $terminate) {
             $this->tenantMailing->terminate($terminate);
             $this->tenantSms->terminate($terminate);
        }
        return $row;

      
    }

    /**
     * @param string $uuid
     * @return void
     */
    public function delete(string $uuid)
    {
        /** @var Terminate $terminate */
        $terminate = $this->em->getRepository(Terminate::class)->findOneBy(['uuid' => $uuid]);
        if (!$terminate) {
            throw new ExceptionApi('Résiliation de contrat introuvable');
        }
        if ($terminate->getEtat() !== Terminate::ETAT['INVALIDE']) {
            throw new ExceptionApi('Impossible d\'annuler une résiliation validée');
        }
        $this->em->remove($terminate);
        $this->em->flush();
        return $terminate;
    }

    /**
     * @param Terminate $terminate
     * @param object $data
     * @param float $montant
     * @return void
     */
    public function add(Terminate $terminate, object $data, float $montant)
    {
        $signe = $data->montant < 0 ? 'NEGATIF' : 'POSITIF';
        $terminate
            ->setDate(new \DateTime($data->date))
            ->setSigne(Terminate::SIGNE[$signe])
            ->setMontant($montant)
            ->setMontantRetour($data->montantRetour)
            ->setMontantDeduire($data->montantDeduire);
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @param boolean $up
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency, bool $up)
    {
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à cette ressource.",
                ['msg' => "Vous n'avez pas accès à cette ressource."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        /** @var Contract $contract */
        $contract = $this->contractRepository->findOneByUuid($data->contract);
        if (!$contract) {
            throw new ExceptionApi(
                "Ce contrat n'existe pas, il ne peut donc pas faire l'objet de résiliation.",
                ['msg' => "Ce contrat n'existe pas, il ne peut donc pas faire l'objet de résiliation."],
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
        if (!empty($data->returns)) {
            foreach ($data->returns as $value) {
                if (!$value->libelle || $value->prix < 0) {
                    throw new ExceptionApi(
                        "Vous devez obligatoirement définir des libellés et des montants des éléments à retourner au locataire.",
                        ["msg" => "Vous devez obligatoirement définir des libellés et des montants des éléments à retourner au locataire."],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
        }
        if (!empty($data->deducts)) {
            foreach ($data->deducts as $value) {
                if (!$value->libelle || $value->prix < 0) {
                    throw new ExceptionApi(
                        "Vous devez obligatoirement définir des libellés et des montants des éléments à déduire au montant du locataire.",
                        ["msg" => "Vous devez obligatoirement définir des libellés et des montants des éléments à déduire au montant du locataire."],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
        }
        if ($up === true) {
            /** @var Terminate $existe */
            $existe = $this->terminateRepository->findOneByContract($contract);
            if ($existe) {
                // throw new ExceptionApi(
                //     "Il existe déjà une résiliation sur ce contrat.",
                //     ['msg' => "Il existe déjà une résiliation sur ce contrat."],
                //     Response::HTTP_UNPROCESSABLE_ENTITY
                // );
            }
        }
        if ($up === false) {
            /** @var Terminate $terminate */
            $terminate = $this->terminateRepository->findOneByUuid($data->uuid);
            if ($terminate->getEtat() === Terminate::ETAT['VALIDE']) {
                throw new ExceptionApi(
                    "Vous ne pouvez effectuer de modification sur cette résiliation, cas elle a déjà été validé.",
                    ['msg' => "Vous ne pouvez effectuer de modification sur cette résiliation, cas elle a déjà été validé."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
    }
}
