<?php

namespace App\Command;

use App\Entity\Client\Wallet;
use App\Entity\Client\Payment;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\PaymentRepository;
use App\Repository\Client\ContractRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;


class CommandWallet extends Command
{
    private $em;
    private $ownerRepository;
    private $houseRepository;
    private $tenantRepository;
    private $agencyRepository;
    private $contractRepository;
    protected static $defaultName = 'z:g:w';
    /**
     * GenerateRentInvoice constructor.
     */
    public function __construct(
        EntityManagerInterface $em,
        OwnerRepository $ownerRepository,
        HouseRepository $houseRepository,
        TenantRepository $tenantRepository,
        AgencyRepository $agencyRepository,
        ContractRepository $contractRepository
    ) {
        parent::__construct();
        $this->em  = $em;
        $this->ownerRepository = $ownerRepository;
        $this->houseRepository = $houseRepository;
        $this->tenantRepository = $tenantRepository;
        $this->agencyRepository = $agencyRepository;
        $this->contractRepository = $contractRepository;
    }

    protected function configure(): void
    {
        // ...
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln("Récupération des wallets");
        $owners = $this->ownerRepository->findAll();
        $tenants = $this->tenantRepository->findAll();
        $houses = $this->houseRepository->findAll();
        $contracts = $this->contractRepository->findAll();
        $agency = $this->agencyRepository->findAll();
        foreach ($owners as $key => $owner) {
            if ($owner->getId() === 2044) {
                $wallet = $owner->getWallet() ? $owner->getWallet() : new Wallet();
                $wallet->setType(Wallet::TYPE['OWNER']);
                $owner->setWallet($wallet);

                $this->em->persist($wallet);
            }
        }
//         foreach ($agency as $key => $agen) {
//             $wallet = $agen->getWallet() ? $agen->getWallet() : new Wallet();
//             $wallet->setType(Wallet::TYPE['AGENCY']);
//             $agen->setWallet($wallet);
//             $this->em->persist($wallet);
//         }
        // foreach ($tenants as $key => $tenant) {
        //     $wallet = $tenant->getWallet() ? $tenant->getWallet() : new Wallet();
        //     $wallet->setType(Wallet::TYPE['TENANT']);
        //     $tenant->setWallet($wallet);
        //     $this->em->persist($wallet);
        // }
        // foreach ($houses as $key => $house) {
        //     $wallet = $house->getWallet() ? $house->getWallet() : new Wallet();
        //     $wallet->setType(Wallet::TYPE['HOUSE']);
        //     $house->setWallet($wallet);
        //     $this->em->persist($wallet);
        // }
        // foreach ($contracts as $key => $contract) {
        //     $wallet = $contract->getWallet() ? $contract->getWallet() : new Wallet();
        //     $wallet->setType(Wallet::TYPE['CONTRACT']);
        //     $contract->setWallet($wallet);
        //     $this->em->persist($wallet);
        // }
        $this->em->flush();
        $output->writeln("La MAJ des etat des payments s'est déroulée avec succès");
        return Command::SUCCESS;
    }
}
