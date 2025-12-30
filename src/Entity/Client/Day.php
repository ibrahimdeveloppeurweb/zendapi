<?php

namespace App\Entity\Client;

use App\Entity\Admin\User;
use App\Traits\EntityTrait;
use App\Helpers\DateHelper;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\PaymentFunding;
use App\Entity\Client\PaymentCustomer;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Entity\Client\PaymentRepayment;
use App\Repository\Client\DayRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=DayRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Day
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    const ETAT = [
        'CLOT' => 'CLOT',
        'ACTIF' => 'ACTIF'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"day","treasury","fund"})
     */
    private $id;

    /**
     * @ORM\Column(type="date")
     * @Groups({"day","treasury","fund"})
     */
    private $date;

    /**
     * @ORM\Column(type="date", nullable="true")
     * @Groups({"day","treasury","fund"})
     */
    private $dateF;

    /**
     * @ORM\Column(type="float")
     * @Groups({"day","treasury","fund"})
     */
    private $soldeI = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"day","treasury","fund"})
     */
    private $soldeF = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"day","treasury","fund"})
     */
    private $recette = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"day","treasury","fund"})
     */
    private $depense = 0;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"day","treasury","fund"})
     */
    private $etat = Day::ETAT['ACTIF'];

    /**
     * @ORM\ManyToOne(targetEntity=Treasury::class, inversedBy="days")
     * @ORM\JoinColumn(name="treasury", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"day"})
     */
    private $treasury;

    /**
     * @ORM\OneToMany(targetEntity=Supply::class, mappedBy="dayR", cascade={"remove"})
     * @Groups({"day"})
     */
    private $supplies;

    /**
     * @ORM\OneToMany(targetEntity=Payment::class, mappedBy="day", cascade={"remove"})
     * @Groups({"day"})
     */
    private $payments;

    /**
     * Représente le paiement des clients
     * @ORM\OneToMany(targetEntity=PaymentCustomer::class, mappedBy="day", cascade={"remove"})
     * @Groups({"day"})
     */
    private $customers;

    /**
     * Représente le paiement des financements
     * @ORM\OneToMany(targetEntity=PaymentFunding::class, mappedBy="day", cascade={"remove"})
     * @Groups({"day"})
     */
    private $fundings;

    /**
     * Représente le paiement des reversements
     * @ORM\OneToMany(targetEntity=PaymentRepayment::class, mappedBy="day", cascade={"remove"})
     * @Groups({"day"})
     */
    private $repayments;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="days")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=FundRequest::class, mappedBy="day", cascade={"remove"})
     * @Groups({"day"})
     */
    private $fundRequests;

    /**
     * @ORM\OneToMany(targetEntity=Spent::class, mappedBy="day", cascade={"remove"})
     * @Groups({"day"})
     */
    private $spents;

    /**
     * @ORM\OneToMany(targetEntity=Withdrawll::class, mappedBy="day", cascade={"remove"})
     * @Groups({"day"})
     */
    private $withdrawlls;


    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Gedmo\Timestampable(on="create")
     * @Groups({"day", "treasury"})
     */
    private $endAt;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\User")
     */
    private $endBy;

    /**     
     * @ORM\OneToMany(targetEntity=Supply::class, mappedBy="dayR", cascade={"remove"})
     * @Groups({"day"})
     */
    private $suppliesR;

    /**
     * @ORM\OneToMany(targetEntity=Deposit::class, mappedBy="day")
     */
    private $deposits;

    /**
     * @ORM\OneToMany(targetEntity=RenewPayment::class, mappedBy="day")
     */
    private $renewPayments;

    public function __construct()
    {
        $this->spents = new ArrayCollection();
        $this->supplies = new ArrayCollection();
        $this->payments = new ArrayCollection();
        $this->fundRequests = new ArrayCollection();
        $this->customers = new ArrayCollection();
        $this->fundings = new ArrayCollection();
        $this->repayments = new ArrayCollection();
        $this->suppliesR = new ArrayCollection();
        $this->withdrawlls = new ArrayCollection();
        $this->deposits = new ArrayCollection();
        $this->renewPayments = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getDateF(): ?\DateTimeInterface
    {
        return $this->dateF;
    }

    public function setDateF(\DateTimeInterface $dateF): self
    {
        $this->dateF = $dateF;

        return $this;
    }

    public function getSoldeI(): ?float
    {
        return $this->soldeI;
    }

    public function setSoldeI(float $soldeI): self
    {
        $this->soldeI = $soldeI;

        return $this;
    }

    public function getSoldeF(): ?float
    {
        return $this->soldeF;
    }

    public function setSoldeF(float $soldeF): self
    {
        $this->soldeF = $soldeF;

        return $this;
    }

    public function getRecette(): ?float
    {
        return $this->recette;
    }

    public function setRecette(float $recette): self
    {
        $this->recette = $recette;

        return $this;
    }

    public function getDepense(): ?float
    {
        return $this->depense;
    }

    public function setDepense(float $depense): self
    {
        $this->depense = $depense;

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
     * @return Collection|Supply[]
     */
    public function getSupplies(): Collection
    {
        return $this->supplies;
    }

    public function addSupply(Supply $supply): self
    {
        if (!$this->supplies->contains($supply)) {
            $this->supplies[] = $supply;
            $supply->setDay($this);
        }

        return $this;
    }

    public function removeSupply(Supply $supply): self
    {
        if ($this->supplies->removeElement($supply)) {
            // set the owning side to null (unless already changed)
            if ($supply->getDay() === $this) {
                $supply->setDay(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Payment[]
     */
    public function getPayments(): Collection
    {
        return $this->payments;
    }

    public function addPayment(Payment $payment): self
    {
        if (!$this->payments->contains($payment)) {
            $this->payments[] = $payment;
            $payment->setDay($this);
        }

        return $this;
    }

    public function removePayment(Payment $payment): self
    {
        if ($this->payments->removeElement($payment)) {
            // set the owning side to null (unless already changed)
            if ($payment->getDay() === $this) {
                $payment->setDay(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|PaymentRepayment[]
     */
    public function getRepayments(): Collection
    {
        return $this->repayments;
    }

    public function addRepayment(PaymentRepayment $repayment): self
    {
        if (!$this->repayments->contains($repayment)) {
            $this->repayments[] = $repayment;
            $repayment->setDay($this);
        }

        return $this;
    }

    public function removeRepayment(PaymentRepayment $repayment): self
    {
        if ($this->repayments->removeElement($repayment)) {
            // set the owning side to null (unless already changed)
            if ($repayment->getDay() === $this) {
                $repayment->setDay(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|PaymentCustomer[]
     */
    public function getCustomers(): Collection
    {
        return $this->customers;
    }

    public function addCustomer(PaymentCustomer $customer): self
    {
        if (!$this->customers->contains($customer)) {
            $this->customers[] = $customer;
            $customer->setDay($this);
        }

        return $this;
    }

    public function removeCustomer(PaymentCustomer $customer): self
    {
        if ($this->customers->removeElement($customer)) {
            // set the owning side to null (unless already changed)
            if ($customer->getDay() === $this) {
                $customer->setDay(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|PaymentFunding[]
     */
    public function getFundings(): Collection
    {
        return $this->fundings;
    }

    public function addFunding(PaymentFunding $funding): self
    {
        if (!$this->fundings->contains($funding)) {
            $this->fundings[] = $funding;
            $funding->setDay($this);
        }

        return $this;
    }

    public function removeFunding(PaymentFunding $funding): self
    {
        if ($this->fundings->removeElement($funding)) {
            // set the owning side to null (unless already changed)
            if ($funding->getDay() === $this) {
                $funding->setDay(null);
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

    /**
     * @return Collection|FundRequest[]
     */
    public function getFundRequests(): Collection
    {
        return $this->fundRequests;
    }

    public function addFundRequest(FundRequest $fundRequest): self
    {
        if (!$this->fundRequests->contains($fundRequest)) {
            $this->fundRequests[] = $fundRequest;
            $fundRequest->setDay($this);
        }

        return $this;
    }

    public function removeFundRequest(FundRequest $fundRequest): self
    {
        if ($this->fundRequests->removeElement($fundRequest)) {
            // set the owning side to null (unless already changed)
            if ($fundRequest->getDay() === $this) {
                $fundRequest->setDay(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Spent[]
     */
    public function getSpents(): Collection
    {
        return $this->spents;
    }

    public function addSpent(Spent $spent): self
    {
        if (!$this->spents->contains($spent)) {
            $this->spents[] = $spent;
            $spent->setDay($this);
        }

        return $this;
    }

    public function removeSpent(Spent $spent): self
    {
        if ($this->spents->removeElement($spent)) {
            // set the owning side to null (unless already changed)
            if ($spent->getDay() === $this) {
                $spent->setDay(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Withdrawll[]
     */
    public function getWithdrawlls(): Collection
    {
        return $this->withdrawlls;
    }

    public function addWithdrawll(Withdrawll $withdrawll): self
    {
        if (!$this->withdrawlls->contains($withdrawll)) {
            $this->withdrawlls[] = $withdrawll;
            $withdrawll->setDay($this);
        }

        return $this;
    }

    public function removeWithdrawll(Withdrawll $withdrawll): self
    {
        if ($this->withdrawlls->removeElement($withdrawll)) {
            // set the owning side to null (unless already changed)
            if ($withdrawll->getDay() === $this) {
                $withdrawll->setDay(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"day", "treasury"})
     */
    public function getSolde(): float
    {
        $solde = $this->soldeI;
        /** @var Payment[] $payments */
        foreach ($this->payments as $payment) {
            $solde += $payment->getMontant();
        }
        /** @var PaymentCustomer[] $customers */
        foreach ($this->customers as $payment) {
            $solde += $payment->getMontant();
        }
        /** @var Supply[] $supplies */
        foreach ($this->supplies as $supply) {
            $solde += $supply->getMontant();
        }
        return $solde;
    }

    /**
     * @Groups({"day", "treasury"})
     */
    public function getLibelle(): string
    {
        $text = $this->getTreasury()->getType() === 'CAISSE' ? "Journée du " : "Rapprochement bancaire du ";
        $libelle = $text . $this->date->format('d') . " " . DateHelper::MONTH_YEAR($this->date);
        return $libelle;
    }

    public function getEndAt(): ?\DateTimeInterface
    {
        return $this->endAt;
    }

    public function setEndAt(\DateTimeInterface $endAt): self
    {
        $this->endAt = $endAt;

        return $this;
    }

    public function getEndBy(): ?User
    {
        return $this->endBy;
    }

    /**
     * @Groups({"day", "treasury"})
     */
    public function getEnd(): ?string
    {
        return $this->endBy ? $this->getEndBy()->getLibelle() : null;
    }

    public function setEndBy(?User $endBy): self
    {
        $this->endBy = $endBy;

        return $this;
    }

    /**
     * @return Collection<int, Supply>
     */
    public function getSuppliesR(): Collection
    {
        return $this->suppliesR;
    }

    public function addSuppliesR(Supply $suppliesR): self
    {
        if (!$this->suppliesR->contains($suppliesR)) {
            $this->suppliesR[] = $suppliesR;
            $suppliesR->setDayR($this);
        }

        return $this;
    }

    public function removeSuppliesR(Supply $suppliesR): self
    {
        if ($this->suppliesR->removeElement($suppliesR)) {
            // set the owning side to null (unless already changed)
            if ($suppliesR->getDayR() === $this) {
                $suppliesR->setDayR(null);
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
            $deposit->setDay($this);
        }

        return $this;
    }

    public function removeDeposit(Deposit $deposit): self
    {
        if ($this->deposits->removeElement($deposit)) {
            // set the owning side to null (unless already changed)
            if ($deposit->getDay() === $this) {
                $deposit->setDay(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, RenewPayment>
     */
    public function getRenewPayments(): Collection
    {
        return $this->renewPayments;
    }

    public function addRenewPayment(RenewPayment $renewPayment): self
    {
        if (!$this->renewPayments->contains($renewPayment)) {
            $this->renewPayments[] = $renewPayment;
            $renewPayment->setDay($this);
        }

        return $this;
    }

    public function removeRenewPayment(RenewPayment $renewPayment): self
    {
        if ($this->renewPayments->removeElement($renewPayment)) {
            // set the owning side to null (unless already changed)
            if ($renewPayment->getDay() === $this) {
                $renewPayment->setDay(null);
            }
        }

        return $this;
    }
}
