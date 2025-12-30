<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Billing\Transaction;
use App\Entity\Client\FolderCustomer;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Entity\Client\PaymentCustomer;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use App\Repository\Client\InvoiceFolderRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=InvoiceFolderRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class InvoiceFolder
{
    use QrCodeTrait;
    use PhotoTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    const ETAT = [
        'IMPAYE' => 'IMPAYE',
        'ATTENTE' => 'ATTENTE',
        'EN COURS' => 'EN COURS',
        'SOLDE' => 'SOLDE'
    ];
    const TYPE = [
        'DOSSIER' => 'DOSSIER',
        'MUTATION' => 'MUTATION',
        'RESILIATION' => 'RESILIATION'
    ];
    const REMBOURSER = [
        'REMBOURSER' => 'REMBOURSER',
        'NON REMBOURSER' => 'NON REMBOURSER'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"invoiceF","terminateF"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"invoiceF", "paymentC:inv","folderC","terminateF","day"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"invoiceF", "paymentC:inv","terminateF","day"})
     */
    private $type = InvoiceFolder::TYPE['DOSSIER'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"invoiceF", "paymentC:inv","day","folderC"})
     */
    private $etat = InvoiceFolder::ETAT['ATTENTE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"invoiceF", "paymentC:inv","folderC","day"})
     */
    private $etatR = InvoiceFolder::REMBOURSER['NON REMBOURSER'];

    /**
     * @ORM\Column(type="date")
     * @Groups({"invoiceF", "paymentC:inv","terminateF"})
     */
    private $date;

    /**
     * @ORM\Column(type="float")
     * @Groups({"invoiceF", "paymentC:inv", "house","folderC","terminateF","day", "home", "lot", "house"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"invoiceF", "paymentC:inv", "house","terminateF","folderC"})
     */
    private $rembourser = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoiceF", "paymentC:inv","terminateF", "home", "lot", "house"})
     */
    private $montantHt = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoiceF", "paymentC:inv","terminateF", "home", "lot", "house"})
     */
    private $montantTva = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoiceF","paymentC:inv","terminateF", "home", "lot", "house"})
     */
    private $montantRemise = 0;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Client\FolderCustomer", inversedBy="invoice", cascade={"persist", "remove"})
     * @ORM\JoinColumn(name="folder", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"invoiceF","paymentC:inv"})
     */
    private $folder;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="invoiceFolders")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"invoiceF"})
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=PaymentCustomer::class, mappedBy="invoice", cascade={"remove"})
     * @Groups({"home", "lot", "house", "customer"})
     */
    private $payments;

    /**
     * @ORM\OneToMany(targetEntity=OptionInvoiceFolder::class, mappedBy="invoice", cascade={"remove"})
     * @Groups({"home", "lot", "house"})
     */
    private $options;

    /**
     * @ORM\OneToOne(targetEntity=FolderTerminate::class, mappedBy="invoice", cascade={"remove"})
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     */
    private $terminate;

    /**
     * @ORM\ManyToMany(targetEntity=Transaction::class, mappedBy="invoiceFolders")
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

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

        return $this;
    }

    public function getEtatR(): ?string
    {
        return $this->etatR;
    }

    public function setEtatR(string $etatR): self
    {
        $this->etatR = $etatR;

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

    public function getRembourser(): ?float
    {
        return $this->rembourser;
    }

    public function setRembourser(float $rembourser): self
    {
        $this->rembourser = $rembourser;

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

    public function getFolder(): ?FolderCustomer
    {
        $folder = $this->folder ? $this->folder : $this->terminate->getFolder();
        return $folder;
    }

    public function setFolder(?FolderCustomer $folder): self
    {
        $this->folder = $folder;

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
     * @return Collection|PaymentCustomer[]
     */
    public function getPayments(): Collection
    {
        return $this->payments;
    }

    public function addPayment(PaymentCustomer $payment): self
    {
        if (!$this->payments->contains($payment)) {
            $this->payments[] = $payment;
            $payment->setInvoice($this);
        }

        return $this;
    }

    public function removePayment(PaymentCustomer $payment): self
    {
        if ($this->payments->removeElement($payment)) {
            // set the owning side to null (unless already changed)
            if ($payment->getInvoice() === $this) {
                $payment->setInvoice(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|OptionInvoiceFolder[]
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionInvoiceFolder $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setInvoice($this);
        }

        return $this;
    }

    public function removeOption(OptionInvoiceFolder $option): self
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
     * @Groups({"invoiceF", "paymentC:inv","folderC","terminateF", "home", "lot", "house"})
     */
    public function getPaye(): float
    {
        $paye = 0;
        /** @var PaymentCustomer $payment */
        foreach ($this->payments as $payment) {
            if ($payment->getEtat() === PaymentCustomer::ETAT['VALIDE']) {
                $paye = $paye + $payment->getMontant();
            }
        }
        return $paye;
    }

    /**
     * @Groups({"invoiceF", "paymentC:inv","folderC","terminateF","repayment", "home", "lot", "house"})
     */
    public function getImpaye(): float
    {
        $impaye = $this->montant - $this->getPaye();
        return $impaye;
    }

    /**
     * @Groups({"folderC","house","repayment"})
     */
    public function getMontantReverse(): float
    {
        return $this->etatReversement('OUI');
    }

    /**
     * @Groups({"folderC","house","repayment"})
     */
    public function getMontantNonReverse(): float
    {
        return $this->etatReversement('NON');
    }

    public function etatReversement($etat)
    {
        $total = 0;
        /** @var PaymentCustomer $payment */
        foreach ($this->payments as $payment) {
            if ($etat !== null && $payment->getEtat() === PaymentCustomer::ETAT['VALIDE'] && $payment->getReverse() === PaymentCustomer::REVERSE[$etat]) {
                $total += $payment->getMontant();
            } else if ($etat === null) {
                $total += $payment->getMontant();
            }
        }
        return $total;
    }

    public function getTerminate(): ?FolderTerminate
    {
        return $this->terminate;
    }

    public function setTerminate(FolderTerminate $terminate): self
    {
        // set the owning side of the relation if necessary
        if ($terminate->getInvoice() !== $this) {
            $terminate->setInvoice($this);
        }

        $this->terminate = $terminate;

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
            $transaction->addInvoiceFolder($this);
        }

        return $this;
    }

    public function removeTransaction(Transaction $transaction): self
    {
        if ($this->transactions->removeElement($transaction)) {
            $transaction->removeInvoiceFolder($this);
        }

        return $this;
    }
    public function getFolderPath(): string
    {
        return '';
    }
}
