<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\Owner;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\OptionFunding;
use App\Entity\Client\FolderCustomer;
use App\Entity\Client\OptionRepayment;
use App\Entity\Client\PaymentCustomer;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\RepaymentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=RepaymentRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Repayment
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'VALIDE' => 'VALIDE',
        'INVALIDE' => 'INVALIDE',
        'REJETE' => 'REJETE'
    ];
    const TYPE = [
        'VENTE' => 'VENTE',
        'LOCATION' => 'LOCATION'
    ];
    const FILTRE = [
        'LOYER' => 'LOYER',
        'PAIEMENT' => 'PAIEMENT'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"repayment"})
     */
    private $type;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"repayment"})
     */
    private $filtre;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"repayment"})
     */
    private $dateD;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"repayment"})
     */
    private $dateF;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"repayment"})
     */
    private $etat = Repayment::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $montantHt = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $montantTva = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $caution = 0;


    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $montantFunding = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $montantSpent = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $montantRemise = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $aReverser = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $commission = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $impot = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $prcImpot = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $prcTva = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $loyer = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $verse = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $prcCom = 0;

    /**
     * @ORM\OneToMany(targetEntity=OptionRepayment::class, mappedBy="repayment", cascade={"remove"})
     * @Groups({"repayment"})
     */
    private $options;

    /**
     * @ORM\OneToMany(targetEntity=OptionFunding::class, mappedBy="repayment")
     * @Groups({"repayment"})
     */
    private $optionFundings;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\FolderCustomer", inversedBy="repayments")
     * @ORM\JoinColumn(name="folder", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"repayment"})
     */
    private $folder;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Owner", inversedBy="repayments")
     * @ORM\JoinColumn(name="owner", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"repayment","paymentR"})
     */
    private $owner;

    /**
     * @ORM\OneToMany(targetEntity=PaymentCustomer::class, mappedBy="repayment")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"repayment"})
     */
    private $paymentCustomers;

    /**
     * @ORM\OneToMany(targetEntity=OptionInvoiceRepayment::class, mappedBy="repayment")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"repayment"})
     */
    private $optionInvoiceRepayments;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Client\InvoiceRepayment", mappedBy="repayment", cascade={"persist", "remove"})
     * @Groups({"repayment"})
     */
    private $invoice;

    /**
     * @ORM\ManyToOne(targetEntity=House::class, inversedBy="repayments")
     * @ORM\JoinColumn(name="house", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"repayment"})
     */
    private $house;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="repayments")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=Spent::class, mappedBy="repayment")
     * @Groups({"repayment"})
     */
    private $spents;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"repayment"})
     */
    private $comment;

    /**
     * @ORM\OneToMany(targetEntity=ImpotFoncierRepayment::class, mappedBy="repayment")
     * @Groups({"repayment"})
     */
    private $impotsFonciers;

    /**
     * @ORM\OneToMany(targetEntity=Withdrawll::class, mappedBy="repayment")
     * @Groups({"repayment"})
     */
    private $withdrawlls;

    public function __construct()
    {
        $this->options = new ArrayCollection();
        $this->optionFundings = new ArrayCollection();
        $this->paymentCustomers = new ArrayCollection();
        $this->optionInvoiceRepayments = new ArrayCollection();
        $this->spents = new ArrayCollection();
        $this->impotsFonciers = new ArrayCollection();
        $this->withdrawlls = new ArrayCollection();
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

    public function getFiltre(): ?string
    {
        return $this->filtre;
    }

    public function setFiltre(?string $filtre): self
    {
        $this->filtre = $filtre;

        return $this;
    }

    public function getDateD(): ?\DateTimeInterface
    {
        return $this->dateD;
    }

    public function setDateD(?\DateTimeInterface $dateD): self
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

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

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

    public function getCaution(): ?float
    {
        return $this->caution;
    }

    public function setCaution(float $caution): self
    {
        $this->caution = $caution;

        return $this;
    }

    public function getMontantFunding(): ?float
    {
        return $this->montantFunding;
    }

    public function setMontantFunding(float $montantFunding): self
    {
        $this->montantFunding = $montantFunding;

        return $this;
    }

    public function getMontantSpent(): ?float
    {
        return $this->montantSpent;
    }

    public function setMontantSpent(float $montantSpent): self
    {
        $this->montantSpent = $montantSpent;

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

    public function getAReverser(): ?float
    {
        return $this->aReverser;
    }

    public function setAReverser(float $aReverser): self
    {
        $this->aReverser = $aReverser;

        return $this;
    }

    public function getCommission(): ?float
    {
        return $this->commission;
    }

    public function setCommission(float $commission): self
    {
        $this->commission = $commission;

        return $this;
    }

    public function getImpot(): ?float
    {
        return $this->impot;
    }

    public function setImpot(float $impot): self
    {
        $this->impot = $impot;

        return $this;
    }

    public function getPrcImpot(): ?float
    {
        return $this->prcImpot;
    }

    public function setPrcImpot(float $prcImpot): self
    {
        $this->prcImpot = $prcImpot;

        return $this;
    }

    public function getPrcTva(): ?float
    {
        return $this->prcTva;
    }

    public function setPrcTva(float $prcTva): self
    {
        $this->prcTva = $prcTva;

        return $this;
    }

    public function getLoyer(): ?float
    {
        return $this->loyer;
    }

    public function setLoyer(float $loyer): self
    {
        $this->loyer = $loyer;

        return $this;
    }

    public function getVerse(): ?float
    {
        return $this->verse;
    }

    public function setVerse(float $verse): self
    {
        $this->verse = $verse;

        return $this;
    }

    public function getPrcCom(): ?float
    {
        return $this->prcCom;
    }

    public function setPrcCom(float $prcCom): self
    {
        $this->prcCom = $prcCom;

        return $this;
    }

    /**
     * @return Collection|OptionRepayment[]
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionRepayment $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setRepayment($this);
        }

        return $this;
    }

    public function removeOption(OptionRepayment $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getRepayment() === $this) {
                $option->setRepayment(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|OptionFunding[]
     */
    public function getOptionFundings(): Collection
    {
        return $this->optionFundings;
    }

    public function addOptionFunding(OptionFunding $optionFunding): self
    {
        if (!$this->optionFundings->contains($optionFunding)) {
            $this->optionFundings[] = $optionFunding;
            $optionFunding->setRepayment($this);
        }

        return $this;
    }

    public function removeOptionFunding(OptionFunding $optionFunding): self
    {
        if ($this->optionFundings->removeElement($optionFunding)) {
            // set the owning side to null (unless already changed)
            if ($optionFunding->getRepayment() === $this) {
                $optionFunding->setRepayment(null);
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

    public function getFolder(): ?FolderCustomer
    {
        return $this->folder;
    }

    public function setFolder(?FolderCustomer $folder): self
    {
        $this->folder = $folder;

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

    /**
     * @return Collection|PaymentCustomer[]
     */
    public function getPaymentCustomers(): Collection
    {
        return $this->paymentCustomers;
    }

    public function addPaymentCustomer(PaymentCustomer $paymentCustomer): self
    {
        if (!$this->paymentCustomers->contains($paymentCustomer)) {
            $this->paymentCustomers[] = $paymentCustomer;
            $paymentCustomer->setRepayment($this);
        }

        return $this;
    }

    public function removePaymentCustomer(PaymentCustomer $paymentCustomer): self
    {
        if ($this->paymentCustomers->removeElement($paymentCustomer)) {
            // set the owning side to null (unless already changed)
            if ($paymentCustomer->getRepayment() === $this) {
                $paymentCustomer->setRepayment(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"repayment"})
     */
    public function getMontantOptionFunding(): ?float
    {
        $mtn = 0;
        foreach ($this->optionFundings as $item) {
            $mtn += $item->getMensualite();
        }
        return $mtn;
    }


    public function getInvoice(): ?InvoiceRepayment
    {
        return $this->invoice;
    }

    public function setInvoice(?InvoiceRepayment $invoice): self
    {
        // unset the owning side of the relation if necessary
        if ($invoice === null && $this->invoice !== null) {
            $this->invoice->setRepayment(null);
        }
        // set the owning side of the relation if necessary
        if ($invoice !== null && $invoice->getRepayment() !== $this) {
            $invoice->setRepayment($this);
        }
        $this->invoice = $invoice;
        return $this;
    }

    /**
     * @return Collection|OptionInvoiceRepayment[]
     */
    public function getOptionInvoiceRepayments(): Collection
    {
        return $this->optionInvoiceRepayments;
    }

    public function addOptionInvoiceRepayment(OptionInvoiceRepayment $optionInvoiceRepayment): self
    {
        if (!$this->optionInvoiceRepayments->contains($optionInvoiceRepayment)) {
            $this->optionInvoiceRepayments[] = $optionInvoiceRepayment;
            $optionInvoiceRepayment->setRepayment($this);
        }

        return $this;
    }

    public function removeOptionInvoiceRepayment(OptionInvoiceRepayment $optionInvoiceRepayment): self
    {
        if ($this->optionInvoiceRepayments->removeElement($optionInvoiceRepayment)) {
            // set the owning side to null (unless already changed)
            if ($optionInvoiceRepayment->getRepayment() === $this) {
                $optionInvoiceRepayment->setRepayment(null);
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

    /**
     * Montant total des loyers ou factures déduis des commission et impot
     * @Groups({"repayment"})
     */
    public function getMontantLoyer(): float
    {
        $total = $this->loyer - ($this->commission + $this->impot);
        return $total;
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
            $spent->setRepayment($this);
        }

        return $this;
    }

    public function removeSpent(Spent $spent): self
    {
        if ($this->spents->removeElement($spent)) {
            // set the owning side to null (unless already changed)
            if ($spent->getRepayment() === $this) {
                $spent->setRepayment(null);
            }
        }

        return $this;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): self
    {
        $this->comment = $comment;

        return $this;
    }

    /**
     * @return Collection<int, ImpotFoncierRepayment>
     */
    public function getImpotsFonciers(): Collection
    {
        return $this->impotsFonciers;
    }

    public function addImpotsFoncier(ImpotFoncierRepayment $impotsFoncier): self
    {
        if (!$this->impotsFonciers->contains($impotsFoncier)) {
            $this->impotsFonciers[] = $impotsFoncier;
            $impotsFoncier->setRepayment($this);
        }
        return $this;
    }

    public function removeImpotsFoncier(ImpotFoncierRepayment $impotsFoncier): self
    {
        if ($this->impotsFonciers->removeElement($impotsFoncier)) {
            if ($impotsFoncier->getRepayment() === $this) {
                $impotsFoncier->setRepayment(null);
            }
        }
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
            $withdrawll->setRepayment($this);
        }
        return $this;
    }

    public function removeWithdrawll(Withdrawll $withdrawll): self
    {
        if ($this->withdrawlls->removeElement($withdrawll)) {
            if ($withdrawll->getRepayment() === $this) {
                $withdrawll->setRepayment(null);
            }
        }
        return $this;
    }

    /**
     * Surcharge du getCode pour inclure la période
     * @Groups({"repayment"})
     */
    public function getCode(): ?string
    {
        $moisFr = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
        ];

        $code = $this->code;

        if ($this->dateD && $this->dateF) {
            $code .= " - Période du " . $this->dateD->format('d') . " " . $moisFr[(int)$this->dateD->format('n')] . " " . $this->dateD->format('Y')
                   . " au " . $this->dateF->format('d') . " " . $moisFr[(int)$this->dateF->format('n')] . " " . $this->dateF->format('Y');
        }

        return $code;
    }
}
