<?php

namespace App\Entity\Client;

use App\Entity\Client\Day;
use App\Traits\PhotoTrait;
use App\Traits\FolderTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use App\Entity\Client\Treasury;
use App\Entity\Client\Repayment;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\InvoiceFolder;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Repository\Client\PaymentCustomerRepository;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=PaymentCustomerRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class PaymentCustomer
{
    use QrCodeTrait;
    use PhotoTrait;
    use FolderTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'ATTENTE' => 'ATTENTE',
        'VALIDE' => 'VALIDE',
        'INVALIDE' => 'INVALIDE',
        'REJETE' => 'REJETE'
    ];
    const STATUS = [
        'CONFIRMER' => 'CONFIRMER',
        'ATTENTE' => 'ATTENTE'
    ];
    const EFFECTUE = [
        'AUTRE' => 'AUTRE',
        'LUI MEME' => 'LUI MEME'
    ];
    const CREE = [
        'WEB' => 'WEB',
        'USSD' => 'USSD',
        'EN LIGNE' => 'EN LIGNE'
    ];
    const MODE = [
        'ESPECE' => 'ESPECE',
        'CHEQUE' => 'CHEQUE',
        'VIREMENT' => 'VIREMENT',
        'VERSEMENT' => 'VERSEMENT',
        'MOBILE MONEY' => 'MOBILE MONEY',
        'WAVE' => 'WAVE'
    ];
    const REVERSE = [
        'OUI' => 'OUI',
        'NON' => 'NON'
    ];
    const COMPTE = [
        'DEBIT' => 'DEBIT',
        'CREDIT' => 'CREDIT'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paymentC","invoiceF", "home", "lot", "house"})
     */
    private $etat = PaymentCustomer::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paymentC","invoiceF","day", "home", "lot", "house"})
     */
    private $status = PaymentCustomer::STATUS['ATTENTE'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentC","invoiceF","day", "home", "lot", "house"})
     */
    private $cree = Payment::CREE['WEB'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paymentC","repayment", "home", "lot", "house"})
     */
    private $reverse = PaymentCustomer::REVERSE['NON'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paymentC","day", "home", "lot", "house"})
     */
    private $compte = PaymentCustomer::COMPTE['CREDIT'];

    /**
     * @ORM\Column(type="float")
     * @Groups({"paymentC","invoiceF","day","repayment", "home", "lot", "house"})
     */
    private $montant;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"paymentC","invoiceF","day","repayment", "home", "lot", "house"})
     */
    private $date;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paymentC","invoiceF","day", "home", "lot", "house"})
     */
    private $mode = PaymentCustomer::MODE['ESPECE'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentC","invoiceF", "home", "lot", "house"})
     */
    private $effectue = PaymentCustomer::EFFECTUE['LUI MEME'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentC","invoiceF","day", "home", "lot", "house"})
     */
    private $tiers;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentC","invoiceF","day", "home", "lot", "house"})
     */
    private $source;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentC","invoiceF","day", "home", "lot", "house"})
     */
    private $numero;

    /**
     * @ORM\ManyToOne(targetEntity=InvoiceFolder::class, inversedBy="payments")
     * @ORM\JoinColumn(name="invoice", referencedColumnName="id", nullable=false)
     * @Groups({"paymentC:inv", "day"})
     */
    private $invoice;

    /**
     * @ORM\ManyToOne(targetEntity=Treasury::class, inversedBy="paymentCustomers")
     * @ORM\JoinColumn(name="treasury", referencedColumnName="id", nullable=true)
     */
    private $treasury;

    /**
     * @ORM\ManyToOne(targetEntity=Day::class, inversedBy="paymentsCustomer")
     * @ORM\JoinColumn(name="day", referencedColumnName="id", nullable=true)
     */
    private $day;

    /**
     * @ORM\ManyToOne(targetEntity=Repayment::class, inversedBy="paymentCustomers")
     * @ORM\JoinColumn(name="repayment", referencedColumnName="id", nullable=true)
     */
    private $repayment;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="paymentCustomers")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", nullable=false)
     * @Groups({"paymentC"})
     */
    private $agency;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $transaction;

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

    public function getCree()
    {
        return $this->cree;
    }

    public function setCree(?string $cree): self
    {
        $this->cree = $cree;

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
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'paiement_client/';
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

    public function getInvoice(): ?InvoiceFolder
    {
        return $this->invoice;
    }

    public function setInvoice(?InvoiceFolder $invoice): self
    {
        $this->invoice = $invoice;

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

    public function getRepayment(): ?Repayment
    {
        return $this->repayment;
    }

    public function setRepayment(?Repayment $repayment): self
    {
        $this->repayment = $repayment;

        return $this;
    }

    public function getTransaction(): ?string
    {
        return $this->transaction;
    }

    public function setTransaction(?string $transaction): self
    {
        $this->transaction = $transaction;

        return $this;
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
