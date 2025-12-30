<?php

namespace App\Entity\Client;

use App\Entity\Trustee\HomeCo;
use App\Entity\Trustee\HouseCo;
use App\Entity\Trustee\Infrastructure;
use App\Entity\Trustee\Trustee;
use App\Entity\Budget\OptionBudget;
use App\Repository\Client\QuoteOwnerRepository;
use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=QuoteOwnerRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class QuoteOwner
{
    use PhotoTrait;
    use QrCodeTrait;
    use EntityTrait;
    use FolderTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;

    const ETAT = [
        'VALIDE' => 'VALIDE',
        'INVALIDE' => 'INVALIDE'
    ];

    const EVOLUTION = [
        'EN COURS' => false,
        'TERMINER' => true
    ];

    const TYPE = [
        'PRESTATION' => 'PRESTATION',
        'FOURNITURE' => 'FOURNITURE',
        'FOURNITURE_PRESTATION' => 'FOURNITURE_PRESTATION'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"quote_owner"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"quote_owner", "production", "invoiceCo"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"quote_owner"})
     */
    private $etat = QuoteOwner::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"quote_owner", "production"})
     */
    private $evolution = false;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"quote_owner"})
     */
    private $dateValid;

    /**
     * @ORM\Column(type="string", length=50, nullable=true)
     * @Groups({"quote_owner"})
     */
    private $type;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"quote_owner"})
     */
    private $date;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"quote_owner"})
     */
    private $echeance;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"quote_owner"})
     */
    private $prestation = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"quote_owner", "production"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"quote_owner"})
     */
    private $montantHt = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"quote_owner"})
     */
    private $montantTva = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"quote_owner"})
     */
    private $montantRemise = 0;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"quote_owner"})
     */
    private $isBon;

    /**
     * @ORM\ManyToOne(targetEntity=Construction::class, inversedBy="quoteOwners")
     * @ORM\JoinColumn(name="construction", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"quote_owner"})
     */
    private $construction;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="quoteOwners")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=QuoteProvider::class, mappedBy="quoteOwner", cascade={"persist", "remove"}, orphanRemoval=true)
     * @Groups({"quote_owner"})
     */
    private $quoteProviders;

    /**
     * @ORM\ManyToOne(targetEntity=HouseCo::class, inversedBy="quoteOwners")
     * @Groups({"quote_owner"})
     */
    private $houseCo;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="quoteOwners")
     * @Groups({"quote_owner"})
     */
    private $trustee;

    /**
     * @ORM\ManyToOne(targetEntity=HomeCo::class, inversedBy="quoteOwners")
     * @Groups({"quote_owner"})
     */
    private $homeCo;

    /**
     * @ORM\ManyToOne(targetEntity=Infrastructure::class, inversedBy="quoteOwners")
     * @Groups({"quote_owner"})
     */
    private $infrastructure;

    /**
     * @ORM\ManyToOne(targetEntity=OptionBudget::class, inversedBy="quoteOwners")
     */
    private $ligneBudgetaire;

    /**
     * @ORM\OneToMany(targetEntity=OptionQuoteOwner::class, mappedBy="quoteOwner")
     */
    private $optionQuoteOwner;

    /**
     * @ORM\ManyToOne(targetEntity=House::class, inversedBy="quoteOwners")
     * @Groups({"quote_owner"})
     */
    private $house;

    public function __construct()
    {
        $this->quoteProviders = new ArrayCollection();
        $this->optionQuoteOwner = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFolderPath(): string
    {
        if ($this->getAgency()) {
            return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'quote_owner/';
        }
        return '';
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

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(?string $etat): self
    {
        $this->etat = $etat;
        return $this;
    }

    public function getEvolution(): ?bool
    {
        return $this->evolution;
    }

    public function setEvolution(?bool $evolution): self
    {
        $this->evolution = $evolution;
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

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): self
    {
        $this->type = $type;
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

    public function getEcheance(): ?\DateTimeInterface
    {
        return $this->echeance;
    }

    public function setEcheance(?\DateTimeInterface $echeance): self
    {
        $this->echeance = $echeance;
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

    public function getIsBon(): ?bool
    {
        return $this->isBon ?? false;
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
            $quoteProvider->setQuoteOwner($this);
        }
        return $this;
    }

    public function removeQuoteProvider(QuoteProvider $quoteProvider): self
    {
        if ($this->quoteProviders->removeElement($quoteProvider)) {
            if ($quoteProvider->getQuoteOwner() === $this) {
                $quoteProvider->setQuoteOwner(null);
            }
        }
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

    public function getLigneBudgetaire(): ?OptionBudget
    {
        return $this->ligneBudgetaire;
    }

    public function setLigneBudgetaire(?OptionBudget $ligneBudgetaire): self
    {
        $this->ligneBudgetaire = $ligneBudgetaire;
        return $this;
    }

    /**
     * @return Collection<int, OptionQuoteOwner>
     */
    public function getOptionQuoteOwner(): Collection
    {
        return $this->optionQuoteOwner;
    }

    public function addOptionQuoteOwner(OptionQuoteOwner $optionQuoteOwner): self
    {
        if (!$this->optionQuoteOwner->contains($optionQuoteOwner)) {
            $this->optionQuoteOwner[] = $optionQuoteOwner;
            $optionQuoteOwner->setQuoteOwner($this);
        }

        return $this;
    }

    public function removeOptionQuoteOwner(OptionQuoteOwner $optionQuoteOwner): self
    {
        if ($this->optionQuoteOwner->removeElement($optionQuoteOwner)) {
            // set the owning side to null (unless already changed)
            if ($optionQuoteOwner->getQuoteOwner() === $this) {
                $optionQuoteOwner->setQuoteOwner(null);
            }
        }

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
}