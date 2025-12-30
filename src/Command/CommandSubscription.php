<?php
namespace App\Command;

use App\Sms\AgencySms;
use App\Entity\Admin\Bill;
use App\Entity\Admin\Agency;
use App\Entity\Admin\Package;
use App\Entity\Admin\OptionBill;
use App\Entity\Admin\Subscription;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\ContractRepository;
use Symfony\Component\Console\Command\Command;
use App\Repository\Admin\SubscriptionRepository;
use App\Repository\Client\FolderCustomerRepository;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CommandSubscription extends Command
{
    private $em;
    private $agencySms;
    private $folderRepository;
    private $contractRepository;
    private $subscriptionRepository;
    protected static $defaultName = 'z:g:s';
    public function __construct(
        AgencySms $agencySms,
        EntityManagerInterface $em,            
        ContractRepository $contractRepository,     
        FolderCustomerRepository $folderRepository,  
        SubscriptionRepository $subscriptionRepository
    ){
        parent::__construct();
        $this->em  = $em;
        $this->agencySms = $agencySms;
        $this->folderRepository = $folderRepository;
        $this->contractRepository = $contractRepository;
        $this->subscriptionRepository = $subscriptionRepository;
    }

    protected function configure(): void
    {
        // ...
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {        
        $this->listSubscriptionExpire($output);               
        return Command::SUCCESS;
    }

    public function listSubscriptionExpire($output)
    {
        /** @var Subscription[] $subscriptions */
        $subscriptions = $this->subscriptionRepository->findByFacturation();
        $startDay = new \DateTime(date('Y-m-d 00:00:00'));
        $endDay = new \DateTime(date('Y-m-d 23:59:59'));

        foreach ($subscriptions as $subscription) {
            /** @var Subscription $subscription */
            $subscription = $subscription;
            /** @var Package $package */
            $package = $subscription->getPackage();
            /** @var Agency $agency */
            $agency = $subscription->getAgency();
            $chekFolder = false;
            $chekContrat = false;
            $mtnFolder = 0;
            $mtnContrat = 0;
            $nbFolder = 0;
            $nbContrat = 0;
            foreach ($package->getOptions() as $option) {
                if ($option->getLibelle() === "DOSSIER") {
                    $chekFolder = true;
                    $nbFolder = $option->getNbr();
                    $mtnFolder = $option->getMontant();
                }
                if ($option->getLibelle() === "CONTRAT") {
                    $chekContrat = true;
                    $nbContrat = $option->getNbr();
                    $mtnContrat = $option->getMontant();
                }
            }
            if ($subscription->getBill()->getEcheance() < new \DateTime('now')) {
                $bill = new Bill();
            }else{
                $bill = $subscription->getBill();
            }
            if ($chekFolder) {
                $folders = $this->folderRepository->findByAgency($agency, $startDay, $endDay); 
                if (count($folders) > 0) {
                    foreach ($folders as $key => $item) {
                        if($subscription->getFolder() >= $nbFolder){
                            /** @var FolderCustomer $folder */
                            $folder = $item;
                            $mtn = $bill->getMontant() + $mtnFolder;
                            $option = new OptionBill();
                            $option
                                ->setLibelle($folder->getLibelle())
                                ->setPrix($mtnFolder)
                                ->setStatut(OptionBill::STATUT['OPTIONS'])
                                ->setQte(1)
                                ->setTva(0)
                                ->setTotal($mtnFolder)
                                ->setBill($bill)
                            ;
                            $this->em->persist($option);

                            $bill->setMontant($mtn);
                            $this->em->persist($bill);
                        } else {
                            $subscription->setFolder($subscription->getFolder() + 1);
                            $this->em->persist($subscription);
                        }
                    }
                }
            }
            if ($chekContrat) {
                $contracts = $this->contractRepository->findByAgency($agency, $startDay, $endDay);
                if (count($contracts) > 0) {
                    foreach ($contracts as $key => $item) {
                        if ($subscription->getContrat() >= $nbContrat) {
                            /** @var Contrat $folder */
                            $contract = $item;
                            $mtn = $bill->getMontant() + $mtnContrat;
                            $option = new OptionBill();
                            $option
                                ->setLibelle($contract->getLibelle())
                                ->setPrix($mtnContrat)
                                ->setStatut(OptionBill::STATUT['OPTIONS'])
                                ->setQte(1)
                                ->setTva(0)
                                ->setTotal($mtnContrat)
                                ->setBill($bill)
                            ;
                            $this->em->persist($option);
                            
                            $bill->setMontant($mtn);
                            $this->em->persist($bill);
                        } else {
                            $subscription->setContrat($subscription->getContrat() + 1);
                            $this->em->persist($subscription);
                        }
                    }
                }
            }

            // SMS
            $this->agencySms->subscriExpiration($subscription->getAgency());
        }
        $this->em->flush();
    }
}
