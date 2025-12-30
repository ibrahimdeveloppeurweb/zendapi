<?php

namespace App\Command;

use App\Entity\Client\Wallet;
use App\Entity\Client\Mandate;
use App\Entity\Client\Payment;
use App\Manager\Client\PaymentManager;
use App\Entity\Client\InvoiceCommission;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\MandateRepository;
use App\Repository\Client\PaymentRepository;
use Symfony\Component\Console\Command\Command;
use App\Repository\Client\OptionWalletRepository;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use App\Repository\Client\InvoiceCommissionRepository;


class CommandCommission extends Command
{
    private $em;
    private $paymentManager;
    private $ownerRepository;
    private $optionRepository;
    private $agencyRepository;
    private $invoiceRepository;
    private $mandateRepository;
    protected static $defaultName = 'z:g:m:c';
    /**
     * GenerateRentInvoice constructor.
     */
    public function __construct(
        EntityManagerInterface $em,
        PaymentManager $paymentManager,
        OwnerRepository $ownerRepository,
        AgencyRepository $agencyRepository,
        MandateRepository $mandateRepository,
        OptionWalletRepository $optionRepository,
        InvoiceCommissionRepository $invoiceRepository
    ) {
        parent::__construct();
        $this->em  = $em;
        $this->paymentManager = $paymentManager;
        $this->ownerRepository = $ownerRepository;
        $this->optionRepository = $optionRepository;
        $this->agencyRepository = $agencyRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->mandateRepository = $mandateRepository;
    }

    protected function configure(): void
    {
        // ...
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln("Récupération des mandats");
        // JE RECUPERE TOUT LES MANDAT DONT LE MODE DE FINANCEMENT EST PAR MONTANT FIXE ET ACTIF
        $mandates = $this->mandateRepository->findBy(["etat" => Mandate::ETAT['VALIDE'], "facturation" => Mandate::FACTURATION['MTN']]);
        foreach ($mandates as $key => $mandate) {
            $agency = $mandate->getAgency();
            $house = $mandate->getHouse();
            $owner = $house->getOwner();
            $walletA = $agency->getWallet();
            $walletO = $owner->getWallet();
            // ICI JE VERIFIE SI LA DATE DE PRELEVEMENT DE LA COMMISSION DE L AGENCE EST PASSE OU EGALE A AUJOURDHUI
            $today = (new \DateTime('now'))->setTime(0, 0, 0);
            $dateP = $mandate->getDateP();
            if($dateP <= $today){
                $check = $this->invoiceRepository->findOneBy(["agency" => $agency, "mandate" => $mandate, "date" => $today]);
                if(!$check){
                    $libelle = "Facture de commission de ".$today->format("MMMM, YYYY"). "du bien ".$house->getSearchableTitle();
                    $commission = $mandate->getCommission();
                    $invoice = new InvoiceCommission();
                    $invoice
                        ->setDate($today)
                        ->setAgency($agency)
                        ->setMontant($commission)
                        ->setLibelle($libelle)
                        ->setMandate($mandate);
                    $this->em->persist($invoice);

                    // GESTION DES DIFFERENT WALLET
                    $prcTva = $agency->getSetting()->getTva();
                    // le montant de l'impot sur la commission de l agence
                    $tva = $prcTva > 0 ? ($commission * $prcTva) / 100 : 0;

                    // mise a jour du wallet de l'agence EN CREDIT
                    $libelleA = "Commission de ".$today->format("MMMM, YYYY"). "du bien ".$house->getSearchableTitle();
                    $this->paymentManager->setOptionWallet(
                        $commission, $agency, null, $invoice, $walletA, $walletA->getSolde(), $libelleA, "COMMISSION", "CREDIT"
                    );

                    // mise a jour du wallet dU PROPRIETAIRE  EN DEBIT
                    $libelleA = "Commission AGENCE de ".$today->format("MMMM, YYYY"). "du bien ".$house->getSearchableTitle();
                    $this->paymentManager->setOptionWallet(
                        $commission, $agency, null, $invoice, $walletO, $walletO->getSolde(), $libelle, "COMMISSION", "DEBIT"
                    );

                    if($prcTva > 0 && $tva > 0){
                        $libelleTva = "Prelevement de la tva sur commission  de ".$today->format("MMMM, YYYY"). " du bien ".$house->getSearchableTitle();
                        if($mandate->getTva() === "AGENCE"){
                            // mise a jour du wallet de l agence par rapport a la tva sur commission
                            $this->paymentManager->setOptionWallet(
                                $tva, $agency, null, $invoice, $walletA, $walletA->getSolde(), $libelleTva, "TVA_COMMISSION", "DEBIT"
                            );
                        }else {
                            // mise a jour du wallet de du proprietaire par rapport a la tva sur commission
                            $this->paymentManager->setOptionWallet(
                                $tva, $agency, null, $invoice, $walletO, $walletO->getSolde(), $libelleTva, "TVA_COMMISSION", "DEBIT"
                            );
                        }
                    }
                    
                }
            }
        }
        $this->em->flush();
        $output->writeln("La MAJ des comissions montant fixe c'est déroulée avec succès");
        return Command::SUCCESS;
    }
}
