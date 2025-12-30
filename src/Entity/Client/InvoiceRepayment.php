<?php

namespace App\Entity\Client;


use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Repository\Client\InvoiceRepaymentRepository;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=InvoiceRepaymentRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class InvoiceRepayment
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;    
    const ETAT = [
        'IMPAYE' => 'IMPAYE',
        'ATTENTE' => 'ATTENTE',
        'EN COURS' => 'EN COURS',
        'SOLDE' => 'SOLDE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"invoiceR","day", "paymentR", "repayment"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"invoiceR", "paymentR","day", "repayment"})
     */
    private $etat = InvoiceRepayment::ETAT['ATTENTE'];

    /**
     * @ORM\Column(type="date")
     * @Groups({"invoiceR", "paymentR", "repayment"})
     */
    private $date;

    /**
     * @ORM\Column(type="float")
     * @Groups({"invoiceR", "paymentR", "repayment"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoiceR", "paymentR","day", "repayment"})
     */
    private $montantHt = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoiceR", "paymentR", "repayment"})
     */
    private $montantTva = 0;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Client\Repayment", inversedBy="invoice", cascade={"persist", "remove"})
     * @ORM\JoinColumn(name="repayment", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"paymentR"})
     */
    private $repayment;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceOptionRepayment::class, mappedBy="invoice", cascade={"remove"})
     * @Groups({"paymentR"})
     */
    private $options;

    /**
     * @ORM\OneToMany(targetEntity=PaymentRepayment::class, mappedBy="invoice", cascade={"remove"})
     * @Groups({"repayment"})
     */
    private $payments;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="invoiceRepayments")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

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

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): self
    {
        $this->date = $date;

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

    public function getRepayment(): ?Repayment
    {
        return $this->repayment;
    }

    public function setRepayment(?Repayment $repayment): self
    {
        $this->repayment = $repayment;

        return $this;
    }

    /**
     * @Groups({"invoiceR", "paymentR"})
     */
    public function getPaye(): float
    {
        $paye = 0;
        /** @var PaymentRepayment[] $payments */
        foreach ($this->payments as $payment) {
            if ($payment->getEtat() === PaymentRepayment::ETAT['VALIDE']) {
                $paye = $paye + $payment->getMontant();
            }
        }
        return $paye;
    }

    /**
     * @Groups({"invoiceR","repayment", "paymentR"})
     */
    public function getImpaye(): float
    {
        $impaye = $this->montant - $this->getPaye();
        return $impaye;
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
     * @return Collection|InvoiceOptionRepayment[]
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(InvoiceOptionRepayment $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setInvoice($this);
        }

        return $this;
    }

    public function removeOption(InvoiceOptionRepayment $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getInvoice() === $this) {
                $option->setInvoice(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|PaymentRepayment[]
     */
    public function getPayments(): Collection
    {
        return $this->payments;
    }

    public function addPayment(PaymentRepayment $payment): self
    {
        if (!$this->payments->contains($payment)) {
            $this->payments[] = $payment;
            $payment->setInvoice($this);
        }      
        return $this;
    }

    public function removePayment(PaymentRepayment $payment): self
    {
        if ($this->payments->removeElement($payment)) {
            // set the owning side to null (unless already changed)
            if ($payment->getInvoice() === $this) {
                $payment->setInvoice(null);
            }
        }

        return $this;
    }
}
