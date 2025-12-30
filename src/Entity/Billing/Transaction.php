<?php

namespace App\Entity\Billing;

use App\Entity\Admin\Bill;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Entity\Admin\Disburs;
use App\Entity\Client\Invoice;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Admin\OptionDisburs;
use App\Entity\Client\InvoiceFolder;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Entity\Client\InvoicePreservation;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use App\Repository\Billing\TransactionRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=TransactionRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Transaction
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectTrait;
    const STATUS = [
        'PROCESSING' => 'PROCESSING',
        'FAILED' => 'FAILED',
        'SUCCEEDED' => 'SUCCEEDED'
    ];
    const OPERATOR = [
        'ORANGE' => 'ORANGE',
        'MTN' => 'MTN',
        'WAVE' => 'WAVE',
        'MOOV' => 'MOOV',
        'DEBITCARD' => 'DEBITCARD'
    ];
    const CONCERN = [
        'TENANT' => 'TENANT',
        'CLIENT' => 'CLIENT',
        'AGENCY' => 'AGENCY',
        'PRESERVATION_SIMAU' => 'PRESERVATION_SIMAU'
    ];
    const TYPE = [
        'PAYMENT' => 'PAYMENT',
        'PAYMENT_CUSTOMER' => 'PAYMENT_CUSTOMER',
        'PAYMENT_BILL' => 'PAYMENT_BILL',
        'DISBURSEMENT' => 'DISBURSEMENT'
    ];
    const REVERSE = [
        'NON' => 'NON',
        'OUI' => 'OUI'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"transaction"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"transaction","rent","invoice","penality","invoiceP"})
     */
    private $reference;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"transaction","rent","invoice","invoiceP","penality"})
     */
    private $amount = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"transaction"})
     */
    private $fees = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"transaction", "invoiceP"})
     */
    private $repayment = 0;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"transaction","rent","invoice","penality","invoiceP"})
     */
    private $status = Transaction::STATUS['PROCESSING'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"transaction","rent","invoice","penality", "invoiceP"})
     */
    private $operator;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"transaction"})
     */
    private $concern;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"transaction", "invoiceP"})
     */
    private $type;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"transaction"})
     */
    private $reverse = Transaction::REVERSE['NON'];

    /**
     * @ORM\ManyToMany(targetEntity=Invoice::class, inversedBy="transactions")
     * @Groups({"transaction"})
     */
    private $invoices;

    /**
     * @ORM\ManyToOne(targetEntity=Bill::class, inversedBy="transactions")
     * @Groups({"transaction"})
     */
    private $bill;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="transactions")
     */
    private $agency;

    /**
     * @ORM\ManyToMany(targetEntity=InvoiceFolder::class, inversedBy="transactions")
     * @Groups({"transaction"})
     */
    private $invoiceFolders;

    /**
     * @ORM\OneToMany(targetEntity=OptionDisburs::class, mappedBy="transaction")
     */
    private $optionDisburs;

    /**
     * @ORM\OneToOne(targetEntity=Disburs::class, cascade={"persist", "remove"})
     */
    private $disburs;

    /**
     * @ORM\ManyToOne(targetEntity=InvoicePreservation::class, inversedBy="transactions")
     */
    private $invoicePreservation;

    public function __construct()
    {
        $this->invoices = new ArrayCollection();
        $this->invoiceFolders = new ArrayCollection();
        $this->optionDisburs = new ArrayCollection();  
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(?string $reference): self
    {
        $this->reference = $reference;

        return $this;
    }

    public function getAmount(): ?float
    {
        return $this->amount;
    }

    public function setAmount(?float $amount): self
    {
        $this->amount = $amount;

        return $this;
    }

    public function getFees(): ?float
    {
        return $this->fees;
    }

    public function setFees(?float $fees): self
    {
        $this->fees = $fees;

        return $this;
    }

    public function getRepayment(): ?float
    {
        return $this->repayment;
    }

    public function setRepayment(?float $repayment): self
    {
        $this->repayment = $repayment;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): self
    {
        $this->status = $status;

        return $this;
    }

    /**
     * @return Collection<int, Invoice>
     */
    public function getInvoices(): Collection
    {
        return $this->invoices;
    }

    public function addInvoice(Invoice $invoice): self
    {
        if (!$this->invoices->contains($invoice)) {
            $this->invoices[] = $invoice;
        }

        return $this;
    }

    public function removeInvoice(Invoice $invoice): self
    {
        $this->invoices->removeElement($invoice);

        return $this;
    }

    public function getOperator(): ?string
    {
        return $this->operator;
    }

    public function setOperator(?string $operator): self
    {
        $this->operator = $operator;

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

    public function getBill(): ?Bill
    {
        return $this->bill;
    }

    public function setBill(?Bill $bill): self
    {
        $this->bill = $bill;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getReverse(): ?string
    {
        return $this->reverse;
    }

    public function setReverse(?string $reverse): self
    {
        $this->reverse = $reverse;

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
     * Recupere le beneficiaire de la transaction
     * @Groups({"transaction"})
     * @return string|null
     */
    public function getConcerne(): ?string
    {
        $nom = null;
        if ($this->type === Transaction::TYPE['PAYMENT']) { //Locataire
            $nom = count($this->invoices) > 0 && $this->invoices->last() ? $this->invoices->last()->getContract()->getTenant()->getNom() : null;
        } elseif ($this->type === Transaction::TYPE['PAYMENT_CUSTOMER']) { //Client
            $nom = null;
        } elseif ($this->type === Transaction::TYPE['PAYMENT_BILL']) { //Agence
            $nom = $this->bill ? $this->bill->getAgency()->getNom() : null;
        } elseif ($this->type === Transaction::TYPE['DISBURSEMENT']) { //Agence
            $nom = null;
        }
        return $nom;
    }

    /**
     * @return Collection<int, InvoiceFolder>
     */
    public function getInvoiceFolders(): Collection
    {
        return $this->invoiceFolders;
    }

    public function addInvoiceFolder(InvoiceFolder $invoiceFolder): self
    {
        if (!$this->invoiceFolders->contains($invoiceFolder)) {
            $this->invoiceFolders[] = $invoiceFolder;
        }

        return $this;
    }

    public function removeInvoiceFolder(InvoiceFolder $invoiceFolder): self
    {
        $this->invoiceFolders->removeElement($invoiceFolder);

        return $this;
    }

    /**
     * @return Collection<int, OptionDisburs>
     */
    public function getOptionDisburs(): Collection
    {
        return $this->optionDisburs;
    }

    public function addOptionDisbur(OptionDisburs $optionDisbur): self
    {
        if (!$this->optionDisburs->contains($optionDisbur)) {
            $this->optionDisburs[] = $optionDisbur;
            $optionDisbur->setTransaction($this);
        }

        return $this;
    }

    public function removeOptionDisbur(OptionDisburs $optionDisbur): self
    {
        if ($this->optionDisburs->removeElement($optionDisbur)) {
            // set the owning side to null (unless already changed)
            if ($optionDisbur->getTransaction() === $this) {
                $optionDisbur->setTransaction(null);
            }
        }

        return $this;
    }

    public function getDisburs(): ?Disburs
    {
        return $this->disburs;
    }

    public function setDisburs(?Disburs $disburs): self
    {
        $this->disburs = $disburs;

        return $this;
    }

    public function getInvoicePreservation(): ?InvoicePreservation
    {
        return $this->invoicePreservation;
    }

    public function setInvoicePreservation(?InvoicePreservation $invoicePreservation): self
    {
        $this->invoicePreservation = $invoicePreservation;

        return $this;
    }
}
