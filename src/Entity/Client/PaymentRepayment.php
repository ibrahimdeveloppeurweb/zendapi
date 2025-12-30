<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\FolderTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use App\Repository\Client\PaymentRepaymentRepository;

/**
 * @ORM\Entity(repositoryClass=PaymentRepaymentRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class PaymentRepayment
{
    use QrCodeTrait;
    use PhotoTrait;
    use FolderTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'VALIDE' => 'VALIDE',
        'INVALIDE' => 'INVALIDE'
    ];
    const STATUS = [
        'CONFIRMER' => 'CONFIRMER',
        'ATTENTE' => 'ATTENTE'
    ];
    const EFFECTUE = [
        'AUTRE' => 'AUTRE',
        'LUI MEME' => 'LUI MEME'
    ];
    const COMPTE = [
        'DEBIT' => 'DEBIT',
        'CREDIT' => 'CREDIT'
    ];
    const MODE = [
        'ESPECE' => 'ESPECE',
        'CHEQUE' => 'CHEQUE',
        'VIREMENT' => 'VIREMENT',
        'VERSEMENT' => 'VERSEMENT',
        'MOBILE MONEY' => 'MOBILE MONEY',
        'WAVE' => 'WAVE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paymentR", "invoiceR", "day"})
     */
    private $etat = Payment::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paymentR", "invoiceR", "day"})
     */
    private $status = Payment::STATUS['ATTENTE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paymentR", "invoiceR", "day"})
     */
    private $compte = Payment::COMPTE['CREDIT'];

    /**
     * @ORM\Column(type="float")
     * @Groups({"paymentR", "invoiceR", "day"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"paymentR", "invoiceR", "day"})
     */
    private $date;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paymentR", "invoiceR", "day"})
     */
    private $mode = Payment::MODE['ESPECE'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentR","invoiceR", "day"})
     */
    private $effectue = Payment::EFFECTUE['LUI MEME'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentR", "invoiceR", "day"})
     */
    private $tiers;

    /**
     * @ORM\ManyToOne(targetEntity=InvoiceRepayment::class, inversedBy="payments")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"paymentR","day"})
     */
    private $invoice;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentR", "invoiceR", "day"})
     */
    private $source;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentR", "invoiceR", "day"})
     */
    private $numero;

    /**
     * @ORM\ManyToOne(targetEntity=Treasury::class, inversedBy="paymentRepayments")
     * @ORM\JoinColumn(name="treasury", referencedColumnName="id", nullable=true)
     * @Groups({"paymentR", "invoiceR", "day"})
     */
    private $treasury;

    /**
     * @ORM\ManyToOne(targetEntity=Day::class, inversedBy="paymentRepayments")
     * @ORM\JoinColumn(name="day", referencedColumnName="id", nullable=true)
     * @Groups({"paymentR"})
     */
    private $day;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="paymentRepayments")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", nullable=false)
     */
    private $agency;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     */
    private $skipped = false;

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

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getCompte(): ?string
    {
        return $this->compte;
    }

    public function setCompte(string $compte): self
    {
        $this->compte = $compte;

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

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getMode(): ?string
    {
        return $this->mode;
    }

    public function setMode(string $mode): self
    {
        $this->mode = $mode;

        return $this;
    }

    public function getEffectue(): ?string
    {
        return $this->effectue;
    }

    public function setEffectue(string $effectue): self
    {
        $this->effectue = $effectue;

        return $this;
    }

    public function getTiers(): ?string
    {
        return $this->tiers;
    }

    public function setTiers(?string $tiers): self
    {
        $this->tiers = $tiers;

        return $this;
    }

    public function getSource(): ?string
    {
        return $this->source;
    }

    public function setSource(?string $source): self
    {
        $this->source = $source;

        return $this;
    }

    public function getNumero(): ?string
    {
        return $this->numero;
    }

    public function setNumero(?string $numero): self
    {
        $this->numero = $numero;

        return $this;
    }

    public function getInvoice(): ?InvoiceRepayment
    {
        return $this->invoice;
    }

    public function setInvoice(?InvoiceRepayment $invoice): self
    {
        $this->invoice = $invoice;
        if (!$this->invoice->getPayments()->contains($this)) {
            $this->invoice->addPayment($this);
        }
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

    public function getDay(): ?Day
    {
        return $this->day;
    }

    public function setDay(?Day $day): self
    {
        $this->day = $day;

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

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'payment_reversement/';
    }

    public function getSkipped(): ?bool
    {
        return $this->skipped;
    }

    public function setSkipped(?bool $skipped): self
    {
        $this->skipped = $skipped;

        return $this;
    }
}
