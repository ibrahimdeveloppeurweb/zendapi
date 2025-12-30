<?php

namespace App\Entity\Client;

use App\Entity\Provider\InvoiceCoOwner;
use App\Traits\PhotoTrait;
use App\Traits\EntityTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Entity\Trustee\HomeCo;
use App\Entity\Budget\TypeLoad;
use App\Entity\Trustee\HouseCo;
use App\Entity\Trustee\Trustee;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\Production;
use App\Entity\Provider\InvoiceCo;
use App\Entity\Budget\OptionBudget;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Entity\Trustee\Infrastructure;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use App\Repository\Client\ConstructionRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;



/**
 * @ORM\Entity(repositoryClass=ConstructionRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Construction
{
    use PhotoTrait;
    use QrCodeTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use SearchableTrait;
    const TYPE = [
        'LOCATIVE' => 'LOCATIVE',
        'BIEN' => 'BIEN',
        'SYNDIC' => 'SYNDIC',
    ];
    const ETAT = [
        'EN COURS' => 'EN COURS',
        'TERMINER' => 'TERMINER',
        'STOPPER' => 'STOPPER',
        'PREVU' => 'PREVU'
    ];

    const LIE = [
        'OUI' => 'OUI',
        'NON' => 'NON',
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"construction","funding", "invoiceCo"})
     */
    private $id;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"construction","funding", "invoiceCo"})
     * @Searchable()
     */
    private $description;

    /**
     * @ORM\Column(type="string", nullable=true)
     * @Groups({"construction","quote","funding","production","funding", "invoiceCo","quote_owner","invoiceCo_owner"})
     * @Searchable()
     */
    private $nom;

    /**
     * @ORM\Column(type="string")
     * @Groups({"construction", "contract", "quote", "funding", "production","funding", "invoiceCo"})
     */
    private $etat = Construction::ETAT['PREVU'];

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"construction","funding", "invoiceCo"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="date", length=255)
     * @Groups({"construction","funding", "invoiceCo"})
     */
    private $dateD;

    /**
     * @ORM\Column(type="date", length=255)
     * @Groups({"construction","funding", "invoiceCo"})
     */
    private $dateF;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\House", inversedBy="constructions")
     * @ORM\JoinColumn(name="house", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"construction","quote","funding", "production","paymentF"})
     */
    private $house;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Rental", inversedBy="constructions")
     * @ORM\JoinColumn(name="rental", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"construction","quote","funding","production","paymentF"})
     */
    private $rental;

    /**
     * @ORM\OneToMany(targetEntity=Quote::class, mappedBy="construction", cascade={"remove"})
     */
    private $quotes;

    /**
     * @ORM\OneToOne(targetEntity=Funding::class, mappedBy="construction", cascade={"persist", "remove"})
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     * @Groups({"construction","production"})
     */
    private $funding;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="constructions")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToOne(targetEntity=Production::class, mappedBy="construction", cascade={"persist", "remove"})
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"construction"})
     */
    private $production;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="invoices")
     * @Groups({"work"})
     * @ORM\JoinColumn(name="syndic", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"construction"})
     */
    private $trustee;

    /**
     * @ORM\ManyToOne(targetEntity=HouseCo::class, inversedBy="constructions")
     * @Groups({"work"})
     * @ORM\JoinColumn(name="houseCo", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"construction"})
     */
    private $houseCo;


    /**
     * @ORM\ManyToOne(targetEntity=HomeCo::class, inversedBy="constructions")
     * @Groups({"work"})
     * @ORM\JoinColumn(name="homeCo", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"construction"})
     */
    private $homeCo;

    /**
     * @ORM\ManyToOne(targetEntity=Infrastructure::class, inversedBy="constructions")
     * @Groups({"construction"})
     */
    private $infrastructure;


    /**
     * @ORM\OneToMany(targetEntity=InvoiceCo::class, mappedBy="construction")
     */
    private $invoiceCos;

    /**
     * @ORM\ManyToOne(targetEntity=OptionBudget::class, inversedBy="constructions")
     * @Groups({"construction"})
     */
    private $nature;

    /**
     * @ORM\ManyToOne(targetEntity=Ticket::class, inversedBy="intervention")
     * @Groups({"construction","funding", "invoiceCo"})
     */
    private $ticket;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"construction","funding", "invoiceCo"})
     */
    private $lie;

    /**
     * @ORM\OneToMany(targetEntity=QuoteOwner::class, mappedBy="construction")
     */
    private $quoteOwners;

    /**
     * @ORM\OneToMany(targetEntity=QuoteProvider::class, mappedBy="construction")
     */
    private $quoteProviders;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCoOwner::class, mappedBy="construction")
     */
    private $invoiceCoOwners;

    /**
     * @ORM\OneToMany(targetEntity=OptionProduction::class, mappedBy="construction")
     * @Groups({"construction"})
     */
    private $optionProductions;

    public function __construct()
    {
        $this->quotes = new ArrayCollection();
        $this->invoiceCos = new ArrayCollection();
        $this->quoteOwners = new ArrayCollection();
        $this->quoteProviders = new ArrayCollection();
        $this->invoiceCoOwners = new ArrayCollection();
        $this->optionProductions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @Groups({"construction"})
     */
    public function getType()
    {
        if ($this->getRental()) {
            return  self::TYPE['LOCATIVE'];
        } else if ($this->getHouse()) {
            return  self::TYPE['BIEN'];
        } else {
            return  self::TYPE['SYNDIC'];
        }
    }


    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): self
    {
        $this->nom = $nom;

        return $this;
    }

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

        return $this;
    }

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(?float $montant): ?self
    {
        $this->montant = $montant;

        return $this;
    }


    public function getDateD(): ?\DateTimeInterface
    {
        return $this->dateD;
    }

    public function setDateD(\DateTimeInterface $dateD): self
    {
        $this->dateD = $dateD;

        return $this;
    }

    public function getDateF(): ?\DateTimeInterface
    {
        return $this->dateF;
    }

    public function setDateF(\DateTimeInterface $dateF): self
    {
        $this->dateF = $dateF;

        return $this;
    }

    public function getHouse(): ?House
    {
        return $this->house;
    }

    public function setHouse(?House $house): self
    {
        $this->house = $house;
        return $this;
    }

    /**
     * @Groups({"construction"})
     */
    public function getOwner(): ?Owner
    {
        return $this->getHouse() == null ? null : $this->getHouse()->getOwner();
    }

    public function getRental(): ?Rental
    {
        return $this->rental;
    }

    public function setRental(?Rental $rental): self
    {
        $this->rental = $rental;
        return $this;
    }

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(?Agency $agency): self
    {
        $this->agency = $agency;

        return $this;
    }

    /**
     * @Groups({"quote", "construction","funding","production","paymentF","quote_owner", "invoiceCo_owner"})
     */
    function getSearchableTitle(): string
    {
        return $this->nom;
    }

    /**
     * @Groups({"quote","funding","production","paymentF"})
     */
    function getSearchableDetail(): string
    {
        return $this->etat . ' ' . $this->montant;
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
            $quote->setConstruction($this);
        }

        return $this;
    }

    public function removeQuote(Quote $quote): self
    {
        if ($this->quotes->removeElement($quote)) {
            // set the owning side to null (unless already changed)
            if ($quote->getConstruction() === $this) {
                $quote->setConstruction(null);
            }
        }

        return $this;
    }

    public function getFunding(): ?Funding
    {
        return $this->funding;
    }

    public function setFunding(?Funding $funding): self
    {
        // unset the owning side of the relation if necessary
        if ($funding === null && $this->funding !== null) {
            $this->funding->setConstruction(null);
        }

        // set the owning side of the relation if necessary
        if ($funding !== null && $funding->getConstruction() !== $this) {
            $funding->setConstruction($this);
        }

        $this->funding = $funding;

        return $this;
    }

    /**
     * @Groups({"construction", "quote", "funding","production"})
     */
    public function getBudget(): ?float
    {
        $budget = 0;
        foreach ($this->quoteOwners as $quote) {
            if ($quote->getEtat() === QuoteOwner::ETAT['VALIDE']) {
                $budget += $quote->getMontant();
            }
        }
        return $budget;
    }

    /**
     * @Groups({"construction","production"})
     */
    public function getPourcentage(): ?float
    {
        $prct = 0;
        $finis = 0;
        $total = 0;
        foreach ($this->quotes as $quote) {
            foreach ($quote->getOptions() as $option) {
                if($option->getEvolution() == true){
                    $finis++;
                }
                $total = count($quote->getOptions());
            }
        }
        if($finis>0){
            $prct = ($finis * 100) / $total;
        }
        
        return $prct;
    }

    public function getProduction(): ?Production
    {
        return $this->production;
    }

    public function setProduction(Production $production): self
    {
        // set the owning side of the relation if necessary
        if ($production->getConstruction() !== $this) {
            $production->setConstruction($this);
        }

        $this->production = $production;

        return $this;
    }

    public function getTrustee(): ?Trustee
    {
        return $this->trustee;
    }

    public function setTrustee(?Trustee $trustee): self
    {
        $this->trustee = $trustee;

        return $this;
    }

    public function getHouseCo(): ?HouseCo
    {
        return $this->houseCo;
    }

    public function setHouseCo(?HouseCo $houseCo): self
    {
        $this->houseCo = $houseCo;

        return $this;
    }

    public function getHomeCo(): ?HomeCo
    {
        return $this->homeCo;
    }

    public function setHomeCo(?HomeCo $homeCo): self
    {
        $this->homeCo = $homeCo;

        return $this;
    }

    public function getInfrastructure(): ?Infrastructure
    {
        return $this->infrastructure;
    }

    public function setInfrastructure(?Infrastructure $infrastructure): self
    {
        $this->infrastructure = $infrastructure;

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
            $invoiceCo->setConstruction($this);
        }

        return $this;
    }

    public function removeInvoiceCo(InvoiceCo $invoiceCo): self
    {
        if ($this->invoiceCos->removeElement($invoiceCo)) {
            // set the owning side to null (unless already changed)
            if ($invoiceCo->getConstruction() === $this) {
                $invoiceCo->setConstruction(null);
            }
        }

        return $this;
    }

    public function getNature(): ?OptionBudget
    {
        return $this->nature;
    }

    public function setNature(?OptionBudget $nature): self
    {
        $this->nature = $nature;

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'Construction/';
    }

    public function getTicket(): ?Ticket
    {
        return $this->ticket;
    }

    public function setTicket(?Ticket $ticket): self
    {
        $this->ticket = $ticket;

        return $this;
    }

    public function getLie(): ?string
    {
        return $this->lie;
    }

    public function setLie(?string $lie): self
    {
        $this->lie = $lie;

        return $this;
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
            $quoteOwner->setConstruction($this);
        }

        return $this;
    }

    public function removeQuoteOwner(QuoteOwner $quoteOwner): self
    {
        if ($this->quoteOwners->removeElement($quoteOwner)) {
            // set the owning side to null (unless already changed)
            if ($quoteOwner->getConstruction() === $this) {
                $quoteOwner->setConstruction(null);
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
            $quoteProvider->setConstruction($this);
        }

        return $this;
    }

    public function removeQuoteProvider(QuoteProvider $quoteProvider): self
    {
        if ($this->quoteProviders->removeElement($quoteProvider)) {
            // set the owning side to null (unless already changed)
            if ($quoteProvider->getConstruction() === $this) {
                $quoteProvider->setConstruction(null);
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
            $invoiceCoOwner->setConstruction($this);
        }

        return $this;
    }

    public function removeInvoiceCoOwner(InvoiceCoOwner $invoiceCoOwner): self
    {
        if ($this->invoiceCoOwners->removeElement($invoiceCoOwner)) {
            // set the owning side to null (unless already changed)
            if ($invoiceCoOwner->getConstruction() === $this) {
                $invoiceCoOwner->setConstruction(null);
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
            $optionProduction->setConstruction($this);
        }

        return $this;
    }

    public function removeOptionProduction(OptionProduction $optionProduction): self
    {
        if ($this->optionProductions->removeElement($optionProduction)) {
            // set the owning side to null (unless already changed)
            if ($optionProduction->getConstruction() === $this) {
                $optionProduction->setConstruction(null);
            }
        }

        return $this;
    }
}
