<?php

namespace App\Entity\Provider;

use App\Entity\Admin\Agency;
use App\Entity\Budget\OptionBudget;
use App\Entity\Client\Construction;
use App\Entity\Client\House;
use App\Entity\Client\OptionQuoteOwner;
use App\Entity\Client\QuoteOwner;
use App\Entity\Client\QuoteProvider;
use App\Entity\Client\Rental;
use App\Entity\Trustee\HomeCo;
use App\Entity\Trustee\HouseCo;
use App\Entity\Trustee\Infrastructure;
use App\Entity\Trustee\Trustee;
use App\Repository\Provider\InvoiceCoOwnerRepository;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\UserObjectTrait;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @ORM\Entity(repositoryClass=InvoiceCoOwnerRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class InvoiceCoOwner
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
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     *  @Groups({"invoiceCo_owner", "production", "invoiceCo"})
     */
    private $etat;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"invoiceCo_owner"})
     */
    private $date;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"invoiceCo_owner"})
     */
    private $dateValid;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"invoiceCo_owner"})
     */
    private $echeance;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoiceCo_owner"})
     */
    private $montant;

    /**
     * @ORM\Column(type="float")
     * @Groups({"invoiceCo_owner"})
     */
    private $montantHt;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoiceCo_owner"})
     */
    private $montantTva;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoiceCo_owner"})
     */
    private $montantRemise;

    /**
     * @ORM\ManyToOne(targetEntity=HomeCo::class, inversedBy="invoiceCoOwners")
     * @Groups({"invoiceCo_owner"})
     */
    private $home;

    /**
     * @ORM\ManyToOne(targetEntity=Rental::class, inversedBy="invoiceCoOwners")
     * @Groups({"invoiceCo_owner"})
     */
    private $rental;

    /**
     * @ORM\ManyToOne(targetEntity=House::class, inversedBy="invoiceCoOwners")
     * @Groups({"invoiceCo_owner"})
     */
    private $house;

    /**
     * @ORM\ManyToOne(targetEntity=HouseCo::class, inversedBy="invoiceCoOwners")
     * @Groups({"invoiceCo_owner"})
     */
    private $houseCo;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="invoiceCoOwners")
     * @Groups({"invoiceCo_owner"})
     */
    private $trustee;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="invoiceCoOwners")
     * @Groups({"invoiceCo_owner"})
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Infrastructure::class, inversedBy="invoiceCoOwners")
     * @Groups({"invoiceCo_owner"})
     */
    private $infrastructure;

    /**
     * @ORM\OneToOne(targetEntity=QuoteOwner::class, cascade={"persist", "remove"})
     * @Groups({"invoiceCo_owner"})
     */
    private $quote;

    /**
     * @ORM\ManyToOne(targetEntity=Construction::class, inversedBy="invoiceCoOwners")
     * @Groups({"invoiceCo_owner"})
     */
    private $construction;

    /**
     * @ORM\OneToMany(targetEntity=InvoicePayment::class, mappedBy="invoiceCoOwner")
     * @Groups({"invoiceCo_owner"})
     */
    private $payments;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"invoiceCo_owner"})
     */
    private $numero;

    /**
     * @ORM\ManyToOne(targetEntity=OptionBudget::class, inversedBy="invoiceCoOwners")
     * @Groups({"invoiceCo_owner"})
     */
    private $ligneBudgetaire;

    /**
     * @ORM\ManyToOne(targetEntity=ProviderContract::class, inversedBy="invoiceCoOwners")
     * @Groups({"invoiceCo_owner"})
     */
    private $providerContract;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"invoiceCo_owner"})
     */
    private $libelle;

    /**
     * @ORM\OneToMany(targetEntity=QuoteProvider::class, mappedBy="invoiceCoOwner")
     * @Groups({"invoiceCo_owner"})
     */
    private $quoteProviders;

    /**
     * @ORM\OneToMany(targetEntity=OptionQuoteOwner::class, mappedBy="invoiceCoOwner")
     */
    private $optionQuoteOwner;

    public function __construct()
    {
        $this->payments = new ArrayCollection();
        $this->quoteProviders = new ArrayCollection();
        $this->optionQuoteOwner = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getDate(): ?string
    {
        return $this->date;
    }

    public function setDate(?string $date): self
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

    public function getEcheance(): ?\DateTimeInterface
    {
        return $this->echeance;
    }

    public function setEcheance(?\DateTimeInterface $echeance): self
    {
        $this->echeance = $echeance;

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

    public function setMontantHt(float $montantHt): self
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

    public function getHome(): ?HomeCo
    {
        return $this->home;
    }

    public function setHome(?HomeCo $home): self
    {
        $this->home = $home;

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

    public function getHouse(): ?House
    {
        return $this->house;
    }

    public function setHouse(?House $house): self
    {
        $this->house = $house;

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

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(?Agency $agency): self
    {
        $this->agency = $agency;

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

    public function getQuote(): ?QuoteOwner
    {
        return $this->quote;
    }

    public function setQuote(?QuoteOwner $quote): self
    {
        $this->quote = $quote;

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

    /**
     * @return Collection<int, InvoicePayment>
     */
    public function getPayments(): Collection
    {
        return $this->payments;
    }

    public function addPayment(InvoicePayment $payment): self
    {
        if (!$this->payments->contains($payment)) {
            $this->payments[] = $payment;
            $payment->setInvoiceCoOwner($this);
        }

        return $this;
    }

    public function removePayment(InvoicePayment $payment): self
    {
        if ($this->payments->removeElement($payment)) {
            // set the owning side to null (unless already changed)
            if ($payment->getInvoiceCoOwner() === $this) {
                $payment->setInvoiceCoOwner(null);
            }
        }

        return $this;
    }

    public function getNumero(): ?string
    {
        return $this->numero;
    }

    public function setNumero(?string $numero): self
    {
        $this->numero = $numero;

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

    public function getProviderContract(): ?ProviderContract
    {
        return $this->providerContract;
    }

    public function setProviderContract(?ProviderContract $providerContract): self
    {
        $this->providerContract = $providerContract;

        return $this;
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
            $quoteProvider->setInvoiceCoOwner($this);
        }

        return $this;
    }

    public function removeQuoteProvider(QuoteProvider $quoteProvider): self
    {
        if ($this->quoteProviders->removeElement($quoteProvider)) {
            // set the owning side to null (unless already changed)
            if ($quoteProvider->getInvoiceCoOwner() === $this) {
                $quoteProvider->setInvoiceCoOwner(null);
            }
        }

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
            $optionQuoteOwner->setInvoiceCoOwner($this);
        }

        return $this;
    }

    public function removeOptionQuoteOwner(OptionQuoteOwner $optionQuoteOwner): self
    {
        if ($this->optionQuoteOwner->removeElement($optionQuoteOwner)) {
            // set the owning side to null (unless already changed)
            if ($optionQuoteOwner->getInvoiceCoOwner() === $this) {
                $optionQuoteOwner->setInvoiceCoOwner(null);
            }
        }

        return $this;
    }

        public  function getFolderPath(): string
    {
        return 'uploads/' . $this->uuid . '_' . str_replace(' ', '', $this->code) . '/';
    }

        /**
     * @Groups({"invoiceCo_owner", "invoiceP", "load", "budget"})
     */
    public function getPaye()
    {
        $montant = 0;
        foreach ($this->getPayments() as $payment) {
            if ($payment->getEtat() === InvoicePayment::ETAT['VALIDE']) {
                $montant += $payment->getMontant();
            }
        }
        return $montant;
    }

    /**
     * @Groups({"invoiceCo_owner", "invoiceP", "load", "budget"})
     */
    public function getImpaye()
    {
        return $this->getMontant() - $this->getPaye();
    }

    /**
     * @Groups({"invoiceCo_owner", "load", "budget"})
     */
    public function getMontantPaye(): ?float
    {
        $montant = 0;
        foreach ($this->payments as $key => $value) {
            $montant += $value->getMontant();
        }
        return $montant;
    }
}
