<?php

namespace App\Entity\Client;

use App\Traits\QrCodeTrait;
use App\Traits\PhotoTrait;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Entity\Client\Rent;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Deadline;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Billing\Transaction;
use App\Entity\Client\OptionNotice;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\InvoiceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=InvoiceRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Invoice
{
    use QrCodeTrait;
    use PhotoTrait;
    use EntityTrait;
    use FolderTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    const ETAT = [
        'IMPAYE' => 'IMPAYE',
        'ATTENTE' => 'ATTENTE',
        'EN COURS' => 'EN COURS',
        'SOLDE' => 'SOLDE'
    ];
    const TYPE = [
        'ENTREE' => 'ENTREE',
        'LOYER' => 'LOYER',
        'PENALITE' => 'PENALITE',
        'AUTRE' => 'AUTRE',
        'RESILIATION' => 'RESILIATION',
        'RENOUVELLEMENT' => 'RENOUVELLEMENT',
        'COURT-TERME' => 'COURT-TERME'
    ];
    const MODE = [
        'AUTO' => 'AUTO',
        'MANUEL' => 'MANUEL'
    ];
    const REVERSE = [
        'OUI' => 'OUI',
        'NON' => 'NON'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"house", "invoice", "contract","terminate", "gcontract"})
     */
    private $id;

    /**
     * @ORM\Column(type="text")
     * @Groups({"house", "invoice", "contract", "terminate", "penality", "payment", "renew", "notice", "day", "rent", "repayment", "notice", "transaction", "renewPayment", "gcontract"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "invoice", "contract", "terminate","penality","payment","renew", "renewPayment", "gcontract"})
     */
    private $type = Invoice::TYPE['ENTREE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "invoice", "contract","terminate", "rent","penality","payment","renew", "transaction", "renewPayment", "gcontract"})
     */
    private $etat = Invoice::ETAT['ATTENTE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "invoice", "contract","terminate", "rent","penality","payment","renew", "renewPayment", "gcontract" })
     */
    private $generation = Invoice::MODE['AUTO'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "invoice", "contract","terminate", "rent","penality","payment","renew" , "renewPayment", "gcontract"})
     */
    private $reverse = Payment::REVERSE['NON'];

    /**
     * @ORM\Column(type="date")
     * @Groups({"house", "invoice", "contract","terminate" ,"payment", "notice", "renewPayment", "gcontract"})
     */
    private $date;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"house", "invoice", "contract","terminate","payment","renew", "notice", "renewPayment", "gcontract"})
     */
    private $echeance;

    /**
     * @ORM\Column(type="float")
     * @Groups({"invoice", "contract","terminate","rent","penality","payment","renew","dashboard", "notice", "transaction", "short-contract", "extend-contract", "renewPayment", "gcontract"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoice", "contract","terminate","payment","renew","dashboard","rent", "short-contract", "renewPayment", "gcontract"})
     */
    private $montantHt = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoice", "contract", "terminate", "payment"," renew", "renew", "dashboard", "rent", "short-contract", "renewPayment", "gcontract"})
     */
    private $montantTva = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoice", "contract","terminate","payment","renew","dashboard","rent", "short-contract", "renewPayment", "gcontract"})
     */
    private $montantRemise = 0;

    /**
     * Montant reversable pour le loyer net
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoice", "contract","terminate","payment","renew","dashboard","rent", "short-contract", "renewPayment", "gcontract"})
     */
    private $montantReversementLoyerNet = 0;

    /**
     * Montant reversable pour les charges
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoice", "contract","terminate","payment","renew","dashboard","rent", "short-contract", "renewPayment", "gcontract"})
     */
    private $montantReversementCharges = 0;

    /**
     * Montant déjà reversé pour le loyer net
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoice", "contract","terminate","payment","renew","dashboard","rent", "short-contract", "renewPayment", "gcontract"})
     */
    private $montantReverseLoyerNet = 0;

    /**
     * Montant déjà reversé pour les charges
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoice", "contract","terminate","payment","renew","dashboard","rent", "short-contract", "renewPayment", "gcontract"})
     */
    private $montantReverseCharges = 0;

    /**
     * Montant déjà reversé pour les cautions
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoice", "contract","terminate","payment","renew","dashboard","rent", "short-contract", "renewPayment", "gcontract"})
     */
    private $montantReverseCaution = 0;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Contract", inversedBy="invoices")
     * @ORM\JoinColumn(name="contract", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"invoice", "rent", "penality", "payment", "notice", "repayment", "renewPayment"})
     */
    private $contract;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="invoices")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"invoice"})
     */
    private $agency;

    /**
     * @ORM\OneToOne(targetEntity=Renew::class, mappedBy="invoice", cascade={"remove"})
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     * @Groups({"invoice"})
     */
    private $renew;

    /**
     * @ORM\OneToOne(targetEntity=Rent::class, mappedBy="invoice", cascade={"remove"})
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     * @Groups({"invoice", "payment", "renewPayment"})
     */
    private $rent;

    /**
     * @ORM\OneToOne(targetEntity=Penality::class, mappedBy="invoice", cascade={"remove"})
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     * @Groups({"invoice"})
     */
    private $penality;

    /**
     * @ORM\OneToMany(targetEntity=Payment::class, mappedBy="invoice", cascade={"remove"})
     * @Groups({"invoice"})
     */
    private $payments;

    /**
     * @ORM\OneToOne(targetEntity=Terminate::class, mappedBy="invoice", cascade={"remove"})
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     */
    private $terminate;

    /**
     * @ORM\OneToMany(targetEntity=Deadline::class, mappedBy="invoice", cascade={"remove"})
     * @Groups({"invoice", "contract", "gcontract"})
     */
    private $deadlines;

    /**
     * @ORM\OneToMany(targetEntity=OptionInvoice::class, mappedBy="invoice", cascade={"remove"})
     * @Groups({"invoice","renew", "contract", "dashboard", "terminate", "payment", "short-contract", "extend-contract", "renewPayment", "gcontract"})
     */
    private $options;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\OptionNotice", mappedBy="invoice")
     */
    private $notices;

    /**
     * @ORM\OneToMany(targetEntity=OptionInvoiceRepayment::class, mappedBy="invoice", cascade={"remove"})
     * @Groups({"invoice", "contract", "gcontract"})
     */
    private $optionInvoiceRepayments;

    /**
     * @ORM\ManyToMany(targetEntity=Transaction::class, mappedBy="invoices")
     * @Groups({"invoice","rent","penality"})
     */
    private $transactions;

    /**
     * @ORM\OneToOne(targetEntity=ShortContract::class, mappedBy="invoice", cascade={"remove"})
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     * @Groups({"invoice", "payment"})
     */
    private $short;

    /**
     * @ORM\OneToMany(targetEntity=OptionWallet::class, mappedBy="invoice")
     */
    private $wallets;

    /**
     * @ORM\OneToMany(targetEntity=RenewPayment::class, mappedBy="invoice")
     */
    private $renewPayments;

    /**
     * @ORM\ManyToOne(targetEntity=GroupedContract::class, inversedBy="invoices")
     * @ORM\JoinColumn(name="GroupedContract", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"invoice", "rent", "penality", "payment", "notice", "repayment", "renewPayment"})
     */
    private $groupedContract;

    public function __construct()
    {
        $this->payments = new ArrayCollection();
        $this->deadlines = new ArrayCollection();
        $this->options = new ArrayCollection();
        $this->notices = new ArrayCollection();
        $this->optionInvoiceRepayments = new ArrayCollection();
        $this->transactions = new ArrayCollection();
        $this->wallets = new ArrayCollection();
        $this->renewPayments = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): ?string
    {
        return TypeVariable::htmlDecode($this->libelle);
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

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

        return $this;
    }

    public function getGeneration(): ?string
    {
        return $this->generation;
    }

    public function setGeneration(string $generation): self
    {
        $this->generation = $generation;

        return $this;
    }

    public function getReverse(): ?string
    {
        return $this->reverse;
    }

    public function setReverse(string $reverse): self
    {
        $this->reverse = $reverse;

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

    public function getMontantReversementLoyerNet(): ?float
    {
        return $this->montantReversementLoyerNet;
    }

    public function setMontantReversementLoyerNet(float $montantReversementLoyerNet): self
    {
        $this->montantReversementLoyerNet = $montantReversementLoyerNet;

        return $this;
    }

    public function getMontantReversementCharges(): ?float
    {
        return $this->montantReversementCharges;
    }

    public function setMontantReversementCharges(float $montantReversementCharges): self
    {
        $this->montantReversementCharges = $montantReversementCharges;

        return $this;
    }

    public function getMontantReverseLoyerNet(): ?float
    {
        // Calculer dynamiquement à partir des OptionInvoiceRepayment validés
        $total = 0;
        foreach ($this->optionInvoiceRepayments as $option) {
            if ($option->getRepayment() && $option->getRepayment()->getEtat() === 'VALIDE') {
                $total += $option->getLoyer();
            }
        }
        return $total;
    }

    public function setMontantReverseLoyerNet(float $montantReverseLoyerNet): self
    {
        $this->montantReverseLoyerNet = $montantReverseLoyerNet;

        return $this;
    }

    public function getMontantReverseCharges(): ?float
    {
        return $this->montantReverseCharges;
    }

    public function setMontantReverseCharges(float $montantReverseCharges): self
    {
        $this->montantReverseCharges = $montantReverseCharges;

        return $this;
    }

    public function getMontantReverseCaution(): ?float
    {
        // Calculer dynamiquement à partir des OptionInvoiceRepayment validés
        $total = 0;
        foreach ($this->optionInvoiceRepayments as $option) {
            if ($option->getRepayment() && $option->getRepayment()->getEtat() === 'VALIDE') {
                $total += $option->getCaution();
            }
        }
        return $total;
    }

    public function setMontantReverseCaution(float $montantReverseCaution): self
    {
        $this->montantReverseCaution = $montantReverseCaution;

        return $this;
    }

    /**
     * Calcul du montant restant à reverser pour le loyer net
     * @Groups({"invoice", "contract","terminate","payment","renew","dashboard","rent", "short-contract", "renewPayment", "gcontract"})
     */
    public function getMontantRestantReverserLoyerNet(): float
    {
        return max(0, $this->montantReversementLoyerNet - $this->montantReverseLoyerNet);
    }

    /**
     * Calcul du montant restant à reverser pour les charges
     * @Groups({"invoice", "contract","terminate","payment","renew","dashboard","rent", "short-contract", "renewPayment", "gcontract"})
     */
    public function getMontantRestantReverserCharges(): float
    {
        return max(0, $this->montantReversementCharges - $this->montantReverseCharges);
    }

    /**
     * Vérifie si la facture est complètement reversée
     * @Groups({"invoice"})
     */
    public function getIsCompletelyReversed(): bool
    {
        return
            $this->montantReverseLoyerNet >= $this->montantReversementLoyerNet &&
            $this->montantReverseCharges >= $this->montantReversementCharges;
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

    public function getFolderPath(): string
    {
        return __DIR__ . '/../../../public/uploads/' . $this->getUuid() . '/Invoices/' . $this->getUuid() . '/';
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

    public function getRenew(): ?Renew
    {
        return $this->renew;
    }

    public function setRenew(?Renew $renew): self
    {
        // unset the owning side of the relation if necessary
        if ($renew === null && $this->renew !== null) {
            $this->renew->setInvoice(null);
        }

        // set the owning side of the relation if necessary
        if ($renew !== null && $renew->getInvoice() !== $this) {
            $renew->setInvoice($this);
        }

        $this->renew = $renew;

        return $this;
    }

    public function getPenality(): ?Penality
    {
        return $this->penality;
    }

    public function setPenality(?Penality $penality): self
    {
        // unset the owning side of the relation if necessary
        if ($penality === null && $this->penality !== null) {
            $this->penality->setInvoice(null);
        }

        // set the owning side of the relation if necessary
        if ($penality !== null && $penality->getInvoice() !== $this) {
            $penality->setInvoice($this);
        }

        $this->penality = $penality;

        return $this;
    }

    public function getRent(): ?Rent
    {
        return $this->rent;
    }

    public function setRent(?Rent $rent): self
    {
        // unset the owning side of the relation if necessary
        if ($rent === null && $this->rent !== null) {
            $this->rent->setInvoice(null);
        }

        // set the owning side of the relation if necessary
        if ($rent !== null && $rent->getInvoice() !== $this) {
            $rent->setInvoice($this);
        }

        $this->rent = $rent;

        return $this;
    }

    /**
     * Montant total du loyer net payé (loyer sans charge)
     */
    public function getPayeNet(): float
    {
        $paye = 0;
        /** @var Payment[] $payments */
        if ($this->type === Invoice::TYPE['LOYER']) {
            foreach ($this->payments as $payment) {
                if ($payment->getEtat() === Payment::ETAT['VALIDE']) {
                    $paye = $paye + $payment->getLoyer();
                }
            }
        }
        return $paye;
    }

    /**
     * @Groups({"invoice", "rent", "contract", "penality","payment", "terminate", "notice","repayment", "short-contract","renewPayment", "gcontract"})
     */
    public function getPaye(): float
    {
        $paye = 0;
        if ($this->type === Invoice::TYPE['LOYER']) {
            if ($this->rent && $this->rent->getType() === Rent::TYPE['AVANCE'] && $this->etat === Invoice::ETAT['SOLDE']) {
                $paye = $this->montant;
            } else {
                /** @var Payment[] $payments */
                foreach ($this->payments as $payment) {
                    if ($payment->getEtat() === Payment::ETAT['VALIDE'] && $payment->getAnnuler() === Payment::ANNULER['NON']) {
                        $paye = $paye + $payment->getMontant();
                    }
                }
            }
        }
        return $paye;
    }

    /**
     * @Groups({"invoice", "rent", "contract", "penality","payment", "terminate", "notice","repayment", "short-contract", "gcontract"})
     */
    public function getPayeNonReverse(): float
    {
        $paye = 0;
        /** @var Payment[] $payments */
        foreach ($this->payments as $payment) {
            if ($payment->getEtat() === Payment::ETAT['VALIDE'] && $payment->getReverse() === 'NON' && $payment->getAnnuler() === Payment::ANNULER['NON']) {
                $paye = $paye + $payment->getMontant();
            }
        }
        if ($this->type === Invoice::TYPE['LOYER']) {
            // if ($this->rent && $this->rent->getType() === Rent::TYPE['AVANCE'] && $this->etat === Invoice::ETAT['SOLDE']) {
            if ($this->etat === Invoice::ETAT['SOLDE']) {
                // $paye = $this->montant;
                $paye = 0;
                if ($this->getContract()) {
                    $paye = $this->getContract()->getLoyer();
                } else if ($this->getGroupedContract()) {
                    $paye = $this->getGroupedContract()->getLoyer();
                }
            }
        }
        return $paye;
    }

    /**
     * @Groups({"invoice", "rent", "contract", "penality", "payment", "terminate", "notice","repayment", "short-contract","renewPayment", "gcontract"})
     */
    public function getImpaye(): float
    {
        $impaye = $this->montant - $this->getPaye();
        return $impaye;
    }

    /**
     * @Groups({"house"})
     */
    public function getMontantReverse(): float
    {
        $verse = 0;
        /** @var Payment $payment */
        foreach ($this->payments as $payment) {
            if ($payment->getEtat() === Payment::ETAT['VALIDE'] && $payment->getReverse() === Payment::REVERSE['OUI']) {
                $verse = $verse + $payment->getMontant();
            }
        }
        return $verse;
    }

    /**
     * @Groups({"house"})
     */
    public function getMontantNonReverse(): float
    {
        $loyer = 0;
        if ($this->getContract()) {
            $loyer = $this->getContract()->getLoyer() - $this->getMontantReverse();
        } else if($this->getGroupedContract()) {
            $loyer = $this->getGroupedContract()->getLoyer();
        }
        return $loyer - $this->getMontantReverse();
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
            $payment->setInvoice($this);
        }
        return $this;
    }

    public function removePayment(Payment $payment): self
    {
        if ($this->payments->removeElement($payment)) {
            // set the owning side to null (unless already changed)
            if ($payment->getInvoice() === $this) {
                $payment->setInvoice(null);
            }
        }

        return $this;
    }

    public function getTerminate(): ?Terminate
    {
        return $this->terminate;
    }

    public function setTerminate(Terminate $terminate): self
    {
        // set the owning side of the relation if necessary
        if ($terminate->getInvoice() !== $this) {
            $terminate->setInvoice($this);
        }

        $this->terminate = $terminate;

        return $this;
    }

    /**
     * @return Collection|Deadline[]
     */
    public function getDeadlines(): Collection
    {
        return $this->deadlines;
    }

    public function addDeadline(Deadline $deadline): self
    {
        if (!$this->deadlines->contains($deadline)) {
            $this->deadlines[] = $deadline;
            $deadline->setInvoice($this);
        }

        return $this;
    }

    public function removeDeadline(Deadline $deadline): self
    {
        if ($this->deadlines->removeElement($deadline)) {
            // set the owning side to null (unless already changed)
            if ($deadline->getInvoice() === $this) {
                $deadline->setInvoice(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|OptionInvoice[]
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionInvoice $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setInvoice($this);
        }

        return $this;
    }

    public function removeOption(OptionInvoice $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getInvoice() === $this) {
                $option->setInvoice(null);
            }
        }

        return $this;
    }

    public function getNotices()
    {
        return $this->notices;
    }

    public function addNotice(OptionNotice $notice): self
    {
        if (!$this->notices->contains($notice)) {
            $this->notices[] = $notice;
            $notice->setInvoice($this);
        }
        return $this;
    }

    public function removeNotice(OptionNotice $notice): self
    {
        if ($this->notices->removeElement($notice)) {
            // set the owning side to null (unless already changed)
            if ($notice->getInvoice() === $this) {
                $notice->setInvoice(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"invoice", "rent", "penality"})
     */
    public function getStatut()
    {
        $satut = 'Contrat inactif';
        if($this->contract) {
            if ($this->contract->getEtat() === Contract::ETAT['ACTIF']) {
                $satut = 'Contrat actif';
            } else if ($this->contract->getEtat() === Contract::ETAT['INACTIF']) {
                $satut = 'Contrat inactif';
            } else if ($this->contract->getEtat() === Contract::ETAT['RESILIE']) {
                $satut = 'Contrat résilié';
            }
        } else if($this->short) {
            if ($this->short->getEtat() === Contract::ETAT['ACTIF']) {
                $satut = 'Contrat actif';
            } else if ($this->short->getEtat() === Contract::ETAT['INACTIF']) {
                $satut = 'Contrat inactif';
            } else if ($this->short->getEtat() === Contract::ETAT['RESILIE']) {
                $satut = 'Contrat résilié';
            }
        } else if($this->groupedContract) {
            if ($this->groupedContract->getEtat() === Contract::ETAT['ACTIF']) {
                $satut = 'Contrat actif';
            } else if ($this->groupedContract->getEtat() === Contract::ETAT['INACTIF']) {
                $satut = 'Contrat inactif';
            } else if ($this->groupedContract->getEtat() === Contract::ETAT['RESILIE']) {
                $satut = 'Contrat résilié';
            }
        }
        return $satut;
    }

    /**
     * On verifi si la facture d'entree a fait l'object d'un paiement au moins
     * @Groups({"invoice", "rent", "contract", "penality","payment", "terminate", "notice","repayment"})
     */
    public function getIsPay()
    {
        $isPay = false;
        if ($this->type === Invoice::TYPE['ENTREE']) {
            if (count($this->payments) > 0) {
                foreach ($this->payments as $payment) {
                    if ($payment->getEtat() === Payment::ETAT['VALIDE']) {
                        $isPay = true;
                    }
                }
            }
        }
        return $isPay;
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
            $optionInvoiceRepayment->setInvoice($this);
        }

        return $this;
    }

    public function removeOptionInvoiceRepayment(OptionInvoiceRepayment $optionInvoiceRepayment): self
    {
        if ($this->optionInvoiceRepayments->removeElement($optionInvoiceRepayment)) {
            // set the owning side to null (unless already changed)
            if ($optionInvoiceRepayment->getInvoice() === $this) {
                $optionInvoiceRepayment->setInvoice(null);
            }
        }

        return $this;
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
            $transaction->addInvoice($this);
        }

        return $this;
    }

    public function removeTransaction(Transaction $transaction): self
    {
        if ($this->transactions->removeElement($transaction)) {
            $transaction->removeInvoice($this);
        }

        return $this;
    }

    public function getShort(): ?ShortContract
    {
        return $this->short;
    }

    public function setShort(ShortContract $short): self
    {
        // set the owning side of the relation if necessary
        if ($short->getInvoice() !== $this) {
            $short->setInvoice($this);
        }

        $this->short = $short;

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
            $wallet->setInvoice($this);
        }

        return $this;
    }

    public function removeWallet(OptionWallet $wallet): self
    {
        if ($this->wallets->removeElement($wallet)) {
            // set the owning side to null (unless already changed)
            if ($wallet->getInvoice() === $this) {
                $wallet->setInvoice(null);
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
            $renewPayment->setInvoice($this);
        }

        return $this;
    }

    public function removeRenewPayment(RenewPayment $renewPayment): self
    {
        if ($this->renewPayments->removeElement($renewPayment)) {
            // set the owning side to null (unless already changed)
            if ($renewPayment->getInvoice() === $this) {
                $renewPayment->setInvoice(null);
            }
        }

        return $this;
    }

    public function getGroupedContract(): ?GroupedContract
    {
        return $this->groupedContract;
    }

    public function setGroupedContract(?GroupedContract $groupedContract): self
    {
        $this->groupedContract = $groupedContract;

        return $this;
    }

    /**
     * @Groups({"invoice", "rent", "contract", "penality","payment", "terminate", "notice","repayment", "short-contract", "gcontract"})
     */
    public function getPayeReverse(): float
    {
        $paye = 0;
        /** @var Payment[] $payments */
        foreach ($this->payments as $payment) {
            if ($payment->getEtat() === Payment::ETAT['VALIDE'] && $payment->getReverse() === 'OUI' && $payment->getAnnuler() === Payment::ANNULER['NON']) {
                $paye = $paye + $payment->getMontant();
            }
        }
        return $paye;
    }
}
