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
use App\Entity\Extra\Folder;
use App\Entity\Client\Spent;
use App\Entity\Client\Rental;
use App\Entity\Admin\Agency;
use App\Entity\Provider\ProviderContract;

use App\Traits\QrCodeTrait;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Repository\Trustee\InfrastructureRepository;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=InfrastructureRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Infrastructure
{
    use PhotoTrait;
    use FolderTrait;
    use QrCodeTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;

    const ETAT = [
        'EN SERVICE' => 'EN SERVICE',
        'HORS SERVICE' => 'HORS SERVICE'
    ];

    const TYPE = [
        'ASCENSEUR' => 'ASCENSEUR',
        'PARTIE COMMUNE' => 'PARTIE COMMUNE',
        'PARKING' => 'PARKING',
        'JARDIN' => 'JARDIN',
        'PISCINE' => 'PISCINE',
        'AIRE DE JEUX' => 'AIRE DE JEUX',
        'AUTRE' => 'AUTRE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"infrastructure"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"infrastructure", "construction", "quote", "invoiceCo", "spent", "load", "budget", "providerC"})
     * @Searchable()
     */
    private $nom;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"infrastructure"})
     */
    private $description;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"infrastructure", "load", "budget"})
     */
    private $type;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"infrastructure"})
     */
    private $typeAutre;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"infrastructure"})
     */
    private $superficie;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"infrastructure"})
     */
    private $etat = INFRASTRUCTURE::ETAT['EN SERVICE'];

    /**
     * 
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"infrastructure"})
     */
    private $hauteur;

    /**
     * @ORM\ManyToOne(targetEntity=Rental::class, inversedBy="infrastructures")
     * @ORM\JoinColumn(name="home_co", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"infrastructure"})
     */
    private $rental;

    /**
     * @ORM\ManyToOne(targetEntity=HomeCo::class, inversedBy="infrastructures")
     * @ORM\JoinColumn(name="home_co", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    private $homeCo;

    /**
     * @ORM\ManyToOne(targetEntity=HouseCo::class, inversedBy="infrastructures")
     * @ORM\JoinColumn(name="house_co", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"infrastructure"})
     */
    private $houseCo;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="infrastructures")
     * @Groups({"infrastructure"})
     */
    private $trustee;

    /**
     * @ORM\OneToMany(targetEntity=Spent::class, mappedBy="infrastructure")
     */
    private $spents;

    /**
     * @ORM\OneToMany(targetEntity=ProviderContract::class, mappedBy="construction")
     */
    private $providerContracts;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="infrastructures")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=QuoteOwner::class, mappedBy="infrastructure")
     */
    private $quoteOwners;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCoOwner::class, mappedBy="infrastructure")
     */
    private $invoiceCoOwners;

    public function __construct()
    {
        //$this->homesCo = new ArrayCollection();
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
        return 'uploads/' . $this->getTrustee()->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getTrustee()->getAgency()->getNom()) . '/trustee' . '/' . $this->getTrustee()->getUuid() . '/' . 'infrastructure/';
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getSuperficie(): ?float
    {
        return $this->superficie;
    }

    public function setSuperficie(?float $superficie): self
    {
        $this->superficie = $superficie;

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

    public function getHomeCo(): ?HomeCo
    {
        return $this->homeCo;
    }

    public function setHomeCo(?HomeCo $homeCo): self
    {
        $this->homeCo = $homeCo;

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

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(?string $etat): self
    {
        $this->etat = $etat;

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
            $spent->setInfrastructure($this);
        }

        return $this;
    }

    public function removeSpent(Spent $spent): self
    {
        if ($this->spents->removeElement($spent)) {
            // set the owning side to null (unless already changed)
            if ($spent->getInfrastructure() === $this) {
                $spent->setInfrastructure(null);
            }
        }

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getTypeAutre(): ?string
    {
        return $this->typeAutre;
    }

    public function setTypeAutre(?string $typeAutre): self
    {
        $this->typeAutre = $typeAutre;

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
            $providerContract->setInfrastructure($this);
        }

        return $this;
    }

    public function removeProviderContract(ProviderContract $providerContract): self
    {
        if ($this->providerContracts->removeElement($providerContract)) {
            // set the owning side to null (unless already changed)
            if ($providerContract->getInfrastructure() === $this) {
                $providerContract->setInfrastructure(null);
            }
        }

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

    public function getRental(): ?Rental
    {
        return $this->rental;
    }

    public function setRental(?Rental $rental): self
    {
        $this->rental = $rental;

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
            $quoteOwner->setInfrastructure($this);
        }

        return $this;
    }

    public function removeQuoteOwner(QuoteOwner $quoteOwner): self
    {
        if ($this->quoteOwners->removeElement($quoteOwner)) {
            // set the owning side to null (unless already changed)
            if ($quoteOwner->getInfrastructure() === $this) {
                $quoteOwner->setInfrastructure(null);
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
            $invoiceCoOwner->setInfrastructure($this);
        }

        return $this;
    }

    public function removeInvoiceCoOwner(InvoiceCoOwner $invoiceCoOwner): self
    {
        if ($this->invoiceCoOwners->removeElement($invoiceCoOwner)) {
            // set the owning side to null (unless already changed)
            if ($invoiceCoOwner->getInfrastructure() === $this) {
                $invoiceCoOwner->setInfrastructure(null);
            }
        }

        return $this;
    }
}
