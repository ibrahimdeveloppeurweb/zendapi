<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Entity\Provider\InvoiceCoOwner;
use App\Repository\Client\QuoteProviderRepository;
use App\Traits\EntityTrait;
use App\Traits\UserObjectNoCodeTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=QuoteProviderRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class QuoteProvider
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"quote_provider", "quote_owner","invoiceCo_owner"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"quote_provider", "quote_owner","invoiceCo_owner"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"quote_provider", "quote_owner","invoiceCo_owner"})
     */
    private $type;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"quote_provider", "quote_owner","invoiceCo_owner"})
     */
    private $echeance;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"quote_provider", "quote_owner","invoiceCo_owner"})
     */
    private $date;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"quote_provider", "quote_owner","invoiceCo_owner"})
     */
    private $dateValid;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"quote_provider", "quote_owner", "invoiceCo_owner"})
     */
    private $prestation;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"quote_provider", "quote_owner", "production", "invoiceCo_owner"})
     */
    private $montant;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"quote_provider", "quote_owner", "invoiceCo_owner"})
     */
    private $montantHt;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"quote_provider", "quote_owner", "invoiceCo_owner"})
     */
    private $montantTva;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"quote_provider", "quote_owner", "invoiceCo_owner"})
     */
    private $montantRemise;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"quote_provider", "quote_owner", "invoiceCo_owner"})
     */
    private $montantInitial;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"quote_provider", "quote_owner"})
     */
    private $isBon;

    /**
     * @ORM\ManyToOne(targetEntity=Construction::class, inversedBy="quoteProviders")
     * @ORM\JoinColumn(name="construction", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"quote_provider"})
     */
    private $construction;

    /**
     * @ORM\ManyToOne(targetEntity=Provider::class, inversedBy="quoteProviders")
     * @ORM\JoinColumn(name="provider", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"quote_provider", "quote_owner", "production", "invoiceCo_owner"})
     */
    private $provider;

    /**
     * @ORM\ManyToOne(targetEntity=Production::class, inversedBy="quoteProviders")
     * @ORM\JoinColumn(name="production", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    private $production;

    /**
     * @ORM\OneToMany(targetEntity=OptionQuoteOwner::class, mappedBy="quoteProvider", cascade={"persist", "remove"}, orphanRemoval=true)
     * @Groups({"quote_provider", "quote_owner","invoiceCo_owner"})
     */
    private $options;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="quoteProviders")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=QuoteOwner::class, inversedBy="quoteProviders")
     * @ORM\JoinColumn(name="quote_owner", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    private $quoteOwner;

    /**
     * @ORM\ManyToOne(targetEntity=InvoiceCoOwner::class, inversedBy="quoteProviders")
     */
    private $invoiceCoOwner;

    public function __construct()
    {
        $this->options = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(?string $libelle): self
    {
        $this->libelle = $libelle;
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

    public function getEcheance(): ?\DateTimeInterface
    {
        return $this->echeance;
    }

    public function setEcheance(?\DateTimeInterface $echeance): self
    {
        $this->echeance = $echeance;
        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(?\DateTimeInterface $date): self
    {
        $this->date = $date;
        return $this;
    }

    public function getDateValid(): ?\DateTimeInterface
    {
        return $this->dateValid;
    }

    public function setDateValid(?\DateTimeInterface $dateValid): self
    {
        $this->dateValid = $dateValid;
        return $this;
    }

    public function getPrestation(): ?float
    {
        return $this->prestation;
    }

    public function setPrestation(?float $prestation): self
    {
        $this->prestation = $prestation;
        return $this;
    }

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(?float $montant): self
    {
        $this->montant = $montant;
        return $this;
    }

    public function getMontantHt(): ?float
    {
        return $this->montantHt;
    }

    public function setMontantHt(?float $montantHt): self
    {
        $this->montantHt = $montantHt;
        return $this;
    }

    public function getMontantTva(): ?float
    {
        return $this->montantTva;
    }

    public function setMontantTva(?float $montantTva): self
    {
        $this->montantTva = $montantTva;
        return $this;
    }

    public function getMontantRemise(): ?float
    {
        return $this->montantRemise;
    }

    public function setMontantRemise(?float $montantRemise): self
    {
        $this->montantRemise = $montantRemise;
        return $this;
    }

    public function getMontantInitial(): ?float
    {
        return $this->montantInitial;
    }

    public function setMontantInitial(?float $montantInitial): self
    {
        $this->montantInitial = $montantInitial;
        return $this;
    }

    public function getIsBon(): ?bool
    {
        return $this->isBon;
    }

    public function setIsBon(?bool $isBon): self
    {
        $this->isBon = $isBon;
        return $this;
    }

    public function getConstruction(): ?Construction
    {
        return $this->construction;
    }

    public function setConstruction(?Construction $construction): self
    {
        $this->construction = $construction;
        return $this;
    }

    public function getProvider(): ?Provider
    {
        return $this->provider;
    }

    public function setProvider(?Provider $provider): self
    {
        $this->provider = $provider;
        return $this;
    }

    public function getProduction(): ?Production
    {
        return $this->production;
    }

    public function setProduction(?Production $production): self
    {
        $this->production = $production;
        return $this;
    }

    /**
     * @return Collection<int, OptionQuoteOwner>
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionQuoteOwner $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setQuoteProvider($this);
        }
        return $this;
    }

    public function removeOption(OptionQuoteOwner $option): self
    {
        if ($this->options->removeElement($option)) {
            if ($option->getQuoteProvider() === $this) {
                $option->setQuoteProvider(null);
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

    public function getQuoteOwner(): ?QuoteOwner
    {
        return $this->quoteOwner;
    }

    public function setQuoteOwner(?QuoteOwner $quoteOwner): self
    {
        $this->quoteOwner = $quoteOwner;
        return $this;
    }

    public function getInvoiceCoOwner(): ?InvoiceCoOwner
    {
        return $this->invoiceCoOwner;
    }

    public function setInvoiceCoOwner(?InvoiceCoOwner $invoiceCoOwner): self
    {
        $this->invoiceCoOwner = $invoiceCoOwner;

        return $this;
    }

    
}