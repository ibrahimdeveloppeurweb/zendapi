<?php

namespace App\Command;
use App\Entity\Client\Rent;
use App\Entity\Client\Invoice;
use App\Entity\Client\Contract;
use App\Manager\Client\RentManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\RentRepository;
use App\Repository\Client\ContractRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CommandRentInvoice extends Command
{
    protected static $defaultName = 'z:g:r';
    private $em;
    private $rentManager;
    private $rentRepository;
    private $contractRepository;

    /**
     * GenerateRentInvoice constructor.
     */
    public function __construct(
        EntityManagerInterface $em,
        RentManager $rentManager,
        RentRepository $rentRepository,
        ContractRepository $contractRepository
    )
    {
        parent::__construct();
        $this->em  = $em;
        $this->rentManager = $rentManager;
        $this->rentRepository = $rentRepository;
        $this->contractRepository = $contractRepository;
    }

    protected function configure(): void
    {
        // ...
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Generer les loyer et les factures
        $this->generateRentAndInvoice($input, $output);
        // $this->regularRentInvoice($input, $output);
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
        //recuperons tous les contrats actifs
        $contrats = $this->contractRepository->findBy(['etat' => Contract::ETAT["ACTIF"]]);
        $output->writeln("Génération des loyer periodique en cours");
        foreach ($contrats as  $contrat) {
            $now = new \DateTime();
            $dateY = $now->format("Y");
            $dateM = $now->format("m");
            $dateNow = new \DateTime($dateY."-".$dateM."-01");
            $nbMois = $contrat->getMonthGenerate();
            $dateNext = null;
            $dateLimit = new \DateTime($now->format("Y")."-".$now->format("m")."-01");
            $dateLimit->modify('+'.$nbMois.'month');

            //recuperons le date du dernier loyer genere
            $lastRent = $this->rentRepository->findOneBy(['contract' => $contrat, 'type' => Rent::TYPE['LOYER']] , ['date' => 'DESC']);
            if($lastRent != null && $lastRent->getDate() != null) {
                //au moins un loyer existe
                $dateNext = new \DateTime($lastRent->getDate()->format("Y-m-01"));
                $dateNext->modify('+1 month');
            } else {
                //aucun loyer existe
                $dateNext = new \DateTime($contrat->getDateEntr()->format("Y-m-01"));
                $dateNext->modify('+'.$contrat->getAvance().'month');
            }

            $data = new \stdClass;
            $data->contract = $contrat->getUuid();
            //generons les loyers
            if($dateNext <= $dateNow) {
                do {
                    //La date du prochain loyer a generer est inferieur a la date du jour
                    //il a donc plusieurs loyer a generer
                    if($dateNext <= $dateNow) {
                        $check = $this->rentRepository->findOneBy([
                            'contract' => $contrat, 'type' => Rent::TYPE['LOYER'], 'date' => new \DateTime($dateNext->format("Y-m-d"))], 
                            ['date' => 'DESC']
                        );
                        if (!$check) {
                            $data->rents = [];
                            $rent = new \stdClass;
                            $rent->mois = $dateNext->format("Y-m-d");
                            $rent->total = $contrat->getLoyer() + $contrat->getCharge();
                            $rent->loyer = $contrat->getLoyer();
                            $rent->charge = $contrat->getCharge();
                            $data->rents[] = $rent;
                            $this->rentManager->create($data, $contrat->getAgency(), Invoice::MODE['AUTO']);
                            $output->writeln("Generation du Loyer de ".$dateNext->format("M Y"));
                        }
                    } else {
                        $rent = new \stdClass;
                        $rent->mois = $dateNext->format("Y-m-d");
                        $rent->total = $contrat->getLoyer() + $contrat->getCharge();
                        $rent->loyer = $contrat->getLoyer();
                        $rent->charge = $contrat->getCharge();
                        $data->rents[] = $rent;
                        $this->rentManager->create($data, $contrat->getAgency(), Invoice::MODE['AUTO']);
                        $output->writeln("Generation du Loyer de ".$dateNext->format("M Y")." pour le contrat ".$contrat->getId());
                    }

                    $dateNext->modify('+1 month');
                } while($dateNext <= $dateLimit && $dateNext < $contrat->getDateFin());
            }
        }

        $output->writeln("La génération s'est déroulé avec succès.");
    }

    protected function regularRentInvoice(InputInterface $input, OutputInterface $output) {
        $contrats = $this->contractRepository->findBy(['etat' => Contract::ETAT["ACTIF"]]);
        $rents = $this->rentRepository->findBy(['contract' => $contrats]);
        foreach($rents as $rent) {
            if($rent->getType() === Rent::TYPE['LOYER']) {
                //Recupere les facture
                $invoice = $rent->getInvoice();
                if($invoice->getRent() === null) {
                    $invoice->setRent($rent);
                    $this->em->persist($invoice);
                    $this->em->flush();
                }
            }
        }

        $output->writeln("Régularisation de loyers s'est déroulé avec succès.");
    }
}