<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\EntityTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Entity\Accounting\Account;
use App\Entity\Extra\Country;
use App\Entity\Provider\InvoiceCo;
use App\Entity\Provider\InvoicePayment;
use App\Entity\Provider\Job;
use App\Entity\Provider\Price;
use App\Entity\Provider\ProviderContract;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\ProviderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=ProviderRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Provider
{
    use QrCodeTrait;
    use PhotoTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    const TYPE = [
        'ENTREPRISE' => 'ENTREPRISE',
        'PARTICULIER' => 'PARTICULIER'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"provider"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=false)
     * @Groups({"provider", "folder", "construction"})
     * @Searchable()
     */
    private $nom;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider"})
     */
    private $civilite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider"})
     */
    private $sexe;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider"})
     */
    private $domicile;

    /**
     * @ORM\Column(type="string", length=255, nullable=false)
     * @Groups({"provider"})
     */
    private $service;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider"})
     */
    private $naturePiece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider"})
     */
    private $numPiece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider"})
     */
    private $ncc;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider"})
     */
    private $nrc;

    /**
     * @ORM\Column(type="string", length=255, nullable=false)
     * @Groups({"provider", "construction","quote"})
     */
    private $type;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider"})
     */
    private $codePostal;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider", "construction","quote"})
     */
    private $telephone;
    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider"})
     */
    private $siegeSocial;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider","quote"})
     */
    private $email;

    /**
     * @ORM\OneToMany(targetEntity=Quote::class, mappedBy="provider", cascade={"remove"})
     */
    private $quotes;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="customers")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"provider"})
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=Price::class, mappedBy="product")
     */
    private $prices;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCo::class, mappedBy="provider")
     */
    private $invoiceCos;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider","quote", "invoiceCo"})
     */
    private $groupe;

    /**
     * @ORM\ManyToOne(targetEntity=Country::class, inversedBy="providers")
     * @Groups({"provider","quote", "invoiceCo"})
     */
    private $country;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider","quote", "invoiceCo"})
     */
    private $ville;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider","quote", "invoiceCo"})
     */
    private $commune;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider","quote", "invoiceCo"})
     */
    private $quartier;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider","quote", "invoiceCo"})
     */
    private $numRegistre;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider","quote", "invoiceCo"})
     */
    private $registreCom;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider","quote", "invoiceCo"})
     */
    private $statutEntreprise;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider","quote", "invoiceCo"})
     */
    private $dfe;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"provider","quote", "invoiceCo"})
     */
    private $dateDelivre;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"provider","quote", "invoiceCo"})
     */
    private $dateExpire;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider","quote", "invoiceCo"})
     */
    private $pieceRepresentant;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider","quote", "invoiceCo"})
     */
    private $juridique;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider", "quote", "invoiceCo"})
     */
    private $compte;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"provider", "quote", "invoiceCo"})
     */
    private $prestation;

    /**
     * @ORM\ManyToOne(targetEntity=Job::class, inversedBy="providers")
     * @Groups({"provider","quote", "invoiceCo","invoiceCo_owner"})
     */
    private $job;

    /**
     * @ORM\OneToMany(targetEntity=ProviderContract::class, mappedBy="provider")
     */
    private $contracts;

    /**
     * @ORM\OneToMany(targetEntity=InvoicePayment::class, mappedBy="provider")
     */
    private $payments;

    /**
     * @ORM\ManyToOne(targetEntity=Account::class, inversedBy="providers")
     * @Groups({"provider"})
     */
    private $account;

    /**
     * @ORM\OneToOne(targetEntity=Account::class, inversedBy="provider", cascade={"persist", "remove"})
     * @Groups({"provider"})
     */
    private $auxiliary;

    /**
     * @ORM\OneToMany(targetEntity=QuoteProvider::class, mappedBy="provider")
     */
    private $quoteProviders;

    public function __construct()
    {
        //$this->folders = new ArrayCollection();
        $this->quotes = new ArrayCollection();
        $this->prices = new ArrayCollection();
        $this->invoiceCos = new ArrayCollection();
        $this->contracts = new ArrayCollection();
        $this->payments = new ArrayCollection();
        $this->quoteProviders = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getCivilite(): ?string
    {
        return $this->civilite;
    }

    public function setCivilite(?string $civilite): self
    {
        $this->civilite = $civilite;

        return $this;
    }

    public function getSexe(): ?string
    {
        return $this->sexe;
    }

    public function setSexe(?string $sexe): self
    {
        $this->sexe = $sexe;

        return $this;
    }

    public function getDomicile(): ?string
    {
        return $this->domicile;
    }

    public function setDomicile(?string $domicile): self
    {
        $this->domicile = $domicile;

        return $this;
    }

    public function getService(): ?string
    {
        return $this->service;
    }

    public function setService(?string $service): self
    {
        $this->service = $service;

        return $this;
    }

    public function getNaturePiece(): ?string
    {
        return $this->naturePiece;
    }

    public function setNaturePiece(?string $naturePiece): self
    {
        $this->naturePiece = $naturePiece;

        return $this;
    }


    public function getNumPiece(): ?string
    {
        return $this->numPiece;
    }

    public function setNumPiece(?string $numPiece): self
    {
        $this->numPiece = $numPiece;

        return $this;
    }

    public function getNcc(): ?string
    {
        return $this->ncc;
    }

    public function setNcc(?string $ncc): self
    {
        $this->ncc = $ncc;

        return $this;
    }

    public function getNrc(): ?string
    {
        return $this->nrc;
    }

    public function setNrc(?string $nrc): self
    {
        $this->nrc = $nrc;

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

    public function getCodePostal(): ?string
    {
        return $this->codePostal;
    }

    public function setCodePostal(?string $codePostal): self
    {
        $this->codePostal = $codePostal;

        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): self
    {
        $this->telephone = $telephone;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getSiegeSocial(): ?string
    {
        return $this->siegeSocial;
    }

    public function setSiegeSocial(?string $siegeSocial): self
    {
        $this->siegeSocial = $siegeSocial;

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
     * @Groups({"provider", "construction","quote","production"})
     */
    function getSearchableTitle(): string
    {
        return $this->nom;
    }

    /**
     * @Groups({"provider","production"})
     */
    function getSearchableDetail(): string
    {
        return $this->type . ' ' . $this->telephone;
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
            $quote->setProvider($this);
        }

        return $this;
    }

    public function removeQuote(Quote $quote): self
    {
        if ($this->quotes->removeElement($quote)) {
            // set the owning side to null (unless already changed)
            if ($quote->getProvider() === $this) {
                $quote->setProvider(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Price>
     */
    public function getPricees(): Collection
    {
        return $this->prices;
    }

    public function addPrice(Price $price): self
    {
        if (!$this->prices->contains($price)) {
            $this->prices[] = $price;
            $price->setProvider($this);
        }

        return $this;
    }

    public function removePrice(Price $price): self
    {
        if ($this->prices->removeElement($price)) {
            // set the owning side to null (unless already changed)
            if ($price->getProvider() === $this) {
                $price->setProvider(null);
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
            $invoiceCo->setProvider($this);
        }

        return $this;
    }

    public function removeInvoiceCo(InvoiceCo $invoiceCo): self
    {
        if ($this->invoiceCos->removeElement($invoiceCo)) {
            // set the owning side to null (unless already changed)
            if ($invoiceCo->getProvider() === $this) {
                $invoiceCo->setProvider(null);
            }
        }

        return $this;
    }

    public function getGroupe(): ?string
    {
        return $this->groupe;
    }

    public function setGroupe(?string $groupe): self
    {
        $this->groupe = $groupe;

        return $this;
    }

    public function getCountry(): ?Country
    {
        return $this->country;
    }

    public function setCountry(?Country $country): self
    {
        $this->country = $country;

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(?string $ville): self
    {
        $this->ville = $ville;

        return $this;
    }

    public function getCommune(): ?string
    {
        return $this->commune;
    }

    public function setCommune(?string $commune): self
    {
        $this->commune = $commune;

        return $this;
    }

    public function getQuartier(): ?string
    {
        return $this->quartier;
    }

    public function setQuartier(?string $quartier): self
    {
        $this->quartier = $quartier;

        return $this;
    }

    public function getNumRegistre(): ?string
    {
        return $this->numRegistre;
    }

    public function setNumRegistre(?string $numRegistre): self
    {
        $this->numRegistre = $numRegistre;

        return $this;
    }

    public function getRegistreCom(): ?string
    {
        return $this->registreCom;
    }

    public function setRegistreCom(?string $registreCom): self
    {
        $this->registreCom = $registreCom;

        return $this;
    }

    public function getStatutEntreprise(): ?string
    {
        return $this->statutEntreprise;
    }

    public function setStatutEntreprise(?string $statutEntreprise): self
    {
        $this->statutEntreprise = $statutEntreprise;

        return $this;
    }

    public function getDfe(): ?string
    {
        return $this->dfe;
    }

    public function setDfe(?string $dfe): self
    {
        $this->dfe = $dfe;

        return $this;
    }

    public function getDateDelivre(): ?\DateTimeInterface
    {
        return $this->dateDelivre;
    }

    public function setDateDelivre(?\DateTimeInterface $dateDelivre): self
    {
        $this->dateDelivre = $dateDelivre;

        return $this;
    }

    public function getDateExpire(): ?\DateTimeInterface
    {
        return $this->dateExpire;
    }

    public function setDateExpire(?\DateTimeInterface $dateExpire): self
    {
        $this->dateExpire = $dateExpire;

        return $this;
    }

    public function getPieceRepresentant(): ?string
    {
        return $this->pieceRepresentant;
    }

    public function setPieceRepresentant(?string $pieceRepresentant): self
    {
        $this->pieceRepresentant = $pieceRepresentant;

        return $this;
    }

    public function getJuridique(): ?string
    {
        return $this->juridique;
    }

    public function setJuridique(?string $juridique): self
    {
        $this->juridique = $juridique;

        return $this;
    }

    public function getCompte(): ?string
    {
        return $this->compte;
    }

    public function setCompte(?string $compte): self
    {
        $this->compte = $compte;

        return $this;
    }

    public function getPrestation(): ?string
    {
        return $this->prestation;
    }

    public function setPrestation(?string $prestation): self
    {
        $this->prestation = $prestation;

        return $this;
    }

    public function getJob(): ?Job
    {
        return $this->job;
    }

    public function setJob(?Job $job): self
    {
        $this->job = $job;

        return $this;
    }


    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'provider/';
    }

    /**
     * @return Collection<int, ProviderContract>
     */
    public function getContracts(): Collection
    {
        return $this->contracts;
    }

    public function addContract(ProviderContract $contract): self
    {
        if (!$this->contracts->contains($contract)) {
            $this->contracts[] = $contract;
            $contract->setProvider($this);
        }

        return $this;
    }

    public function removeContract(ProviderContract $contract): self
    {
        if ($this->contracts->removeElement($contract)) {
            // set the owning side to null (unless already changed)
            if ($contract->getProvider() === $this) {
                $contract->setProvider(null);
            }
        }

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
            $payment->setProvider($this);
        }

        return $this;
    }

    public function removePayment(InvoicePayment $payment): self
    {
        if ($this->payments->removeElement($payment)) {
            // set the owning side to null (unless already changed)
            if ($payment->getProvider() === $this) {
                $payment->setProvider(null);
            }
        }

        return $this;
    }

    public function getAccount(): ?Account
    {
        return $this->account;
    }

    public function setAccount(?Account $account): self
    {
        $this->account = $account;

        return $this;
    }

    public function getAuxiliary(): ?Account
    {
        return $this->auxiliary;
    }

    public function setAuxiliary(?Account $auxiliary): self
    {
        $this->auxiliary = $auxiliary;

        return $this;
    }

    /**
     * @Groups({"provider","quote", "invoiceCo"})
     */
    public function getSolde(): ?float
    {
        $solde = 0;
        foreach ($this->invoiceCos as $key => $value) {
            if ($value->getEtat() == InvoiceCo::ETAT['VALIDE']) {
                $solde += $value->getMontant();
            }
        }
        foreach ($this->payments as $key => $value) {
            if ($value->getEtat() == InvoicePayment::ETAT['VALIDE']) {
                $solde -= $value->getMontant();
            }
        }
        return $solde;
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
            $quoteProvider->setProvider($this);
        }

        return $this;
    }

    public function removeQuoteProvider(QuoteProvider $quoteProvider): self
    {
        if ($this->quoteProviders->removeElement($quoteProvider)) {
            // set the owning side to null (unless already changed)
            if ($quoteProvider->getProvider() === $this) {
                $quoteProvider->setProvider(null);
            }
        }

        return $this;
    }
}
