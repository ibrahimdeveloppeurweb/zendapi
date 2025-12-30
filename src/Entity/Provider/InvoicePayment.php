<?php

namespace App\Entity\Provider;

use App\Entity\Accounting\Log;
use App\Entity\Admin\Agency;
use App\Entity\Client\Provider;
use App\Entity\Client\Treasury;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=InvoicePayementRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class InvoicePayment
{
    use EntityTrait;
    use FolderTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;

    const MODE = [
        'ESPECE' => 'ESPECE',
        'CHEQUE' => 'CHEQUE',
        'VIREMENT' => 'VIREMENT',
        'VERSEMENT' => 'VERSEMENT',
        'MOBILE MONEY' => 'MOBILE MONEY',
        'WAVE' => 'WAVE',
        'CARTE' => 'CARTE',
        'ORANGE' => 'ORANGE',
        'MTN' => 'MTN',
        'MOOV' => 'MOOV'
    ];

    const ETAT = [
        'VALIDE' => 'VALIDE',
        'INVALIDE' => 'INVALIDE'
    ];
    
    const EFFECTUE = [
        'AUTRE' => 'AUTRE',
        'LUI MEME' => 'LUI MEME'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="date")
     * @Groups({"invoiceP","invoiceCo"})
     */
    private $date;

    /**
     * @ORM\Column(type="float")
     * @Groups({"invoiceP", "invoiceCo"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"invoiceP","invoiceCo"})
     */
    private $effectue = self::EFFECTUE['LUI MEME'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"invoiceP","invoiceCo"})
     */
    private $mode = self::MODE['ESPECE'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"invoiceP"})
     */
    private $tiers;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"invoiceP", "invoiceCo"})
     */
    private $source;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"invoiceP", "invoiceCo"})
     */
    private $numero;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="invoicePayments")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=InvoiceCo::class, inversedBy="payments")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"invoiceP"})
     */
    private $invoice;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"invoiceP", "invoiceCo"})
     */
    private $etat = self::ETAT['INVALIDE'];

    /**
     * @ORM\ManyToOne(targetEntity=Provider::class, inversedBy="payments")
     * @Groups({"invoiceP"})
     */
    private $provider;

    /**
     * @ORM\ManyToOne(targetEntity=Treasury::class, inversedBy="invoicePayments")
     * @Groups({"invoiceP"})
     */
    private $treasury;

    /**
     * @ORM\ManyToOne(targetEntity=Log::class, inversedBy="invoicePayments")
     */
    private $log;

    /**
     * @ORM\ManyToOne(targetEntity=InvoiceCoOwner::class, inversedBy="payments")
     */
    private $invoiceCoOwner;

    public function __construct()
    {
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

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(float $montant): self
    {
        $this->montant = $montant;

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

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(?Agency $agency): self
    {
        $this->agency = $agency;

        return $this;
    }

    public function getInvoice(): ?InvoiceCo
    {
        return $this->invoice;
    }

    public function setInvoice(?InvoiceCo $invoice): self
    {
        $this->invoice = $invoice;

        return $this;
    }

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(?string $etat): self
    {
        $this->etat = $etat;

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

    public  function getFolderPath(): string
    {
        return 'uploads/' . $this->uuid . '_' . str_replace(' ', '', $this->code) . '/';
    }

    public function getProvider(): ?Provider
    {
        return $this->provider;
    }

    public function setProvider(?Provider $provider): self
    {
        $this->provider = $provider;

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

    public function getLog(): ?Log
    {
        return $this->log;
    }

    public function setLog(?Log $log): self
    {
        $this->log = $log;

        return $this;
    }

    public function getInvoiceCoOwner(): ?InvoiceCoOwner
    {
        return $this->invoiceCoOwner;
    }

    public function setInvoiceCoOwner(?InvoiceCoOwner $invoiceCoOwner): self
    {
        $this->invoiceCoOwner = $invoiceCoOwner;

        return $this;
    } 
}
