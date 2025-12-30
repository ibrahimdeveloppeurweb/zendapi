<?php

namespace App\Entity\Admin;

use App\Entity\Admin\Bill;
use App\Entity\Admin\Site;
use App\Entity\Admin\User;
use App\Entity\Client\Day;
use App\Entity\Client\Deposit;
use App\Entity\Client\GroupedContract;
use App\Entity\Client\ImpotFoncier;
use App\Entity\Client\InventoryModel;
use App\Entity\Client\Lot;
use App\Entity\Client\OptionInventoryModel;
use App\Entity\Client\OptionProduction;
use App\Entity\Client\OptionQuoteOwner;
use App\Entity\Client\OwnerCo;
use App\Entity\Client\PieceInventoryModel;
use App\Entity\Client\QuoteOwner;
use App\Entity\Client\QuoteProvider;
use App\Entity\Client\Rdv;
use App\Entity\Client\RenewPayment;
use App\Entity\Client\YearImpotFoncier;
use App\Entity\Client\TypeBien;
use App\Entity\Extra\Role;
use App\Entity\Provider\InvoiceCoOwner;
use App\Traits\PhotoTrait;
use App\Entity\Client\Data;
use App\Entity\Client\Home;
use App\Entity\Client\Plan;
use App\Entity\Client\Rent;
use App\Entity\Client\Task;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Entity\Admin\Revenu;
use App\Entity\Client\Agent;
use App\Entity\Client\House;
use App\Entity\Client\Offre;
use App\Entity\Client\Owner;
use App\Entity\Client\Quote;
use App\Entity\Client\Renew;
use App\Entity\Client\Spent;
use App\Entity\Provider\Job;
use App\Entity\Admin\Mission;
use App\Entity\Admin\Service;
use App\Entity\Client\Family;
use App\Entity\Client\Mutate;
use App\Entity\Client\Rental;
use App\Entity\Client\Report;
use App\Entity\Client\Supply;
use App\Entity\Client\Tenant;
use App\Entity\Client\Ticket;
use App\Entity\Client\Tunnel;
use App\Entity\Client\Wallet;
use App\Entity\Extra\Country;
use App\Entity\Extra\City;
use App\Entity\Extra\Setting;
use App\Annotation\Searchable;
use App\Entity\Accounting\Log;
use App\Entity\Admin\Domicile;
use App\Entity\Admin\Identite;
use App\Entity\Admin\PiedPage;
use App\Entity\Client\Famille;
use App\Entity\Client\Funding;
use App\Entity\Client\Gallery;
use App\Entity\Client\Invoice;
use App\Entity\Client\MailSms;
use App\Entity\Client\Mandate;
use App\Entity\Client\Product;
use App\Entity\Provider\Price;
use App\Entity\Trustee\HomeCo;
use App\Entity\Client\Activity;
use App\Entity\Client\Building;
use App\Entity\Client\Category;
use App\Entity\Client\Customer;
use App\Entity\Client\Deadline;
use App\Entity\Client\HomeType;
use App\Entity\Client\Prospect;
use App\Entity\Client\Provider;
use App\Entity\Client\Withdrawll;
use App\Entity\Client\TaskLink;
use App\Entity\Client\Treasury;
use App\Entity\Client\Worksite;
use App\Entity\Trustee\HouseCo;
use App\Entity\Trustee\Trustee;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use App\Entity\Admin\Background;
use App\Entity\Admin\Partenaire;
use App\Entity\Client\Procedure;
use App\Entity\Client\Promotion;
use App\Entity\Client\Repayment;
use App\Entity\Client\Ressource;
use App\Entity\Client\SubFamily;
use App\Entity\Client\Terminate;
use App\Entity\Trustee\Tantieme;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\Abonnement;
use App\Entity\Client\Attribuate;
use App\Entity\Client\Historique;
use App\Entity\Client\Production;
use App\Entity\Accounting\Account;
use App\Entity\Admin\Subscription;
use App\Entity\Client\Electricite;
use App\Entity\Client\FundRequest;
use App\Entity\Client\OffreParent;
use App\Entity\Client\OptionHouse;
use App\Entity\Client\OptionPiece;
use App\Entity\Client\OptionQuote;
use App\Entity\Client\OptionSpent;
use App\Entity\Client\PieceRental;
use App\Entity\Client\Reservation;
use App\Entity\Client\SousFamille;
use App\Entity\Client\Subdivision;
use App\Entity\Provider\InvoiceCo;
use App\Entity\Trustee\FundsApeal;
use App\Entity\Trustee\FundsNotif;
use App\Entity\Admin\ServiceClient;
use App\Entity\Billing\Transaction;
use App\Entity\Budget\OptionBudget;
use App\Entity\Client\Construction;
use App\Entity\Client\Gestionnaire;
use App\Entity\Client\OptionDeduct;
use App\Entity\Client\OptionFolder;
use App\Entity\Client\OptionReport;
use App\Entity\Client\OptionReturn;
use App\Entity\Client\OptionWallet;
use App\Entity\Client\RenewMandate;
use App\Entity\Extra\FrontSettings;
use App\Entity\Accounting\LogNature;
use App\Entity\Accounting\PlanModel;
use App\Entity\Client\AdvanceFolder;
use App\Entity\Client\InvoiceFolder;
use App\Entity\Client\OptionFunding;
use App\Entity\Client\OptionInvoice;
use App\Entity\Client\ShortContract;
use App\Entity\Trustee\FundsPayment;
use App\Entity\Trustee\TypeTantieme;
use App\Entity\Accounting\FiscalYear;
use App\Entity\Accounting\TvaAccount;
use App\Entity\Client\EcheanceFolder;
use App\Entity\Client\EtapeProcedure;
use App\Entity\Client\ExtendContract;
use App\Entity\Client\FolderCustomer;
use App\Entity\Client\InvoiceFunding;
use App\Entity\Client\NoteTraitement;
use App\Entity\Client\OptionProspect;
use App\Entity\Client\OptionWorksite;
use App\Entity\Client\PaymentFunding;
use App\Entity\Client\EtapeTraitement;
use App\Entity\Client\FolderTerminate;
use App\Entity\Client\OptionInventory;
use App\Entity\Client\OptionRepayment;
use App\Entity\Client\PaymentCustomer;
use App\Entity\Trustee\Infrastructure;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Entity\Client\ActionCommercial;
use App\Entity\Client\EtapeProspection;
use App\Entity\Client\InvoiceRepayment;
use App\Entity\Client\PaymentRepayment;
use App\Entity\Client\TerminateMandate;
use App\Entity\Provider\InvoicePayment;
use App\Traits\UserObjectValidateTrait;
use App\Entity\Client\InvoiceCommission;
use App\Entity\Client\OptionReservation;
use App\Entity\Provider\OptionInvoiceCo;
use App\Entity\Accounting\DefaultAccount;
use App\Entity\Provider\ProviderContract;
use App\Entity\Client\InvoicePreservation;
use App\Entity\Client\OptionInvoiceFolder;
use App\Entity\Client\PaymentPreservation;
use App\Repository\Admin\AgencyRepository;
use Doctrine\Common\Collections\Collection;
use App\Entity\Accounting\AccountingSetting;
use App\Entity\Client\InvoiceOptionRepayment;
use App\Entity\Client\OptionInvoiceRepayment;
use App\Entity\Admin\SituationProfessionnelle;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=AgencyRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Agency
{
    use PhotoTrait;
    use FolderTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'ACTIF' => 'ACTIF',
        'INACTIF' => 'INACTIF',
        'SUSPENDU' => 'SUSPENDU'
    ];
    const STATUS = [
        'ACTIF' => 'ACTIF',
        'EXPIRE' => 'EXPIRE'
    ];
    const CREE = [
        'WEB' => 'WEB',
        'ADMIN' => 'ADMIN'
    ];
    const VENTE = [
        'OUI' => 'OUI',
        'NON' => 'NON'
    ];

    /**
     * @ORM\Id()
     * @ORM\GeneratedValue()
     * @ORM\Column(type="integer")
     * @Groups({"agency", "default", "owner", "list", "house","tenant","inventory", "agency:list"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"agency","default", "owner", "house","tenant","inventory","subscription","bill","subscription:c","disburs", "agency:list"})
     * @Searchable()
     */
    private $nom;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"agency"})
     */
    private $ncc;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"agency"})
     */
    private $nrc;

    /**
     * ENTREPRISE / PARTICULIER
     * @ORM\Column(type="string", length=255)
     * @Groups({"agency","default", "owner", "house","tenant","inventory","bill","payment", "agency:list","renewPayment"})
     */
    private $type;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"agency","bill"})
     */
    private $agree = false;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"agency","subscription","bill","subscription:c", "agency:list"})
     */
    private $contact;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"agency","subscription","bill","subscription:c", "agency:list"})
     */
    private $cree = Agency::CREE['WEB'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"agency","subscription","bill","payment","subscription:c", "agency:list"})
     * @Searchable()
     */
    private $email;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"agency","bill","subscription:c", "agency:list"})
     */
    private $etat = Agency::ETAT['INACTIF'];

    /**
     * si l'agence demande des frais de pre-reservation de vente sur le site
     * @ORM\Column(type="string", length=255)
     * @Groups({"agency","bill","subscription:c"})
     */
    private $vente = Agency::VENTE['OUI'];

    /**
     * si l'agence demande des frais de pre-reservation de location sur le site
     * @ORM\Column(type="string", length=255)
     * @Groups({"agency","bill","subscription:c"})
     */
    private $location = Agency::VENTE['OUI'];

    /**
     * @ORM\Column(type="float")
     * @Groups({"agency","bill","subscription:c","reservation"})
     */
    private $fraisVente = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"agency","bill","subscription:c","reservation"})
     */
    private $fraisLocation = 0;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"agency","setting", "bill"})
     */
    private $adresse;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"agency","setting","bill"})
     */
    private $domicile;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"agency","setting", "bill", "agency:list"})
     */
    private $responsable;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"agency","setting", "bill"})
     */
    private $ville;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"agency","setting", "bill"})
     */
    private $commune;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"agency","setting", "bill"})
     */
    private $quartier;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Extra\Role", mappedBy="agency", cascade={"remove"})
     */
    private $roles;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Admin\User", mappedBy="agency", cascade={"remove"})
     */
    private $users;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Extra\Setting", mappedBy="agency", cascade={"persist", "remove"})
     */
    private $setting;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Admin\Site", mappedBy="agency", cascade={"persist", "remove"})
     */
    private $site;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Owner", mappedBy="agency", cascade={"remove"})
     */
    private $owners;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Provider", mappedBy="agency", cascade={"remove"})
     */
    private $providers;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Customer", mappedBy="agency", cascade={"remove"})
     */
    private $customers;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\House", mappedBy="agency", cascade={"remove"})
     */
    private $houses;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Tenant", mappedBy="agency", cascade={"remove"})
     */
    private $tenants;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Mutate", mappedBy="agency", cascade={"remove"})
     */
    private $mutates;

    /**
     * @ORM\OneToMany(targetEntity=Rental::class, mappedBy="agency", cascade={"remove"})
     */
    private $rentals;

    /**
     * @ORM\OneToMany(targetEntity=Mandate::class, mappedBy="agency", cascade={"remove"})
     */
    private $mandates;

    /**
     * @ORM\OneToMany(targetEntity=Repayment::class, mappedBy="agency", cascade={"remove"})
     */
    private $repayments;

    /**
     * @ORM\OneToMany(targetEntity=FolderCustomer::class, mappedBy="agency", cascade={"remove"})
     */
    private $folders;

    /**
     * @ORM\OneToMany(targetEntity=Subscription::class, mappedBy="agency", cascade={"remove"})
     * @Groups({"agency"})
     */
    private $subscriptions;

    /**
     * @ORM\OneToMany(targetEntity=Promotion::class, mappedBy="agency", orphanRemoval=true)
     */
    private $promotions;

    /**
     * @ORM\OneToMany(targetEntity=Home::class, mappedBy="agency", orphanRemoval=true)
     */
    private $homes;

    /**
     * @ORM\OneToMany(targetEntity=Bill::class, mappedBy="agency", cascade={"remove"})
     * @Groups({"agency"})
     */
    private $bills;

    /**
     * @ORM\OneToMany(targetEntity=Invoice::class, mappedBy="agency", cascade={"remove"})
     */
    private $invoices;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceFunding::class, mappedBy="agency", cascade={"remove"})
     */
    private $invoiceFundings;

    /**
     * @ORM\OneToMany(targetEntity=Invoice::class, mappedBy="agency", cascade={"remove"})
     */
    private $invoiceFolders;

    /**
     * @ORM\OneToMany(targetEntity=PaymentCustomer::class, mappedBy="agency", cascade={"remove"})
     */
    private $paymentCustomers;

    /**
     * @ORM\OneToMany(targetEntity=Rent::class, mappedBy="agency", cascade={"remove"})
     */
    private $rents;

    /**
     * @ORM\OneToMany(targetEntity=Construction::class, mappedBy="agency", cascade={"remove"})
     */
    private $constructions;

    /**
     * @ORM\OneToMany(targetEntity=Lot::class, mappedBy="agency", cascade={"remove"})
     */
    private $lots;

    /**
     * @ORM\OneToMany(targetEntity=Subdivision::class, mappedBy="agency", cascade={"remove"})
     */
    private $subdivisions;

    /**
     * @ORM\OneToMany(targetEntity=Service::class, mappedBy="agency", cascade={"remove"})
     */
    private $services;

    /**
     * @ORM\OneToMany(targetEntity=Renew::class, mappedBy="agency", cascade={"remove"})
     */
    private $renews;

    /**
     * @ORM\OneToMany(targetEntity=RenewMandate::class, mappedBy="agency", cascade={"remove"})
     */
    private $renewMandates;

    /**
     * @ORM\OneToMany(targetEntity=HomeType::class, mappedBy="agency", cascade={"remove"})
     */
    private $homeTypes;

    /**
     * @ORM\OneToMany(targetEntity=OptionInvoice::class, mappedBy="agency", cascade={"remove"})
     */
    private $optionInvoices;

    /**
     * @ORM\OneToMany(targetEntity=OptionSpent::class, mappedBy="agency", cascade={"remove"})
     */
    private $optionSpents;

    /**
     * @ORM\OneToMany(targetEntity=OptionQuote::class, mappedBy="agency", cascade={"remove"})
     */
    private $optionQuotes;

    /**
     * @ORM\OneToMany(targetEntity=OptionFunding::class, mappedBy="agency", cascade={"remove"})
     */
    private $optionFundings;

    /**
     * @ORM\OneToMany(targetEntity=OptionHouse::class, mappedBy="agency", cascade={"remove"})
     */
    private $optionHouses;

    /**
     * @ORM\OneToMany(targetEntity=OptionRepayment::class, mappedBy="agency", cascade={"remove"})
     */
    private $optionRepayments;

    /**
     * @ORM\OneToMany(targetEntity=EcheanceFolder::class, mappedBy="agency", cascade={"remove"})
     */
    private $echeanceFolders;

    /**
     * @ORM\OneToMany(targetEntity=AdvanceFolder::class, mappedBy="agency", cascade={"remove"})
     */
    private $advances;

    /**
     * @ORM\OneToMany(targetEntity=OptionFolder::class, mappedBy="agency", cascade={"remove"})
     */
    private $optionFolders;

    /**
     * @ORM\OneToMany(targetEntity=Deadline::class, mappedBy="agency", cascade={"remove"})
     */
    private $deadlines;

    /**
     * @ORM\OneToMany(targetEntity=OptionInvoiceFolder::class, mappedBy="agency", cascade={"remove"})
     */
    private $optionInvoiceFolders;

    /**
     * @ORM\OneToMany(targetEntity=Treasury::class, mappedBy="agency", cascade={"remove"})
     */
    private $treasuries;

    /**
     * @ORM\OneToMany(targetEntity=Supply::class, mappedBy="agency", cascade={"remove"})
     */
    private $supplies;

    /**
     * @ORM\OneToMany(targetEntity=Day::class, mappedBy="agency", cascade={"remove"})
     */
    private $days;

    /**
     * @ORM\OneToMany(targetEntity=FundRequest::class, mappedBy="agency", cascade={"remove"})
     */
    private $fundRequests;

    /**
     * @ORM\OneToMany(targetEntity=Spent::class, mappedBy="agency", cascade={"remove"})
     */
    private $spents;

    /**
     * @ORM\OneToMany(targetEntity=Quote::class, mappedBy="agency", cascade={"remove"})
     */
    private $quotes;

    /**
     * @ORM\OneToMany(targetEntity=Terminate::class, mappedBy="agency", cascade={"remove"})
     */
    private $terminates;

    /**
     * @ORM\OneToMany(targetEntity=FolderTerminate::class, mappedBy="agency", cascade={"remove"})
     */
    private $folderTerminates;

    /**
     * @ORM\OneToMany(targetEntity=OptionReturn::class, mappedBy="agency", cascade={"remove"})
     */
    private $returns;

    /**
     * @ORM\OneToMany(targetEntity=OptionDeduct::class, mappedBy="agency", cascade={"remove"})
     */
    private $deducts;

    /**
     * @ORM\OneToMany(targetEntity=Funding::class, mappedBy="agency", cascade={"remove"})
     */
    private $fundings;

    /**
     * @ORM\OneToMany(targetEntity=PaymentFunding::class, mappedBy="agency", cascade={"remove"})
     */
    private $paymentFundings;

    /**
     * @ORM\OneToMany(targetEntity=Production::class, mappedBy="agency", cascade={"remove"})
     */
    private $productions;

    /**
     * @ORM\OneToMany(targetEntity=Product::class, mappedBy="agency", cascade={"remove"})
     */
    private $products;

    /**
     * @ORM\OneToMany(targetEntity=OptionInvoiceRepayment::class, mappedBy="agency", cascade={"remove"})
     */
    private $optionInvoiceRepayments;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceRepayment::class, mappedBy="agency", cascade={"remove"})
     */
    private $invoiceRepayments;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceOptionRepayment::class, mappedBy="agency", cascade={"remove"})
     */
    private $invoiceOptionRepayments;

    /**
     * @ORM\OneToMany(targetEntity=PaymentRepayment::class, mappedBy="agency", cascade={"remove"})
     */
    private $paymentRepayments;

    /**
     * @ORM\OneToMany(targetEntity=Ticket::class, mappedBy="agency", cascade={"remove"})
     */
    private $tickets;

    /**
     * @ORM\OneToMany(targetEntity=Category::class, mappedBy="agency", cascade={"remove"})
     */
    private $categories;

    /**
     * @ORM\OneToMany(targetEntity=TerminateMandate::class, mappedBy="agency", orphanRemoval=true)
     */
    private $terminateMandates;

    /**
     * @ORM\OneToOne(targetEntity=Fiche::class, inversedBy="agency", cascade={"persist", "remove"})
     * @Groups({"agency"})
     */
    private $fiche;

    /**
     * @ORM\OneToMany(targetEntity=Transaction::class, mappedBy="agency", cascade={"remove"})
     */
    private $transactions;

    /**
     * @ORM\OneToMany(targetEntity=MailSms::class, mappedBy="agency")
     */
    private $mailSms;

    /**
     * @ORM\OneToMany(targetEntity=Worksite::class, mappedBy="agency", orphanRemoval=true)
     */
    private $worksites;

    /**
     * @ORM\OneToMany(targetEntity=Task::class, mappedBy="agency", orphanRemoval=true)
     */
    private $tasks;

    /**
     * @ORM\OneToMany(targetEntity=Building::class, mappedBy="agency", orphanRemoval=true)
     */
    private $buildings;

    /**
     * @ORM\OneToMany(targetEntity=OptionWorksite::class, mappedBy="agency")
     */
    private $optionWorksite;

    /**
     * @ORM\OneToMany(targetEntity=TaskLink::class, mappedBy="agency")
     */
    private $taskLink;

    /**
     * @ORM\OneToMany(targetEntity=ShortContract::class, mappedBy="agency")
     */
    private $shorts;

    /**
     * @ORM\OneToMany(targetEntity=ExtendContract::class, mappedBy="agency", cascade={"remove"})
     */
    private $extends;

    /**
     * @ORM\OneToMany(targetEntity=OptionInventory::class, mappedBy="agency")
     */
    private $optionInventories;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Prospect", mappedBy="agency", cascade={"remove"})
     */
    private $prospects;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Agent", mappedBy="agency", cascade={"remove"})
     */
    private $agents;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Attribuate", mappedBy="agency", cascade={"remove"})
     */
    private $attribuates;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Attribuate", mappedBy="agency", cascade={"remove"})
     */
    private $abonnements;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Reservation", mappedBy="agency", cascade={"remove"})
     */
    private $reservations;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Activity", mappedBy="agency", cascade={"remove"})
     */
    private $activities;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Rdv", mappedBy="agency", cascade={"remove"})
     */
    private $rdvs;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Data", mappedBy="agency", cascade={"remove"})
     */
    private $datas;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\PieceRental", mappedBy="agency", cascade={"remove"})
     */
    private $piecesRental;

    /**
     * @ORM\OneToMany(targetEntity=EtapeProspection::class, mappedBy="agency", orphanRemoval=true)
     */
    private $etapeProspections;

    /**
     * @ORM\OneToMany(targetEntity=Report::class, mappedBy="agency", orphanRemoval=true)
     */
    private $reports;

    /**
     * @ORM\OneToMany(targetEntity=OptionReport::class, mappedBy="agency", orphanRemoval=true)
     */
    private $options;

    /**
     * @ORM\OneToMany(targetEntity=Partenaire::class, mappedBy="agency", orphanRemoval=true)
     */
    private $partenaires;

    /**
     * @ORM\OneToMany(targetEntity=ServiceClient::class, mappedBy="agency")
     */
    private $serviceClients;

    /**
     * @ORM\OneToOne(targetEntity=PiedPage::class, mappedBy="agency", cascade={"persist", "remove"})
     */
    private $piedPage;

    /**
     * @ORM\OneToOne(targetEntity=logo::class, mappedBy="agency", cascade={"persist", "remove"})
     */
    private $logo;

    /**
     * @ORM\OneToOne(targetEntity=Background::class, mappedBy="agency", cascade={"persist", "remove"})
     */
    private $background;

    /**
     * @ORM\OneToMany(targetEntity=Mission::class, mappedBy="agency")
     */
    private $missions;

    /**
     * @ORM\OneToMany(targetEntity=Identite::class, mappedBy="agency")
     */
    private $identites;

    /**
     * @ORM\OneToMany(targetEntity=Domicile::class, mappedBy="agency")
     */
    private $domiciles;

    /**
     * @ORM\OneToMany(targetEntity=SituationProfessionnelle::class, mappedBy="agency")
     */
    private $situationProfessionnelles;

    /**
     * @ORM\OneToMany(targetEntity=Revenu::class, mappedBy="agency")
     */
    private $revenus;

    /**
     * @ORM\OneToMany(targetEntity=Offre::class, mappedBy="agency")
     */
    private $offres;

    /**
     * @ORM\OneToMany(targetEntity=OffreParent::class, mappedBy="agency")
     */
    private $offreParents;

    /**
     * @ORM\OneToMany(targetEntity=Tunnel::class, mappedBy="agency")
     */
    private $tunnels;

    /**
     * @ORM\OneToMany(targetEntity=Gallery::class, mappedBy="agency")
     */
    private $galleries;

    /**
     * @ORM\OneToMany(targetEntity=Plan::class, mappedBy="agency")
     */
    private $yes;

    /**
     * @ORM\OneToMany(targetEntity=App\Entity\Trustee\Trustee::class, mappedBy="agency", cascade={"remove"})
     */
    private $trustees;

    /**
     * @ORM\OneToMany(targetEntity=Account::class, mappedBy="agency")
     */
    private $accounts;

    /**
     * @ORM\OneToMany(targetEntity=Log::class, mappedBy="agency")
     */
    private $logs;

    /**
     * @ORM\OneToMany(targetEntity=LogNature::class, mappedBy="agency")
     */
    private $logNatures;

    /**
     * @ORM\OneToMany(targetEntity=PlanModel::class, mappedBy="agency")
     */
    private $planModels;

    /**
     * @ORM\OneToMany(targetEntity=DefaultAccount::class, mappedBy="agency")
     */
    private $defaultAccounts;

    /**
     * @ORM\OneToMany(targetEntity=TvaAccount::class, mappedBy="agency")
     */
    private $tvas;

    /**
     * @ORM\OneToMany(targetEntity=Job::class, mappedBy="agency", orphanRemoval=true)
     */
    private $jobs;

    /**
     * @ORM\OneToMany(targetEntity=Infrastructure::class, mappedBy="agency")
     */
    private $infrastructures;

    /**
     * @ORM\OneToMany(targetEntity=Price::class, mappedBy="agency")
     */
    private $prices;

    /**
     * @ORM\OneToMany(targetEntity=OptionInvoiceCo::class, mappedBy="agency")
     */
    private $optionInvoiceCos;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCo::class, mappedBy="agency")
     */
    private $invoiceCos;

    /**
     * @ORM\OneToMany(targetEntity=Family::class, mappedBy="agency", orphanRemoval=true)
     */
    private $family;

    /**
     * @ORM\OneToMany(targetEntity=SubFamily::class, mappedBy="agency", orphanRemoval=true)
     */
    private $subFamily;

    /**
     * @ORM\OneToMany(targetEntity=FiscalYear::class, mappedBy="agency")
     */
    private $fiscalYears;

    /**
     * @ORM\OneToMany(targetEntity=Tantieme::class, mappedBy="agency")
     */
    private $tantiemes;

    /**
     * @ORM\OneToOne(targetEntity=AccountingSetting::class, mappedBy="agency", cascade={"persist", "remove"})
     */
    private $accountingSettings;

    /**
     * @ORM\OneToMany(targetEntity=OptionBudget::class, mappedBy="agency", orphanRemoval=true)
     */
    private $optionBudgets;

    /**
     * @ORM\OneToMany(targetEntity=InvoicePayment::class, mappedBy="agency", orphanRemoval=true)
     */
    private $invoicePayments;

    /**
     * @ORM\OneToMany(targetEntity=TypeTantieme::class, mappedBy="agency", orphanRemoval=true)
     */
    private $typeTantiemes;

    /**
     * @ORM\OneToMany(targetEntity=ProviderContract::class, mappedBy="agency")
     */
    private $providerContracts;

    /**
     * @ORM\OneToMany(targetEntity=FundsApeal::class, mappedBy="agency")
     */
    private $fundsApeals;

    /**
     * @ORM\OneToMany(targetEntity=FundsPayment::class, mappedBy="agency")
     */
    private $fundsPayments;

    /**
     * @ORM\OneToMany(targetEntity=App\Entity\Trustee\HomeCo::class, mappedBy="agency", orphanRemoval=true)
     */
    private $homesCo;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Trustee\HouseCo", mappedBy="agency", cascade={"remove"})
     */
    private $housesCo;

    /**
     * @ORM\OneToMany(targetEntity=Electricite::class, mappedBy="agency")
     */
    private $electricites;

    /**
     * @ORM\OneToOne(targetEntity=FrontSettings::class, mappedBy="agency", cascade={"persist", "remove"})
     */
    private $frontSettings;

    /**
     * @ORM\OneToMany(targetEntity=InvoicePreservation::class, mappedBy="agency", cascade={"remove"})
     */
    private $invoiceReservations;

    /**
     * @ORM\OneToMany(targetEntity=PaymentPreservation::class, mappedBy="agency", cascade={"remove"})
     */
    private $paymentPreservations;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $domaine;

    /**
     * @ORM\OneToMany(targetEntity=OptionPiece::class, mappedBy="agency", orphanRemoval=true)
     */
    private $optionPieces;

    /**
     * @ORM\OneToMany(targetEntity=Famille::class, mappedBy="agency")
     */
    private $familles;

    /**
     * @ORM\OneToMany(targetEntity=SousFamille::class, mappedBy="agency")
     */
    private $sousFamilles;

    /**
     * @ORM\OneToMany(targetEntity=Ressource::class, mappedBy="agency")
     */
    private $ressources;

    /**
     * @ORM\OneToMany(targetEntity=Historique::class, mappedBy="agency")
     */
    private $historiques;

    /**
     * @ORM\OneToMany(targetEntity=EtapeProcedure::class, mappedBy="agency")
     */
    private $etapeProcedures;

    /**
     * @ORM\OneToMany(targetEntity=EtapeTraitement::class, mappedBy="agency")
     */
    private $etapeTraitements;

    /**
     * @ORM\OneToMany(targetEntity=Procedure::class, mappedBy="agency")
     */
    private $procedures;

    /**
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="agencies")
     */
    private $gestionnaireTicket;

    /**
     * @ORM\OneToOne(targetEntity=Wallet::class, mappedBy="agency", cascade={"persist", "remove"})
     */
    private $wallet;

    /**
     * @ORM\OneToMany(targetEntity=Withdrawll::class, mappedBy="withdrawll", cascade={"persist", "remove"})
     */
    private $withdrawlls;


    /**
     * @ORM\OneToMany(targetEntity=OptionWallet::class, mappedBy="agency")
     */
    private $optionWallets;

    /**
     * @ORM\OneToMany(targetEntity=NoteTraitement::class, mappedBy="agency")
     */
    private $noteTraitements;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCommission::class, mappedBy="agency")
     */
    private $invoiceCommissions;

    /**
     * @ORM\OneToMany(targetEntity=Gestionnaire::class, mappedBy="agency")
     */
    private $gestionnaires;

    /**
     * @ORM\OneToMany(targetEntity=ActionCommercial::class, mappedBy="agency")
     */
    private $actionCommercials;

    /**
     * @ORM\OneToMany(targetEntity=OptionProspect::class, mappedBy="agency")
     */
    private $optionProspects;

    /**
     * @ORM\OneToMany(targetEntity=OptionReservation::class, mappedBy="agency")
     */
    private $optionReservations;

    /**
     * @ORM\OneToMany(targetEntity=HistoryAgency::class, mappedBy="agency", orphanRemoval=true)
     */
    private $historyUpdates;

    /**
     * @ORM\OneToMany(targetEntity=Deposit::class, mappedBy="agency")
     */
    private $deposits;

    /**
     * @ORM\OneToMany(targetEntity=RenewPayment::class, mappedBy="agency")
     */
    private $renewPayments;

    /**
     * @ORM\OneToMany(targetEntity=OwnerCo::class, mappedBy="agency")
     */
    private $ownerCos;

    /**
     * @ORM\OneToMany(targetEntity=ImpotFoncier::class, mappedBy="agency")
     */
    private $impotFonciers;

    /**
     * @ORM\OneToMany(targetEntity=YearImpotFoncier::class, mappedBy="agency")
     */
    private $yearImpotFonciers;

    /**
     * @ORM\OneToMany(targetEntity=TypeBien::class, mappedBy="agency")
     */
    private $typeBiens;

    /**
     * @ORM\OneToMany(targetEntity=InventoryModel::class, mappedBy="agency")
     */
    private $inventoryModels;

    /**
     * @ORM\OneToMany(targetEntity=PieceInventoryModel::class, mappedBy="agency")
     */
    private $pieceInventoryModels;

    /**
     * @ORM\OneToMany(targetEntity=OptionInventoryModel::class, mappedBy="agency")
     */
    private $optionInventoryModels;

    /**
     * @ORM\OneToMany(targetEntity=GroupedContract::class, mappedBy="agency", orphanRemoval=true)
     */
    private $groupedContracts;

    /**
     * @ORM\OneToMany(targetEntity=QuoteOwner::class, mappedBy="agency")
     */
    private $quoteOwners;

    /**
     * @ORM\OneToMany(targetEntity=OptionQuoteOwner::class, mappedBy="agency")
     */
    private $optionQuoteOwners;

    /**
     * @ORM\OneToMany(targetEntity=QuoteProvider::class, mappedBy="agency")
     */
    private $quoteProviders;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCoOwner::class, mappedBy="agency")
     */
    private $invoiceCoOwners;

    /**
     * @ORM\OneToMany(targetEntity=OptionProduction::class, mappedBy="agency")
     */
    private $optionProductions;

   

    public function __construct()
    {
        $this->roles = new ArrayCollection();
        $this->owners = new ArrayCollection();
        $this->constructions = new ArrayCollection();
        $this->tenants = new ArrayCollection();
        $this->mutates = new ArrayCollection();
        $this->subscriptions = new ArrayCollection();
        $this->rentals = new ArrayCollection();
        $this->promotions = new ArrayCollection();
        $this->homes = new ArrayCollection();
        $this->folders = new ArrayCollection();
        $this->mandates = new ArrayCollection();
        $this->repayments = new ArrayCollection();
        $this->customers = new ArrayCollection();
        $this->invoices = new ArrayCollection();
        $this->invoiceFolders = new ArrayCollection();
        $this->invoiceFundings = new ArrayCollection();
        $this->rents = new ArrayCollection();
        $this->lots = new ArrayCollection();
        $this->subdivisions = new ArrayCollection();
        $this->services = new ArrayCollection();
        $this->renews = new ArrayCollection();
        $this->renewMandates = new ArrayCollection();
        $this->homeTypes = new ArrayCollection();
        $this->optionInvoices = new ArrayCollection();
        $this->optionSpents = new ArrayCollection();
        $this->optionQuotes = new ArrayCollection();
        $this->optionFundings = new ArrayCollection();
        $this->optionHouses = new ArrayCollection();
        $this->optionRepayments = new ArrayCollection();
        $this->echeanceFolders = new ArrayCollection();
        $this->advances = new ArrayCollection();
        $this->optionFolders = new ArrayCollection();
        $this->deadlines = new ArrayCollection();
        $this->paymentCustomers = new ArrayCollection();
        $this->optionInvoiceFolders = new ArrayCollection();
        $this->treasuries = new ArrayCollection();
        $this->supplies = new ArrayCollection();
        $this->days = new ArrayCollection();
        $this->fundRequests = new ArrayCollection();
        $this->spents = new ArrayCollection();
        $this->quotes = new ArrayCollection();
        $this->terminates = new ArrayCollection();
        $this->folderTerminates = new ArrayCollection();
        $this->returns = new ArrayCollection();
        $this->deducts = new ArrayCollection();
        $this->fundings = new ArrayCollection();
        $this->paymentFundings = new ArrayCollection();
        $this->productions = new ArrayCollection();
        $this->optionInvoiceRepayments = new ArrayCollection();
        $this->invoiceRepayments = new ArrayCollection();
        $this->invoiceOptionRepayments = new ArrayCollection();
        $this->paymentRepayments = new ArrayCollection();
        $this->users = new ArrayCollection();
        $this->providers = new ArrayCollection();
        $this->houses = new ArrayCollection();
        $this->bills = new ArrayCollection();
        $this->products = new ArrayCollection();
        $this->tickets = new ArrayCollection();
        $this->categories = new ArrayCollection();
        $this->terminateMandates = new ArrayCollection();
        $this->transactions = new ArrayCollection();
        $this->mailSms = new ArrayCollection();
        $this->worksites = new ArrayCollection();
        $this->tasks = new ArrayCollection();
        $this->buildings = new ArrayCollection();
        $this->optionWorksite = new ArrayCollection();
        $this->taskLink = new ArrayCollection();
        $this->shorts = new ArrayCollection();
        $this->extends = new ArrayCollection();
        $this->optionInventories = new ArrayCollection();
        $this->prospects = new ArrayCollection();
        $this->agents = new ArrayCollection();
        $this->attribuates = new ArrayCollection();
        $this->abonnements = new ArrayCollection();
        $this->reservations = new ArrayCollection();
        $this->activities = new ArrayCollection();
        $this->rdvs = new ArrayCollection();
        $this->datas = new ArrayCollection();
        $this->piecesRental = new ArrayCollection();
        $this->etapeProspections = new ArrayCollection();
        $this->reports = new ArrayCollection();
        $this->options = new ArrayCollection();
        $this->partenaires = new ArrayCollection();
        $this->serviceClients = new ArrayCollection();
        $this->missions = new ArrayCollection();
        $this->identites = new ArrayCollection();
        $this->domiciles = new ArrayCollection();
        $this->situationProfessionnelles = new ArrayCollection();
        $this->revenus = new ArrayCollection();
        $this->offres = new ArrayCollection();
        $this->offreParents = new ArrayCollection();
        $this->tunnels = new ArrayCollection();
        $this->galleries = new ArrayCollection();
        $this->yes = new ArrayCollection();
        $this->housesCo = new ArrayCollection();
        $this->accounts = new ArrayCollection();
        $this->logs = new ArrayCollection();
        $this->logNatures = new ArrayCollection();
        $this->planModels = new ArrayCollection();
        $this->defaultAccounts = new ArrayCollection();
        $this->tvas = new ArrayCollection();
        $this->jobs = new ArrayCollection();
        $this->prices = new ArrayCollection();
        $this->optionInvoiceCos = new ArrayCollection();
        $this->invoiceCos = new ArrayCollection();
        $this->infrastructures = new ArrayCollection();
        $this->family = new ArrayCollection();
        $this->fiscalYears = new ArrayCollection();
        $this->subFamily = new ArrayCollection();
        $this->tantiemes = new ArrayCollection();
        $this->optionBudgets = new ArrayCollection();
        $this->invoicePayments = new ArrayCollection();
        $this->typeTantiemes = new ArrayCollection();
        $this->providerContracts = new ArrayCollection();
        $this->fundsApeals = new ArrayCollection();
        $this->fundsPayments = new ArrayCollection();
        $this->trustees = new ArrayCollection();
        $this->homesCo = new ArrayCollection();
        $this->electricites = new ArrayCollection();
        $this->missions = new ArrayCollection();
        $this->invoiceReservations = new ArrayCollection();
        $this->paymentPreservations = new ArrayCollection();
        $this->optionPieces = new ArrayCollection();
        $this->familles = new ArrayCollection();
        $this->sousFamilles = new ArrayCollection();
        $this->ressources = new ArrayCollection();
        $this->historiques = new ArrayCollection();
        $this->etapeProcedures = new ArrayCollection();
        $this->etapeTraitements = new ArrayCollection();
        $this->procedures = new ArrayCollection();
        $this->optionWallets = new ArrayCollection();
        $this->noteTraitements = new ArrayCollection();
        $this->invoiceCommissions = new ArrayCollection();
        $this->gestionnaires = new ArrayCollection();
        $this->actionCommercials = new ArrayCollection();
        $this->optionProspects = new ArrayCollection();
        $this->optionReservations = new ArrayCollection();
        $this->historyUpdates = new ArrayCollection();
        $this->deposits = new ArrayCollection();
        $this->renewPayments = new ArrayCollection();
        $this->ownerCos = new ArrayCollection();
        $this->impotFonciers = new ArrayCollection();
        $this->yearImpotFonciers = new ArrayCollection();
        $this->typeBiens = new ArrayCollection();
        $this->groupedContracts = new ArrayCollection();
        $this->quoteOwners = new ArrayCollection();
        $this->optionQuoteOwners = new ArrayCollection();
        $this->quoteProviders = new ArrayCollection();
        $this->invoiceCoOwners = new ArrayCollection();
        $this->optionProductions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom()
    {
        return $this->nom;
    }

    public function setNom(string $nom): self
    {
        $this->nom = $nom;

        return $this;
    }
    public function getEtat()
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

        return $this;
    }

    public function getType()
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getNrc()
    {
        return $this->nrc;
    }

    public function setNrc(?string $nrc): self
    {
        $this->nrc = $nrc;

        return $this;
    }

    public function getNcc()
    {
        return $this->ncc;
    }

    public function setNcc(?string $ncc): self
    {
        $this->ncc = $ncc;

        return $this;
    }

    public function getContact()
    {
        return $this->contact;
    }

    public function setContact(?string $contact): self
    {
        $this->contact = $contact;

        return $this;
    }

    public function getAgree()
    {
        return $this->agree;
    }

    public function setAgree(bool $agree): self
    {
        $this->agree = $agree;

        return $this;
    }

    public function getFraisLocation(): ?float
    {
        return $this->fraisLocation;
    }

    public function setFraisLocation(float $fraisLocation): self
    {
        $this->fraisLocation = $fraisLocation;

        return $this;
    }

    public function getFraisVente(): ?float
    {
        return $this->fraisVente;
    }

    public function setFraisVente(float $fraisVente): self
    {
        $this->fraisVente = $fraisVente;

        return $this;
    }

    public function getVente()
    {
        return $this->vente;
    }

    public function setVente(string $vente): self
    {
        $this->vente = $vente;

        return $this;
    }

    public function getLocation()
    {
        return $this->location;
    }

    public function setLocation(string $location): self
    {
        $this->location = $location;

        return $this;
    }

    public function getCree()
    {
        return $this->cree;
    }

    public function setCree(string $cree): self
    {
        $this->cree = $cree;

        return $this;
    }

    public function getEmail()
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getAdresse()
    {
        return $this->adresse;
    }

    public function setAdresse(?string $adresse): self
    {
        $this->adresse = $adresse;

        return $this;
    }

    public function getDomicile()
    {
        return $this->domicile;
    }

    public function setDomicile(?string $domicile): self
    {
        $this->domicile = $domicile;

        return $this;
    }

    public function getResponsable()
    {
        return $this->responsable;
    }

    public function setResponsable(?string $responsable): self
    {
        $this->responsable = $responsable;

        return $this;
    }

    public function getVille()
    {
        return $this->ville;
    }

    public function setVille(?string $ville): self
    {
        $this->ville = $ville;

        return $this;
    }

    public function getQuartier()
    {
        return $this->quartier;
    }

    public function setQuartier(?string $quartier): self
    {
        $this->quartier = $quartier;

        return $this;
    }

    public function getCommune()
    {
        return $this->commune;
    }

    public function setCommune(?string $commune): self
    {
        $this->commune = $commune;

        return $this;
    }

    /**
     * @return Collection|Role[]
     */
    public function getRoles()
    {
        return $this->roles;
    }

    public function addRole(Role $role): self
    {
        if (!$this->roles->contains($role)) {
            $this->roles[] = $role;
            $role->setAgency($this);
        }

        return $this;
    }

    public function removeRoles(User $role): self
    {
        if ($this->roles->contains($role)) {
            $this->roles->removeElement($role);
            // set the owning side to null (unless already changed)
            if ($role->getAgency() === $this) {
                $role->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|User[]
     */
    public function getUsers()
    {
        return $this->users;
    }

    public function addUser(User $user): self
    {
        if (!$this->users->contains($user)) {
            $this->users[] = $user;
            $user->setAgency($this);
        }

        return $this;
    }

    public function removeUser(User $user): self
    {
        if ($this->users->contains($user)) {
            $this->users->removeElement($user);
            // set the owning side to null (unless already changed)
            if ($user->getAgency() === $this) {
                $user->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Owner[]
     */
    public function getOwners()
    {
        return $this->owners;
    }

    public function addOwner(Owner $owner): self
    {
        if (!$this->owners->contains($owner)) {
            $this->owners[] = $owner;
            $owner->setAgency($this);
        }

        return $this;
    }

    public function removeOwner(Owner $owner): self
    {
        if ($this->owners->contains($owner)) {
            $this->owners->removeElement($owner);
            // set the owning side to null (unless already changed)
            if ($owner->getAgency() === $this) {
                $owner->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Withdrawll[]
     */
    public function getWithdrawlls()
    {
        return $this->withdrawlls;
    }

    public function addWithdrawll(Withdrawll $withdrawll): self
    {
        if (!$this->withdrawlls->contains($withdrawll)) {
            $this->withdrawlls[] = $withdrawll;
            $withdrawll->setAgency($this);
        }

        return $this;
    }

    public function removeWithdrawll(Owner $withdrawll): self
    {
        if ($this->withdrawlls->contains($withdrawll)) {
            $this->withdrawlls->removeElement($withdrawll);
            // set the owning side to null (unless already changed)
            if ($withdrawll->getAgency() === $this) {
                $withdrawll->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|House[]
     */
    public function getHouses()
    {
        return $this->houses;
    }

    public function addHouse(House $house): self
    {
        if (!$this->houses->contains($house)) {
            $this->houses[] = $house;
            $house->setAgency($this);
        }

        return $this;
    }

    public function removeHouse(House $house): self
    {
        if ($this->houses->contains($house)) {
            $this->houses->removeElement($house);
            // set the owning side to null (unless already changed)
            if ($house->getAgency() === $this) {
                $house->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Tenant[]
     */
    public function getTenants()
    {
        return $this->tenants;
    }

    public function addTenant(Tenant $tenant): self
    {
        if (!$this->tenants->contains($tenant)) {
            $this->tenants[] = $tenant;
            $tenant->setAgency($this);
        }

        return $this;
    }

    public function removeTenant(Tenant $tenant): self
    {
        if ($this->tenants->contains($tenant)) {
            $this->tenants->removeElement($tenant);
            // set the owning side to null (unless already changed)
            if ($tenant->getAgency() === $this) {
                $tenant->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Mutate[]
     */
    public function getMutates()
    {
        return $this->mutates;
    }

    public function addMutate(Mutate $mutate): self
    {
        if (!$this->mutates->contains($mutate)) {
            $this->mutates[] = $mutate;
            $mutate->setAgency($this);
        }

        return $this;
    }

    public function removeMutate(Mutate $mutate): self
    {
        if ($this->mutates->contains($mutate)) {
            $this->mutates->removeElement($mutate);
            // set the owning side to null (unless already changed)
            if ($mutate->getAgency() === $this) {
                $mutate->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Partenaire[]
     */
    public function getPartenaires()
    {
        return $this->partenaires;
    }

    public function addPartenaire(Partenaire $partenaire): self
    {
        if (!$this->partenaires->contains($partenaire)) {
            $this->partenaires[] = $partenaire;
            $partenaire->setAgency($this);
        }

        return $this;
    }

    public function removePartenaire(Partenaire $partenaire): self
    {
        if ($this->partenaires->contains($partenaire)) {
            $this->partenaires->removeElement($partenaire);
            // set the owning side to null (unless already changed)
            if ($partenaire->getAgency() === $this) {
                $partenaire->setAgency(null);
            }
        }

        return $this;
    }

    public function getSetting(): ?Setting
    {
        return $this->setting;
    }

    public function setSetting(Setting $setting): self
    {
        $this->setting = $setting;

        return $this;
    }

    public function getSite(): ?Site
    {
        return $this->site;
    }

    public function setSite(Site $site): self
    {
        $this->site = $site;

        return $this;
    }

    /**
     * @return Collection|Subscription[]
     */
    public function getSubscriptions(): Collection
    {
        return $this->subscriptions;
    }

    public function addSubscription(Subscription $subscription): self
    {
        if (!$this->subscriptions->contains($subscription)) {
            $this->subscriptions[] = $subscription;
            $subscription->setAgency($this);
        }

        return $this;
    }

    public function removeSubscription(Subscription $subscription): self
    {
        if ($this->subscriptions->removeElement($subscription)) {
            // set the owning side to null (unless already changed)
            if ($subscription->getAgency() === $this) {
                $subscription->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Rental[]
     */
    public function getRentals(): Collection
    {
        return $this->rentals;
    }

    public function addRental(Rental $rental): self
    {
        if (!$this->rentals->contains($rental)) {
            $this->rentals[] = $rental;
            $rental->setAgency($this);
        }

        return $this;
    }

    public function removeRental(Rental $rental): self
    {
        if ($this->rentals->removeElement($rental)) {
            // set the owning side to null (unless already changed)
            if ($rental->getAgency() === $this) {
                $rental->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Mandate[]
     */
    public function getMandate()
    {
        return $this->mandates;
    }

    public function addMandate(Mandate $mandate): self
    {
        if (!$this->mandates->contains($mandate)) {
            $this->mandates[] = $mandate;
            $mandate->setAgency($this);
        }

        return $this;
    }

    public function removeMandate(Mandate $mandate): self
    {
        if ($this->mandates->removeElement($mandate)) {
            // set the owning side to null (unless already changed)
            if ($mandate->getAgency() === $this) {
                $mandate->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Repayment[]
     */
    public function getRepayments()
    {
        return $this->repayments;
    }

    public function addRepayment(Repayment $repayment): self
    {
        if (!$this->repayments->contains($repayment)) {
            $this->repayments[] = $repayment;
            $repayment->setAgency($this);
        }

        return $this;
    }

    public function removeRepayment(Repayment $repayment): self
    {
        if ($this->repayments->contains($repayment)) {
            $this->repayments->removeElement($repayment);
            // set the owning side to null (unless already changed)
            if ($repayment->getAgency() === $this) {
                $repayment->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Promotion[]
     */
    public function getPromotion(): Collection
    {
        return $this->promotions;
    }

    public function addPromotion(Promotion $promotion): self
    {
        if (!$this->promotions->contains($promotion)) {
            $this->promotions[] = $promotion;
            $promotion->setAgency($this);
        }

        return $this;
    }

    public function removePromotion(Promotion $promotion): self
    {
        if ($this->promotions->removeElement($promotion)) {
            // set the owning side to null (unless already changed)
            if ($promotion->getAgency() === $this) {
                $promotion->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Home[]
     */
    public function getHomes(): Collection
    {
        return $this->homes;
    }

    public function addHome(Home $home): self
    {
        if (!$this->homes->contains($home)) {
            $this->homes[] = $home;
            $home->setAgency($this);
        }

        return $this;
    }

    public function removeHome(Home $home): self
    {
        if ($this->homes->removeElement($home)) {
            // set the owning side to null (unless already changed)
            if ($home->getAgency() === $this) {
                $home->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|FolderCustomer[]
     */
    public function getFolders()
    {
        return $this->folders;
    }

    public function addFolder(FolderCustomer $folder): self
    {
        if (!$this->folders->contains($folder)) {
            $this->folders[] = $folder;
            $folder->setAgency($this);
        }

        return $this;
    }

    public function removeFolder(FolderCustomer $folder): self
    {
        if ($this->folders->contains($folder)) {
            $this->folders->removeElement($folder);
            if ($folder->getAgency() === $this) {
                $folder->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Customer[]
     */
    public function getCustomers()
    {
        return $this->customers;
    }

    public function addCustomer(Customer $customer): self
    {
        if (!$this->customers->contains($customer)) {
            $this->customers[] = $customer;
            $customer->setAgency($this);
        }

        return $this;
    }

    public function removeCustomer(Customer $customer): self
    {
        if ($this->customers->contains($customer)) {
            $this->customers->removeElement($customer);
            if ($customer->getAgency() === $this) {
                $customer->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Bill[]
     */
    public function getBills()
    {
        return $this->bills;
    }

    public function addBill(Bill $bill): self
    {
        if (!$this->bills->contains($bill)) {
            $this->bills[] = $bill;
            $bill->setAgency($this);
        }

        return $this;
    }

    public function removeBill(Bill $bill): self
    {
        if ($this->bills->contains($bill)) {
            $this->bills->removeElement($bill);
            if ($bill->getAgency() === $this) {
                $bill->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Invoice[]
     */
    public function getInvoices(): Collection
    {
        return $this->invoices;
    }

    public function addInvoice(Invoice $invoice): self
    {
        if (!$this->invoices->contains($invoice)) {
            $this->invoices[] = $invoice;
            $invoice->setAgency($this);
        }

        return $this;
    }

    public function removeInvoice(Invoice $invoice): self
    {
        if ($this->invoices->removeElement($invoice)) {
            // set the owning side to null (unless already changed)
            if ($invoice->getAgency() === $this) {
                $invoice->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|InvoiceFolder[]
     */
    public function getInvoiceFolders(): Collection
    {
        return $this->invoiceFolders;
    }

    public function addInvoiceFolder(InvoiceFolder $invoiceFolder): self
    {
        if (!$this->invoiceFolders->contains($invoiceFolder)) {
            $this->invoiceFolders[] = $invoiceFolder;
            $invoiceFolder->setAgency($this);
        }

        return $this;
    }

    public function removeInvoiceFolder(InvoiceFolder $invoiceFolder): self
    {
        if ($this->invoiceFolders->removeElement($invoiceFolder)) {
            // set the owning side to null (unless already changed)
            if ($invoiceFolder->getAgency() === $this) {
                $invoiceFolder->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|InvoiceFunding[]
     */
    public function getInvoiceFundings(): Collection
    {
        return $this->invoiceFundings;
    }

    public function addInvoiceFunding(InvoiceFunding $invoiceFunding): self
    {
        if (!$this->invoiceFundings->contains($invoiceFunding)) {
            $this->invoiceFundings[] = $invoiceFunding;
            $invoiceFunding->setAgency($this);
        }

        return $this;
    }

    public function removeInvoiceFunding(InvoiceFunding $invoiceFunding): self
    {
        if ($this->invoiceFundings->removeElement($invoiceFunding)) {
            // set the owning side to null (unless already changed)
            if ($invoiceFunding->getAgency() === $this) {
                $invoiceFunding->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Rent[]
     */
    public function getRents(): Collection
    {
        return $this->rents;
    }

    public function addRent(Rent $rent): self
    {
        if (!$this->rents->contains($rent)) {
            $this->rents[] = $rent;
            $rent->setAgency($this);
        }

        return $this;
    }

    public function removeRent(Rent $rent): self
    {
        if ($this->rents->removeElement($rent)) {
            // set the owning side to null (unless already changed)
            if ($rent->getAgency() === $this) {
                $rent->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Lot[]
     */
    public function getLots(): Collection
    {
        return $this->lots;
    }

    public function addLot(Lot $lot): self
    {
        if (!$this->lots->contains($lot)) {
            $this->lots[] = $lot;
            $lot->setAgency($this);
        }

        return $this;
    }

    public function removeLot(Lot $lot): self
    {
        if ($this->lots->removeElement($lot)) {
            // set the owning side to null (unless already changed)
            if ($lot->getAgency() === $this) {
                $lot->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Subdivision[]
     */
    public function getSubdivisions(): Collection
    {
        return $this->subdivisions;
    }

    public function addSubdivision(Subdivision $subdivision): self
    {
        if (!$this->subdivisions->contains($subdivision)) {
            $this->subdivisions[] = $subdivision;
            $subdivision->setAgency($this);
        }

        return $this;
    }

    public function removeSubdivision(Subdivision $subdivision): self
    {
        if ($this->subdivisions->removeElement($subdivision)) {
            // set the owning side to null (unless already changed)
            if ($subdivision->getAgency() === $this) {
                $subdivision->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Service[]
     */
    public function getServices(): Collection
    {
        return $this->services;
    }

    public function addService(Service $service): self
    {
        if (!$this->services->contains($service)) {
            $this->services[] = $service;
            $service->setAgency($this);
        }

        return $this;
    }

    public function removeService(Service $service): self
    {
        if ($this->services->removeElement($service)) {
            // set the owning side to null (unless already changed)
            if ($service->getAgency() === $this) {
                $service->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Provider[]
     */
    public function getProviders()
    {
        return $this->providers;
    }

    public function addProvider(Provider $provider): self
    {
        if (!$this->providers->contains($provider)) {
            $this->providers[] = $provider;
            $provider->setAgency($this);
        }

        return $this;
    }

    public function removeProvider(Provider $provider): self
    {
        if ($this->providers->contains($provider)) {
            $this->providers->removeElement($provider);
            if ($provider->getAgency() === $this) {
                $provider->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Construction[]
     */
    public function getConstructions()
    {
        return $this->constructions;
    }

    public function addConstruction(Construction $construction): self
    {
        if (!$this->constructions->contains($construction)) {
            $this->constructions[] = $construction;
            $construction->setAgency($this);
        }

        return $this;
    }

    public function removeConstruction(Construction $construction): self
    {
        if ($this->constructions->contains($construction)) {
            $this->constructions->removeElement($construction);
            if ($construction->getAgency() === $this) {
                $construction->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Renew[]
     */
    public function getRenews(): Collection
    {
        return $this->renews;
    }

    public function addRenews(Renew $renews): self
    {
        if (!$this->renews->contains($renews)) {
            $this->renews[] = $renews;
            $renews->setAgency($this);
        }

        return $this;
    }

    public function removeRenews(Renew $renews): self
    {
        if ($this->renews->removeElement($renews)) {
            // set the owning side to null (unless already changed)
            if ($renews->getAgency() === $this) {
                $renews->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|RenewMandate[]
     */
    public function getRenewMandates(): Collection
    {
        return $this->renewMandates;
    }

    public function addRenewMandates(RenewMandate $renewMandates): self
    {
        if (!$this->renewMandates->contains($renewMandates)) {
            $this->renewMandates[] = $renewMandates;
            $renewMandates->setAgency($this);
        }

        return $this;
    }

    public function removeRenewMandates(RenewMandate $renewMandates): self
    {
        if ($this->renewMandates->removeElement($renewMandates)) {
            // set the owning side to null (unless already changed)
            if ($renewMandates->getAgency() === $this) {
                $renewMandates->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|HomeType[]
     */
    public function getHomeTypes(): Collection
    {
        return $this->homeTypes;
    }

    public function addHomeType(HomeType $homeType): self
    {
        if (!$this->homeTypes->contains($homeType)) {
            $this->homeTypes[] = $homeType;
            $homeType->setAgency($this);
        }

        return $this;
    }

    public function removeHomeType(HomeType $homeType): self
    {
        if ($this->homeTypes->removeElement($homeType)) {
            // set the owning side to null (unless already changed)
            if ($homeType->getAgency() === $this) {
                $homeType->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|OptionInvoice[]
     */
    public function getOptionInvoices(): Collection
    {
        return $this->optionInvoices;
    }

    public function addOptionInvoice(OptionInvoice $optionInvoice): self
    {
        if (!$this->optionInvoices->contains($optionInvoice)) {
            $this->optionInvoices[] = $optionInvoice;
            $optionInvoice->setAgency($this);
        }

        return $this;
    }

    public function removeOptionInvoice(OptionInvoice $optionInvoice): self
    {
        if ($this->optionInvoices->removeElement($optionInvoice)) {
            // set the owning side to null (unless already changed)
            if ($optionInvoice->getAgency() === $this) {
                $optionInvoice->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|OptionSpent[]
     */
    public function getOptionSpents(): Collection
    {
        return $this->optionSpents;
    }

    public function addOptionSpents(OptionSpent $optionSpent): self
    {
        if (!$this->optionSpents->contains($optionSpent)) {
            $this->optionSpents[] = $optionSpent;
            $optionSpent->setAgency($this);
        }

        return $this;
    }

    public function removeOptionSpents(OptionSpent $optionSpent): self
    {
        if ($this->optionSpents->removeElement($optionSpent)) {
            // set the owning side to null (unless already changed)
            if ($optionSpent->getAgency() === $this) {
                $optionSpent->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|OptionQuote[]
     */
    public function getOptionQuotes(): Collection
    {
        return $this->optionQuotes;
    }

    public function addOptionQuotes(OptionQuote $optionQuote): self
    {
        if (!$this->optionQuotes->contains($optionQuote)) {
            $this->optionQuotes[] = $optionQuote;
            $optionQuote->setAgency($this);
        }

        return $this;
    }

    public function removeOptionQuotes(OptionQuote $optionQuote): self
    {
        if ($this->optionQuotes->removeElement($optionQuote)) {
            // set the owning side to null (unless already changed)
            if ($optionQuote->getAgency() === $this) {
                $optionQuote->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|OptionFunding[]
     */
    public function getOptionFundings(): Collection
    {
        return $this->optionFundings;
    }

    public function addOptionFundings(OptionFunding $optionFunding): self
    {
        if (!$this->optionFundings->contains($optionFunding)) {
            $this->optionFundings[] = $optionFunding;
            $optionFunding->setAgency($this);
        }

        return $this;
    }

    public function removeOptionFundings(OptionFunding $optionFunding): self
    {
        if ($this->optionFundings->removeElement($optionFunding)) {
            // set the owning side to null (unless already changed)
            if ($optionFunding->getAgency() === $this) {
                $optionFunding->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|OptionHouse[]
     */
    public function getOptionHouses(): Collection
    {
        return $this->optionHouses;
    }

    public function addOptionHouse(OptionHouse $optionHouse): self
    {
        if (!$this->optionHouses->contains($optionHouse)) {
            $this->optionHouses[] = $optionHouse;
            $optionHouse->setAgency($this);
        }

        return $this;
    }

    public function removeOptionHouse(OptionHouse $optionHouse): self
    {
        if ($this->optionHouses->removeElement($optionHouse)) {
            // set the owning side to null (unless already changed)
            if ($optionHouse->getAgency() === $this) {
                $optionHouse->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|OptionRepayment[]
     */
    public function getOptionRepayments(): Collection
    {
        return $this->optionRepayments;
    }

    public function addOptionRepayment(OptionRepayment $optionRepayment): self
    {
        if (!$this->optionRepayments->contains($optionRepayment)) {
            $this->optionRepayments[] = $optionRepayment;
            $optionRepayment->setAgency($this);
        }

        return $this;
    }

    public function removeOptionRepayment(OptionRepayment $optionRepayment): self
    {
        if ($this->optionRepayments->removeElement($optionRepayment)) {
            // set the owning side to null (unless already changed)
            if ($optionRepayment->getAgency() === $this) {
                $optionRepayment->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|EcheanceFolder[]
     */
    public function getEcheanceFolders(): Collection
    {
        return $this->echeanceFolders;
    }

    public function addEcheanceFolder(EcheanceFolder $echeanceFolder): self
    {
        if (!$this->echeanceFolders->contains($echeanceFolder)) {
            $this->echeanceFolders[] = $echeanceFolder;
            $echeanceFolder->setAgency($this);
        }

        return $this;
    }

    public function removeEcheanceFolder(EcheanceFolder $echeanceFolder): self
    {
        if ($this->echeanceFolders->removeElement($echeanceFolder)) {
            // set the owning side to null (unless already changed)
            if ($echeanceFolder->getAgency() === $this) {
                $echeanceFolder->setAgency(null);
            }
        }

        return $this;
    }
    /**
     * @return Collection|AdvanceFolder[]
     */
    public function getAdvances(): Collection
    {
        return $this->advances;
    }

    public function addAdvance(AdvanceFolder $advance): self
    {
        if (!$this->advances->contains($advance)) {
            $this->advances[] = $advance;
            $advance->setAgency($this);
        }

        return $this;
    }

    public function removeAdvance(AdvanceFolder $advance): self
    {
        if ($this->advances->removeElement($advance)) {
            // set the owning side to null (unless already changed)
            if ($advance->getAgency() === $this) {
                $advance->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|OptionFolder[]
     */
    public function getOptionFolders(): Collection
    {
        return $this->optionFolders;
    }

    public function addOptionFolder(OptionFolder $optionFolder): self
    {
        if (!$this->optionFolders->contains($optionFolder)) {
            $this->optionFolders[] = $optionFolder;
            $optionFolder->setAgency($this);
        }

        return $this;
    }

    public function removeOptionFolder(OptionFolder $optionFolder): self
    {
        if ($this->optionFolders->removeElement($optionFolder)) {
            // set the owning side to null (unless already changed)
            if ($optionFolder->getAgency() === $this) {
                $optionFolder->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Deadline[]
     */
    public function getDeadlines(): Collection
    {
        return $this->deadlines;
    }

    public function addDeadline(Deadline $deadline): self
    {
        if (!$this->deadlines->contains($deadline)) {
            $this->deadlines[] = $deadline;
            $deadline->setAgency($this);
        }

        return $this;
    }

    public function removeDeadline(Deadline $deadline): self
    {
        if ($this->deadlines->removeElement($deadline)) {
            // set the owning side to null (unless already changed)
            if ($deadline->getAgency() === $this) {
                $deadline->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|PaymentCustomer[]
     */
    public function getPaymentCustomers(): Collection
    {
        return $this->paymentCustomers;
    }

    public function addPaymentCustomer(PaymentCustomer $paymentCustomer): self
    {
        if (!$this->paymentCustomers->contains($paymentCustomer)) {
            $this->paymentCustomers[] = $paymentCustomer;
            $paymentCustomer->setAgency($this);
        }

        return $this;
    }

    public function removePaymentCustomer(PaymentCustomer $paymentCustomer): self
    {
        if ($this->paymentCustomers->removeElement($paymentCustomer)) {
            // set the owning side to null (unless already changed)
            if ($paymentCustomer->getAgency() === $this) {
                $paymentCustomer->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|OptionInvoiceFolder[]
     */
    public function getOptionInvoiceFolders(): Collection
    {
        return $this->optionInvoiceFolders;
    }

    public function addOptionInvoiceFolder(OptionInvoiceFolder $optionInvoiceFolder): self
    {
        if (!$this->optionInvoiceFolders->contains($optionInvoiceFolder)) {
            $this->optionInvoiceFolders[] = $optionInvoiceFolder;
            $optionInvoiceFolder->setAgency($this);
        }

        return $this;
    }

    public function removeOptionInvoiceFolder(OptionInvoiceFolder $optionInvoiceFolder): self
    {
        if ($this->optionInvoiceFolders->removeElement($optionInvoiceFolder)) {
            // set the owning side to null (unless already changed)
            if ($optionInvoiceFolder->getAgency() === $this) {
                $optionInvoiceFolder->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Treasury[]
     */
    public function getTreasuries(): Collection
    {
        return $this->treasuries;
    }

    public function addTreasury(Treasury $treasury): self
    {
        if (!$this->treasuries->contains($treasury)) {
            $this->treasuries[] = $treasury;
            $treasury->setAgency($this);
        }

        return $this;
    }

    public function removeTreasury(Treasury $treasury): self
    {
        if ($this->treasuries->removeElement($treasury)) {
            // set the owning side to null (unless already changed)
            if ($treasury->getAgency() === $this) {
                $treasury->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Supply[]
     */
    public function getSupplies(): Collection
    {
        return $this->supplies;
    }

    public function addSupply(Supply $supply): self
    {
        if (!$this->supplies->contains($supply)) {
            $this->supplies[] = $supply;
            $supply->setAgency($this);
        }

        return $this;
    }

    public function removeSupply(Supply $supply): self
    {
        if ($this->supplies->removeElement($supply)) {
            // set the owning side to null (unless already changed)
            if ($supply->getAgency() === $this) {
                $supply->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Day[]
     */
    public function getDays(): Collection
    {
        return $this->days;
    }

    public function addDay(Day $day): self
    {
        if (!$this->days->contains($day)) {
            $this->days[] = $day;
            $day->setAgency($this);
        }

        return $this;
    }

    public function removeDay(Day $day): self
    {
        if ($this->days->removeElement($day)) {
            // set the owning side to null (unless already changed)
            if ($day->getAgency() === $this) {
                $day->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|FundRequest[]
     */
    public function getFundRequests(): Collection
    {
        return $this->fundRequests;
    }

    public function addFundRequest(FundRequest $fundRequest): self
    {
        if (!$this->fundRequests->contains($fundRequest)) {
            $this->fundRequests[] = $fundRequest;
            $fundRequest->setAgency($this);
        }

        return $this;
    }

    public function removeFundRequest(FundRequest $fundRequest): self
    {
        if ($this->fundRequests->removeElement($fundRequest)) {
            // set the owning side to null (unless already changed)
            if ($fundRequest->getAgency() === $this) {
                $fundRequest->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Spent[]
     */
    public function getSpents(): Collection
    {
        return $this->spents;
    }

    public function addSpent(Spent $spent): self
    {
        if (!$this->spents->contains($spent)) {
            $this->spents[] = $spent;
            $spent->setAgency($this);
        }

        return $this;
    }

    public function removeSpent(Spent $spent): self
    {
        if ($this->spents->removeElement($spent)) {
            // set the owning side to null (unless already changed)
            if ($spent->getAgency() === $this) {
                $spent->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Quote[]
     */
    public function getQuotes(): Collection
    {
        return $this->quotes;
    }

    public function addQuote(Quote $quote): self
    {
        if (!$this->quotes->contains($quote)) {
            $this->quotes[] = $quote;
            $quote->setAgency($this);
        }

        return $this;
    }

    public function removeQuote(Quote $quote): self
    {
        if ($this->quotes->removeElement($quote)) {
            // set the owning side to null (unless already changed)
            if ($quote->getAgency() === $this) {
                $quote->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Terminate[]
     */
    public function getTerminates(): Collection
    {
        return $this->terminates;
    }

    public function addTerminate(Terminate $terminate): self
    {
        if (!$this->terminates->contains($terminate)) {
            $this->terminates[] = $terminate;
            $terminate->setAgency($this);
        }

        return $this;
    }

    public function removeTerminate(Terminate $terminate): self
    {
        if ($this->terminates->removeElement($terminate)) {
            // set the owning side to null (unless already changed)
            if ($terminate->getAgency() === $this) {
                $terminate->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|FolderTerminate[]
     */
    public function getFolderTerminates(): Collection
    {
        return $this->folderTerminates;
    }

    public function addFolderTerminate(FolderTerminate $folderTerminate): self
    {
        if (!$this->folderTerminates->contains($folderTerminate)) {
            $this->folderTerminates[] = $folderTerminate;
            $folderTerminate->setAgency($this);
        }

        return $this;
    }

    public function removeFolderTerminate(FolderTerminate $folderTerminate): self
    {
        if ($this->folderTerminates->removeElement($folderTerminate)) {
            // set the owning side to null (unless already changed)
            if ($folderTerminate->getAgency() === $this) {
                $folderTerminate->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|OptionReturn[]
     */
    public function getReturns(): Collection
    {
        return $this->returns;
    }

    public function addReturn(OptionReturn $return): self
    {
        if (!$this->returns->contains($return)) {
            $this->returns[] = $return;
            $return->setAgency($this);
        }

        return $this;
    }

    public function removeReturn(OptionReturn $return): self
    {
        if ($this->returns->removeElement($return)) {
            // set the owning side to null (unless already changed)
            if ($return->getAgency() === $this) {
                $return->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|OptionDeduct[]
     */
    public function getDeducts(): Collection
    {
        return $this->deducts;
    }

    public function addDeduct(OptionDeduct $deduct): self
    {
        if (!$this->deducts->contains($deduct)) {
            $this->deducts[] = $deduct;
            $deduct->setAgency($this);
        }

        return $this;
    }

    public function removeDeduct(OptionDeduct $deduct): self
    {
        if ($this->deducts->removeElement($deduct)) {
            // set the owning side to null (unless already changed)
            if ($deduct->getAgency() === $this) {
                $deduct->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Funding[]
     */
    public function getFundings(): Collection
    {
        return $this->fundings;
    }

    public function addFunding(Funding $funding): self
    {
        if (!$this->fundings->contains($funding)) {
            $this->fundings[] = $funding;
            $funding->setAgency($this);
        }

        return $this;
    }

    public function removeFunding(Funding $funding): self
    {
        if ($this->fundings->removeElement($funding)) {
            // set the owning side to null (unless already changed)
            if ($funding->getAgency() === $this) {
                $funding->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|PaymentFunding[]
     */
    public function getPaymentFundings(): Collection
    {
        return $this->paymentFundings;
    }

    public function addPaymentFunding(PaymentFunding $paymentFunding): self
    {
        if (!$this->paymentFundings->contains($paymentFunding)) {
            $this->paymentFundings[] = $paymentFunding;
            $paymentFunding->setAgency($this);
        }

        return $this;
    }

    public function removePaymentFunding(PaymentFunding $paymentFunding): self
    {
        if ($this->paymentFundings->removeElement($paymentFunding)) {
            // set the owning side to null (unless already changed)
            if ($paymentFunding->getAgency() === $this) {
                $paymentFunding->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Production[]
     */
    public function getProductions(): Collection
    {
        return $this->productions;
    }

    public function addProduction(Production $production): self
    {
        if (!$this->productions->contains($production)) {
            $this->productions[] = $production;
            $production->setAgency($this);
        }

        return $this;
    }

    public function removeProduction(Production $production): self
    {
        if ($this->productions->removeElement($production)) {
            // set the owning side to null (unless already changed)
            if ($production->getAgency() === $this) {
                $production->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Product[]
     */
    public function getProduct(): Collection
    {
        return $this->products;
    }

    public function addProduct(Product $product): self
    {
        if (!$this->products->contains($product)) {
            $this->products[] = $product;
            $product->setAgency($this);
        }

        return $this;
    }

    public function removeProduct(Product $product): self
    {
        if ($this->products->removeElement($product)) {
            // set the owning side to null (unless already changed)
            if ($product->getAgency() === $this) {
                $product->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"agency","payment", "agency:list"})
     */
    public function getFormule(): ?Subscription
    {
        $formule = $this->subscriptions->last() ? $this->subscriptions->last() : null;
        if ($formule && $formule->getEtat() === Subscription::ETAT['VALIDE']) {
            return $formule;
        } else {
            return null;
        }
    }

    /**
     * @Groups({"subscription","bill","payment", "disburs"})
     */
    function getSearchableTitle(): string
    {
        return $this->nom;
    }

    /**
     * @Groups({"subscription","bill","payment", "disburs"})
     */
    function getSearchableDetail(): string
    {
        return $this->type . ' ' . $this->contact;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->uuid . '_' . str_replace(' ', '', $this->nom) . '/';
    }

    /**
     * @Groups({"agency","city"})
     */
    public function getCountry(): ?Country
    {
        $country = null;
        if ($this->setting && $this->setting->getCountry()) {
            $country = $this->setting->getCountry();
        }
        return $country;
    }


    public function getCity(): ?City
    {
        $city = null;
        if ($this->setting && $this->getCity()) {
            $city = $this->getCity();
        }
        return $city;
    }

    /**
     * @Groups({"agency","setting"})
     */
    public function getStatut()
    {
        $status = Agency::STATUS['ACTIF'];
        if ($this->subscriptions && $this->subscriptions->last()) {
            $status = $this->subscriptions->last()->getEcheance() < new \DateTime() ? Agency::STATUS['EXPIRE'] : Agency::STATUS['ACTIF'];
        }
        return $status;
    }

    public function getAutorisation()
    {
        $tabs = [];
        $package = $this->getFormule() ? $this->getFormule()->getPackage() : null;
        if ($package) {
            foreach ($package->getOptions() as $item) {
                $tabs[$item->getLibelle()] = $item->getNbr();
            }
        }
        return $tabs;
    }

    /**
     * @Groups({"agency","setting"})
     */
    public function getNote()
    {
        $note = 0;
        $i = 0;
        if ($this->getId()) {
            if (is_array($this->getUsers()) || is_object($this->getUsers())) {
                foreach ($this->getUsers() as $user) {
                    if ($user->getNote() && $user->getNote() > 0) {
                        $i += 1;
                        $note += $user->getNote();
                    }
                }
            }
        }
        $note = $i > 0 ? round($note / $i) : $note;
        return $note;
    }

    /**
     * @return Collection|OptionInvoiceRepayment[]
     */
    public function getOptionInvoiceRepayments(): Collection
    {
        return $this->optionInvoiceRepayments;
    }

    public function addOptionInvoiceRepayment(OptionInvoiceRepayment $optionInvoiceRepayment): self
    {
        if (!$this->optionInvoiceRepayments->contains($optionInvoiceRepayment)) {
            $this->optionInvoiceRepayments[] = $optionInvoiceRepayment;
            $optionInvoiceRepayment->setAgency($this);
        }

        return $this;
    }

    public function removeOptionInvoiceRepayment(OptionInvoiceRepayment $optionInvoiceRepayment): self
    {
        if ($this->optionInvoiceRepayments->removeElement($optionInvoiceRepayment)) {
            // set the owning side to null (unless already changed)
            if ($optionInvoiceRepayment->getAgency() === $this) {
                $optionInvoiceRepayment->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|InvoiceRepayment[]
     */
    public function getInvoiceRepayments(): Collection
    {
        return $this->invoiceRepayments;
    }

    public function addInvoiceRepayment(InvoiceRepayment $invoiceRepayment): self
    {
        if (!$this->invoiceRepayments->contains($invoiceRepayment)) {
            $this->invoiceRepayments[] = $invoiceRepayment;
            $invoiceRepayment->setAgency($this);
        }

        return $this;
    }

    public function removeInvoiceRepayment(InvoiceRepayment $invoiceRepayment): self
    {
        if ($this->invoiceRepayments->removeElement($invoiceRepayment)) {
            // set the owning side to null (unless already changed)
            if ($invoiceRepayment->getAgency() === $this) {
                $invoiceRepayment->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|InvoiceOptionRepayment[]
     */
    public function getInvoiceOptionRepayments(): Collection
    {
        return $this->invoiceOptionRepayments;
    }

    public function addInvoiceOptionRepayment(InvoiceOptionRepayment $invoiceOptionRepayment): self
    {
        if (!$this->invoiceOptionRepayments->contains($invoiceOptionRepayment)) {
            $this->invoiceOptionRepayments[] = $invoiceOptionRepayment;
            $invoiceOptionRepayment->setAgency($this);
        }

        return $this;
    }

    public function removeInvoiceOptionRepayment(InvoiceOptionRepayment $invoiceOptionRepayment): self
    {
        if ($this->invoiceOptionRepayments->removeElement($invoiceOptionRepayment)) {
            // set the owning side to null (unless already changed)
            if ($invoiceOptionRepayment->getAgency() === $this) {
                $invoiceOptionRepayment->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|PaymentRepayment[]
     */
    public function getPaymentRepayments(): Collection
    {
        return $this->paymentRepayments;
    }

    public function addPaymentRepayment(PaymentRepayment $paymentRepayment): self
    {
        if (!$this->paymentRepayments->contains($paymentRepayment)) {
            $this->paymentRepayments[] = $paymentRepayment;
            $paymentRepayment->setAgency($this);
        }

        return $this;
    }

    public function removePaymentRepayment(PaymentRepayment $paymentRepayment): self
    {
        if ($this->paymentRepayments->removeElement($paymentRepayment)) {
            // set the owning side to null (unless already changed)
            if ($paymentRepayment->getAgency() === $this) {
                $paymentRepayment->setAgency(null);
            }
        }

        return $this;
    }

    public function removeRole(Role $role): self
    {
        if ($this->roles->removeElement($role)) {
            // set the owning side to null (unless already changed)
            if ($role->getAgency() === $this) {
                $role->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Mandate[]
     */
    public function getMandates(): Collection
    {
        return $this->mandates;
    }

    /**
     * @return Collection|Promotion[]
     */
    public function getPromotions(): Collection
    {
        return $this->promotions;
    }

    public function addRenewMandate(RenewMandate $renewMandate): self
    {
        if (!$this->renewMandates->contains($renewMandate)) {
            $this->renewMandates[] = $renewMandate;
            $renewMandate->setAgency($this);
        }

        return $this;
    }

    public function removeRenewMandate(RenewMandate $renewMandate): self
    {
        if ($this->renewMandates->removeElement($renewMandate)) {
            // set the owning side to null (unless already changed)
            if ($renewMandate->getAgency() === $this) {
                $renewMandate->setAgency(null);
            }
        }

        return $this;
    }

    public function addOptionSpent(OptionSpent $optionSpent): self
    {
        if (!$this->optionSpents->contains($optionSpent)) {
            $this->optionSpents[] = $optionSpent;
            $optionSpent->setAgency($this);
        }

        return $this;
    }

    public function removeOptionSpent(OptionSpent $optionSpent): self
    {
        if ($this->optionSpents->removeElement($optionSpent)) {
            // set the owning side to null (unless already changed)
            if ($optionSpent->getAgency() === $this) {
                $optionSpent->setAgency(null);
            }
        }

        return $this;
    }

    public function addOptionQuote(OptionQuote $optionQuote): self
    {
        if (!$this->optionQuotes->contains($optionQuote)) {
            $this->optionQuotes[] = $optionQuote;
            $optionQuote->setAgency($this);
        }

        return $this;
    }

    public function removeOptionQuote(OptionQuote $optionQuote): self
    {
        if ($this->optionQuotes->removeElement($optionQuote)) {
            // set the owning side to null (unless already changed)
            if ($optionQuote->getAgency() === $this) {
                $optionQuote->setAgency(null);
            }
        }

        return $this;
    }

    public function addOptionFunding(OptionFunding $optionFunding): self
    {
        if (!$this->optionFundings->contains($optionFunding)) {
            $this->optionFundings[] = $optionFunding;
            $optionFunding->setAgency($this);
        }

        return $this;
    }

    public function removeOptionFunding(OptionFunding $optionFunding): self
    {
        if ($this->optionFundings->removeElement($optionFunding)) {
            // set the owning side to null (unless already changed)
            if ($optionFunding->getAgency() === $this) {
                $optionFunding->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Product[]
     */
    public function getProducts(): Collection
    {
        return $this->products;
    }

    /**
     * @return Collection|Ticket[]
     */
    public function getTickets(): Collection
    {
        return $this->tickets;
    }

    public function addTicket(Ticket $ticket): self
    {
        if (!$this->tickets->contains($ticket)) {
            $this->tickets[] = $ticket;
            $ticket->setAgency($this);
        }

        return $this;
    }

    public function removeTicket(Ticket $ticket): self
    {
        if ($this->tickets->removeElement($ticket)) {
            // set the owning side to null (unless already changed)
            if ($ticket->getAgency() === $this) {
                $ticket->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Category[]
     */
    public function getCategories(): Collection
    {
        return $this->categories;
    }

    public function addCategory(Category $category): self
    {
        if (!$this->categories->contains($category)) {
            $this->categories[] = $category;
            $category->setAgency($this);
        }

        return $this;
    }

    public function removeCategory(Category $category): self
    {
        if ($this->categories->removeElement($category)) {
            // set the owning side to null (unless already changed)
            if ($category->getAgency() === $this) {
                $category->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, TerminateMandate>
     */
    public function getTerminateMandates(): Collection
    {
        return $this->terminateMandates;
    }

    public function addTerminateMandate(TerminateMandate $terminateMandate): self
    {
        if (!$this->terminateMandates->contains($terminateMandate)) {
            $this->terminateMandates[] = $terminateMandate;
            $terminateMandate->setAgency($this);
        }

        return $this;
    }

    public function removeTerminateMandate(TerminateMandate $terminateMandate): self
    {
        if ($this->terminateMandates->removeElement($terminateMandate)) {
            // set the owning side to null (unless already changed)
            if ($terminateMandate->getAgency() === $this) {
                $terminateMandate->setAgency(null);
            }
        }

        return $this;
    }

    public function getFiche(): ?Fiche
    {
        return $this->fiche;
    }

    public function setFiche(?Fiche $fiche): self
    {
        $this->fiche = $fiche;

        return $this;
    }

    /**
     * @return Collection<int, Transaction>
     */
    public function getTransactions(): Collection
    {
        return $this->transactions;
    }

    public function addTransaction(Transaction $transaction): self
    {
        if (!$this->transactions->contains($transaction)) {
            $this->transactions[] = $transaction;
            $transaction->setAgency($this);
        }

        return $this;
    }

    public function removeTransaction(Transaction $transaction): self
    {
        if ($this->transactions->removeElement($transaction)) {
            // set the owning side to null (unless already changed)
            if ($transaction->getAgency() === $this) {
                $transaction->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, MailSms>
     */
    public function getMailSms(): Collection
    {
        return $this->mailSms;
    }

    public function addMailSms(MailSms $mailSms): self
    {
        if (!$this->mailSms->contains($mailSms)) {
            $this->mailSms[] = $mailSms;
            $mailSms->setAgency($this);
        }

        return $this;
    }

    public function removeMailSms(MailSms $mailSms): self
    {
        if ($this->mailSms->removeElement($mailSms)) {
            // set the owning side to null (unless already changed)
            if ($mailSms->getAgency() === $this) {
                $mailSms->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Worksite>
     */
    public function getWorksites(): Collection
    {
        return $this->worksites;
    }

    public function addWorksite(Worksite $worksite): self
    {
        if (!$this->worksites->contains($worksite)) {
            $this->worksites[] = $worksite;
            $worksite->setAgency($this);
        }

        return $this;
    }

    public function removeWorksite(Worksite $worksite): self
    {
        if ($this->worksites->removeElement($worksite)) {
            // set the owning side to null (unless already changed)
            if ($worksite->getAgency() === $this) {
                $worksite->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Task>
     */
    public function getTasks(): Collection
    {
        return $this->tasks;
    }

    public function addTask(Task $task): self
    {
        if (!$this->tasks->contains($task)) {
            $this->tasks[] = $task;
            $task->setAgency($this);
        }

        return $this;
    }

    public function removeTask(Task $task): self
    {
        if ($this->tasks->removeElement($task)) {
            // set the owning side to null (unless already changed)
            if ($task->getAgency() === $this) {
                $task->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Building>
     */
    public function getBuildings(): Collection
    {
        return $this->buildings;
    }

    public function addBuilding(Building $building): self
    {
        if (!$this->buildings->contains($building)) {
            $this->buildings[] = $building;
            $building->setAgency($this);
        }

        return $this;
    }

    public function removeBuilding(Building $building): self
    {
        if ($this->buildings->removeElement($building)) {
            // set the owning side to null (unless already changed)
            if ($building->getAgency() === $this) {
                $building->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionWorksite>
     */
    public function getOptionWorksite(): Collection
    {
        return $this->optionWorksite;
    }

    public function addOptionWorksite(OptionWorksite $optionWorksite): self
    {
        if (!$this->optionWorksite->contains($optionWorksite)) {
            $this->optionWorksite[] = $optionWorksite;
            $optionWorksite->setAgency($this);
        }

        return $this;
    }

    public function removeOptionWorksite(OptionWorksite $optionWorksite): self
    {
        if ($this->optionWorksite->removeElement($optionWorksite)) {
            // set the owning side to null (unless already changed)
            if ($optionWorksite->getAgency() === $this) {
                $optionWorksite->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, TaskLink>
     */
    public function getTaskLink(): Collection
    {
        return $this->taskLink;
    }

    public function addTaskLink(TaskLink $taskLink): self
    {
        if (!$this->taskLink->contains($taskLink)) {
            $this->taskLink[] = $taskLink;
            $taskLink->setAgency($this);
        }

        return $this;
    }

    public function removeTaskLink(TaskLink $taskLink): self
    {
        if ($this->taskLink->removeElement($taskLink)) {
            // set the owning side to null (unless already changed)
            if ($taskLink->getAgency() === $this) {
                $taskLink->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ShortContract>
     */
    public function getShorts(): Collection
    {
        return $this->shorts;
    }

    public function addShort(ShortContract $short): self
    {
        if (!$this->shorts->contains($short)) {
            $this->shorts[] = $short;
            $short->setAgency($this);
        }

        return $this;
    }

    public function removeShort(ShortContract $short): self
    {
        if ($this->shorts->removeElement($short)) {
            // set the owning side to null (unless already changed)
            if ($short->getAgency() === $this) {
                $short->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Renew[]
     */
    public function getExtends(): Collection
    {
        return $this->extends;
    }

    public function addExtends(ExtendContract $extends): self
    {
        if (!$this->extends->contains($extends)) {
            $this->extends[] = $extends;
            $extends->setAgency($this);
        }

        return $this;
    }

    public function removeExtends(ExtendContract $extends): self
    {
        if ($this->extends->removeElement($extends)) {
            // set the owning side to null (unless already changed)
            if ($extends->getAgency() === $this) {
                $extends->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionInventory>
     */
    public function getOptionInventories(): Collection
    {
        return $this->optionInventories;
    }

    public function addOptionInventory(OptionInventory $optionInventory): self
    {
        if (!$this->optionInventories->contains($optionInventory)) {
            $this->optionInventories[] = $optionInventory;
            $optionInventory->setAgency($this);
        }

        return $this;
    }

    public function removeOptionInventory(OptionInventory $optionInventory): self
    {
        if ($this->optionInventories->removeElement($optionInventory)) {
            // set the owning side to null (unless already changed)
            if ($optionInventory->getAgency() === $this) {
                $optionInventory->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Prospect[]
     */
    public function getProspects()
    {
        return $this->prospects;
    }

    public function addProspect(Prospect $prospect): self
    {
        if (!$this->prospects->contains($prospect)) {
            $this->prospects[] = $prospect;
            $prospect->setAgency($this);
        }

        return $this;
    }

    public function removeProspect(Prospect $prospect): self
    {
        if ($this->prospects->contains($prospect)) {
            $this->prospects->removeElement($prospect);
            if ($prospect->getAgency() === $this) {
                $prospect->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Agent[]
     */
    public function getAgents()
    {
        return $this->agents;
    }

    public function addAgent(Agent $agent): self
    {
        if (!$this->agents->contains($agent)) {
            $this->agents[] = $agent;
            $agent->setAgency($this);
        }

        return $this;
    }

    public function removeAgent(Agent $agent): self
    {
        if ($this->agents->contains($agent)) {
            $this->agents->removeElement($agent);
            if ($agent->getAgency() === $this) {
                $agent->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Attribuate[]
     */
    public function getAttribuates()
    {
        return $this->attribuates;
    }

    public function addAttribuate(Attribuate $attribuate): self
    {
        if (!$this->attribuates->contains($attribuate)) {
            $this->attribuates[] = $attribuate;
            $attribuate->setAgency($this);
        }

        return $this;
    }

    public function removeAttribuate(Attribuate $attribuate): self
    {
        if ($this->attribuates->contains($attribuate)) {
            $this->attribuates->removeElement($attribuate);
            if ($attribuate->getAgency() === $this) {
                $attribuate->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Abonnement[]
     */
    public function getAbonnements()
    {
        return $this->abonnements;
    }

    public function addAAbonnement(Attribuate $abonnement): self
    {
        if (!$this->abonnements->contains($abonnement)) {
            $this->abonnements[] = $abonnement;
            $abonnement->setAgency($this);
        }

        return $this;
    }

    public function removeAbonnement(Attribuate $abonnement): self
    {
        if ($this->abonnements->contains($abonnement)) {
            $this->abonnements->removeElement($abonnement);
            if ($abonnement->getAgency() === $this) {
                $abonnement->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Reservation[]
     */
    public function getReservations()
    {
        return $this->reservations;
    }

    public function addReservation(Reservation $reservation): self
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations[] = $reservation;
            $reservation->setAgency($this);
        }

        return $this;
    }

    public function removeReservation(Reservation $reservation): self
    {
        if ($this->reservations->contains($reservation)) {
            $this->reservations->removeElement($reservation);
            if ($reservation->getAgency() === $this) {
                $reservation->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Activity[]
     */
    public function getActivities()
    {
        return $this->activities;
    }

    public function addActivity(Activity $activity): self
    {
        if (!$this->activities->contains($activity)) {
            $this->activities[] = $activity;
            $activity->setAgency($this);
        }

        return $this;
    }

    public function removeActivity(Activity $activity): self
    {
        if ($this->activities->contains($activity)) {
            $this->activities->removeElement($activity);
            if ($activity->getAgency() === $this) {
                $activity->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Rdv[]
     */
    public function getRdvs()
    {
        return $this->rdvs;
    }

    public function addRdv(Rdv $rdv): self
    {
        if (!$this->rdvs->contains($rdv)) {
            $this->rdvs[] = $rdv;
            $rdv->setAgency($this);
        }

        return $this;
    }

    public function removeRdv(Rdv $rdv): self
    {
        if ($this->rdvs->contains($rdv)) {
            $this->rdvs->removeElement($rdv);
            if ($rdv->getAgency() === $this) {
                $rdv->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Data[]
     */
    public function getDatas()
    {
        return $this->datas;
    }

    public function addData(Data $data): self
    {
        if (!$this->datas->contains($data)) {
            $this->datas[] = $data;
            $data->setAgency($this);
        }

        return $this;
    }

    public function removeData(Data $data): self
    {
        if ($this->datas->contains($data)) {
            $this->datas->removeElement($data);
            if ($data->getAgency() === $this) {
                $data->setAgency(null);
            }
        }

        return $this;
    }


    /**
     * @return Collection|PieceRental[]
     */
    public function getPiecesRentals()
    {
        return $this->piecesRental;
    }

    public function addPieceRental(PieceRental $pieceRental): self
    {
        if (!$this->piecesRental->contains($pieceRental)) {
            $this->piecesRental[] = $pieceRental;
            $pieceRental->setAgency($this);
        }

        return $this;
    }

    public function removePieceRental(PieceRental $pieceRental): self
    {
        if ($this->piecesRental->contains($pieceRental)) {
            $this->piecesRental->removeElement($pieceRental);
            if ($pieceRental->getAgency() === $this) {
                $pieceRental->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, EtapeProspection>
     */
    public function getEtapeProspections(): Collection
    {
        return $this->etapeProspections;
    }

    public function addEtapeProspection(EtapeProspection $etapeProspection): self
    {
        if (!$this->etapeProspections->contains($etapeProspection)) {
            $this->etapeProspections[] = $etapeProspection;
            $etapeProspection->setAgency($this);
        }

        return $this;
    }

    public function removeEtapeProspection(EtapeProspection $etapeProspection): self
    {
        if ($this->etapeProspections->removeElement($etapeProspection)) {
            // set the owning side to null (unless already changed)
            if ($etapeProspection->getAgency() === $this) {
                $etapeProspection->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Report>
     */
    public function getReports(): Collection
    {
        return $this->reports;
    }

    public function addReport(Report $report): self
    {
        if (!$this->reports->contains($report)) {
            $this->reports[] = $report;
            $report->setAgency($this);
        }

        return $this;
    }

    public function removeReport(Report $report): self
    {
        if ($this->reports->removeElement($report)) {
            // set the owning side to null (unless already changed)
            if ($report->getAgency() === $this) {
                $report->setAgency(null);
            }
        }

        return $this;
    }


    /**
     * @return Collection<int, OptionReport>
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionReport $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setAgency($this);
        }

        return $this;
    }

    public function removeOption(OptionReport $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getAgency() === $this) {
                $option->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ServiceClient>
     */
    public function getServiceClients(): Collection
    {
        return $this->serviceClients;
    }

    public function addServiceClient(ServiceClient $serviceClient): self
    {
        if (!$this->serviceClients->contains($serviceClient)) {
            $this->serviceClients[] = $serviceClient;
            $serviceClient->setAgency($this);
        }

        return $this;
    }

    public function removeServiceClient(ServiceClient $serviceClient): self
    {
        if ($this->serviceClients->removeElement($serviceClient)) {
            // set the owning side to null (unless already changed)
            if ($serviceClient->getAgency() === $this) {
                $serviceClient->setAgency(null);
            }
        }

        return $this;
    }

    public function getPiedPage(): ?PiedPage
    {
        return $this->piedPage;
    }

    public function setPiedPage(PiedPage $piedPage): self
    {
        // set the owning side of the relation if necessary
        if ($piedPage->getAgency() !== $this) {
            $piedPage->setAgency($this);
        }

        $this->piedPage = $piedPage;

        return $this;
    }

    public function getLogo(): ?logo
    {
        return $this->logo;
    }

    public function setLogo(logo $logo): self
    {
        // set the owning side of the relation if necessary
        if ($logo->getAgency() !== $this) {
            $logo->setAgency($this);
        }

        $this->logo = $logo;

        return $this;
    }

    public function getBackground(): ?Background
    {
        return $this->background;
    }

    public function setBackground(Background $background): self
    {
        // set the owning side of the relation if necessary
        if ($background->getAgency() !== $this) {
            $background->setAgency($this);
        }

        $this->background = $background;

        return $this;
    }

    /**
     * @return Collection<int, Mission>
     */
    public function getMissions(): Collection
    {
        return $this->missions;
    }

    public function addMission(Mission $mission): self
    {
        if (!$this->missions->contains($mission)) {
            $this->missions[] = $mission;
            $mission->setAgency($this);
        }

        return $this;
    }

    public function removeMission(Mission $mission): self
    {
        if ($this->missions->removeElement($mission)) {
            // set the owning side to null (unless already changed)
            if ($mission->getAgency() === $this) {
                $mission->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Identite>
     */
    public function getIdentites(): Collection
    {
        return $this->identites;
    }

    public function addIdentite(Identite $identite): self
    {
        if (!$this->identites->contains($identite)) {
            $this->identites[] = $identite;
            $identite->setAgency($this);
        }

        return $this;
    }

    public function removeIdentite(Identite $identite): self
    {
        if ($this->identites->removeElement($identite)) {
            // set the owning side to null (unless already changed)
            if ($identite->getAgency() === $this) {
                $identite->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Domicile>
     */
    public function getDomiciles(): Collection
    {
        return $this->domiciles;
    }

    public function addDomicile(Domicile $domicile): self
    {
        if (!$this->domiciles->contains($domicile)) {
            $this->domiciles[] = $domicile;
            $domicile->setAgency($this);
        }

        return $this;
    }

    public function removeDomicile(Domicile $domicile): self
    {
        if ($this->domiciles->removeElement($domicile)) {
            // set the owning side to null (unless already changed)
            if ($domicile->getAgency() === $this) {
                $domicile->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, SituationProfessionnelle>
     */
    public function getSituationProfessionnelles(): Collection
    {
        return $this->situationProfessionnelles;
    }

    public function addSituationProfessionnelle(SituationProfessionnelle $situationProfessionnelle): self
    {
        if (!$this->situationProfessionnelles->contains($situationProfessionnelle)) {
            $this->situationProfessionnelles[] = $situationProfessionnelle;
            $situationProfessionnelle->setAgency($this);
        }

        return $this;
    }

    public function removeSituationProfessionnelle(SituationProfessionnelle $situationProfessionnelle): self
    {
        if ($this->situationProfessionnelles->removeElement($situationProfessionnelle)) {
            // set the owning side to null (unless already changed)
            if ($situationProfessionnelle->getAgency() === $this) {
                $situationProfessionnelle->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Revenu>
     */
    public function getRevenus(): Collection
    {
        return $this->revenus;
    }

    public function addRevenu(Revenu $revenu): self
    {
        if (!$this->revenus->contains($revenu)) {
            $this->revenus[] = $revenu;
            $revenu->setAgency($this);
        }

        return $this;
    }

    public function removeRevenu(Revenu $revenu): self
    {
        if ($this->revenus->removeElement($revenu)) {
            // set the owning side to null (unless already changed)
            if ($revenu->getAgency() === $this) {
                $revenu->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Offre>
     */
    public function getOffres(): Collection
    {
        return $this->offres;
    }

    public function addOffre(Offre $offre): self
    {
        if (!$this->offres->contains($offre)) {
            $this->offres[] = $offre;
            $offre->setAgency($this);
        }

        return $this;
    }

    public function removeOffre(Offre $offre): self
    {
        if ($this->offres->removeElement($offre)) {
            // set the owning side to null (unless already changed)
            if ($offre->getAgency() === $this) {
                $offre->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OffreParent>
     */
    public function getOffreParents(): Collection
    {
        return $this->offreParents;
    }

    public function addOffreParent(OffreParent $offreParent): self
    {
        if (!$this->offreParents->contains($offreParent)) {
            $this->offreParents[] = $offreParent;
            $offreParent->setAgency($this);
        }

        return $this;
    }

    public function removeOffreParent(OffreParent $offreParent): self
    {
        if ($this->offreParents->removeElement($offreParent)) {
            // set the owning side to null (unless already changed)
            if ($offreParent->getAgency() === $this) {
                $offreParent->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Tunnel>
     */
    public function getTunnels(): Collection
    {
        return $this->tunnels;
    }

    public function addTunnel(Tunnel $tunnel): self
    {
        if (!$this->tunnels->contains($tunnel)) {
            $this->tunnels[] = $tunnel;
            $tunnel->setAgency($this);
        }

        return $this;
    }

    public function removeTunnel(Tunnel $tunnel): self
    {
        if ($this->tunnels->removeElement($tunnel)) {
            // set the owning side to null (unless already changed)
            if ($tunnel->getAgency() === $this) {
                $tunnel->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Gallery>
     */
    public function getGalleries(): Collection
    {
        return $this->galleries;
    }

    public function addGallery(Gallery $gallery): self
    {
        if (!$this->galleries->contains($gallery)) {
            $this->galleries[] = $gallery;
            $gallery->setAgency($this);
        }

        return $this;
    }

    public function removeGallery(Gallery $gallery): self
    {
        if ($this->galleries->removeElement($gallery)) {
            // set the owning side to null (unless already changed)
            if ($gallery->getAgency() === $this) {
                $gallery->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Plan>
     */
    public function getYes(): Collection
    {
        return $this->yes;
    }

    public function addYe(Plan $ye): self
    {
        if (!$this->yes->contains($ye)) {
            $this->yes[] = $ye;
            $ye->setAgency($this);
        }

        return $this;
    }

    public function removeYe(Plan $ye): self
    {
        if ($this->yes->removeElement($ye)) {
            // set the owning side to null (unless already changed)
            if ($ye->getAgency() === $this) {
                $ye->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, HouseCo>
     */
    public function getHousesCo(): Collection
    {
        return $this->housesCo;
    }

    public function addHousesCo(HouseCo $housesCo): self
    {
        if (!$this->housesCo->contains($housesCo)) {
            $this->housesCo[] = $housesCo;
            $housesCo->setAgency($this);
        }

        return $this;
    }

    public function removeHousesCo(HouseCo $housesCo): self
    {
        if ($this->housesCo->removeElement($housesCo)) {
            // set the owning side to null (unless already changed)
            if ($housesCo->getAgency() === $this) {
                $housesCo->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, HomeCo>
     */
    public function getHomesCo(): Collection
    {
        return $this->homesCo;
    }

    public function addHomesCo(HomeCo $homesCo): self
    {
        if (!$this->homesCo->contains($homesCo)) {
            $this->homesCo[] = $homesCo;
            $homesCo->setAgency($this);
        }

        return $this;
    }

    public function removeHomesCo(HomeCo $homesCo): self
    {
        if ($this->homesCo->removeElement($homesCo)) {
            // set the owning side to null (unless already changed)
            if ($homesCo->getAgency() === $this) {
                $homesCo->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Account>
     */
    public function getAccounts(): Collection
    {
        return $this->accounts;
    }

    public function addAccount(Account $account): self
    {
        if (!$this->accounts->contains($account)) {
            $this->accounts[] = $account;
            $account->setAgency($this);
        }

        return $this;
    }

    public function removeAccount(Account $account): self
    {
        if ($this->accounts->removeElement($account)) {
            // set the owning side to null (unless already changed)
            if ($account->getAgency() === $this) {
                $account->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Log>
     */
    public function getLogs(): Collection
    {
        return $this->logs;
    }

    public function addLog(Log $log): self
    {
        if (!$this->logs->contains($log)) {
            $this->logs[] = $log;
            $log->setAgency($this);
        }

        return $this;
    }

    public function removeLog(Log $log): self
    {
        if ($this->logs->removeElement($log)) {
            // set the owning side to null (unless already changed)
            if ($log->getAgency() === $this) {
                $log->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, LogNature>
     */
    public function getLogNatures(): Collection
    {
        return $this->logNatures;
    }

    public function addLogNature(LogNature $logNature): self
    {
        if (!$this->logNatures->contains($logNature)) {
            $this->logNatures[] = $logNature;
            $logNature->setAgency($this);
        }

        return $this;
    }

    public function removeLogNature(LogNature $logNature): self
    {
        if ($this->logNatures->removeElement($logNature)) {
            // set the owning side to null (unless already changed)
            if ($logNature->getAgency() === $this) {
                $logNature->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, PlanModel>
     */
    public function getPlanModels(): Collection
    {
        return $this->planModels;
    }

    public function addPlanModel(PlanModel $planModel): self
    {
        if (!$this->planModels->contains($planModel)) {
            $this->planModels[] = $planModel;
            $planModel->setAgency($this);
        }

        return $this;
    }

    public function removePlanModel(PlanModel $planModel): self
    {
        if ($this->planModels->removeElement($planModel)) {
            // set the owning side to null (unless already changed)
            if ($planModel->getAgency() === $this) {
                $planModel->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, DefaultAccount>
     */
    public function getDefaultAccounts(): Collection
    {
        return $this->defaultAccounts;
    }

    public function addDefaultAccount(DefaultAccount $defaultAccount): self
    {
        if (!$this->defaultAccounts->contains($defaultAccount)) {
            $this->defaultAccounts[] = $defaultAccount;
            $defaultAccount->setAgency($this);
        }

        return $this;
    }

    public function removeDefaultAccount(DefaultAccount $defaultAccount): self
    {
        if ($this->defaultAccounts->removeElement($defaultAccount)) {
            // set the owning side to null (unless already changed)
            if ($defaultAccount->getAgency() === $this) {
                $defaultAccount->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, TvaAccount>
     */
    public function getTvas(): Collection
    {
        return $this->tvas;
    }

    public function addTva(TvaAccount $tva): self
    {
        if (!$this->tvas->contains($tva)) {
            $this->tvas[] = $tva;
            $tva->setAgency($this);
        }

        return $this;
    }

    public function removeTva(TvaAccount $tva): self
    {
        if ($this->tvas->removeElement($tva)) {
            // set the owning side to null (unless already changed)
            if ($tva->getAgency() === $this) {
                $tva->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Job>
     */
    public function getJobs(): Collection
    {
        return $this->jobs;
    }

    public function addJob(Job $job): self
    {
        if (!$this->jobs->contains($job)) {
            $this->jobs[] = $job;
            $job->setAgency($this);
        }

        return $this;
    }

    public function removeJob(Job $job): self
    {
        if ($this->jobs->removeElement($job)) {
            // set the owning side to null (unless already changed)
            if ($job->getAgency() === $this) {
                $job->setAgency(null);
            }
        }

        return $this;
    }


    /**
     * @return Collection<int, Price>
     */
    public function getPrices(): Collection
    {
        return $this->prices;
    }

    public function addPrice(Price $price): self
    {
        if (!$this->prices->contains($price)) {
            $this->prices[] = $price;
            $price->setAgency($this);
        }

        return $this;
    }

    public function removePrice(Price $price): self
    {
        if ($this->prices->removeElement($price)) {
            // set the owning side to null (unless already changed)
            if ($price->getAgency() === $this) {
                $price->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionInvoiceCo>
     */
    public function getOptionInvoiceCos(): Collection
    {
        return $this->optionInvoiceCos;
    }

    public function addOptionInvoiceCo(OptionInvoiceCo $optionInvoiceCo): self
    {
        if (!$this->optionInvoiceCos->contains($optionInvoiceCo)) {
            $this->optionInvoiceCos[] = $optionInvoiceCo;
            $optionInvoiceCo->setAgency($this);
        }

        return $this;
    }

    public function removeOptionInvoiceCo(OptionInvoiceCo $optionInvoiceCo): self
    {
        if ($this->optionInvoiceCos->removeElement($optionInvoiceCo)) {
            // set the owning side to null (unless already changed)
            if ($optionInvoiceCo->getAgency() === $this) {
                $optionInvoiceCo->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, InvoiceCo>
     */
    public function getInvoiceCos(): Collection
    {
        return $this->invoiceCos;
    }

    public function addInvoiceCo(InvoiceCo $invoiceCo): self
    {
        if (!$this->invoiceCos->contains($invoiceCo)) {
            $this->invoiceCos[] = $invoiceCo;
            $invoiceCo->setAgency($this);
        }

        return $this;
    }

    public function removeInvoiceCo(InvoiceCo $invoiceCo): self
    {
        if ($this->invoiceCos->removeElement($invoiceCo)) {
            // set the owning side to null (unless already changed)
            if ($invoiceCo->getAgency() === $this) {
                $invoiceCo->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Infrastructure>
     */
    public function getInfrastructures(): Collection
    {
        return $this->infrastructures;
    }

    public function addInfrastructure(Infrastructure $infrastructure): self
    {
        if (!$this->infrastructures->contains($infrastructure)) {
            $this->infrastructures[] = $infrastructure;
            $infrastructure->setAgency($this);
        }

        return $this;
    }

    public function removeInfrastructure(Infrastructure $infrastructure): self
    {
        if ($this->invoiceCos->removeElement($infrastructure)) {
            // set the owning side to null (unless already changed)
            if ($infrastructure->getAgency() === $this) {
                $infrastructure->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Family>
     */
    public function getFamily(): Collection
    {
        return $this->family;
    }

    public function addFamily(Family $family): self
    {
        if (!$this->family->contains($family)) {
            $this->family[] = $family;
            $family->setAgency($this);
        }

        return $this;
    }

    public function removeFamily(Family $family): self
    {
        if ($this->family->removeElement($family)) {
            // set the owning side to null (unless already changed)
            if ($family->getAgency() === $this) {
                $family->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, SubFamily>
     */
    public function getSubFamily(): Collection
    {
        return $this->subFamily;
    }

    public function addSubFamily(SubFamily $subFamily): self
    {
        if (!$this->subFamily->contains($subFamily)) {
            $this->subFamily[] = $subFamily;
            $subFamily->setAgency($this);
        }

        return $this;
    }

    public function removeSubFamily(SubFamily $subFamily): self
    {
        if ($this->subFamily->removeElement($subFamily)) {
            // set the owning side to null (unless already changed)
            if ($subFamily->getAgency() === $this) {
                $subFamily->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, FiscalYear>
     */
    public function getFiscalYears(): Collection
    {
        return $this->fiscalYears;
    }

    public function addFiscalYear(FiscalYear $fiscalYear): self
    {
        if (!$this->fiscalYears->contains($fiscalYear)) {
            $this->fiscalYears[] = $fiscalYear;
            $fiscalYear->setAgency($this);
        }

        return $this;
    }

    public function removeFiscalYear(FiscalYear $fiscalYear): self
    {
        if ($this->fiscalYears->removeElement($fiscalYear)) {
            // set the owning side to null (unless already changed)
            if ($fiscalYear->getAgency() === $this) {
                $fiscalYear->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Tantieme>
     */
    public function getTantiemes(): Collection
    {
        return $this->tantiemes;
    }

    public function addTantieme(Tantieme $tantieme): self
    {
        if (!$this->tantiemes->contains($tantieme)) {
            $this->tantiemes[] = $tantieme;
            $tantieme->setAgency($this);
        }

        return $this;
    }

    public function removeTantieme(Tantieme $tantieme): self
    {
        if ($this->tantiemes->removeElement($tantieme)) {
            // set the owning side to null (unless already changed)
            if ($tantieme->getAgency() === $this) {
                $tantieme->setAgency(null);
            }
        }

        return $this;
    }

    public function getAccountingSettings(): ?AccountingSetting
    {
        return $this->accountingSettings;
    }

    public function setAccountingSettings(?AccountingSetting $accountingSettings): self
    {
        // unset the owning side of the relation if necessary
        if ($accountingSettings === null && $this->accountingSettings !== null) {
            $this->accountingSettings->setAgency(null);
        }

        // set the owning side of the relation if necessary
        if ($accountingSettings !== null && $accountingSettings->getAgency() !== $this) {
            $accountingSettings->setAgency($this);
        }

        $this->accountingSettings = $accountingSettings;

        return $this;
    }

    /**
     * @return Collection<int, OptionBudget>
     */
    public function getOptionBudget(): Collection
    {
        return $this->optionBudgets;
    }

    public function addOptionBudget(OptionBudget $optionBudget): self
    {
        if (!$this->optionBudgets->contains($optionBudget)) {
            $this->optionBudgets[] = $optionBudget;
            $optionBudget->setAgency($this);
        }

        return $this;
    }

    public function removeOptionBudget(OptionBudget $optionBudget): self
    {
        if ($this->optionBudgets->removeElement($optionBudget)) {
            // set the owning side to null (unless already changed)
            if ($optionBudget->getAgency() === $this) {
                $optionBudget->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, InvoicePayment>
     */
    public function getInvoicePayments(): Collection
    {
        return $this->invoicePayments;
    }

    public function addInvoicePayment(InvoicePayment $invoicePayment): self
    {
        if (!$this->invoicePayments->contains($invoicePayment)) {
            $this->invoicePayments[] = $invoicePayment;
            $invoicePayment->setAgency($this);
        }

        return $this;
    }

    public function removeInvoicePayment(InvoicePayment $invoicePayment): self
    {
        if ($this->invoicePayments->removeElement($invoicePayment)) {
            // set the owning side to null (unless already changed)
            if ($invoicePayment->getAgency() === $this) {
                $invoicePayment->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionBudget>
     */
    public function getOptionBudgets(): Collection
    {
        return $this->optionBudgets;
    }

    /**
     * @return Collection<int, TypeTantieme>
     */
    public function getTypeTantiemes(): Collection
    {
        return $this->typeTantiemes;
    }

    public function addTypeTantieme(TypeTantieme $typeTantieme): self
    {
        if (!$this->typeTantiemes->contains($typeTantieme)) {
            $this->typeTantiemes[] = $typeTantieme;
            $typeTantieme->setAgency($this);
        }

        return $this;
    }

    public function removeTypeTantieme(TypeTantieme $typeTantieme): self
    {
        if ($this->typeTantiemes->removeElement($typeTantieme)) {
            // set the owning side to null (unless already changed)
            if ($typeTantieme->getAgency() === $this) {
                $typeTantieme->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ProviderContract>
     */
    public function getProviderContracts(): Collection
    {
        return $this->providerContracts;
    }

    public function addProviderContract(ProviderContract $providerContract): self
    {
        if (!$this->providerContracts->contains($providerContract)) {
            $this->providerContracts[] = $providerContract;
            $providerContract->setAgency($this);
        }

        return $this;
    }

    public function removeProviderContract(ProviderContract $providerContract): self
    {
        if ($this->providerContracts->removeElement($providerContract)) {
            // set the owning side to null (unless already changed)
            if ($providerContract->getAgency() === $this) {
                $providerContract->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, FundsApeal>
     */
    public function getFundsApeals(): Collection
    {
        return $this->fundsApeals;
    }

    public function addFundsApeal(FundsApeal $fundsApeal): self
    {
        if (!$this->fundsApeals->contains($fundsApeal)) {
            $this->fundsApeals[] = $fundsApeal;
            $fundsApeal->setAgency($this);
        }

        return $this;
    }

    public function removeFundsApeal(FundsApeal $fundsApeal): self
    {
        if ($this->fundsApeals->removeElement($fundsApeal)) {
            // set the owning side to null (unless already changed)
            if ($fundsApeal->getAgency() === $this) {
                $fundsApeal->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, FundsPayment>
     */
    public function getFundsPayments(): Collection
    {
        return $this->fundsPayments;
    }

    public function addFundsPayment(FundsPayment $fundsPayment): self
    {
        if (!$this->fundsPayments->contains($fundsPayment)) {
            $this->fundsPayments[] = $fundsPayment;
            $fundsPayment->setAgency($this);
        }

        return $this;
    }

    public function removeFundsPayment(FundsPayment $fundsPayment): self
    {
        if ($this->fundsPayments->removeElement($fundsPayment)) {
            // set the owning side to null (unless already changed)
            if ($fundsPayment->getAgency() === $this) {
                $fundsPayment->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Trustee>
     */
    public function getTrustees(): Collection
    {
        return $this->trustees;
    }

    public function addTrustee(Trustee $trustee): self
    {
        if (!$this->trustees->contains($trustee)) {
            $this->trustees[] = $trustee;
            $trustee->setAgency($this);
        }

        return $this;
    }

    public function removeTrustee(Trustee $trustee): self
    {
        if ($this->trustees->removeElement($trustee)) {
            // set the owning side to null (unless already changed)
            if ($trustee->getAgency() === $this) {
                $trustee->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Electricite>
     */
    public function getElectricites(): Collection
    {
        return $this->electricites;
    }

    public function addElectricite(Electricite $electricite): self
    {
        if (!$this->electricites->contains($electricite)) {
            $this->electricites[] = $electricite;
            $electricite->setAgency($this);
        }

        return $this;
    }

    public function removeElectricite(Electricite $electricite): self
    {
        if ($this->electricites->removeElement($electricite)) {
            // set the owning side to null (unless already changed)
            if ($electricite->getAgency() === $this) {
                $electricite->setAgency(null);
            }
        }

        return $this;
    }

    public function getFrontSettings(): ?FrontSettings
    {
        return $this->frontSettings;
    }

    public function setFrontSettings(FrontSettings $frontSettings): self
    {
        // set the owning side of the relation if necessary
        if ($frontSettings->getAgency() !== $this) {
            $frontSettings->setAgency($this);
        }

        $this->frontSettings = $frontSettings;

        return $this;
    }

    /**
     * @return Collection|InvoicePreservation[]
     */
    public function getInvoicePreservations(): Collection
    {
        return $this->invoiceReservations;
    }

    public function addInvoicePreservation(InvoicePreservation $invoiceReservation): self
    {
        if (!$this->invoiceReservations->contains($invoiceReservation)) {
            $this->invoiceReservations[] = $invoiceReservation;
            $invoiceReservation->setAgency($this);
        }

        return $this;
    }

    public function removeInvoicePreservation(InvoicePreservation $invoiceReservation): self
    {
        if ($this->invoiceReservations->removeElement($invoiceReservation)) {
            // set the owning side to null (unless already changed)
            if ($invoiceReservation->getAgency() === $this) {
                $invoiceReservation->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|PaymentPreservation[]
     */
    public function getPaymentPreservations(): Collection
    {
        return $this->paymentPreservations;
    }

    public function addPaymentPreservation(PaymentPreservation $paymentPreservation): self
    {
        if (!$this->paymentPreservations->contains($paymentPreservation)) {
            $this->paymentPreservations[] = $paymentPreservation;
            $paymentPreservation->setAgency($this);
        }

        return $this;
    }

    public function removePaymentPreservation(PaymentPreservation $paymentPreservation): self
    {
        if ($this->paymentPreservations->removeElement($paymentPreservation)) {
            // set the owning side to null (unless already changed)
            if ($paymentPreservation->getAgency() === $this) {
                $paymentPreservation->setAgency(null);
            }
        }

        return $this;
    }

    public function getDomaine(): ?string
    {
        return $this->domaine;
    }

    public function setDomaine(?string $domaine): self
    {
        $this->domaine = $domaine;

        return $this;
    }

    /**
     * @return Collection<int, OptionPiece>
     */
    public function getOptionPieces(): Collection
    {
        return $this->optionPieces;
    }

    public function addOptionPiece(OptionPiece $optionPiece): self
    {
        if (!$this->optionPieces->contains($optionPiece)) {
            $this->optionPieces[] = $optionPiece;
            $optionPiece->setAgency($this);
        }

        return $this;
    }

    public function removeOptionPiece(OptionPiece $optionPiece): self
    {
        if ($this->optionPieces->removeElement($optionPiece)) {
            // set the owning side to null (unless already changed)
            if ($optionPiece->getAgency() === $this) {
                $optionPiece->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Famille>
     */
    public function getFamilles(): Collection
    {
        return $this->familles;
    }

    public function addFamille(Famille $famille): self
    {
        if (!$this->familles->contains($famille)) {
            $this->familles[] = $famille;
            $famille->setAgency($this);
        }

        return $this;
    }

    public function removeFamille(Famille $famille): self
    {
        if ($this->familles->removeElement($famille)) {
            // set the owning side to null (unless already changed)
            if ($famille->getAgency() === $this) {
                $famille->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, SousFamille>
     */
    public function getSousFamilles(): Collection
    {
        return $this->sousFamilles;
    }

    public function addSousFamille(SousFamille $sousFamille): self
    {
        if (!$this->sousFamilles->contains($sousFamille)) {
            $this->sousFamilles[] = $sousFamille;
            $sousFamille->setAgency($this);
        }

        return $this;
    }

    public function removeSousFamille(SousFamille $sousFamille): self
    {
        if ($this->sousFamilles->removeElement($sousFamille)) {
            // set the owning side to null (unless already changed)
            if ($sousFamille->getAgency() === $this) {
                $sousFamille->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Ressource>
     */
    public function getRessources(): Collection
    {
        return $this->ressources;
    }

    public function addRessource(Ressource $ressource): self
    {
        if (!$this->ressources->contains($ressource)) {
            $this->ressources[] = $ressource;
            $ressource->setAgency($this);
        }

        return $this;
    }

    public function removeRessource(Ressource $ressource): self
    {
        if ($this->ressources->removeElement($ressource)) {
            // set the owning side to null (unless already changed)
            if ($ressource->getAgency() === $this) {
                $ressource->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Historique>
     */
    public function getHistoriques(): Collection
    {
        return $this->historiques;
    }

    public function addHistorique(Historique $historique): self
    {
        if (!$this->historiques->contains($historique)) {
            $this->historiques[] = $historique;
            $historique->setAgency($this);
        }

        return $this;
    }

    public function removeHistorique(Historique $historique): self
    {
        if ($this->historiques->removeElement($historique)) {
            // set the owning side to null (unless already changed)
            if ($historique->getAgency() === $this) {
                $historique->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, EtapeProcedure>
     */
    public function getEtapeProcedures(): Collection
    {
        return $this->etapeProcedures;
    }

    public function addEtapeProcedure(EtapeProcedure $etapeProcedure): self
    {
        if (!$this->etapeProcedures->contains($etapeProcedure)) {
            $this->etapeProcedures[] = $etapeProcedure;
            $etapeProcedure->setAgency($this);
        }

        return $this;
    }

    public function removeEtapeProcedure(EtapeProcedure $etapeProcedure): self
    {
        if ($this->etapeProcedures->removeElement($etapeProcedure)) {
            // set the owning side to null (unless already changed)
            if ($etapeProcedure->getAgency() === $this) {
                $etapeProcedure->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, EtapeTraitement>
     */
    public function getEtapeTraitements(): Collection
    {
        return $this->etapeTraitements;
    }

    public function addEtapeTraitement(EtapeTraitement $etapeTraitement): self
    {
        if (!$this->etapeTraitements->contains($etapeTraitement)) {
            $this->etapeTraitements[] = $etapeTraitement;
            $etapeTraitement->setAgency($this);
        }

        return $this;
    }

    public function removeEtapeTraitement(EtapeTraitement $etapeTraitement): self
    {
        if ($this->etapeTraitements->removeElement($etapeTraitement)) {
            // set the owning side to null (unless already changed)
            if ($etapeTraitement->getAgency() === $this) {
                $etapeTraitement->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Procedure>
     */
    public function getProcedures(): Collection
    {
        return $this->procedures;
    }

    public function addProcedure(Procedure $procedure): self
    {
        if (!$this->procedures->contains($procedure)) {
            $this->procedures[] = $procedure;
            $procedure->setAgency($this);
        }

        return $this;
    }

    public function removeProcedure(Procedure $procedure): self
    {
        if ($this->procedures->removeElement($procedure)) {
            // set the owning side to null (unless already changed)
            if ($procedure->getAgency() === $this) {
                $procedure->setAgency(null);
            }
        }

        return $this;
    }

    public function getGestionnaireTicket(): ?User
    {
        return $this->gestionnaireTicket;
    }

    public function setGestionnaireTicket(?User $gestionnaireTicket): self
    {
        $this->gestionnaireTicket = $gestionnaireTicket;

        return $this;
    }

    public function getWallet(): ?Wallet
    {
        return $this->wallet;
    }

    public function setWallet(?Wallet $wallet): self
    {
        // unset the owning side of the relation if necessary
        if ($wallet === null && $this->wallet !== null) {
            $this->wallet->setAgency(null);
        }

        // set the owning side of the relation if necessary
        if ($wallet !== null && $wallet->getAgency() !== $this) {
            $wallet->setAgency($this);
        }

        $this->wallet = $wallet;

        return $this;
    }

    /**
     * @return Collection<int, OptionWallet>
     */
    public function getOptionWallets(): Collection
    {
        return $this->optionWallets;
    }

    public function addOptionWallet(OptionWallet $optionWallet): self
    {
        if (!$this->optionWallets->contains($optionWallet)) {
            $this->optionWallets[] = $optionWallet;
            $optionWallet->setAgency($this);
        }

        return $this;
    }

    public function removeOptionWallet(OptionWallet $optionWallet): self
    {
        if ($this->optionWallets->removeElement($optionWallet)) {
            // set the owning side to null (unless already changed)
            if ($optionWallet->getAgency() === $this) {
                $optionWallet->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, NoteTraitement>
     */
    public function getNoteTraitements(): Collection
    {
        return $this->noteTraitements;
    }

    public function addNoteTraitement(NoteTraitement $noteTraitement): self
    {
        if (!$this->noteTraitements->contains($noteTraitement)) {
            $this->noteTraitements[] = $noteTraitement;
            $noteTraitement->setAgency($this);
        }

        return $this;
    }

    public function removeNoteTraitement(NoteTraitement $noteTraitement): self
    {
        if ($this->noteTraitements->removeElement($noteTraitement)) {
            // set the owning side to null (unless already changed)
            if ($noteTraitement->getAgency() === $this) {
                $noteTraitement->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, InvoiceCommission>
     */
    public function getInvoiceCommissions(): Collection
    {
        return $this->invoiceCommissions;
    }

    public function addInvoiceCommission(InvoiceCommission $invoiceCommission): self
    {
        if (!$this->invoiceCommissions->contains($invoiceCommission)) {
            $this->invoiceCommissions[] = $invoiceCommission;
            $invoiceCommission->setAgency($this);
        }

        return $this;
    }

    public function removeInvoiceCommission(InvoiceCommission $invoiceCommission): self
    {
        if ($this->invoiceCommissions->removeElement($invoiceCommission)) {
            // set the owning side to null (unless already changed)
            if ($invoiceCommission->getAgency() === $this) {
                $invoiceCommission->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Gestionnaire>
     */
    public function getGestionnaires(): Collection
    {
        return $this->gestionnaires;
    }

    public function addGestionnaire(Gestionnaire $gestionnaire): self
    {
        if (!$this->gestionnaires->contains($gestionnaire)) {
            $this->gestionnaires[] = $gestionnaire;
            $gestionnaire->setAgency($this);
        }

        return $this;
    }

    public function removeGestionnaire(Gestionnaire $gestionnaire): self
    {
        if ($this->gestionnaires->removeElement($gestionnaire)) {
            // set the owning side to null (unless already changed)
            if ($gestionnaire->getAgency() === $this) {
                $gestionnaire->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ActionCommercial>
     */
    public function getActionCommercials(): Collection
    {
        return $this->actionCommercials;
    }

    public function addActionCommercial(ActionCommercial $actionCommercial): self
    {
        if (!$this->actionCommercials->contains($actionCommercial)) {
            $this->actionCommercials[] = $actionCommercial;
            $actionCommercial->setAgency($this);
        }

        return $this;
    }

    public function removeActionCommercial(ActionCommercial $actionCommercial): self
    {
        if ($this->actionCommercials->removeElement($actionCommercial)) {
            // set the owning side to null (unless already changed)
            if ($actionCommercial->getAgency() === $this) {
                $actionCommercial->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionProspect>
     */
    public function getOptionProspects(): Collection
    {
        return $this->optionProspects;
    }

    public function addOptionProspect(OptionProspect $optionProspect): self
    {
        if (!$this->optionProspects->contains($optionProspect)) {
            $this->optionProspects[] = $optionProspect;
            $optionProspect->setAgency($this);
        }

        return $this;
    }

    public function removeOptionProspect(OptionProspect $optionProspect): self
    {
        if ($this->optionProspects->removeElement($optionProspect)) {
            // set the owning side to null (unless already changed)
            if ($optionProspect->getAgency() === $this) {
                $optionProspect->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionReservation>
     */
    public function getOptionReservations(): Collection
    {
        return $this->optionReservations;
    }

    public function addOptionReservation(OptionReservation $optionReservation): self
    {
        if (!$this->optionReservations->contains($optionReservation)) {
            $this->optionReservations[] = $optionReservation;
            $optionReservation->setAgency($this);
        }

        return $this;
    }

    public function removeOptionReservation(OptionReservation $optionReservation): self
    {
        if ($this->optionReservations->removeElement($optionReservation)) {
            // set the owning side to null (unless already changed)
            if ($optionReservation->getAgency() === $this) {
                $optionReservation->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, HistoryAgency>
     */
    public function getHistoryUpdates(): Collection
    {
        return $this->historyUpdates;
    }

    public function addHistoryUpdate(HistoryAgency $historyUpdate): self
    {
        if (!$this->historyUpdates->contains($historyUpdate)) {
            $this->historyUpdates[] = $historyUpdate;
            $historyUpdate->setAgency($this);
        }

        return $this;
    }

    public function removeHistoryUpdate(HistoryAgency $historyUpdate): self
    {
        if ($this->historyUpdates->removeElement($historyUpdate)) {
            // set the owning side to null (unless already changed)
            if ($historyUpdate->getAgency() === $this) {
                $historyUpdate->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"agency"})
     */
    public function getCurrentUpdate()
    {
        return Count($this->historyUpdates) > 0 ? $this->historyUpdates->last() : null;
    }

    /**
     * @return Collection<int, Deposit>
     */
    public function getDeposits(): Collection
    {
        return $this->deposits;
    }

    public function addDeposit(Deposit $deposit): self
    {
        if (!$this->deposits->contains($deposit)) {
            $this->deposits[] = $deposit;
            $deposit->setAgency($this);
        }

        return $this;
    }

    public function removeDeposit(Deposit $deposit): self
    {
        if ($this->deposits->removeElement($deposit)) {
            // set the owning side to null (unless already changed)
            if ($deposit->getAgency() === $this) {
                $deposit->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, RenewPayment>
     */
    public function getRenewPayments(): Collection
    {
        return $this->renewPayments;
    }

    public function addRenewPayment(RenewPayment $renewPayment): self
    {
        if (!$this->renewPayments->contains($renewPayment)) {
            $this->renewPayments[] = $renewPayment;
            $renewPayment->setAgency($this);
        }

        return $this;
    }

    public function removeRenewPayment(RenewPayment $renewPayment): self
    {
        if ($this->renewPayments->removeElement($renewPayment)) {
            // set the owning side to null (unless already changed)
            if ($renewPayment->getAgency() === $this) {
                $renewPayment->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OwnerCo>
     */
    public function getOwnerCos(): Collection
    {
        return $this->ownerCos;
    }

    public function addOwnerCo(OwnerCo $ownerCo): self
    {
        if (!$this->ownerCos->contains($ownerCo)) {
            $this->ownerCos[] = $ownerCo;
            $ownerCo->setAgency($this);
        }

        return $this;
    }

    public function removeOwnerCo(OwnerCo $ownerCo): self
    {
        if ($this->ownerCos->removeElement($ownerCo)) {
            // set the owning side to null (unless already changed)
            if ($ownerCo->getAgency() === $this) {
                $ownerCo->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ImpotFoncier>
     */
    public function getImpotFonciers(): Collection
    {
        return $this->impotFonciers;
    }

    public function addImpotFoncier(ImpotFoncier $impotFoncier): self
    {
        if (!$this->impotFonciers->contains($impotFoncier)) {
            $this->impotFonciers[] = $impotFoncier;
            $impotFoncier->setAgency($this);
        }

        return $this;
    }

    public function removeImpotFoncier(ImpotFoncier $impotFoncier): self
    {
        if ($this->impotFonciers->removeElement($impotFoncier)) {
            // set the owning side to null (unless already changed)
            if ($impotFoncier->getAgency() === $this) {
                $impotFoncier->setAgency(null);
            }

        }
        return $this;
    }

     /**
     * @return Collection<int, TypeBien>
     */
    public function getTypeBiens(): Collection
    {
        return $this->typeBiens;
    }

    public function addTypeBien(TypeBien $typeBien): self
    {
        if (!$this->typeBiens->contains($typeBien)) {
            $this->typeBiens[] = $typeBien;
            $typeBien->setAgency($this);
        }

        return $this;
    }

    public function removeTypeBien(TypeBien $typeBien): self
    {
        if ($this->typeBiens->removeElement($typeBien)) {
            // set the owning side to null (unless already changed)
            if ($typeBien->getAgency() === $this) {
                $typeBien->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, YearImpotFoncier>
     */
    public function getYearImpotFonciers(): Collection
    {
        return $this->yearImpotFonciers;
    }

    public function addYearImpotFoncier(YearImpotFoncier $yearImpotFoncier): self
    {
        if (!$this->yearImpotFonciers->contains($yearImpotFoncier)) {
            $this->yearImpotFonciers[] = $yearImpotFoncier;
            $yearImpotFoncier->setAgency($this);
        }
        return $this;
    }


    public function removeYearImpotFoncier(YearImpotFoncier $yearImpotFoncier): self
    {
        if ($this->yearImpotFonciers->removeElement($yearImpotFoncier)) {
            // set the owning side to null (unless already changed)
            if ($yearImpotFoncier->getAgency() === $this) {
                $yearImpotFoncier->setAgency(null);
            }
        }

        return $this;
    }
    

     /**
     * @return Collection<int, InventoryModel>
     */
    public function getInventoryModels(): Collection
    {
        return $this->inventoryModels;
    }

    public function addInventoryModel(InventoryModel $inventoryModel): self
    {
        if (!$this->inventoryModels->contains($inventoryModel)) {
            $this->inventoryModels[] = $inventoryModel;
            $inventoryModel->setAgency($this);
        }

        return $this;
    }

    public function removeInventoryModel(InventoryModel $inventoryModel): self
    {
        if ($this->inventoryModels->removeElement($inventoryModel)) {
            // set the owning side to null (unless already changed)
            if ($inventoryModel->getAgency() === $this) {
                $inventoryModel->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, PieceInventoryModel>
     */
    public function getPieceInventoryModels(): Collection
    {
        return $this->pieceInventoryModels;
    }

    public function addPieceInventoryModel(PieceInventoryModel $pieceInventoryModel): self
    {
        if (!$this->pieceInventoryModels->contains($pieceInventoryModel)) {
            $this->pieceInventoryModels[] = $pieceInventoryModel;
            $pieceInventoryModel->setAgency($this);
        }

        return $this;
    }

    public function removePieceInventoryModel(PieceInventoryModel $pieceInventoryModel): self
    {
        if ($this->pieceInventoryModels->removeElement($pieceInventoryModel)) {
            // set the owning side to null (unless already changed)
            if ($pieceInventoryModel->getAgency() === $this) {
                $pieceInventoryModel->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionInventoryModel>
     */
    public function getOptionInventoryModels(): Collection
    {
        return $this->optionInventoryModels;
    }

    public function addOptionInventoryModel(OptionInventoryModel $optionInventoryModel): self
    {
        if (!$this->optionInventoryModels->contains($optionInventoryModel)) {
            $this->optionInventoryModels[] = $optionInventoryModel;
            $optionInventoryModel->setAgency($this);
        }

        return $this;
    }

    public function removeOptionInventoryModel(OptionInventoryModel $optionInventoryModel): self
    {
        if ($this->optionInventoryModels->removeElement($optionInventoryModel)) {
            // set the owning side to null (unless already changed)
            if ($optionInventoryModel->getAgency() === $this) {
                $optionInventoryModel->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, GroupedContract>
     */
    public function getGroupedContracts(): Collection
    {
        return $this->groupedContracts;
    }

    public function addGroupedContract(GroupedContract $groupedContract): self
    {
        if (!$this->groupedContracts->contains($groupedContract)) {
            $this->groupedContracts[] = $groupedContract;
            $groupedContract->setAgency($this);
        }

        return $this;
    }

    public function removeGroupedContract(GroupedContract $groupedContract): self
    {
        if ($this->groupedContracts->removeElement($groupedContract)) {
            // set the owning side to null (unless already changed)
            if ($groupedContract->getAgency() === $this) {
                $groupedContract->setAgency(null);
            }
        }

        return $this;
    }

    public function getAdmin() {
        $admin = null;
        $users = $this->users;
        foreach ($users as $user) {
            if ($user->getAdmin() !== null) {
                $admin = $user;
            }
        }
        return $admin;
    }

    /**
     * @return Collection<int, QuoteOwner>
     */
    public function getQuoteOwners(): Collection
    {
        return $this->quoteOwners;
    }

    public function addQuoteOwner(QuoteOwner $quoteOwner): self
    {
        if (!$this->quoteOwners->contains($quoteOwner)) {
            $this->quoteOwners[] = $quoteOwner;
            $quoteOwner->setAgency($this);
        }

        return $this;
    }

    public function removeQuoteOwner(QuoteOwner $quoteOwner): self
    {
        if ($this->quoteOwners->removeElement($quoteOwner)) {
            // set the owning side to null (unless already changed)
            if ($quoteOwner->getAgency() === $this) {
                $quoteOwner->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionQuoteOwner>
     */
    public function getOptionQuoteOwners(): Collection
    {
        return $this->optionQuoteOwners;
    }

    public function addOptionQuoteOwner(OptionQuoteOwner $optionQuoteOwner): self
    {
        if (!$this->optionQuoteOwners->contains($optionQuoteOwner)) {
            $this->optionQuoteOwners[] = $optionQuoteOwner;
            $optionQuoteOwner->setAgency($this);
        }

        return $this;
    }

    public function removeOptionQuoteOwner(OptionQuoteOwner $optionQuoteOwner): self
    {
        if ($this->optionQuoteOwners->removeElement($optionQuoteOwner)) {
            // set the owning side to null (unless already changed)
            if ($optionQuoteOwner->getAgency() === $this) {
                $optionQuoteOwner->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, QuoteProvider>
     */
    public function getQuoteProviders(): Collection
    {
        return $this->quoteProviders;
    }

    public function addQuoteProvider(QuoteProvider $quoteProvider): self
    {
        if (!$this->quoteProviders->contains($quoteProvider)) {
            $this->quoteProviders[] = $quoteProvider;
            $quoteProvider->setAgency($this);
        }

        return $this;
    }

    public function removeQuoteProvider(QuoteProvider $quoteProvider): self
    {
        if ($this->quoteProviders->removeElement($quoteProvider)) {
            // set the owning side to null (unless already changed)
            if ($quoteProvider->getAgency() === $this) {
                $quoteProvider->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, InvoiceCoOwner>
     */
    public function getInvoiceCoOwners(): Collection
    {
        return $this->invoiceCoOwners;
    }

    public function addInvoiceCoOwner(InvoiceCoOwner $invoiceCoOwner): self
    {
        if (!$this->invoiceCoOwners->contains($invoiceCoOwner)) {
            $this->invoiceCoOwners[] = $invoiceCoOwner;
            $invoiceCoOwner->setAgency($this);
        }

        return $this;
    }

    public function removeInvoiceCoOwner(InvoiceCoOwner $invoiceCoOwner): self
    {
        if ($this->invoiceCoOwners->removeElement($invoiceCoOwner)) {
            // set the owning side to null (unless already changed)
            if ($invoiceCoOwner->getAgency() === $this) {
                $invoiceCoOwner->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionProduction>
     */
    public function getOptionProductions(): Collection
    {
        return $this->optionProductions;
    }

    public function addOptionProduction(OptionProduction $optionProduction): self
    {
        if (!$this->optionProductions->contains($optionProduction)) {
            $this->optionProductions[] = $optionProduction;
            $optionProduction->setAgency($this);
        }

        return $this;
    }

    public function removeOptionProduction(OptionProduction $optionProduction): self
    {
        if ($this->optionProductions->removeElement($optionProduction)) {
            // set the owning side to null (unless already changed)
            if ($optionProduction->getAgency() === $this) {
                $optionProduction->setAgency(null);
            }
        }

        return $this;
    }


}
