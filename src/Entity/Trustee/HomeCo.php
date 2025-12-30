<?php

namespace App\Entity\Trustee;

use App\Entity\Admin\User;
use App\Entity\Client\OwnerCo;
use App\Entity\Client\QuoteOwner;
use App\Entity\Extra\File;
use App\Entity\Provider\InvoiceCoOwner;
use App\Traits\PhotoTrait;
use App\Traits\EntityTrait;
use App\Traits\QrCodeTrait;
use App\Traits\FolderTrait;
use App\Entity\Client\Owner;
use App\Entity\Client\Spent;
use App\Entity\Extra\Folder;
use App\Entity\Admin\Agency;
use App\Entity\Client\Tenant;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Provider\InvoiceCo;
use App\Entity\Client\Construction;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Entity\Provider\ProviderContract;
use Doctrine\Common\Collections\Collection;
use App\Repository\Trustee\HomeCoRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=HomeCoRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class HomeCo
{
    use PhotoTrait;
    use QrCodeTrait;
    use FolderTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;

    const TYPE = [
        'VERTICAL' => 'VERTICAL',
        'HORIZONTAL' => 'HORIZONTAL'
    ];

    const CATEGORIE = [
        //HABITATION
        'APPARTEMENT' => 'APPARTEMENT',
        'VILLA' => 'VILLA',
        'STUDIO' => 'STUDIO',
        'PALIER' => 'PALIER',
        //COMMERCIAL
        'MAGASIN' => 'MAGASIN',
        'BUREAU' => 'BUREAU',
        'SURFACE' => 'SURFACE',
        'RESTAURANT' => 'RESTAURANT',
        'HALL' => 'HALL',
        'SALLE DE CONFERENCE' => 'SALLE DE CONFERENCE',
        'PARKING' => 'PARKING',
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"home_co"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"home_co", "construction", "quote", "invoiceCo", "tantieme", "spent","loadT", "budget", "houseco-lot", "homeco-lot", "house_co","providerC", "quote_owner"})
     * @Searchable()
     */
    private $nom;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"home_co","loadT", "budget"})
     */
    private $etage;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"home_co", "house_co", "homeco-lot"})
     */
    private $numLot;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"home_co", "house_co", "homeco-lot"})
     */
    private $numPorte;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"home_co", "tantieme","loadT", "budget", "homeco-lot"})
     */
    private $type = HomeCo::TYPE['HORIZONTAL'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"homeco-lot"})
     */
    private $entityType = "homeCo";

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"home_co", "tantieme","loadT", "budget", "homeco-lot"})
     */
    private $categorie = HomeCo::CATEGORIE['APPARTEMENT'];

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"home_co"})
     */
    private $hauteur = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"home_co"})
     */
    private $altitude = 0;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"home_co"})
     */
    private $nbrPiece = 0;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"home_co"})
     */
    private $nbrParking = 0;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"home_co"})
     */
    private $salleEau;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"home_co"})
     */
    private $nbrNiveau;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"home_co"})
     */
    private $jardin = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"home_co"})
     */
    private $piscine = false;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"home_co"})
     */
    private $superficie;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"home_co"})
     */
    private $etat;

    /**
     * @ORM\ManyToOne(targetEntity=HouseCo::class, inversedBy="homesCo")
     * @ORM\JoinColumn(name="house_co", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"home_co", "homeco-lot"})
     */
    private $houseCo;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="homesCo")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="homesCo")
     * @Groups({"home_co", "homeco-lot"})
     */
    private $trustee;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Owner", inversedBy="homesCo")
     * @ORM\JoinColumn(name="owner", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"home_co", "tantieme-type", "homeco-lot", "house_co"})
     */
    private $owner;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Tenant", inversedBy="homesCo")
     * @ORM\JoinColumn(name="tenant", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"home_co"})
     */
    private $tenant;

    /**
     * @ORM\OneToMany(targetEntity=Construction::class, mappedBy="homeCo", cascade={"remove"})
     */
    private $constructions;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCo::class, mappedBy="home")
     */
    private $invoices;

    /**
     * @ORM\OneToMany(targetEntity=Infrastructure::class, mappedBy="homeCo", cascade={"remove"})
     * 
     */
    private $infrastructures;
    /**
     * @ORM\OneToMany(targetEntity=Tantieme::class, mappedBy="homeCo", cascade={"remove"})
     * @Groups({"home_co", "owner"})
     */
    private $tantiemes;

    /**
     * @ORM\OneToMany(targetEntity=Spent::class, mappedBy="homeCo")
     * @Groups({"home_co", "owner"})
     */
    private $spents;

    /**
     * @ORM\OneToMany(targetEntity=ProviderContract::class, mappedBy="homeCo")
     */
    private $providerContracts;

    /**
     * @ORM\ManyToOne(targetEntity=OwnerCo::class, inversedBy="homesCo")
     *  @Groups({"home_co", "owner"})
     */
    private $ownerCo;

    /**
     * @ORM\OneToMany(targetEntity=FundsApeal::class, mappedBy="homeCo")
     */
    private $fundsApeals;

    /**
     * @ORM\OneToMany(targetEntity=QuoteOwner::class, mappedBy="homeCo")
     */
    private $quoteOwners;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCoOwner::class, mappedBy="home")
     */
    private $invoiceCoOwners;

   

 



    public function __construct()
    {
        $this->constructions = new ArrayCollection();
        $this->invoices = new ArrayCollection();
        $this->infrastructures = new ArrayCollection();
        $this->tantiemes = new ArrayCollection();
        $this->spents = new ArrayCollection();
        $this->providerContracts = new ArrayCollection();
        $this->fundsApeals = new ArrayCollection();
        $this->quoteOwners = new ArrayCollection();
        $this->invoiceCoOwners = new ArrayCollection();
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/trustee' . '/' . $this->getTrustee()->getUuid() . '/' . 'home_co/';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): self
    {
        $this->nom = $nom;

        return $this;
    }

    /**
     * @Groups({"homeco-lot", "houseco-lot"})
     */
    public function getNomLot(): ?string
    {
        return $this->owner->getNom()." ".$this->nom;
    }

    public function getEtage(): ?string
    {
        return $this->etage;
    }

    public function setEtage(?string $etage): self
    {
        $this->etage = $etage;

        return $this;
    }

    public function getNumLot(): ?string
    {
        return $this->numLot;
    }

    public function setNumLot(?string $numLot): self
    {
        $this->numLot = $numLot;

        return $this;
    }

    public function getNumPorte(): ?string
    {
        return $this->numPorte;
    }

    public function setNumPorte(?string $numPorte): self
    {
        $this->numPorte = $numPorte;

        return $this;
    }

    public function getSuperficie(): ?int
    {
        return $this->superficie;
    }

    public function setSuperficie(?int $superficie): self
    {
        $this->superficie = $superficie;

        return $this;
    }

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(?string $etat): self
    {
        $this->etat = $etat;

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

    public function getHouseCo(): ?HouseCo
    {
        return $this->houseCo;
    }

    public function setHouseCo(?HouseCo $houseCo): self
    {
        $this->houseCo = $houseCo;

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

    public function getHauteur(): ?float
    {
        return $this->hauteur;
    }

    public function setHauteur(?float $hauteur): self
    {
        $this->hauteur = $hauteur;

        return $this;
    }

    public function getAltitude(): ?float
    {
        return $this->altitude;
    }

    public function setAltitude(?float $altitude): self
    {
        $this->altitude = $altitude;

        return $this;
    }

    public function getNbrPiece(): ?int
    {
        return $this->nbrPiece;
    }

    public function setNbrPiece(?int $nbrPiece): self
    {
        $this->nbrPiece = $nbrPiece;

        return $this;
    }

    public function getNbrParking(): ?int
    {
        return $this->nbrParking;
    }

    public function setNbrParking(?int $nbrParking): self
    {
        $this->nbrParking = $nbrParking;

        return $this;
    }

    public function getSalleEau(): ?int
    {
        return $this->salleEau;
    }

    public function setSalleEau(?int $salleEau): self
    {
        $this->salleEau = $salleEau;

        return $this;
    }

    public function getNbrNiveau(): ?int
    {
        return $this->nbrNiveau;
    }

    public function setNbrNiveau(?int $nbrNiveau): self
    {
        $this->nbrNiveau = $nbrNiveau;

        return $this;
    }

    public function getJardin(): ?bool
    {
        return $this->jardin;
    }

    public function setJardin(?bool $jardin): self
    {
        $this->jardin = $jardin;

        return $this;
    }

    public function getPiscine(): ?bool
    {
        return $this->piscine;
    }

    public function setPiscine(?bool $piscine): self
    {
        $this->piscine = $piscine;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getEntityType(): ?string
    {
        return $this->entityType;
    }

    public function setEntityType(string $entityType): self
    {
        $this->entityType = $entityType;

        return $this;
    }

    public function getCategorie(): ?string
    {
        return $this->categorie;
    }

    public function setCategorie(?string $categorie): self
    {
        $this->categorie = $categorie;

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
            $construction->setHomeCo($this);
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
     * @return Collection<int, InvoiceCo>
     */
    public function getInvoices(): Collection
    {
        return $this->invoices;
    }

    public function addInvoice(InvoiceCo $invoice): self
    {
        if (!$this->invoices->contains($invoice)) {
            $this->invoices[] = $invoice;
            $invoice->setHome($this);
        }

        return $this;
    }

    public function removeInvoice(InvoiceCo $invoice): self
    {
        if ($this->invoices->removeElement($invoice)) {
            // set the owning side to null (unless already changed)
            if ($invoice->getHome() === $this) {
                $invoice->setHome(null);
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
            $infrastructure->setHomeCo($this);
        }

        return $this;
    }

    public function removeInfrastructure(Infrastructure $infrastructure): self
    {
        if ($this->infrastructures->removeElement($infrastructure)) {
            // set the owning side to null (unless already changed)
            if ($infrastructure->getHomeCo() === $this) {
                $infrastructure->setHomeCo(null);
            }
        }

        return $this;
    }

    public function getOwner(): ?Owner
    {
        return $this->owner;
    }

    public function setOwner(?Owner $owner): self
    {
        $this->owner = $owner;

        return $this;
    }

    public function getTenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function setTenant(?Tenant $tenant): self
    {
        $this->tenant = $tenant;

        return $this;
    }

    /**
     * @Groups({"default"})               
     */
    function getSearchableTitle(): string
    {
        return $this->nom;
    }

    /**
     * @Groups({"default"})                    
     */
    function getSearchableDetail(): string
    {
        return $this->nom;
    }

    /**
     * @Groups({"home_co"})
     */
    public function getIsDelete(): bool
    {
        return (count($this->infrastructures) > 0 ||
            count($this->constructions) > 0 ||
            count($this->invoices) > 0 ||
            //count($this->tantiemes) > 0 ||
            count($this->spents) > 0 ||
            count($this->providerContracts) > 0 
        ) ? false : true;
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
            $tantieme->setHomeCo($this);
        }

        return $this;
    }

    public function removeTantieme(Tantieme $tantieme): self
    {
        if ($this->tantiemes->removeElement($tantieme)) {
            // set the owning side to null (unless already changed)
            if ($tantieme->getHomeCo() === $this) {
                $tantieme->setHomeCo(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Spent>
     */
    public function getSpents(): Collection
    {
        return $this->spents;
    }

    public function addSpent(Spent $spent): self
    {
        if (!$this->spents->contains($spent)) {
            $this->spents[] = $spent;
            $spent->setHomeCo($this);
        }

        return $this;
    }

    public function removeSpent(Spent $spent): self
    {
        if ($this->spents->removeElement($spent)) {
            // set the owning side to null (unless already changed)
            if ($spent->getHomeCo() === $this) {
                $spent->setHomeCo(null);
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
            $providerContract->setHomeCo($this);
        }

        return $this;
    }

    public function removeProviderContract(ProviderContract $providerContract): self
    {
        if ($this->providerContracts->removeElement($providerContract)) {
            // set the owning side to null (unless already changed)
            if ($providerContract->getHomeCo() === $this) {
                $providerContract->setHomeCo(null);
            }
        }

        return $this;
    }

    public function getTantiemesUuid()
    {
        $list = [];
        foreach ($this->tantiemes as $tantieme) {
            $list[] = $tantieme->getUuid();
        }
        return $list;
    }

    public function getTantiemesTypesUuid()
    {
        $list = [];
        foreach ($this->tantiemes as $tantieme) {
            $list[] = $tantieme->getTypeTantieme()->getUuid();
        }
        return $list;
    }

    public function getOwnerCo(): ?OwnerCo
    {
        return $this->ownerCo;
    }

    public function setOwnerCo(?OwnerCo $ownerCo): self
    {
        $this->ownerCo = $ownerCo;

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
            $fundsApeal->setHomeCo($this);
        }

        return $this;
    }

    public function removeFundsApeal(FundsApeal $fundsApeal): self
    {
        if ($this->fundsApeals->removeElement($fundsApeal)) {
            // set the owning side to null (unless already changed)
            if ($fundsApeal->getHomeCo() === $this) {
                $fundsApeal->setHomeCo(null);
            }
        }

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
            $quoteOwner->setHomeCo($this);
        }

        return $this;
    }

    public function removeQuoteOwner(QuoteOwner $quoteOwner): self
    {
        if ($this->quoteOwners->removeElement($quoteOwner)) {
            // set the owning side to null (unless already changed)
            if ($quoteOwner->getHomeCo() === $this) {
                $quoteOwner->setHomeCo(null);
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
            $invoiceCoOwner->setHome($this);
        }

        return $this;
    }

    public function removeInvoiceCoOwner(InvoiceCoOwner $invoiceCoOwner): self
    {
        if ($this->invoiceCoOwners->removeElement($invoiceCoOwner)) {
            // set the owning side to null (unless already changed)
            if ($invoiceCoOwner->getHome() === $this) {
                $invoiceCoOwner->setHome(null);
            }
        }

        return $this;
    }

  







    
}
