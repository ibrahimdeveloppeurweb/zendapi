<?php
/**
 * Created by IntelliJ IDEA.
 * User: tarzseblin
 * Date: 6/10/21
 * Time: 5:01 PM
 */

namespace App\Command;
use App\Entity\Client\Invoice;
use App\Entity\Client\Contract;
use App\Manager\Client\RentManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\ContractRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CommandRentDayInvoice extends Command
{
    /** @var EntityManagerInterface $em */
    private $em;
    /** @var RentManager **/
    private $rentManager;
    private $contractRepository;

    // the name of the command (the part after "bin/console")
    protected static $defaultName = 'z:g:rday';

    public function __construct(
        EntityManagerInterface $em,
        RentManager $rentManager, 
        ContractRepository $contractRepository
    )
    {
        parent::__construct();
        $this->em = $em;
        $this->rentManager = $rentManager;
        $this->contractRepository = $contractRepository;
    }

    protected function configure(): void
    {
        // ...
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Generer les loyer et les factures
        $this->generateRentAndInvoice($input,$output);

        // Generer les avis et echeances

        return Command::SUCCESS;

        // ... put here the code to create the user

        // this method must return an integer number with the "exit status code"
        // of the command. You can also use these constants to make code more readable

        // return this if there was no problem running the command
        // (it's equivalent to returning int(0))
        //return Command::SUCCESS;

        // or return this if some error happened during the execution
        // (it's equivalent to returning int(1))
        // return Command::FAILURE;

        // or return this to indicate incorrect command usage; e.g. invalid options
        // or missing arguments (it's equivalent to returning int(2))
        // return Command::INVALID
    }

    protected function generateRentAndInvoice(InputInterface $input, OutputInterface $output){
        $output->writeln("Génération des loyer en cours");

        //recuperons tous les contrats actifs
        $contractsActif = $this->contractRepository->findBy(['etat' => Contract::ETAT["ACTIF"], "periodicite" => Contract::PERIODICITE["JOURNALIER"]]);
        foreach ($contractsActif as  $contract) {
            if( count($contract->getRents()) != 0){
                continue;
            }

            $agency = $contract->getAgency();
            $data = new \stdClass;
            $data->contract = $contract->getUuid();
            $dateEntreContrat = $contract->getDateEntr();

            $rent = new \stdClass;
            $rent->total = $contract->getLoyer() + $contract->getCharge();
            $rent->mois = $contract->getDateEntr()->format("Y-m-d");
            $rent->loyer = $contract->getLoyer();
            $rent->charge = $contract->getCharge();            
            $data->rents[] = $rent;
            $this->rentManager->create($data, $agency, Invoice::MODE['AUTO']);
            $output->writeln("Generation du Loyer journalier du ".$dateEntreContrat->format("d M Y")." pour le contrat ".$contract->getLibelle());
        }
        $output->writeln("Fin de la Génération");
    }
}