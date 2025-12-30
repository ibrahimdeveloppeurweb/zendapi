<?php

namespace App\Manager\Client;

use App\Sms\OwnerSms;
use App\Entity\Client\Rent;
use App\Entity\Client\Owner;
use App\Entity\Admin\Agency;
use App\Entity\Client\Spent;
use App\Mailing\OwnerMailing;
use App\Entity\Client\Invoice;
use App\Entity\Client\Payment;
use App\Entity\Client\Mandate;
use App\Exception\ExceptionApi;
use App\Entity\Client\Repayment;
use App\Entity\Client\OptionFunding;
use App\Entity\Client\OptionRepayment;
use App\Entity\Client\PaymentCustomer;
use App\Entity\Client\InvoiceRepayment;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\SpentRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\InvoiceRepository;
use App\Entity\Client\InvoiceOptionRepayment;
use App\Entity\Client\OptionInvoiceRepayment;
use App\Repository\Client\RepaymentRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionFundingRepository;
use App\Repository\Client\FolderCustomerRepository;
use App\Repository\Client\OptionRepaymentRepository;
use App\Repository\Client\OptionInvoiceRepaymentRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class RepaymentManager
{
    private $em;
    /** @var User */
    private $user;
    private $ownerSms;
    private $ownerMailing;
    private $spentRepository;
    private $houseRepository;
    private $ownerRepository;
    private $folderRepository;
    private $optionRepository;
    private $invoiceRepository;
    private $repaymentRepository;
    private $optionFundingRepository;
    private $optionInvoiceRepaymentRepository;
    public function __construct(
        OwnerSms $ownerSms,
        EntityManagerInterface $em,
        OwnerMailing $ownerMailing,
        SpentRepository $spentRepository,
        HouseRepository $houseRepository,
        OwnerRepository $ownerRepository,
        TokenStorageInterface $tokenStorage,
        InvoiceRepository $invoiceRepository,
        RepaymentRepository $repaymentRepository,
        FolderCustomerRepository $folderRepository,
        OptionRepaymentRepository $optionRepository,
        OptionFundingRepository $optionFundingRepository,
        OptionInvoiceRepaymentRepository $optionInvoiceRepaymentRepository
    ) {
        $this->em = $em;
        $this->ownerSms = $ownerSms;
        $this->ownerMailing = $ownerMailing;
        $this->spentRepository = $spentRepository;
        $this->houseRepository = $houseRepository;
        $this->ownerRepository = $ownerRepository;
        $this->folderRepository = $folderRepository;
        $this->optionRepository = $optionRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->repaymentRepository = $repaymentRepository;
        $this->optionFundingRepository = $optionFundingRepository;
        $this->optionInvoiceRepaymentRepository = $optionInvoiceRepaymentRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Ajout d'un reversement
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Repayment
     */
    public function create(object $data, Agency $agency): Repayment
    {
        $owner = $this->ownerRepository->findOneByUuid($data->owner);
        $this->checkRequirements($data, $agency, $owner);
        $repayment = new Repayment();
        if ($data->type  === Repayment::TYPE['VENTE']) {
            $folder = $this->folderRepository->findOneByUuid($data->folder);
            $repayment->setFolder($folder);
        } else {
            $house = $this->houseRepository->findOneByUuid($data->house);
            $repayment->setHouse($house);
        }
        $repayment
            ->setAgency($agency)
            ->setOwner($owner);
        $this->add($repayment, $data);

        // ajout des options au reversement
        foreach ($data->options as $item) {
            $option = new OptionRepayment();
            $this->addOptions($option, $item, $repayment, $agency);
        }

        if ($data->type  === Repayment::TYPE['VENTE']) {
            $folder = $this->folderRepository->findOneByUuid($data->folder);
            $repayment->setFolder($folder);

            // ajout des payments lie a ce reversement
            $payments = $folder->getInvoice()->getPayments();
            foreach ($payments as $item) {
                $item->setRepayment($repayment);
            }
        }

        if ($data->type  === Repayment::TYPE['LOCATION']) {
            // ajout des option payment lie a ce reversement
            foreach ($data->optionsPayment as $item) {
                if ($item->checked) {
                    $invoice = $this->invoiceRepository->findOneByUuid($item->uuid);
                    $opt =  new OptionInvoiceRepayment();
                    $this->addOptionsPayment($opt, $item, $repayment, $invoice, $agency);
                    $this->em->persist($opt);
                }
            }
        }

        // ajout des options financement lie a ce reversement
        foreach ($data->optionsFunding as $item) {
            if ($item->checked) {
                $opt = $this->optionFundingRepository->findOneByUuid($item->uuid);
                $opt->setRepayment($repayment);
                $this->em->persist($opt);
            }
        }

        // ajout des depenses lie a ce reversement
        foreach ($data->optionsSpent as $row) {
            if ($row->checked) {
                $spent = $this->spentRepository->findOneByUuid($row->uuid);
                $spent->setRepayment($repayment);
                $this->em->persist($spent);
            }
        }

        $this->em->persist($repayment);
        $this->em->flush();
        return $repayment;
    }

    /**
     * Recuperation des ooptions pour ajouter un reversement
     * @param object $data
     * @param Agency $agency
     */
    public function filter(Agency $agency, object $data,)
    {
        $datas = [];
        $contract = $this->houseRepository->findOneByUuid($data->house);

        $invoices = $this->invoiceRepository->findByFilterRepayment($agency, $contract, $data->dateD, $data->dateF);



        return $datas;
    }


    /**
     * Valider un reversement
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Repayment
     */
    public function validate(string $uuid, Agency $agency): Repayment
    {
        /** @var Repayment $repayment */
        $repayment = $this->repaymentRepository->findOneByUuid($uuid);
        if (!$repayment) {
            throw new ExceptionApi(
                "Le reversement est introuvable.",
                ['msg' => "Le reversement est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if($repayment->getEtat() === Repayment::ETAT['VALIDE']) {
            throw new ExceptionApi("Cet reversement a déja été validé.",
                ['msg' => "Cet reversement a déja été validé."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($repayment->getTYPE() == Repayment::TYPE['VENTE']) {
            foreach ($repayment->getPaymentCustomers() as $key) {
                if (PaymentCustomer::ETAT['VALIDE']) {
                    $key->setReverse(PaymentCustomer::REVERSE['OUI']);
                    $this->em->persist($key);
                }
            }
        } else {
            foreach ($repayment->getOptionInvoiceRepayments() as $key) {
                $payments = $key->getInvoice()->getPayments();
                if ($key->getMontant() > 0) {
                    foreach ($payments as $item) {
                        if ($item->getEtat() === Payment::ETAT['VALIDE']) {
                            $item->setReverse(Payment::REVERSE['OUI']);
                            $this->em->persist($item);
                        }
                    }
                }
            }
        }
        foreach ($repayment->getOptionFundings() as $item) {
            $item->setReverse(OptionFunding::REVERSE['OUI']);
            $this->em->persist($item);
        }
        foreach ($repayment->getSpents() as $item) {
            $item->setReverse(Spent::REVERSE['OUI']);
            $this->em->persist($item);
        }

        $this->addInvoice($repayment, $agency);
        $repayment->setEtat(Repayment::ETAT['VALIDE']);
        $this->em->persist($repayment);
        $this->ownerMailing->repayment($repayment);
        // $this->ownerSms->repayment($repayment);
        $this->em->flush();
        return $repayment;
    }

    /**
     * Modifier un reversement
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Repayment
     */
    public function update(object $data, string $uuid, Agency $agency): Repayment
    {
        $repayment = $this->repaymentRepository->findOneByUuid($uuid);
        if (!$repayment) {
            throw new ExceptionApi(
                "Le reversement est introuvable.",
                ['msg' => "Le reversement est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($repayment->getEtat() === Repayment::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Cet reversement a déja et validé.",
                ['msg' => "Cet reversement a déja et validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->add($repayment, $data);

        foreach ($repayment->getOptions() as $key => $value) {
            $uuidO[] = !empty($data->options[$key]->uuid) ? $data->options[$key]->uuid : null;
            if ($uuidO !== null) {
                if (!in_array($value->getUuid(), $uuidO)) {
                    $this->em->remove($value);
                }
            } else {
                $this->em->remove($value);
            }
        }

        //OPTOPNS DE LA REVERSEMENT
        if (!empty($data->options)) {
            foreach ($data->options as $item) {
                $check = $this->optionRepository->findOneByUuid($item->uuid);
                $option = ($check !== null) ? $check : new OptionRepayment();
                $this->addOptions($option, $item, $repayment, $agency);
            }
        }

        foreach ($data->optionsFunding as $item) {
            if (!$item->checked) {
                $opt = $this->optionFundingRepository->findOneByUuid($item->uuid);
                $opt->setRepayment(null);
                $this->em->persist($opt);
            }
        }
        foreach ($data->optionsSpent as $item) {
            if (!$item->checked) {
                $spent = $this->spentRepository->findOneByUuid($item->uuid);
                $spent->setRepayment(null);
                $this->em->persist($spent);
            }
        }
        if (!empty($data->optionsPayment)) {
            foreach ($data->optionsPayment as $item) {
                if (!$item->checked) {
                    $option = $this->optionInvoiceRepaymentRepository->findOneByUuid($item->uuid);
                    $repayment->removeOptionInvoiceRepayment($option);
                    $this->em->remove($option);
                }
            }
        }

        $this->em->persist($repayment);
        $this->em->flush();
        return $repayment;
    }

    /**
     * Supprimer un reversement
     * @param Repayment $repayment
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous n'etes pas autorisé a supprimer cet reversement.",
                ['msg' => "Vous n'etes pas autorisé a supprimer cet reversement."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        /** @var Repayment $repayment */
        $repayment = $this->repaymentRepository->findOneByUuid($uuid);
        if (!$repayment) {
            throw new ExceptionApi(
                "Le reversement est introubable.",
                ['msg' => "Le reversement est introubable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        foreach ($repayment->getOptionFundings() as $funding) {
            $funding->setRepayment(null);
            $this->em->persist($funding);
        }
        foreach ($repayment->getSpents() as $spent) {
            $spent->setRepayment(null);
            $this->em->persist($spent);
        }
        $this->em->remove($repayment);
        $this->em->flush();
    }

    /**
     * Add function
     * @param Repayment $repayment
     * @param object $data
     * @return void
     */
    public function add(Repayment $repayment, object $data)
    {
        if ($data->type === Repayment::TYPE['VENTE']) {
            $repayment
                ->setPrcCom($data->prcCom)
                ->setAReverser($data->montantRCal);
        }
        if ($data->type === Repayment::TYPE['LOCATION']) {
            $repayment
                ->setVerse($data->verse)
                ->setLoyer($data->loyer)
                ->setImpot($data->impot)
                ->setPrcImpot(($data->prcImpot ? $data->prcImpot : 0))
                ->setPrcTva($data->prcTva)
                ->setFiltre(Repayment::FILTRE[$data->typeFiltre])
                ->setDateD(new \DateTime($data->dateD))
                ->setDateF(new \DateTime($data->dateF));
        }
        $repayment
            ->setMontant($data->montant)
            ->setMontantHt($data->montantHt)
            ->setMontantFunding($data->montantFunding)
            ->setMontantSpent($data->montantSpent)
            ->setMontantTva($data->montantTva)
            ->setCommission($data->commission)
            ->setType(Repayment::TYPE[$data->type])
            ->setMontantRemise($data->montantRemise)
            ->setComment(isset($data->comment) ? $data->comment : null)
        ;
        $this->em->persist($repayment);
    }

    /**
     * Add invoice function
     * @param Repayment $repayment
     * @param Agency $agency
     * @return void
     */
    public function addInvoice(Repayment $repayment, Agency $agency)
    {
        $invoice = new InvoiceRepayment();
        $invoice
            ->setRepayment($repayment)
            ->setAgency($agency)
            ->setLibelle("Facture du reversement N° " . $repayment->getCode())
            ->setDate(new \DateTime())
            ->setEtat(InvoiceRepayment::ETAT['ATTENTE'])
            ->setMontant($repayment->getMontant())
            ->setMontantHt($repayment->getMontantHt())
            ->setMontantTva($repayment->getMontantTva());
        $this->em->persist($invoice);

        foreach ($repayment->getOptions() as $item) {
            $option = new InvoiceOptionRepayment();
            $option
                ->setInvoice($invoice)
                ->setAgency($agency)
                ->setLibelle($item->getLibelle())
                ->setPrix($item->getPrix())
                ->setQte($item->getQte())
                ->setTva($item->getTva())
                ->setRemise($item->getRemise())
                ->setTotal($item->getTotal());
            $this->em->persist($option);
        }
    }

    /**
     * Add function option repayment
     * @param OptionRepayment $option
     * @param object $item
     * @param Repayment $repayment
     * @param Agency $agency
     * @return void
     */
    public function addOptions(OptionRepayment $option, object $item, Repayment $repayment, Agency $agency)
    {
        $option
            ->setAgency($agency)
            ->setQte($item->qte)
            ->setTva($item->tva)
            ->setPrix($item->prix)
            ->setTotal($item->total)
            ->setRemise($item->remise)
            ->setRepayment($repayment)
            ->setLibelle($item->libelle);
        $this->em->persist($option);
    }

    /**
     * Add funcction option payment
     * @param OptionInvoiceRepayment $option
     * @param object $item
     * @param Repayment $repayment
     * @param Invoice $invoice
     * @param Agency $agency
     * @return void
     */
    public function addOptionsPayment(OptionInvoiceRepayment $option, object $item, Repayment $repayment, Invoice $invoice, Agency $agency)
    {
        $option
            ->setAgency($agency)
            ->setInvoice($invoice)
            ->setTva($item->tvaCom)
            ->setImpot($item->impot)
            ->setVerse($item->verse)
            ->setLoyer($item->loyer)
            ->setRepayment($repayment)
            ->setMontant($item->montant)
            ->setPaye($invoice->getType() === Invoice::TYPE['ENTREE'] ? $item->loyer : $invoice->getPaye())
            ->setImpaye($invoice->getType() === Invoice::TYPE['ENTREE'] ? 0 : $invoice->getImpaye())
            ->setCommission($item->commission);
        $this->em->persist($option);
    }

    /**
     * Filtre des loyers a reverser
     * @param array $invoices
     * @param Agency $agency
     * @return array
     */
    public function filtre(array $invoices, Agency $agency): array
    {
        /** @var Invoice[] $invoices */
        foreach ($invoices as $key => $item) {
            if ($item->getType() === Invoice::TYPE['LOYER']) {
                if ($item->getRent() && $item->getRent()->getType() === Rent::TYPE['AVANCE']) {
                    unset($invoices[$key]);
                }
            }
        }
        dd($invoices);

        /**
         * On recupere les contrats
         *  1- contract actif 
         *  2- les loyers avance des factures d'entrées (déduis des charges) 
         *  3- loyer brut concernant le contrat (Loyer sans charge) 
         *  4- Savoir si la commission est calculé avant ou après avoir déduire les autres taxes
         *  5- Déduire les impots foncier, mais également savoir si elle est déduite pendant le reversement ou non
         */
        $data = [];
        foreach ($invoices as $item) {
            /** @var Contract $contract */
            $contract = $item->getContract();
            /** @var Mandate $mandate */
            $mandate = $contract->getRental()->getHouse()->getMandate();
            $nom = $contract->getRental()->getHouse()->getNom();
            if (!$mandate) {
                throw new ExceptionApi(
                    "Il n'existe pas de mandat pour cet bien " . $nom,
                    ['msg' => "Il n'existe pas de mandat pour cet bien " . $nom],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($mandate->getEtat() !== Mandate::ETAT['VALIDE']) {
                throw new ExceptionApi(
                    "le mandat du bien " . $nom . " n'a pas été validé.",
                    ['msg' => "le mandat du bien " . $nom . " n'a pas été validé."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            //On recupere le loyer net deduire du montant deja reversé  pour ce loyer
            $loyer = ($item->getType() === Invoice::TYPE['LOYER']) ? 
                     ($item->getPayeNet() - $item->getMontantReverse()) : 
                     ($contract->getAvance() - ($contract->getCharge() * $contract->getMoisAvance()) - $item->getMontantReverse())
            ;
            $montant = $loyer;
            $commission = 0;
            $tvaCom = 0;
            $impot = 0;

            //Deduire la commission avant ou après
            if ($mandate->getTaxeCommission() === Mandate::TAXE['TAXES']) { //APRES TOUTES LES TAXES
                $impot = ($montant * $agency->getSetting()->getImpot()) / 100;
                $montant = $montant - $impot;
                $commission = ($montant * $mandate->getCommission()) / 100;
                $tvaCom = ($commission * $agency->getSetting()->getTva()) / 100;
                // $montant = $montant - ($commission + $tvaCom);
                $montant = $montant - $commission;
            } else { 
                //SUR LE TOTAL DU LOYER
                // $commission = ($montant * $mandate->getCommission()) / 100; // Actuellement en ligne
                // $commission = ($contract->getLoyer() * $mandate->getCommission()) / 100; // Précédemement en ligne
                // dump('('. $contract->getId() . ' - ' . $contract->getTenant()->getNom() . ' | ' . $contract->getLoyer() . ' * ' . $mandate->getCommission() . ') / 100 = ' . $commission);
                // $tvaCom = ($commission * $agency->getSetting()->getTva()) / 100; // Actuellement en ligne

                if ($item->getEtat() === Invoice::ETAT['SOLDE']) {
                    $commission = $item->getType() === Invoice::TYPE['LOYER'] ? (($contract->getLoyer() * $mandate->getCommission()) / 100) : (($montant * $mandate->getCommission()) / 100);
                    $tvaCom = ($commission * $agency->getSetting()->getTva()) / 100;
                    // $montant = $montant - ($commission + $tvaCom);
                    $montant = $montant - $commission;
                } else if ($item->getEtat() === Invoice::ETAT['EN COURS'] || $item->getEtat() === Invoice::ETAT['IMPAYE']) {
                    $commission = ($item->getPaye() * $mandate->getCommission()) / 100;
                    // $commission = ($item->getPayeNonReverse() * $mandate->getCommission()) / 100;
                    $tvaCom = ($commission * $agency->getSetting()->getTva()) / 100;
                    // $montant = $item->getPaye() - ($commission + $tvaCom);
                    $montant = $item->getPaye() - $commission;
                    // $montant = $item->getPayeNonReverse() - $commission;
                } else {
                    $commission = 0;
                    $tvaCom = 0;
                    $montant = 0;
                    $loyer = $item->getMontant();
                }
                // $montant = $montant - ($commission + $tvaCom); // Actuellement en ligne
                $impot = ($montant * $agency->getSetting()->getImpot()) / 100;
                // dump('Loyer => ' . $loyer . ' | Loyer payé => ' . $item->getPaye() . ' | Commission => ' . $commission . ' | TVA => ' . $tvaCom . ' | Impôt => ' . $impot . ' | Montant à reverser => ' . $montant);
            }

            $data[] = [
                'facture' => $item->getUuid(),
                'locataire' => $contract->getTenant()->getSearchableTitle(),
                'libelle' => $item->getLibelle(),
                'locative' => $contract->getRental()->getLibelle(),
                'loyer' => $loyer,
                'montant' => $montant,
                'commission' => $commission,
                'tvaCom' => $tvaCom,
                'impot' => $impot,
                'prcImpot' => $agency->getSetting()->getImpot() ? $agency->getSetting()->getImpot() : 0,
                'prcTva' => $agency->getSetting()->getTva(),
                'verse' => $item->getMontantReverse()
            ];
        }
        // die();
        $data = json_decode(json_encode($data));
        return $data;
    }

    public function checkRequirements(object $data, Agency $agency, Owner $owner)
    {
        $check = $this->repaymentRepository->findBy(['owner' => $owner, 'etat' => Repayment::ETAT['INVALIDE']]);
        if ($check) {
            throw new ExceptionApi(
                "Cet propriétaire à un reversement non validé.",
                ['msg' => "Cet propriétaire à un reversement non validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à cette ressource.",
                ['msg' => "Vous n'avez pas accès à cette ressource."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($data->type  === Repayment::TYPE['VENTE']) {
        }
        if ($data->type  === Repayment::TYPE['LOCATION']) {
        }
    }
}
