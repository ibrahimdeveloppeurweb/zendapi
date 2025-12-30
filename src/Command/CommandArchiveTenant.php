<?php

namespace App\Command;

use App\Entity\Client\Tenant;
use App\Entity\Client\Contract;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CommandArchiveTenant extends Command
{
    protected static $defaultName = 'z:t:a';

    private EntityManagerInterface $em;

    public function __construct(EntityManagerInterface $em)
    {
        parent::__construct();
        $this->em = $em;
    }

    protected function configure(): void
    {
        $this->setDescription('Met à jour le statut archive des locataires selon leurs contrats');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('Début de la mise à jour archive des locataires');

        $tenants = $this->em->getRepository(Tenant::class)
            ->createQueryBuilder('t')
            ->getQuery()
            ->getResult();

        $updatedCount = 0;

        foreach ($tenants as $tenant) {
            $contracts = $tenant->getContracts();

            if ($contracts->count() === 0) {
                // aucun contrat → archive = NON
                $tenant->setArchive(Tenant::ARCHIVE['NON']);
            } else {
                $hasActive = false;
                foreach ($contracts as $contract) {
                    if ($contract->getEtat() === Contract::ETAT['ACTIF']) {
                        $hasActive = true;
                        break;
                    }
                }

                if ($hasActive) {
                    $tenant->setArchive(Tenant::ARCHIVE['NON']);
                } else {
                    $tenant->setArchive(Tenant::ARCHIVE['OUI']);
                }
            }

            $updatedCount++;
        }

        $this->em->flush();

        $output->writeln(sprintf(
            'Mise à jour terminée pour %d locataire(s)',
            $updatedCount
        ));

        return Command::SUCCESS;
    }
}
