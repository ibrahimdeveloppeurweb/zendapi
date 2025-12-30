<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\WalletRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @ORM\Entity(repositoryClass=WalletRepository::class)
 */
class Wallet
{
    // use QrCodeTrait;
    use EntityTrait;
    use UserObjectTrait;
    const TYPE = [
        'AGENCY' => 'AGENCY',
        'OWNER' => 'OWNER',
        'TENANT' => 'TENANT',
        'CUSTOMER' => 'CUSTOMER',
        'HOUSE' => 'HOUSE',
        'CONTRACT' => 'CONTRACT'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $type;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $solde = 0;

    /**
     * Caution de loyer encaisser
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $caution = 0;

    /**
     * Commission de loyer encaisser pour l agnce ou le loyer encaiser pour le proprietaire
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $loyer = 0;

    /**
     * Commission de loyer encaisser pour l agnce ou le loyer encaiser pour le proprietaire
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $commission = 0;

    /**
     * Retrait d'argent sur le wallet du proprietaire
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $withdrawll = 0;

    /**
     * Depot d'argent sur le wallet du proprietaire
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $deposit = 0;

    /**
     * Penalite encaisser
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $penalite = 0;

    /**
     * caution CIE /SODECI
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $cieSodeci = 0;

    /**
     * timbre fiscaux
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $timbre = 0;

    /**
     * Impot sur commission
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $impotCommission = 0;

    /**
     * timbre fiscaux
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $honoraire = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $droitEnregistrement = 0;

    /**
     * frais d ouverture de dossier
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $fraisDossierLocation = 0;

    /**
     * frais d assurance de 
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $fraisAssurance = 0;

    /**
     * autre entre d argent
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $autre = 0;


    /**
     * approvisionnement
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $supply = 0;

    /**
     * depense
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"wallet","agency", "tenant", "owner", "customer"})
     */
    private $spent = 0;

    /**
     * @ORM\OneToOne(targetEntity=Tenant::class, inversedBy="wallet", cascade={"persist", "remove"})
     * @Groups({"wallet","tenant"})
     */
    private $tenant;

    /**
     * @ORM\OneToOne(targetEntity=Owner::class, inversedBy="wallet", cascade={"persist", "remove"})
     * @Groups({"wallet","owner"})
     */
    private $owner;

    /**
     * @ORM\OneToOne(targetEntity=Customer::class, inversedBy="wallet", cascade={"persist", "remove"})
     * @Groups({"wallet","customer"})
     */
    private $customer;

    /**
     * @ORM\OneToOne(targetEntity=Agency::class, inversedBy="wallet", cascade={"persist", "remove"})
     * @Groups({"wallet","customer"})
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=OptionWallet::class, mappedBy="wallet", orphanRemoval=true)
     */
    private $options;

    /**
     * @ORM\OneToOne(targetEntity=House::class, inversedBy="wallet", cascade={"persist", "remove"})
     */
    private $house;

    /**
     * @ORM\OneToOne(targetEntity=Contract::class, inversedBy="wallet", cascade={"persist", "remove"})
     */
    private $contract;

    /**
     * @ORM\OneToOne(targetEntity=GroupedContract::class, mappedBy="wallet", cascade={"persist", "remove"})
     */
    private $groupedContract;

    public function __construct()
    {
        $this->options = new ArrayCollection();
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

    public function getSolde(): ?float
    {
        return $this->solde;
    }

    public function setSolde(?float $solde): self
    {
        $this->solde = $solde;

        return $this;
    }

    public function getCaution(): ?float
    {
        return $this->caution;
    }

    public function setCaution(?float $caution): self
    {
        $this->caution = $caution;

        return $this;
    }

    public function getSupply(): ?float
    {
        return $this->supply;
    }

    public function setSupply(?float $supply): self
    {
        $this->supply = $supply;

        return $this;
    }

    public function getLoyer(): ?float
    {
        return $this->loyer;
    }

    public function setLoyer(?float $loyer): self
    {
        $this->loyer = $loyer;

        return $this;
    }

    public function getCommission(): ?float
    {
        return $this->commission;
    }

    public function setCommission(?float $commission): self
    {
        $this->commission = $commission;

        return $this;
    }

    public function getWithdrawll(): ?float
    {
        return $this->withdrawll;
    }

    public function setWithdrawll(?float $withdrawll): self
    {
        $this->withdrawll = $withdrawll;

        return $this;
    }

    public function getDeposit(): ?float
    {
        return $this->deposit;
    }

    public function setDeposit(?float $deposit): self
    {
        $this->deposit = $deposit;

        return $this;
    }

    public function getPenalite(): ?float
    {
        return $this->penalite;
    }

    public function setPenalite(?float $penalite): self
    {
        $this->penalite = $penalite;

        return $this;
    }

    public function getCieSodeci(): ?float
    {
        return $this->cieSodeci;
    }

    public function setCieSodeci(?float $cieSodeci): self
    {
        $this->cieSodeci = $cieSodeci;

        return $this;
    }

    public function getTimbre(): ?float
    {
        return $this->timbre;
    }

    public function setTimbre(?float $timbre): self
    {
        $this->timbre = $timbre;

        return $this;
    }

    public function getImpotCommission(): ?float
    {
        return $this->impotCommission;
    }

    public function setImpotCommission(?float $impotCommission): self
    {
        $this->impotCommission = $impotCommission;

        return $this;
    }

    public function getHonoraire(): ?float
    {
        return $this->honoraire;
    }

    public function setHonoraire(?float $honoraire): self
    {
        $this->honoraire = $honoraire;

        return $this;
    }

    public function getDroitEnregistrement(): ?float
    {
        return $this->droitEnregistrement;
    }

    public function setDroitEnregistrement(?float $droitEnregistrement): self
    {
        $this->droitEnregistrement = $droitEnregistrement;

        return $this;
    }

    public function getFraisDossierLocation(): ?float
    {
        return $this->fraisDossierLocation;
    }

    public function setFraisDossierLocation(?float $fraisDossierLocation): self
    {
        $this->fraisDossierLocation = $fraisDossierLocation;

        return $this;
    }

    public function getFraisAssurance(): ?float
    {
        return $this->fraisAssurance;
    }

    public function setFraisAssurance(?float $fraisAssurance): self
    {
        $this->fraisAssurance = $fraisAssurance;

        return $this;
    }

    public function getAutre(): ?float
    {
        return $this->autre;
    }

    public function setAutre(?float $autre): self
    {
        $this->autre = $autre;

        return $this;
    }

    public function getSpent(): ?float
    {
        return $this->spent;
    }

    public function setSpent(?float $spent): self
    {
        $this->spent = $spent;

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

    public function getOwner(): ?Owner
    {
        return $this->owner;
    }

    public function setOwner(?Owner $owner): self
    {
        $this->owner = $owner;

        return $this;
    }

    public function getCustomer(): ?Customer
    {
        return $this->customer;
    }

    public function setCustomer(?Customer $customer): self
    {
        $this->customer = $customer;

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
     * @return Collection<int, OptionWallet>
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionWallet $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setWallet($this);
        }

        return $this;
    }

    public function removeOption(OptionWallet $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getWallet() === $this) {
                $option->setWallet(null);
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

    public function getContract(): ?Contract
    {
        return $this->contract;
    }

    public function setContract(?Contract $contract): self
    {
        $this->contract = $contract;

        return $this;
    }

    public function getGroupedContract(): ?GroupedContract
    {
        return $this->groupedContract;
    }

    public function setGroupedContract(?GroupedContract $groupedContract): self
    {
        // unset the owning side of the relation if necessary
        if ($groupedContract === null && $this->groupedContract !== null) {
            $this->groupedContract->setWallet(null);
        }

        // set the owning side of the relation if necessary
        if ($groupedContract !== null && $groupedContract->getWallet() !== $this) {
            $groupedContract->setWallet($this);
        }

        $this->groupedContract = $groupedContract;

        return $this;
    }
}
