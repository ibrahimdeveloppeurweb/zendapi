<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\Wallet;
use App\Traits\UserObjectTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\OptionWalletRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionWalletRepository::class)
 */
class OptionWallet
{
    use EntityTrait;
    use UserObjectTrait;
    const TYPE = [
        'LOYER' => 'LOYER',
        'COMMISION_LOYER' => 'COMMISSION_LOYER',
        'TVA_COMMISSION' => 'TVA_COMMISSION',
        'CAUTION' => 'CAUTION',
        'PENALITE' => 'PENALITE',
        'DEPENSE' => 'DEPENSE',
        'CIE_SODECI' => 'CIE_SODECI',
        'HONORAIRE' => 'HONORAIRE',
        'TIMBRE' => 'TIMBRE',
        'DROITS_ENREGISTREMENT' => 'DROITS_ENREGISTREMENT',
        'FRAIS_DOSSIER' => 'FRAIS_DOSSIER',
        'FRAIS_ASSURANCE' => 'FRAIS_ASSURANCE',
        'AUTRE' => 'AUTRE',
        'APPROVISSIONNEMENT' => 'APPROVISSIONNEMENT',
        'RETRAIT' => 'RETRAIT',
        'DEPOT' => 'DEPOT',
    ];
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"opt","wallet"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"opt","wallet"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"opt","wallet"})
     */
    private $type;

    /**
     * date de confirmation de l operation dans la treso
     * @ORM\Column(type="date")
     * @Groups({"opt","wallet"})
     */
    private $date;

    /**
     * date de l'operation
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $dateO;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $debit = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $credit = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"opt","wallet"})
     */
    private $soldeOld = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $soldeNew = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"opt","wallet"})
     */
    private $soldeOldParent = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $soldeNewParent = 0;

    /**
     * Caution de loyer encaisser
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $caution = 0;

    /**
     * Commission de loyer encaisser pour l agnce ou le loyer encaiser pour le proprietaire
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $loyer = 0;

    /**
     * Retrait d'argent sur le wallet du proprietaire
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $withdrawll = 0;

    /**
     * Depot d'argent sur le wallet du proprietaire
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $deposit = 0;

    /**
     * Commission de loyer encaisser pour l agnce ou le loyer encaiser pour le proprietaire
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $commission = 0;

    /**
     * Penalite encaisser
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $penalite = 0;

    /**
     * caution CIE /SODECI
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $cieSodeci = 0;

    /**
     * timbre fiscaux
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $timbre = 0;

    /**
     * Impot sur commission
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $impotCommission = 0;

    /**
     * timbre fiscaux
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $honoraire = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $droitEnregistrement = 0;

    /**
     * frais d ouverture de dossier
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $fraisDossierLocation = 0;

    /**
     * frais d assurance de 
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $fraisAssurance = 0;

    /**
     * autre entre d argent
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $autre = 0;

      /**
     * approvisionnement du portefeuille
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $supply = 0;

    /**
     * les depense lie a l agence ou le proprio
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"opt","wallet"})
     */
    private $spent = 0;

    /**
     * @ORM\ManyToOne(targetEntity=Wallet::class, inversedBy="options")
     * @ORM\JoinColumn(nullable=false)
     */
    private $wallet;

    /**
     * @ORM\ManyToOne(targetEntity=Invoice::class, inversedBy="wallets")
     */
    private $invoice;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionWallets")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Payment::class, inversedBy="wallets")
     */
    private $payment;

    /**
     * @ORM\ManyToOne(targetEntity=InvoiceCommission::class, inversedBy="wallet")
     */
    private $invoiceCommission;

    /**
     * @ORM\ManyToOne(targetEntity=Treasury::class, inversedBy="wallets")
     */
    private $treasury;

    /**
     * @ORM\OneToMany(targetEntity=Withdrawll::class, mappedBy="optionWallet")
     */
    private $withdrawlls;

    /**
     * @ORM\OneToMany(targetEntity=Deposit::class, mappedBy="optionWallet")
     */
    private $deposits;

    /**
     * @ORM\ManyToOne(targetEntity=House::class, inversedBy="optionWallets")
     * @ORM\JoinColumn(nullable=true)
     */
    private $house;

    /**
     * @ORM\ManyToOne(targetEntity=RenewPayment::class, inversedBy="wallets")
     */
    private $renewPayment; 

    public function __construct()
    {
        $this->withdrawlls = new ArrayCollection();
        $this->deposits = new ArrayCollection();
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

    public function getDateO(): ?\DateTimeInterface
    {
        return $this->dateO;
    }

    public function setDateO(?\DateTimeInterface $dateO): self
    {
        $this->dateO = $dateO;

        return $this;
    }

    public function getDebit(): ?float
    {
        return $this->debit;
    }

    public function setDebit(?float $debit): self
    {
        $this->debit = $debit;

        return $this;
    }

    public function getCredit(): ?float
    {
        return $this->credit;
    }

    public function setCredit(?float $credit): self
    {
        $this->credit = $credit;

        return $this;
    }

    public function getSoldeOld(): ?float
    {
        return $this->soldeOld;
    }

    public function setSoldeOld(float $soldeOld): self
    {
        $this->soldeOld = $soldeOld;

        return $this;
    }

    public function getSoldeNew(): ?float
    {
        return $this->soldeNew;
    }

    public function setSoldeNew(?float $soldeNew): self
    {
        $this->soldeNew = $soldeNew;

        return $this;
    }

    public function getSoldeOldParent(): ?float
    {
        return $this->soldeOldParent;
    }

    public function setSoldeOldParent(float $soldeOldParent): self
    {
        $this->soldeOldParent = $soldeOldParent;

        return $this;
    }

    public function getSoldeNewParent(): ?float
    {
        return $this->soldeNewParent;
    }

    public function setSoldeNewParent(?float $soldeNewParent): self
    {
        $this->soldeNewParent = $soldeNewParent;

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

    public function getLoyer(): ?float
    {
        return $this->loyer;
    }

    public function setLoyer(?float $loyer): self
    {
        $this->loyer = $loyer;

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

    public function getCommission(): ?float
    {
        return $this->commission;
    }

    public function setCommission(?float $commission): self
    {
        $this->commission = $commission;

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

    public function getSpent(): ?float
    {
        return $this->spent;
    }

    public function setSpent(?float $spent): self
    {
        $this->spent = $spent;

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

    public function getSupply(): ?float
    {
        return $this->supply;
    }
    
    public function setSupply(?float $supply): self
    {
        $this->supply = $supply;
    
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

    public function getWallet(): ?Wallet
    {
        return $this->wallet;
    }

    public function setWallet(?Wallet $wallet): self
    {
        $this->wallet = $wallet;

        return $this;
    }

    public function getInvoice(): ?Invoice
    {
        return $this->invoice;
    }

    public function setInvoice(?Invoice $invoice): self
    {
        $this->invoice = $invoice;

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

    public function getPayment(): ?Payment
    {
        return $this->payment;
    }

    public function setPayment(?Payment $payment): self
    {
        $this->payment = $payment;

        return $this;
    }

    public function getInvoiceCommission(): ?InvoiceCommission
    {
        return $this->invoiceCommission;
    }

    public function setInvoiceCommission(?InvoiceCommission $invoiceCommission): self
    {
        $this->invoiceCommission = $invoiceCommission;

        return $this;
    }

    public function getTreasury(): ?Treasury
    {
        return $this->treasury;
    }

    public function setTreasury(?Treasury $treasury): self
    {
        $this->treasury = $treasury;

        return $this;
    }

    /**
     * @return Collection<int, Withdrawll>
     */
    public function getWithdrawlls(): Collection
    {
        return $this->withdrawlls;
    }

    public function addWithdrawll(Withdrawll $withdrawll): self
    {
        if (!$this->withdrawlls->contains($withdrawll)) {
            $this->withdrawlls[] = $withdrawll;
            $withdrawll->setOptionWallet($this);
        }

        return $this;
    }

    public function removeWithdrawll(Withdrawll $withdrawll): self
    {
        if ($this->withdrawlls->removeElement($withdrawll)) {
            // set the owning side to null (unless already changed)
            if ($withdrawll->getOptionWallet() === $this) {
                $withdrawll->setOptionWallet(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Deposit>
     */
    public function getDeposits(): Collection
    {
        return $this->deposits;
    }

    public function addDeposit(Deposit $deposit): self
    {
        if (!$this->deposits->contains($deposit)) {
            $this->deposits[] = $deposit;
            $deposit->setOptionWallet($this);
        }

        return $this;
    }

    public function removeDeposit(Deposit $deposit): self
    {
        if ($this->deposits->removeElement($deposit)) {
            // set the owning side to null (unless already changed)
            if ($deposit->getOptionWallet() === $this) {
                $deposit->setOptionWallet(null);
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

    public function getRenewPayment(): ?RenewPayment
    {
        return $this->renewPayment;
    }

    public function setRenewPayment(?RenewPayment $renewPayment): self
    {
        $this->renewPayment = $renewPayment;

        return $this;
    }
}
