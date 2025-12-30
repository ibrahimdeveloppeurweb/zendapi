<?php

namespace App\Entity\Provider;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Entity\Trustee\HomeCo;
use App\Entity\Client\Provider;
use App\Entity\Trustee\HouseCo;
use App\Entity\Trustee\Trustee;
use App\Traits\FolderTrait;
use App\Traits\UserObjectTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Budget\OptionBudget;
use App\Entity\Client\Rental;
use App\Entity\Trustee\Infrastructure;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=ProviderContractRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class ProviderContract
{
    const ETAT = [
        'VALIDE' => 'VALIDE',
        'INVALIDE' => 'INVALIDE',
        'ACTIF' => 'ACTIF',
        'EXPIRE' => 'EXPIRE',
        'RESILIE' => 'RESILIE',
    ];

    const PERIODICITE = [
        'JOURNALIER' => 'JOURNALIER',
        'MENSUEL'=>'MENSUEL',
        'TRIMESTRIEL'=>'TRIMESTRIEL',
        'SEMESTRIEL'=>'SEMESTRIEL',
        'ANNUEL'=>'ANNUEL'
    ];

    const TYPE = [
        'PRESTATION' => 'PRESTATION',
        'FOURNITURE' => 'FOURNITURE'
    ];

    use EntityTrait;
    use UserObjectTrait;
    use FolderTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"providerC"})
     */
    private $type;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"providerC"})
     */
    private $periodicite;

    /**
     * @ORM\Column(type="float")
     * @Groups({"providerC"})
     */
    private $montant;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"providerC"})
     */
    private $etat = self::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"providerC"})
     */
    private $dateD;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"providerC"})
     */
    private $dateF;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"providerC"})
     */
    private $dateSign;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"providerC"})
     */
    private $description;

    /**
     * @ORM\ManyToOne(targetEntity=Provider::class, inversedBy="contracts")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"providerC"})
     */
    private $provider;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="providerContracts")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"providerC"})
     */
    private $trustee;

    /**
     * @ORM\ManyToOne(targetEntity=HouseCo::class, inversedBy="providerContracts")
     * @Groups({"providerC"})
     */
    private $houseCo;

    /**
     * @ORM\ManyToOne(targetEntity=HomeCo::class, inversedBy="providerContracts")
     * @Groups({"providerC"})
     */
    private $homeCo;

    /**
     * @ORM\ManyToOne(targetEntity=Infrastructure::class, inversedBy="providerContracts")
     * @Groups({"providerC"})
     */
    private $infrastructure;

    /**
     * @ORM\ManyToOne(targetEntity=OptionBudget::class, inversedBy="providerContracts")
     * @Groups({"providerC"})
     */
    private $ligneBudgetaire;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="providerContracts")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCo::class, mappedBy="providerContract")
     * @Groups({"providerC"})
     */
    private $factures;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"providerC"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"providerC"})
     */
    private $dateValid;

    /**
     * @ORM\ManyToOne(targetEntity=Rental::class, inversedBy="providerContracts")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"providerC"})
     */
    private $rental;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCoOwner::class, mappedBy="providerContract")
     */
    private $invoiceCoOwners;

    public function __construct()
    {
        $this->factures = new ArrayCollection();
        $this->invoiceCoOwners = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getPeriodicite(): ?string
    {
        return $this->periodicite;
    }

    public function setPeriodicite(string $periodicite): self
    {
        $this->periodicite = $periodicite;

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

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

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

    public function setDateF(?\DateTimeInterface $dateF): self
    {
        $this->dateF = $dateF;

        return $this;
    }

    public function getDateSign(): ?\DateTimeInterface
    {
        return $this->dateSign;
    }

    public function setDateSign(?\DateTimeInterface $dateSign): self
    {
        $this->dateSign = $dateSign;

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

    public function getProvider(): ?Provider
    {
        return $this->provider;
    }

    public function setProvider(?Provider $provider): self
    {
        $this->provider = $provider;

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


    public function getLigneBudgetaire(): ?OptionBudget
    {
        return $this->ligneBudgetaire;
    }

    public function setLigneBudgetaire(?OptionBudget $ligneBudgetaire): self
    {
        $this->ligneBudgetaire = $ligneBudgetaire;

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
     * @return Collection<int, InvoiceCo>
     */
    public function getFactures(): Collection
    {
        return $this->factures;
    }

    public function addFacture(InvoiceCo $facture): self
    {
        if (!$this->factures->contains($facture)) {
            $this->factures[] = $facture;
            $facture->setProviderContract($this);
        }

        return $this;
    }

    public function removeFacture(InvoiceCo $facture): self
    {
        if ($this->factures->removeElement($facture)) {
            // set the owning side to null (unless already changed)
            if ($facture->getProviderContract() === $this) {
                $facture->setProviderContract(null);
            }
        }

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'contract/';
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

    public function getDateValid(): ?\DateTimeInterface
    {
        return $this->dateValid;
    }

    public function setDateValid(?\DateTimeInterface $dateValid): self
    {
        $this->dateValid = $dateValid;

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
            $invoiceCoOwner->setProviderContract($this);
        }

        return $this;
    }

    public function removeInvoiceCoOwner(InvoiceCoOwner $invoiceCoOwner): self
    {
        if ($this->invoiceCoOwners->removeElement($invoiceCoOwner)) {
            // set the owning side to null (unless already changed)
            if ($invoiceCoOwner->getProviderContract() === $this) {
                $invoiceCoOwner->setProviderContract(null);
            }
        }

        return $this;
    }
}
