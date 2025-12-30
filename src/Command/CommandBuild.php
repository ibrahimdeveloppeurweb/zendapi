<?php

namespace App\Command;

use App\Utils\Constants;
use App\Entity\Client\Rent;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Owner;
use App\Entity\Client\Spent;
use App\Entity\Client\Tenant;
use App\Entity\Client\Invoice;
use App\Entity\Client\Equipment;
use App\Entity\Client\Promotion;
use App\Entity\Client\OptionNotice;
use App\Manager\Client\RentManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\RentRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\SpentRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\CustomerRepository;
use App\Repository\Client\EquipmentRepository;
use App\Repository\Client\PromotionRepository;
use Symfony\Component\Console\Command\Command;
use App\Repository\Client\OptionNoticeRepository;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CommandBuild extends Command
{
    private $em;
    private $rentManager;
    private $rentRepository;
    private $spentRepository;
    private $ownerRepository;
    private $agencyRepository;
    private $tenantRepository;
    private $invoiceRepository;
    private $customerRepository;
    private $equipmentRepository;
    private $promotionRepository;
    private $optionNoticeRepository;
    protected static $defaultName = 'z:g:b';
    public function __construct(
        RentManager $rentManager,
        EntityManagerInterface $em,
        RentRepository $rentRepository,
        SpentRepository $spentRepository,
        OwnerRepository $ownerRepository,
        AgencyRepository $agencyRepository,
        TenantRepository $tenantRepository,
        InvoiceRepository $invoiceRepository,
        CustomerRepository $customerRepository,
        EquipmentRepository $equipmentRepository,
        PromotionRepository $promotionRepository,
        OptionNoticeRepository $optionNoticeRepository
    )
    {
        parent::__construct();
        $this->em = $em;
        $this->rentManager = $rentManager;
        $this->rentRepository = $rentRepository;
        $this->spentRepository = $spentRepository;
        $this->ownerRepository = $ownerRepository;
        $this->agencyRepository = $agencyRepository;
        $this->tenantRepository = $tenantRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->customerRepository = $customerRepository;
        $this->equipmentRepository = $equipmentRepository;
        $this->promotionRepository = $promotionRepository;
        $this->optionNoticeRepository = $optionNoticeRepository;
    }
        
    protected function configure(): void
    {
        // ...
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln("Génération build...");
         $this->rent();
        $output->writeln("La génération s'est déroulé avec succès.");
        return Command::SUCCESS;
    }

    /**
     * Normalisation des options notices de sorte a ce qu'ils correspondent a la nouvelle
     * structure des avis d'echeances
     * @return void
     */
    public function optionNotice()
    {
        /** @var OptionNotice[] $options */
        $options = $this->optionNoticeRepository->findBy(['type' => null], [], 7000);
        foreach ($options as $option) {
            $option->setType(OptionNotice::TYPE['OPTION']);
            $this->em->persist($option);
            $this->em->flush();
        }
    }

    /**
     * Cree des equipement par defaut pour les agences deja existante
     * @return void
     */
    public function equipement()
    {
        /** @var Agency[] $agencys */
        $agencys = $this->agencyRepository->findAll();
        foreach ($agencys as $agency) {
            foreach (Constants::EQUIPEMENT as $key => $value) {
                /** @var Equipment $existe */
                $existe = $this->equipmentRepository->findOneBy(['libelle' => $value, 'agency' => $agency]);
                $equipment = $existe ? $existe : new Equipment();
                $equipment
                    ->setLibelle($value)
                    ->setDescription($value)
                    ->setAgency($agency)
                ;
                $this->em->persist($equipment);
            }
        }
        $this->em->flush();
    }

    /**
     * Normalisation de la date des loyers par rapport aux factures qui leurs sont affiliées
     * @return void
     */
    public function rentDateInvoice()
    {
        /** @var Invoice[] $invoices */
        $invoices = $this->invoiceRepository->findDateRent(null);
        foreach ($invoices as $invoice) {
            if($invoice->getRent() && $invoice->getType() === Invoice::TYPE['LOYER']) {
                $rent = $invoice->getRent();
                if($invoice->getDate() !== $rent->getDate()){
                    $invoice->setDate($rent->getDate());
                    $this->em->persist($invoice);
                    $this->em->flush();
                }
            }
        }
    }

    /**
     * Normalisation des depenses de type STANDARD/PROPRIETAIRE
     * @return void
     */
    public function spentEtatRegular()
    {
        /** @var Spent[] $spents */
        $spents = $this->spentRepository->findAll();
        foreach ($spents as $spent) {
            $spent->setReverse(Spent::REVERSE['NON']);
            $this->em->persist($spent);
        }
        $this->em->flush();
    }

    /**
     * Normalisation des depenses de type STANDARD/PROPRIETAIRE
     * @return void
     */
    public function spentTypeRegular()
    {
        /** @var Spent[] $spents */
        $spents = $this->spentRepository->findAll();
        foreach ($spents as $spent) {
            $spent->setType(Spent::TYPE['STANDARD']);
            $this->em->persist($spent);
        }
        $this->em->flush();
    }

    /**
     * Normalisation des indificatifs sur les contacts
     * @return void
     */
    public function indicatifNumber() {
        $agency = $this->agencyRepository->find(24);
        ///// Section locataire
        /** @var Tenant[] $tenants */
        // $tenants = $this->tenantRepository->findBy(['agency' => $agency]);
        $tenants = $this->tenantRepository->findBy([], ['id' => 'ASC'], 3000);
        foreach ($tenants as $tenant) {
            $tel = str_replace([' ', '+225', '225'], '', $tenant->getTelephone() ? $tenant->getTelephone() : '');
            $urgence = str_replace([' ', '+225', '225'], '', $tenant->getContactUrgence() ? $tenant->getContactUrgence() : '');
            $responsable = str_replace([' ', '+225', '225'], '', $tenant->getTelResponsable() ? $tenant->getTelResponsable() : '');

            //Mettre a jour proprement les données de telephone
            $tenant->setTelephone((TypeVariable::is_not_null($tel) && strlen($tel) === 10) ? $tel : null);
            $tenant->setContactUrgence((TypeVariable::is_not_null($urgence) && strlen($urgence) === 10) ? $urgence : null);
            $tenant->setTelResponsable((TypeVariable::is_not_null($responsable) && strlen($responsable) === 10) ? $responsable : null);
            $this->em->persist($tenant);
        }

        ///// Section proprietaire
        /** @var Owner[] $owners */
        // $owners = $this->ownerRepository->findBy(['agency' => $agency]);
        $owners = $this->ownerRepository->findAll();
        foreach ($owners as $owner) {
            $tel = str_replace([' ', '+225', '225'], '', $owner->getTelephone() ? $owner->getTelephone() : '');
            $urgence = str_replace([' ', '+225', '225'], '', $owner->getContactUrgence() ? $owner->getContactUrgence() : '');
            $responsable = str_replace([' ', '+225', '225'], '', $owner->getTelResponsable() ? $owner->getTelResponsable() : '');

            //Mettre a jour proprement les données de telephone
            $owner->setTelephone((TypeVariable::is_not_null($tel) && strlen($tel) === 10) ? $tel : null);
            $owner->setContactUrgence((TypeVariable::is_not_null($urgence) && strlen($urgence) === 10) ? $urgence : null);
            $owner->setTelResponsable((TypeVariable::is_not_null($responsable) && strlen($responsable) === 10) ? $responsable : null);
            $this->em->persist($owner);
        }

        ///// Section client
        /** @var Customer[] $customers */
        // $customers = $this->customerRepository->findBy(['agency' => $agency]);
        $customers = $this->customerRepository->findAll();
        foreach ($customers as $customer) {
            $tel = str_replace([' ', '+225', '225'], '', $customer->getTelephone() ? $customer->getTelephone() : '');
            $urgence = str_replace([' ', '+225', '225'], '', $customer->getContactUrgence() ? $customer->getContactUrgence() : '');
            $responsable = str_replace([' ', '+225', '225'], '', $customer->getTelResponsable() ? $customer->getTelResponsable() : '');

            //Mettre a jour proprement les données de telephone
            $customer->setTelephone((TypeVariable::is_not_null($tel) && strlen($tel) === 10) ? $tel : null);
            $customer->setContactUrgence((TypeVariable::is_not_null($urgence) && strlen($urgence) === 10) ? $urgence : null);
            $customer->setTelResponsable((TypeVariable::is_not_null($responsable) && strlen($responsable) === 10) ? $responsable : null);
            $this->em->persist($customer);
        }
        $this->em->flush();
    }

    /**
     * Normalisation des extension de mails
     * @return void
     */
    public function extensionEmail() {
        $extension = ['@patric.com', '@bceao.int', '@cabtp', '@mariame', '@drissa', '@kouame', '@bgsfhope.com', '@ismael', '@kamarou.com', '@emmanuel.com', '@contact.ci', '@hassane.com', '@protic.com', '@rhofa.com', '@baz.com', '@g4i.com', '@fof.com', '@lixe.fr', '@lokabe.com', '@cic.com', '@consierge.com', '@ibra.com', '@amad.com', '@soul.com', '@kol.com', '@yacine.com', '@diop.com', '@philipe.com', '@nansar.ci', '@galai.com', '@gamail.com', '@yaho.com', 'fmail.com', '@uahoo.com', '@nansar', '@nansar.com','@abdou.com', '@test.com', '@testings.com', '@gmzil.com', '@imoo.com', '@ircc.org', '@gmcom', '@iom.int', '@immo.com', '@churchofjesuschrist.org', '@sogimas.com', '@sogemas.com', '@sogimas', '@sogmas.com', '@soimas.com', '@sogimas.copm', '@sogilas.com', '@sogimas.cim', '@sogimal.com', '@sogima.com', '@somgimas.com', '@sogemias.com', '@segomas.com', '@sagimas.com', '@sogiams.com'];
        // $agency = $this->agencyRepository->find(7);
        ///// Section locataire
        /** @var Tenant[] $tenants */
        // $tenants = $this->tenantRepository->findBy(['agency' => $agency]);
        $tenants = $this->tenantRepository->findBy([], ['createdAt' => 'DESC'], 3000);
        foreach ($tenants as $tenant) {
            $tel = str_replace($extension, '', $tenant->getEmail() ? $tenant->getEmail() : '');
            $position = strpos($tel, '@');
            if (!$position) {
                $tenant->setEmail(null);
                if($tenant->getTelephone() && $tenant->getEmail() === null) {
                    $tenant->getUser()->setUsername($tenant->getTelephone());
                }
                $this->em->persist($tenant);
            }
        }

        ///// Section proprietaire
        /** @var Owner[] $owners */
        // $owners = $this->ownerRepository->findBy(['agency' => $agency]);
        $owners = $this->ownerRepository->findAll();
        foreach ($owners as $owner) {
            $tel = str_replace($extension, '', $owner->getEmail() ? $owner->getEmail() : '');
            $position = strpos($tel, '@');
            if (!$position) {
                $owner->setEmail(null);
                if($owner->getTelephone() && $owner->getEmail() === null) {
                    $owner->getUser()->setUsername($owner->getTelephone());
                }
                $this->em->persist($owner);
            }
        }

        ///// Section client
        /** @var Customer[] $customers */
        // $customers = $this->customerRepository->findBy(['agency' => $agency]);
        $customers = $this->customerRepository->findAll();
        foreach ($customers as $customer) {
            $tel = str_replace($extension, '', $customer->getEmail() ? $customer->getEmail() : '');
            $position = strpos($tel, '@');
            if (!$position) {
                $customer->setEmail(null);
                if($customer->getTelephone() && $customer->getEmail() === null) {
                    $customer->getUser()->setUsername($customer->getTelephone());
                }
                $this->em->persist($customer);
            }
        }

        $this->em->flush();
    }

    /**
     * Normalisation du type de promotion
     * @return void
     */
    public function promotion() {
        $promotions = $this->promotionRepository->findBy(['type' => null]);
        foreach ($promotions as $promotion) {
            $promotion->setType(Promotion::TYPE['TYPE_A']);
            $this->em->persist($promotion);
        }
        $this->em->flush();
    }

    /**
     * Normilsation des dates des factures d'entrees
     */
    public function dateInvoiceEntrance() {
        $invoices = $this->invoiceRepository->findBy(['type' => Invoice::TYPE['ENTREE'], 'deletedAt' => null], ['createdAt' => 'DESC'], 2500);
        foreach ($invoices as $invoice) {
            $jour = ((int)$invoice->getContract()->getLimite() < 10) ? '0' . $invoice->getContract()->getLimite() : $invoice->getContract()->getLimite();
            $echeance = new \DateTime($jour . '-' . $invoice->getContract()->getDateEntr()->format('m-Y'));
            $invoice->setDate($invoice->getContract()->getDateEntr());
            $invoice->setEcheance($echeance);
            $this->em->persist($invoice);
        }
        $this->em->flush();
    }

    /**
     * Normilsation les loyer genere en doublon depuis l'avis d'echeance
     */
    public function rent() {
        // $rents = $this->rentRepository->findByBetwen(new \DateTime('2023-08-01'));
        $rents = $this->rentRepository->findDuplicatedRents('LOYER', 'Loyer de octobre 2024');
        // dd(count($rents));
        foreach ($rents as $rent) {
            dump('= RENT = ' . $rent->getId() . ' = INVOICE = ' . $rent->getInvoice()->getId());
            if ($rent->getId() != 309989) {
                $this->rentManager->delete($rent->getUuid(), $rent->getAgency());
            }
        }
    }

    /**
     * Normilsation de l'état des factures en cours paiement qui sont en realité soldé
     */
    public function invoice() {
        $invoices = $this->invoiceRepository->findByEtat(Invoice::ETAT['EN COURS']);
        foreach ($invoices as $invoice) {
            if($invoice->getMontant() === $invoice->getPaye()) {
                $invoice->setEtat(Invoice::ETAT['SOLDE']);
                $this->em->persist($invoice);
                $this->em->flush();
            }
        }
    }

    /**
     * Normalisation des factures de loyer d'avance en cas nos fonctionnement du code
     */
    public function entrance() {
        $invoices = $this->invoiceRepository->findBy(['type' => Invoice::TYPE['ENTREE'], 'etat' => Invoice::ETAT['SOLDE']]);
        foreach ($invoices as $invoice) {
            $contract = $invoice->getContract();
            $rents = $this->rentRepository->findBy(['type' => Rent::TYPE['AVANCE'], 'contract' => $contract]);
            foreach ($rents as $rent) {
                if($rent->getInvoice()->getEtat() === Invoice::ETAT['ATTENTE']){
                    $rent->getInvoice()->setEtat(Invoice::ETAT['SOLDE']);
                    $this->em->persist($rent);
                    $this->em->flush();
                }
            }
        }
    }
}