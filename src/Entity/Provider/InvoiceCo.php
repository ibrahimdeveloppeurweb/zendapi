<?php

namespace App\Entity\Provider;

use App\Traits\PhotoTrait;
use App\Traits\FolderTrait;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\Quote;
use App\Annotation\Searchable;
use App\Entity\Trustee\HomeCo;
use App\Entity\Client\Provider;
use App\Entity\Trustee\HouseCo;
use App\Entity\Trustee\Trustee;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Budget\OptionBudget;
use App\Entity\Client\Construction;
use App\Entity\Client\Rental;
use App\Entity\Trustee\Infrastructure;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use App\Repository\Provider\InvoiceCoRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=InvoiceCoRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class InvoiceCo
{
    use PhotoTrait;
    use QrCodeTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use FolderTrait;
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
     * @Groups({"invoiceCo"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"invoiceCo","production", "invoiceP", "load", "budget", "providerC"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"invoiceCo", "invoiceP", "providerC"})
     */
    private $etat = self::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"invoiceCo","invoiceP", "load", "budget", "providerC"})
     */
    private $type;

    /**
     * @ORM\Column(type="date")
     * @Groups({"invoiceCo", "load", "budget", "providerC"})
     */
    private $date;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"invoiceCo", "load", "budget", "providerC"})
     */
    private $dateValid;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"invoiceCo", "load", "budget", "providerC"})
     */
    private $echeance;

    /**
     * @ORM\Column(type="float")
     * @Groups({"invoiceCo","production","invoiceP", "load", "budget", "providerC"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"invoiceCo","invoiceP", "providerC"})
     */
    private $montantHt = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"invoiceCo", "invoiceP", "providerC"})
     */
    private $montantTva = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"invoiceCo", "load", "budget", "providerC"})
     */
    private $montantRemise = 0;

    /**
     * @ORM\OneToMany(targetEntity=OptionInvoiceCo::class, mappedBy="invoice", orphanRemoval=true, cascade={"remove"})
     * @Groups({"invoiceCo", "invoiceP", "load", "budget"})
     */
    private $options;

    /**
     * @ORM\ManyToOne(targetEntity=HomeCo::class, inversedBy="invoices")
     * @Groups({"invoiceCo", "load", "budget"})
     */
    private $home;

    /**
     * @ORM\ManyToOne(targetEntity=Rental::class, inversedBy="invoices")
     * @Groups({"invoiceCo", "load", "budget"})
     */
    private $rental;

    /**
     * @ORM\ManyToOne(targetEntity=HouseCo::class, inversedBy="invoices")
     * @Groups({"invoiceCo", "load", "budget"})
     */
    private $house;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="invoices")
     * @Groups({"invoiceCo"})
     */
    private $trustee;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="invoiceCos")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Infrastructure::class, inversedBy="invoiceCos")
     * @Groups({"invoiceCo", "load", "budget"})
     */
    private $infrastructure;

    /**
     * @ORM\OneToOne(targetEntity=Quote::class, cascade={"persist"})
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"invoiceCo"})
     */
    private $quote;

    /**
     * @ORM\ManyToOne(targetEntity=Provider::class, inversedBy="invoiceCos")
     * @Groups({"invoiceCo", "load", "budget"})
     */
    private $provider;

    /**
     * @ORM\ManyToOne(targetEntity=Construction::class, inversedBy="invoiceCos")
     * @Groups({"invoiceCo"})
     */
    private $construction;

    /**
     * @ORM\OneToMany(targetEntity=InvoicePayment::class, mappedBy="invoice", orphanRemoval=true, cascade={"remove"})
     * @Groups({"invoiceCo"})
     */
    private $payments;


    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"invoiceCo", "invoiceP"})
     */
    private $numero;

    /**
     * @ORM\ManyToOne(targetEntity=OptionBudget::class, inversedBy="invoiceCos")
     */
    private $ligneBudgetaire;

    /**
     * @ORM\ManyToOne(targetEntity=ProviderContract::class, inversedBy="factures")
     */
    private $providerContract;


    public function __construct()
    {
        $this->options = new ArrayCollection();
        $this->payments = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(string $libelle): self
    {
        $this->libelle = $libelle;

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

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): self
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

    public function setEcheance(\DateTimeInterface $echeance): self
    {
        $this->echeance = $echeance;

        return $this;
    }

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(float $montant): self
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

    public function setMontantTva(float $montantTva): self
    {
        $this->montantTva = $montantTva;

        return $this;
    }

    public function getMontantRemise(): ?float
    {
        return $this->montantRemise;
    }

    public function setMontantRemise(float $montantRemise): self
    {
        $this->montantRemise = $montantRemise;

        return $this;
    }

    /**
     * @return Collection<int, OptionInvoiceCo>
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionInvoiceCo $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setInvoice($this);
        }

        return $this;
    }

    public function removeOption(OptionInvoiceCo $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getInvoice() === $this) {
                $option->setInvoice(null);
            }
        }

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

    public function getHouse(): ?HouseCo
    {
        return $this->house;
    }

    public function setHouse(?HouseCo $house): self
    {
        $this->house = $house;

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

    public function getQuote(): ?Quote
    {
        return $this->quote;
    }

    public function setQuote(?Quote $quote): self
    {
        $this->quote = $quote;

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
            $payment->setInvoice($this);
        }

        return $this;
    }

    public function removePayment(InvoicePayment $payment): self
    {
        if ($this->payments->removeElement($payment)) {
            // set the owning side to null (unless already changed)
            if ($payment->getInvoice() === $this) {
                $payment->setInvoice(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"invoiceCo", "load", "budget"})
     */
    public function getMontantPaye(): ?float
    {
        $montant = 0;
        foreach ($this->payments as $key => $value) {
            $montant += $value->getMontant();
        }
        return $montant;
    }

    /**
     * @Groups({"invoiceCo"})
     */
    function getSearchableTitle(): string
    {
        return $this->libelle;
    }

    /**
     * @Groups({"invoiceCo"})
     */
    function getSearchableDetail(): string
    {
        return $this->code . ' ' . $this->libelle;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'invoice/';
    }

    /**
     * @Groups({"invoiceCo", "invoiceP", "load", "budget"})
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
     * @Groups({"invoiceCo", "invoiceP", "load", "budget"})
     */
    public function getImpaye()
    {
        return $this->getMontant() - $this->getPaye();
    }

    public function getNumero(): ?string
    {
        return $this->numero ?? $this->getCode();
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

    public function getRental(): ?Rental
    {
        return $this->rental;
    }

    public function setRental(?Rental $rental): self
    {
        $this->rental = $rental;

        return $this;
    }
}
