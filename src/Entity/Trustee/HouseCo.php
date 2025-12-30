<?php

namespace App\Entity\Trustee;

use App\Entity\Admin\User;
use App\Entity\Client\QuoteOwner;
use App\Entity\Extra\File;
use App\Entity\Provider\InvoiceCoOwner;
use App\Traits\PhotoTrait;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Utils\TypeVariable;
use App\Entity\Client\Spent;
use App\Entity\Admin\Agency;
use App\Entity\Extra\Folder;
use App\Entity\Provider\InvoiceCo;
use App\Entity\Client\Construction;
use App\Entity\Provider\ProviderContract;
use App\Repository\Trustee\HouseCoRepository;

use App\Traits\QrCodeTrait;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;

use Gedmo\Mapping\Annotation as Gedmo;

use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=HouseCoRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class HouseCo
{
    use QrCodeTrait;
    use PhotoTrait;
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
     * @Groups({"owner","house_co", "home_co"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"house_co", "home_co", "construction", "quote", "invoiceCo", "spent","load", "budget", "houseco-lot", "homeco-lot", "providerC"})
     * @Searchable()
     */
    private $nom;

    /**
     * @ORM\Column(type="string", length=255)
     * * @Groups({"house_co", "home_co", "load", "budget", "houseco-lot", "homeco-lot"})
     */
    private $type = HouseCo::TYPE['VERTICAL'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"houseco-lot"})
     */
    private $entityType = "houseCo";

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"home_co", "tantieme", "homeco-lot", "houseco-lot"})
     */
    private $categorie;

    /**
     * 
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"house_co", "home_co"})
     */
    private $etat;
    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house_co", "homeco-lot"})
     */
    private $superficie;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house_co"})
     */
    private $distanceEau;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house_co"})
     */
    private $distanceRoute;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house_co"})
     */
    private $hauteur;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house_co"})
     */
    private $altitude;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house_co"})
     */
    private $nbrAppartements;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house_co"})
     */
    private $nbrAscenseurs;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house_co"})
     */
    private $numerotation;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house_co"})
     */
    private $nbrPiece;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house_co"})
     */
    private $nbrParking;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house_co"})
     */
    private $salleEau;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house_co"})
     */
    private $nbrNiveau;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"house_co"})
     */
    private $angle = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"house_co"})
     */
    private $presEau = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"house_co"})
     */
    private $piedsEau = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"house_co"})
     */
    private $bordureVoie = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"house_co"})
     */
    private $terreFerme = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"house_co"})
     */
    private $basFond = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"house_co"})
     */
    private $ecole = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"house_co"})
     */
    private $marche = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"house_co"})
     */
    private $jardin = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"house_co"})
     */
    private $piscine = false;

    /**
     * @ORM\OneToMany(targetEntity=Infrastructure::class, mappedBy="houseCo", cascade={"remove"})
     */
    private $infrastructures;

    /**
     * @ORM\OneToMany(targetEntity=HomeCo::class, mappedBy="houseCo", cascade={"remove"})
     * @Groups({"house_co"})
     */
    private $homesCo;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="housesCo")
     * @Groups({"house_co", "home_co", "houseco-lot", "homeco-lot"})
     */
    private $trustee;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="housesCo")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=Construction::class, mappedBy="houseCo", cascade={"remove"})
     */
    private $constructions;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCo::class, mappedBy="house")
     */
    private $invoices;

    /**
     * @ORM\OneToMany(targetEntity=Spent::class, mappedBy="houseCo")
     */
    private $spents;

    /**
     * @ORM\OneToMany(targetEntity=ProviderContract::class, mappedBy="houseCo")
     */
    private $providerContracts;

    /**
     * @ORM\OneToMany(targetEntity=QuoteOwner::class, mappedBy="houseCo")
     */
    private $quoteOwners;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCoOwner::class, mappedBy="houseCo")
     */
    private $invoiceCoOwners;

    public function __construct()
    {
        $this->homesCo = new ArrayCollection();
        $this->constructions = new ArrayCollection();
        $this->invoices = new ArrayCollection();
        $this->infrastructures = new ArrayCollection();
        $this->spents = new ArrayCollection();
        $this->providerContracts = new ArrayCollection();
        $this->quoteOwners = new ArrayCollection();
        $this->invoiceCoOwners = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/trustee' . '/' . $this->getTrustee()->getUuid() . '/' . 'house_co/';
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    /**
     * @Groups({"house_co", "houseco-lot"})
     */
    public function getNomLot(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): self
    {
        $this->nom = $nom;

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

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(?string $etat): self
    {
        $this->etat = $etat;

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

    public function getDistanceEau(): ?int
    {
        return $this->distanceEau;
    }

    public function setDistanceEau(?int $distanceEau): self
    {
        $this->distanceEau = $distanceEau;

        return $this;
    }

    public function getDistanceRoute(): ?int
    {
        return $this->distanceRoute;
    }

    public function setDistanceRoute(?int $distanceRoute): self
    {
        $this->distanceRoute = $distanceRoute;

        return $this;
    }

    public function getHauteur(): ?int
    {
        return $this->hauteur;
    }

    public function setHauteur(?int $hauteur): self
    {
        $this->hauteur = $hauteur;

        return $this;
    }

    public function getAltitude(): ?int
    {
        return $this->altitude;
    }

    public function setAltitude(?int $altitude): self
    {
        $this->altitude = $altitude;

        return $this;
    }

    public function getNbrAppartements(): ?int
    {
        return $this->nbrAppartements;
    }

    public function setNbrAppartements(?int $nbrAppartements): self
    {
        $this->nbrAppartements = $nbrAppartements;

        return $this;
    }

    public function getNbrAscenseurs(): ?int
    {
        return $this->nbrAscenseurs;
    }

    public function setNbrAscenseurs(?int $nbrAscenseurs): self
    {
        $this->nbrAscenseurs = $nbrAscenseurs;

        return $this;
    }

    public function getNumerotation(): ?int
    {
        return $this->numerotation;
    }

    public function setNumerotation(?int $numerotation): self
    {
        $this->numerotation = $numerotation;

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

    public function getAngle(): ?bool
    {
        return $this->angle;
    }

    public function setAngle(?bool $angle): self
    {
        $this->angle = $angle;

        return $this;
    }

    public function getPresEau(): ?bool
    {
        return $this->presEau;
    }

    public function setPresEau(?bool $presEau): self
    {
        $this->presEau = $presEau;

        return $this;
    }

    public function getPiedsEau(): ?bool
    {
        return $this->piedsEau;
    }

    public function setPiedsEau(?bool $piedsEau): self
    {
        $this->piedsEau = $piedsEau;

        return $this;
    }

    public function getBordureVoie(): ?bool
    {
        return $this->bordureVoie;
    }

    public function setBordureVoie(?bool $bordureVoie): self
    {
        $this->bordureVoie = $bordureVoie;

        return $this;
    }

    public function getTerreFerme(): ?bool
    {
        return $this->terreFerme;
    }

    public function setTerreFerme(?bool $terreFerme): self
    {
        $this->terreFerme = $terreFerme;

        return $this;
    }

    public function getBasFond(): ?bool
    {
        return $this->basFond;
    }

    public function setBasFond(?bool $basFond): self
    {
        $this->basFond = $basFond;

        return $this;
    }

    public function getEcole(): ?bool
    {
        return $this->ecole;
    }

    public function setEcole(?bool $ecole): self
    {
        $this->ecole = $ecole;

        return $this;
    }

    public function getMarche(): ?bool
    {
        return $this->marche;
    }

    public function setMarche(?bool $marche): self
    {
        $this->marche = $marche;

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

    public function getTrustee(): ?Trustee
    {
        return $this->trustee;
    }

    public function setTrustee(?Trustee $trustee): self
    {
        $this->trustee = $trustee;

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
            $homesCo->setHouseCo($this);
        }

        return $this;
    }

    public function removeHomesCo(HomeCo $homesCo): self
    {
        if ($this->homesCo->removeElement($homesCo)) {
            // set the owning side to null (unless already changed)
            if ($homesCo->getHouseCo() === $this) {
                $homesCo->setHouseCo(null);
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
            $construction->setHouseCo($this);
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
            $invoice->setHouse($this);
        }

        return $this;
    }

    public function removeInvoice(InvoiceCo $invoice): self
    {
        if ($this->invoices->removeElement($invoice)) {
            // set the owning side to null (unless already changed)
            if ($invoice->getHouse() === $this) {
                $invoice->setHouse(null);
            }
        }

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
     * @Groups({"house_co"})
     */
    public function getIsDelete(): bool
    {
        return (count($this->homesCo) > 0 ||
            count($this->infrastructures) > 0 ||
            count($this->constructions) > 0 ||
            count($this->invoices) > 0 ||
            count($this->spents) > 0 ||
            count($this->providerContracts) > 0 
        ) ? false : true;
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
            $infrastructure->setHouseCo($this);
        }

        return $this;
    }

    public function removeInfrastructure(Infrastructure $infrastructure): self
    {
        if ($this->infrastructures->removeElement($infrastructure)) {
            // set the owning side to null (unless already changed)
            if ($infrastructure->getHouseCo() === $this) {
                $infrastructure->setHouseCo(null);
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
            $spent->setHouseCo($this);
        }

        return $this;
    }

    public function removeSpent(Spent $spent): self
    {
        if ($this->spents->removeElement($spent)) {
            // set the owning side to null (unless already changed)
            if ($spent->getHouseCo() === $this) {
                $spent->setHouseCo(null);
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
            $providerContract->setHouseCo($this);
        }

        return $this;
    }

    public function removeProviderContract(ProviderContract $providerContract): self
    {
        if ($this->providerContracts->removeElement($providerContract)) {
            // set the owning side to null (unless already changed)
            if ($providerContract->getHouseCo() === $this) {
                $providerContract->setHouseCo(null);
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
            $quoteOwner->setHouseCo($this);
        }

        return $this;
    }

    public function removeQuoteOwner(QuoteOwner $quoteOwner): self
    {
        if ($this->quoteOwners->removeElement($quoteOwner)) {
            // set the owning side to null (unless already changed)
            if ($quoteOwner->getHouseCo() === $this) {
                $quoteOwner->setHouseCo(null);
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
            $invoiceCoOwner->setHouseCo($this);
        }

        return $this;
    }

    public function removeInvoiceCoOwner(InvoiceCoOwner $invoiceCoOwner): self
    {
        if ($this->invoiceCoOwners->removeElement($invoiceCoOwner)) {
            // set the owning side to null (unless already changed)
            if ($invoiceCoOwner->getHouseCo() === $this) {
                $invoiceCoOwner->setHouseCo(null);
            }
        }

        return $this;
    }
}
