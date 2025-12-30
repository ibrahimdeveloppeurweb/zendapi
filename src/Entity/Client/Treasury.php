<?php

namespace App\Entity\Client;

use App\Entity\Admin\User;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Entity\Accounting\Account;
use App\Entity\Accounting\Log;
use App\Traits\UserObjectTrait;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\FundRequest;
use App\Entity\Trustee\FundsPayment;
use App\Entity\Trustee\Trustee;
use App\Helpers\EntityHelper;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Entity\Client\PaymentPreservation;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\TreasuryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=TreasuryRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Treasury
{
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    const TYPE = [
        'CAISSE' => 'CAISSE',
        'BANQUE' => 'BANQUE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"treasury"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"treasury","day","fund","spent", "supply","funds-payment"})
     * @Searchable()
     */
    private $nom;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"treasury","supply", "day","fund","spent", "withdrawll", "deposit","funds-payment"})
     */
    private $type;

    /**
     * @ORM\Column(type="float")
     * @Groups({"treasury","spent"})
     */
    private $seuilMin = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"treasury","spent"})
     */
    private $seuilMax = 0;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"treasury", "supply"})
     */
    private $compte;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"treasury"})
     */
    private $commentaire;

    /**
     * @ORM\ManyToMany(targetEntity=User::class, inversedBy="treasuries")
     * @Groups({"treasury"})
     */
    private $validateurs;

    /**
     * @ORM\ManyToOne(targetEntity=User::class)
     * @ORM\JoinColumn(name="gerant", referencedColumnName="id", nullable=true)
     * @Groups({"treasury","supply","day","fund"})
     */
    private $gerant;

    /**
     * @ORM\OneToMany(targetEntity=Payment::class, mappedBy="treasury")
     */
    private $payments;

    /**
     * @ORM\OneToMany(targetEntity=PaymentCustomer::class, mappedBy="treasury")
     */
    private $paymentCustomers;

    /**
     * @ORM\OneToMany(targetEntity=PaymentCustomer::class, mappedBy="treasury")
     */
    private $paymentReservations;

    /**
     * @ORM\OneToMany(targetEntity=PaymentFunding::class, mappedBy="treasury")
     */
    private $paymentFundings;

    /**
     * @ORM\OneToMany(targetEntity=PaymentRepayment::class, mappedBy="treasury")
     */
    private $paymentRepayments;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="treasuries")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=Day::class, mappedBy="treasury", cascade={"remove"})
     * @Groups({"treasury"})
     */
    private $days;

    /**
     * @ORM\OneToMany(targetEntity=Supply::class, mappedBy="recepteur", cascade={"remove"})
     */
    private $suppliesR;

    /**
     * @ORM\OneToMany(targetEntity=Supply::class, mappedBy="emetteur", cascade={"remove"})
     */
    private $suppliesE;

    /**
     * @ORM\OneToMany(targetEntity=FundRequest::class, mappedBy="treasury", cascade={"remove"})
     */
    private $fundRequests;

    /**
     * @ORM\OneToMany(targetEntity=Spent::class, mappedBy="treasury", cascade={"remove"})
     */
    private $spents;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="treasuries")
     * @Groups({"treasury"})
     */
    private $trustee;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"treasury", "fund"})
     */
    private $concern = EntityHelper::CONCERN['AGENCY'];

    /**
     * @ORM\ManyToOne(targetEntity=Account::class, inversedBy="treasuries")
     * @Groups({"treasury"})
     */
    private $account;

    /**
     * @ORM\ManyToOne(targetEntity=Log::class, inversedBy="treasuries")
     * @Groups({"treasury"})
     */
    private $log;

    /**
     * @ORM\OneToOne(targetEntity=Account::class, inversedBy="treasury", cascade={"persist", "remove"})
     * @Groups({"treasury"})
     */
    private $auxiliary;

    /**
     * @ORM\OneToMany(targetEntity=FundsPayment::class, mappedBy="treasury")
     */
    private $fundsPayments;

    /**
     * @ORM\OneToMany(targetEntity=OptionWallet::class, mappedBy="treasury")
     */
    private $wallets;

    /**
     * @ORM\OneToMany(targetEntity=Withdrawll::class, mappedBy="treasury")
     */
    private $withdrawlls;

    /**
     * @ORM\OneToMany(targetEntity=Deposit::class, mappedBy="treasury")
     */
    private $deposits;

    /**
     * @ORM\OneToMany(targetEntity=RenewPayment::class, mappedBy="treasury")
     */
    private $renewPayments;

    public function __construct()
    {
        $this->payments = new ArrayCollection();
        $this->paymentCustomers = new ArrayCollection();
        $this->paymentFundings = new ArrayCollection();
        $this->paymentRepayments = new ArrayCollection();
        $this->validateurs = new ArrayCollection();
        $this->days = new ArrayCollection();
        $this->suppliesR = new ArrayCollection();
        $this->suppliesE = new ArrayCollection();
        $this->fundRequests = new ArrayCollection();
        $this->spents = new ArrayCollection();
        $this->fundsPayments = new ArrayCollection();
        $this->paymentReservations = new ArrayCollection();
        $this->wallets = new ArrayCollection();
        $this->withdrawlls = new ArrayCollection();
        $this->deposits = new ArrayCollection();
        $this->renewPayments = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): self
    {
        $this->nom = $nom;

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

    public function getSeuilMin(): ?float
    {
        return $this->seuilMin;
    }

    public function setSeuilMin(float $seuilMin): self
    {
        $this->seuilMin = $seuilMin;

        return $this;
    }

    public function getSeuilMax(): ?float
    {
        return $this->seuilMax;
    }

    public function setSeuilMax(float $seuilMax): self
    {
        $this->seuilMax = $seuilMax;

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

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function setCommentaire(?string $commentaire): self
    {
        $this->commentaire = $commentaire;

        return $this;
    }

    /**
     * @return Collection|User[]
     */
    public function getValidateurs(): Collection
    {
        return $this->validateurs;
    }

    public function addValidateur(User $validateur): self
    {
        if (!$this->validateurs->contains($validateur)) {
            $this->validateurs[] = $validateur;
        }

        return $this;
    }

    public function removeValidateur(User $validateur): self
    {
        $this->validateurs->removeElement($validateur);

        return $this;
    }

    public function getGerant(): ?User
    {
        return $this->gerant;
    }

    public function setGerant(?User $gerant): self
    {
        $this->gerant = $gerant;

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
            $payment->setTreasury($this);
        }

        return $this;
    }

    public function removePayment(Payment $payment): self
    {
        if ($this->payments->removeElement($payment)) {
            // set the owning side to null (unless already changed)
            if ($payment->getTreasury() === $this) {
                $payment->setTreasury(null);
            }
        }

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
            $paymentCustomer->setTreasury($this);
        }

        return $this;
    }

    public function removePaymentCustomer(PaymentCustomer $paymentCustomer): self
    {
        if ($this->paymentCustomers->removeElement($paymentCustomer)) {
            // set the owning side to null (unless already changed)
            if ($paymentCustomer->getTreasury() === $this) {
                $paymentCustomer->setTreasury(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|PaymentFunding[]
     */
    public function getPaymentFundings(): Collection
    {
        return $this->paymentFundings;
    }

    public function addPaymentFunding(PaymentFunding $paymentFunding): self
    {
        if (!$this->paymentFundings->contains($paymentFunding)) {
            $this->paymentFundings[] = $paymentFunding;
            $paymentFunding->setTreasury($this);
        }

        return $this;
    }

    public function removePaymentFunding(PaymentFunding $paymentFunding): self
    {
        if ($this->paymentFundings->removeElement($paymentFunding)) {
            // set the owning side to null (unless already changed)
            if ($paymentFunding->getTreasury() === $this) {
                $paymentFunding->setTreasury(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|PaymentRepayment[]
     */
    public function getPaymentRepayments(): Collection
    {
        return $this->paymentRepayments;
    }

    public function addPaymentRepayment(PaymentRepayment $paymentRepayment): self
    {
        if (!$this->paymentRepayments->contains($paymentRepayment)) {
            $this->paymentRepayments[] = $paymentRepayment;
            $paymentRepayment->setTreasury($this);
        }

        return $this;
    }

    public function removePaymentRepayment(PaymentRepayment $paymentRepayment): self
    {
        if ($this->paymentRepayments->removeElement($paymentRepayment)) {
            // set the owning side to null (unless already changed)
            if ($paymentRepayment->getTreasury() === $this) {
                $paymentRepayment->setTreasury(null);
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
     * @Groups({"treasury","supply", "withdrawll", "deposit"})
     */
    function getSearchableTitle(): string
    {
        $title = $this->nom;
        return $title;
    }

    /**
     * @Groups({"treasury", "withdrawll", "deposit"})
     */
    function getSearchableDetail(): string
    {
        return $this->type . ' ' . ($this->gerant ? $this->gerant->getNom() : '');
    }

    /**
     * @return Collection|Day[]
     */
    public function getDays(): Collection
    {
        return $this->days;
    }

    public function addDay(Day $day): self
    {
        if (!$this->days->contains($day)) {
            $this->days[] = $day;
            $day->setTreasury($this);
        }

        return $this;
    }

    public function removeDay(Day $day): self
    {
        if ($this->days->removeElement($day)) {
            // set the owning side to null (unless already changed)
            if ($day->getTreasury() === $this) {
                $day->setTreasury(null);
            }
        }

        return $this;
    }

    public function addSupplyR(Supply $supplyR): self
    {
        if (!$this->suppliesR->contains($supplyR)) {
            $this->suppliesR[] = $supplyR;
            $supplyR->setRecepteur($this);
        }
        return $this;
    }

    public function removeSupplyR(Supply $supplyR): self
    {
        if ($this->suppliesR->removeElement($supplyR)) {
            // set the owning side to null (unless already changed)
            if ($supplyR->getRecepteur() === $this) {
                $supplyR->setRecepteur(null);
            }
        }
        return $this;
    }

    public function addSupplyE(Supply $supplyE): self
    {
        if (!$this->suppliesE->contains($supplyE)) {
            $this->suppliesE[] = $supplyE;
            $supplyE->setEmetteur($this);
        }
        return $this;
    }

    public function removeSupplyE(Supply $supplyE): self
    {
        if ($this->suppliesE->removeElement($supplyE)) {
            // set the owning side to null (unless already changed)
            if ($supplyE->getEmetteur() === $this) {
                $supplyE->setEmetteur(null);
            }
        }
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
            $fundRequest->setTreasury($this);
        }

        return $this;
    }

    public function removeFundRequest(FundRequest $fundRequest): self
    {
        if ($this->fundRequests->removeElement($fundRequest)) {
            // set the owning side to null (unless already changed)
            if ($fundRequest->getTreasury() === $this) {
                $fundRequest->setTreasury(null);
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
            $spent->setTreasury($this);
        }

        return $this;
    }

    public function removeSpent(Spent $spent): self
    {
        if ($this->spents->removeElement($spent)) {
            // set the owning side to null (unless already changed)
            if ($spent->getTreasury() === $this) {
                $spent->setTreasury(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Supply[]
     */
    public function getSuppliesR(): Collection
    {
        return $this->suppliesR;
    }

    public function addSuppliesR(Supply $suppliesR): self
    {
        if (!$this->suppliesR->contains($suppliesR)) {
            $this->suppliesR[] = $suppliesR;
            $suppliesR->setRecepteur($this);
        }

        return $this;
    }

    public function removeSuppliesR(Supply $suppliesR): self
    {
        if ($this->suppliesR->removeElement($suppliesR)) {
            // set the owning side to null (unless already changed)
            if ($suppliesR->getRecepteur() === $this) {
                $suppliesR->setRecepteur(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Supply[]
     */
    public function getSuppliesE(): Collection
    {
        return $this->suppliesE;
    }

    public function addSuppliesE(Supply $suppliesE): self
    {
        if (!$this->suppliesE->contains($suppliesE)) {
            $this->suppliesE[] = $suppliesE;
            $suppliesE->setEmetteur($this);
        }

        return $this;
    }

    public function removeSuppliesE(Supply $suppliesE): self
    {
        if ($this->suppliesE->removeElement($suppliesE)) {
            // set the owning side to null (unless already changed)
            if ($suppliesE->getEmetteur() === $this) {
                $suppliesE->setEmetteur(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"treasury"})
     */
    public function getSolde(): float
    {
        $mtnPayDeb = 0;
        $mtnPayCre = 0;
        foreach ($this->payments as $key => $pay) {
            if ( $pay->getAnnuler() === Payment::ANNULER['NON']) {
                if ( $pay->getCompte() === Payment::COMPTE['DEBIT']) {
                    $mtnPayDeb += ($pay->getSkipped() === false || $pay->getSkipped() === null) ? $pay->getMontant() : 0;
                }else {
                    $mtnPayCre += ($pay->getSkipped() === false || $pay->getSkipped() === null) ? $pay->getMontant() : 0;
                }
            }
        }
        $mtnRep = 0;
        foreach ($this->paymentRepayments as $key => $pay) {
            $mtnRep += ($pay->getSkipped() === false || $pay->getSkipped() === null) ? $pay->getMontant() : 0;
        }
        $mtnPayCliDeb = 0;
        $mtnPayCliCre = 0;
        foreach ($this->paymentCustomers as $key => $pay) {
            if ( $pay->getCompte() === PaymentCustomer::COMPTE['DEBIT']) {
                $mtnPayCliDeb += ($pay->getSkipped() === false || $pay->getSkipped() === null) ? $pay->getMontant() : 0;
            }else {
                $mtnPayCliCre += ($pay->getSkipped() === false || $pay->getSkipped() === null) ? $pay->getMontant() : 0;
            }
        }
        $mtnFun = 0;
        foreach ($this->paymentFundings as $key => $pay) { $mtnFun += ($pay->getSkipped() === false || $pay->getSkipped() === null) ? $pay->getMontant() : 0;  }

        $mtnSuppCre = 0;
        foreach ($this->suppliesR as $key => $supp) {
            $mtnSuppCre += ($supp->getSkipped() === false || $supp->getSkipped() === null) ? $supp->getMontant() : 0;
        }
        $mtnSuppDeb = 0;
        foreach ($this->suppliesE as $key => $supp) {
            $mtnSuppDeb += ($supp->getSkipped() === false || $supp->getSkipped() === null) ? $supp->getMontant() : 0;
        }
        $mtnFundRe = 0;
        foreach ($this->fundRequests as $key => $fun) {
            $mtnFundRe += ($fun->getSkipped() === false || $fun->getSkipped() === null) ? $fun->getMontant() : 0;
        }
        $mtnSpent = 0;
        foreach ($this->spents as $key => $fun) {
            $mtnSpent += ($fun->getSkipped() === false || $fun->getSkipped() === null) ? $fun->getMontant() : 0;
        }
        $mtnDepo = 0;
        foreach ($this->deposits as $key => $deposit) {
            $mtnDepo += ($deposit->getSkipped() === false || $deposit->getSkipped() === null) ? $deposit->getMontant() : 0;
        }
        $mtnWith = 0;
        foreach ($this->withdrawlls as $key => $with) {
            $mtnWith += ($with->getSkipped() === false || $with->getSkipped() === null) ? $with->getMontant() : 0;
        }
        $entree = $mtnPayCre + $mtnPayCliCre + $mtnSuppCre + $mtnDepo;
        $sortie = $mtnSpent + $mtnFun + $mtnPayDeb + $mtnPayCliDeb + $mtnSuppDeb + $mtnRep + $mtnWith;
        $solde = $entree - $sortie;
        return $solde;
    }

    /**
     * @Groups({"treasury"})
     */
    public function getIsDelete(): bool
    {
        $etat = true;
        if (
            count($this->suppliesR) > 0 ||
            count($this->suppliesE) > 0 ||
            count($this->spents) > 0 ||
            count($this->fundRequests) > 0 ||
            count($this->payments) > 0 ||
            count($this->paymentCustomers) > 0 ||
            count($this->paymentFundings) > 0 ||
            count($this->paymentRepayments) > 0 ||
            count($this->days) > 0
        ) {
            $etat = false;
        }
        return $etat;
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

    public function getConcern(): ?string
    {
        return $this->concern;
    }

    public function setConcern(?string $concern): self
    {
        $this->concern = $concern;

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

    public function getLog(): ?Log
    {
        return $this->log;
    }

    public function setLog(?Log $log): self
    {
        $this->log = $log;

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
     * @return Collection<int, FundsPayment>
     */
    public function getFundsPayments(): Collection
    {
        return $this->fundsPayments;
    }

    public function addFundsPayment(FundsPayment $fundsPayment): self
    {
        if (!$this->fundsPayments->contains($fundsPayment)) {
            $this->fundsPayments[] = $fundsPayment;
            $fundsPayment->setTreasury($this);
        }

        return $this;
    }

    public function removeFundsPayment(FundsPayment $fundsPayment): self
    {
        if ($this->fundsPayments->removeElement($fundsPayment)) {
            // set the owning side to null (unless already changed)
            if ($fundsPayment->getTreasury() === $this) {
                $fundsPayment->setTreasury(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|PaymentReservation[]
     */
    public function getPaymentReservations(): Collection
    {
        return $this->paymentReservations;
    }

    public function addPaymentReservation(PaymentPreservation $paymentReservation): self
    {
        if (!$this->paymentReservations->contains($paymentReservation)) {
            $this->paymentReservations[] = $paymentReservation;
            $paymentReservation->setTreasury($this);
        }

        return $this;
    }

    public function removePaymentReservation(PaymentPreservation $paymentReservation): self
    {
        if ($this->paymentReservations->removeElement($paymentReservation)) {
            // set the owning side to null (unless already changed)
            if ($paymentReservation->getTreasury() === $this) {
                $paymentReservation->setTreasury(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionWallet>
     */
    public function getWallets(): Collection
    {
        return $this->wallets;
    }

    public function addWallet(OptionWallet $wallet): self
    {
        if (!$this->wallets->contains($wallet)) {
            $this->wallets[] = $wallet;
            $wallet->setTreasury($this);
        }

        return $this;
    }

    public function removeWallet(OptionWallet $wallet): self
    {
        if ($this->wallets->removeElement($wallet)) {
            // set the owning side to null (unless already changed)
            if ($wallet->getTreasury() === $this) {
                $wallet->setTreasury(null);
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
            $withdrawll->setTreasury($this);
        }

        return $this;
    }

    public function removeWithdrawll(Withdrawll $withdrawll): self
    {
        if ($this->withdrawlls->removeElement($withdrawll)) {
            // set the owning side to null (unless already changed)
            if ($withdrawll->getTreasury() === $this) {
                $withdrawll->setTreasury(null);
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
            $deposit->setTreasury($this);
        }

        return $this;
    }

    public function removeDeposit(Deposit $deposit): self
    {
        if ($this->deposits->removeElement($deposit)) {
            // set the owning side to null (unless already changed)
            if ($deposit->getTreasury() === $this) {
                $deposit->setTreasury(null);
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
            $renewPayment->setTreasury($this);
        }

        return $this;
    }

    public function removeRenewPayment(RenewPayment $renewPayment): self
    {
        if ($this->renewPayments->removeElement($renewPayment)) {
            // set the owning side to null (unless already changed)
            if ($renewPayment->getTreasury() === $this) {
                $renewPayment->setTreasury(null);
            }
        }

        return $this;
    }
}
