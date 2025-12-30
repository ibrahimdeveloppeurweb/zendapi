<?php

namespace App\Command;
use App\Entity\Client\Invoice;
use App\Entity\Client\Penality;
use App\Entity\Client\Contract;
use App\Manager\Client\InvoiceManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\ContractRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;


class CommandPenality extends Command
{
    private $invoiceManager;
    private $invoiceRepository;
    private $contractRepository;
    protected static $defaultName = 'z:g:p';
    private $em;

    /**
     * GenerateRentInvoice constructor.
     */
    public function __construct(
        EntityManagerInterface $em,
        InvoiceRepository $invoiceRepository,
        ContractRepository $contractRepository,
        InvoiceManager $invoiceManager
    ) {
        parent::__construct();
        $this->em  = $em;
        $this->invoiceRepository = $invoiceRepository;
        $this->contractRepository = $contractRepository;
        $this->invoiceManager = $invoiceManager;
    }

    protected function configure(): void
    {
        // ...
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln("Génération des penalités en cours");
        //verifions si la date echeance des factures de loyer impayés
        //$contractId = 6588;
        //$contract = $this->contractRepository->findOneById($contractId);
        $factures = $this->invoiceRepository->findBy(['type' => Invoice::TYPE['LOYER'], 'etat' => Invoice::ETAT['IMPAYE'], 'agency' => 112, 'libelle' => "Facture du loyer de septembre 2025"]);
        dd($factures);
        // 271 240
        //$factures = $this->invoiceRepository->findBy(['type' => Invoice::TYPE['LOYER'], 'etat' => Invoice::ETAT['IMPAYE'], 'contract' => $contract]);
        
        foreach ($factures as $facture) {
            /** @var Contract $contract */
            $contract = $facture->getContract();
            if($contract !== null && $contract->getEtat() === CONTRACT::ETAT["ACTIF"]){
                $rent= $facture->getRent();
                if( $rent == null || $rent->getPenality() !== null){ continue; }
                $data = \json_decode(json_encode([
                    'mois' => $rent->getDate()->format('d-m-Y'),
                    'charge' => $contract->getCharge(),
                    'loyer' => $contract->getLoyer(),
                    'total' => $contract->getMontantPenality()
                ]));
                $penality = new Penality();
                $penality->setMois($rent->getDate());
                $penality->setMontant($contract->getMontantPenality());
                $penality->setRent($rent);
                $penality->setInvoice($facture);
                $penality->setAgency($contract->getAgency());
                $this->invoiceManager->createByPenality($contract->getAgency(), $penality, $contract, $data);
                $this->em->persist($penality);
                $this->em->flush();
                $output->writeln('RENT ID => ' . $rent->getId() . ' | ' . $rent->getMois() . ' - ' . 'PENALITY ID => ' . $penality->getId());
            }
        }
        $output->writeln("La génération des pénalites s'est déroulé avec succès");
        return Command::SUCCESS;
    }

}