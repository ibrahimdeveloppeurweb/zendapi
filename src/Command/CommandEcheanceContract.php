<?php

namespace App\Command;
use App\Entity\Client\Contract;
use App\Mailing\AgencyMailing;
use App\Repository\Client\ContractRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;


class CommandEcheanceContract extends Command
{
    private $contractRepository;
    private $agencyMailing;
    protected static $defaultName = 'z:e:c';
    private $em;

    /**
     * GenerateRentInvoice constructor.
     */
    public function __construct(
        EntityManagerInterface $em,
        ContractRepository $contractRepository,
        AgencyMailing $agencyMailing
    ) {
        parent::__construct();
        $this->em  = $em;
        $this->contractRepository = $contractRepository;
        $this->agencyMailing = $agencyMailing;
    }

    protected function configure(): void
    {
        // ...
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln("Envoi des notifications d'échéance de contrats en cours");

        $contracts = $this->contractRepository->findByEtat(null, Contract::ETAT['ACTIF'], null);

        foreach ($contracts as $contract) {
            // Récupérer la date de fin du contrat depuis votre base de données ou tout autre endroit
            $endDate = $contract->getDateFin(); // Exemple de date de fin du contrat (remplacez par votre propre date)

            // Calculer la différence entre la date de fin du contrat et la date actuelle
            $currentDate = new \DateTime();
            $diff = $currentDate->diff($endDate);
            $daysRemaining = $diff->days;

            // Vérifier s'il reste 10 jours ou moins avant la fin du contrat
            if ($daysRemaining <= 207 && $daysRemaining >= 0 && $currentDate > $endDate) {
                // Envoi de la notification à l'agence
                $agency = $contract->getAgency();
                $this->agencyMailing->echeanceContract($agency, $contract, $daysRemaining);
            }
        }

        $output->writeln("L'envoi des notifications s'est déroulée avec succès");
        return Command::SUCCESS;
    }

}