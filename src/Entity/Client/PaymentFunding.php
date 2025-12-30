<?php

namespace App\Entity\Client;

use App\Entity\Client\Day;
use App\Traits\PhotoTrait;
use App\Traits\FolderTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\Treasury;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use App\Repository\Client\PaymentFundingRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=PaymentFundingRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class PaymentFunding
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
     * @Groups({"paymentF","invoiceFu","day"})
     */
    private $etat = PaymentFunding::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paymentF","invoiceFu","day"})
     */
    private $status = PaymentFunding::STATUS['ATTENTE'];

    /**
     * @ORM\Column(type="float")
     * @Groups({"paymentF","invoiceFu","day"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"paymentF","invoiceFu","day"})
     */
    private $date;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paymentF","invoiceFu","day"})
     */
    private $mode = PaymentFunding::MODE['ESPECE'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentF","invoiceFu","day"})
     */
    private $effectue = PaymentFunding::EFFECTUE['LUI MEME'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentF","invoiceFu","day"})
     */
    private $tiers;

    /**
     * @ORM\ManyToOne(targetEntity=InvoiceFunding::class, inversedBy="payments")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"paymentF","day"})
     */
    private $invoice;

    /**
     * @ORM\ManyToOne(targetEntity=Treasury::class, inversedBy="paymentsFundings")
     * @ORM\JoinColumn(name="treasury", referencedColumnName="id", nullable=true)
     */
    private $treasury;

    /**
     * @ORM\ManyToOne(targetEntity=Day::class, inversedBy="paymentsFunding")
     * @ORM\JoinColumn(name="day", referencedColumnName="id", nullable=true)
     */
    private $day;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="paymentFundings")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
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

    public function getInvoice(): ?InvoiceFunding
    {
        return $this->invoice;
    }

    public function setInvoice(?InvoiceFunding $invoice): self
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
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'paiement_financement/';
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
