<?php

namespace App\Entity\Admin;

use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Billing\Transaction;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Admin\BillRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=BillRepository::class)
 */
class Bill
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    const ETAT = [
        'ATTENTE' => 'ATTENTE',
        'EN COURS' => 'EN COURS',
        'SOLDE' => 'SOLDE',
        'IMPAYE' => 'IMPAYE',
    ];
    const TYPE = [
        'ABONNEMENT' => 'ABONNEMENT',
        'REABONNEMENT' => 'REABONNEMENT'
    ];
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"bill"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"bill","payment","subscription"})
     */
    private $etat = Bill::ETAT['ATTENTE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"bill","subscription","payment"})
     */
    private $type;

    /**
     * @ORM\Column(type="date")
     * @Groups({"bill","subscription","payment"})
     */
    private $date;

    /**
     * @ORM\Column(type="date")
     * @Groups({"bill","subscription"})
     */
    private $echeance;

    /**
     * @ORM\Column(type="float")
     * @Groups({"bill","subscription", "agency","payment"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"bill","subscription","payment"})
     */
    private $montantHt = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"bill","subscription","payment"})
     */
    private $montantTva = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"bill","subscription","payment"})
     */
    private $montantRemise = 0;

    /**
     * @ORM\OneToOne(targetEntity=Subscription::class, mappedBy="bill", cascade={"persist", "remove"})
     * @Groups({"bill"})
     */
    private $subscription;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="bills")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"bill","payment"})
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=PaymentBill::class, mappedBy="bill", cascade={"remove"})
     * @Groups({"bill"})
     */
    private $payments;

    /**
     * @ORM\OneToMany(targetEntity=OptionBill::class, mappedBy="bill")
     * @Groups({"bill","subscription","payment"})
     */
    private $options;

    /**
     * @ORM\OneToMany(targetEntity=Transaction::class, mappedBy="bill")
     */
    private $transactions;

    public function __construct()
    {
        $this->payments = new ArrayCollection();
        $this->options = new ArrayCollection();
        $this->transactions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getSubscription(): ?Subscription
    {
        return $this->subscription;
    }

    public function setSubscription(?Subscription $subscription): self
    {
        // unset the owning side of the relation if necessary
        if ($subscription === null && $this->subscription !== null) {
            $this->subscription->setBill(null);
        }

        // set the owning side of the relation if necessary
        if ($subscription !== null && $subscription->getBill() !== $this) {
            $subscription->setBill($this);
        }

        $this->subscription = $subscription;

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
     * @return Collection|OptionBill[]
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionBill $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setBill($this);
        }

        return $this;
    }

    public function removeOption(OptionBill $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getBill() === $this) {
                $option->setBill(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|PaymentBill[]
     */
    public function getPayments(): Collection
    {
        return $this->payments;
    }

    public function addPayment(PaymentBill $payment): self
    {
        if (!$this->payments->contains($payment)) {
            $this->payments[] = $payment;
            $payment->setBill($this);
        }      
        return $this;
    }

    public function removePayment(PaymentBill $payment): self
    {
        if ($this->payments->removeElement($payment)) {
            // set the owning side to null (unless already changed)
            if ($payment->getBill() === $this) {
                $payment->setBill(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"subscription", "bill", "agency","payment"})
     */
    public function getPaye(): float
    {
        $paye = 0;
        /** @var PaymentBill $payment */
        foreach ($this->payments as $payment) {
            if ($payment->getEtat() === PaymentBill::ETAT['VALIDE']) {
                $paye = $paye + $payment->getMontant();
            }
        }
        return $paye;
    }

    /**
     * @Groups({"subscription", "bill", "agency","payment"})
     */
    public function getImpaye(): float
    {
        $impaye = $this->montant - $this->getPaye();
        return $impaye;
    }

    /**
     * @Groups({"bill"})
     */
    public function getStatut(): bool
    {
        $statut = false;
        foreach ($this->transactions as $transaction) {
            if($transaction->getStatus() === Transaction::STATUS['PROCESSING']){
                $statut = true;
            }
        }
        return $statut;
    }

    /**
     * @Groups({"bill","payment"})
     */
    public function getLibelle()
    {
        return "Facture ". strtolower($this->type) ." de ". $this->getAgency()->getNom()." du ".$this->date->format('Y-m-d')." au ".$this->echeance->format('Y-m-d');
    }

    /**
     * @return Collection<int, Transaction>
     */
    public function getTransactions(): Collection
    {
        return $this->transactions;
    }

    public function addTransaction(Transaction $transaction): self
    {
        if (!$this->transactions->contains($transaction)) {
            $this->transactions[] = $transaction;
            $transaction->setBill($this);
        }

        return $this;
    }

    public function removeTransaction(Transaction $transaction): self
    {
        if ($this->transactions->removeElement($transaction)) {
            // set the owning side to null (unless already changed)
            if ($transaction->getBill() === $this) {
                $transaction->setBill(null);
            }
        }

        return $this;
    }

}
