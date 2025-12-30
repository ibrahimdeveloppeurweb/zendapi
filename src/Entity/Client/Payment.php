<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\FolderTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use App\Repository\Client\PaymentRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=PaymentRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Payment
{
    use QrCodeTrait;
    use PhotoTrait;
    use FolderTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'VALIDE' => 'VALIDE',
        'INVALIDE' => 'INVALIDE',
        'REJETE' => 'REJETE'
    ];
    const STATUS = [
        'CONFIRMER' => 'CONFIRMER',
        'ATTENTE' => 'ATTENTE'
    ];
    const ANNULER = [
        'OUI' => 'OUI',
        'NON' => 'NON'
    ];
    const EFFECTUE = [
        'AUTRE' => 'AUTRE',
        'LUI MEME' => 'LUI MEME'
    ];
    const COMPTE = [
        'DEBIT' => 'DEBIT',
        'CREDIT' => 'CREDIT'
    ];
    const CREE = [
        'WEB' => 'WEB',
        'USSD' => 'USSD',
        'EN LIGNE' => 'EN LIGNE',
        'MOBILE' => 'MOBILE'
    ];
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
    const REVERSE = [
        'OUI' => 'OUI',
        'NON' => 'NON'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"payment", "invoice", "day"})
     */
    private $etat = Payment::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"payment", "invoice", "day"})
     */
    private $status = Payment::STATUS['ATTENTE'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"payment", "invoice", "day"})
     */
    private $annuler = Payment::ANNULER['NON'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"payment", "invoice", "day"})
     */
    private $cree = Payment::CREE['WEB'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"payment"})
     */
    private $reverse = Payment::REVERSE['NON'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"payment", "invoice", "day"})
     */
    private $compte = Payment::COMPTE['CREDIT'];

    /**
     * @ORM\Column(type="float")
     * @Groups({"payment", "invoice", "day"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"payment", "invoice", "day"})
     */
    private $loyer = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"payment", "invoice", "day"})
     */
    private $charge = 0;

    /**
     * Montant reversé pour le loyer net de ce paiement
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"payment", "invoice", "day"})
     */
    private $montantReverseLoyerNetPartiel = 0;

    /**
     * Montant reversé pour les charges de ce paiement
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"payment", "invoice", "day"})
     */
    private $montantReverseChargesPartiel = 0;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"payment", "invoice", "day"})
     */
    private $date;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"payment", "invoice", "day"})
     */
    private $mode = Payment::MODE['ESPECE'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"payment","invoice", "day"})
     */
    private $effectue = Payment::EFFECTUE['LUI MEME'];

    /**
     * Reference de la transaction du paiement VIA le paiement en ligne
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"payment", "invoice"})
     */
    private $transaction;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"payment", "invoice", "day"})
     */
    private $tiers;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"payment", "invoice", "day"})
     */
    private $source;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"payment", "invoice", "day"})
     */
    private $numero;

    /**
     * @ORM\ManyToOne(targetEntity=Invoice::class, inversedBy="payments")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"payment", "day"})
     */
    private $invoice;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="invoices")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", nullable=false)
     * @Groups({"payment", "invoice"})
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Treasury::class, inversedBy="payments")
     * @ORM\JoinColumn(name="treasury", referencedColumnName="id", nullable=true)
     */
    private $treasury;

    /**
     * @ORM\ManyToOne(targetEntity=Day::class, inversedBy="payments")
     * @ORM\JoinColumn(name="day", referencedColumnName="id", nullable=true)
     */
    private $day;

    /**
     * @ORM\OneToMany(targetEntity=OptionWallet::class, mappedBy="payment")
     */
    private $wallets;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     */
    private $skipped = false;

    public function __construct()
    {
        $this->wallets = new ArrayCollection();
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

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getAnnuler(): ?string
    {
        return $this->annuler;
    }

    public function setAnnuler(string $annuler): self
    {
        $this->annuler = $annuler;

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

    public function getLoyer(): ?float
    {
        return $this->loyer;
    }

    public function setLoyer(float $loyer): self
    {
        $this->loyer = $loyer;

        return $this;
    }

    public function getCharge(): ?float
    {
        return $this->charge;
    }

    public function setCharge(float $charge): self
    {
        $this->charge = $charge;

        return $this;
    }

    public function getMontantReverseLoyerNetPartiel(): ?float
    {
        return $this->montantReverseLoyerNetPartiel;
    }

    public function setMontantReverseLoyerNetPartiel(float $montantReverseLoyerNetPartiel): self
    {
        $this->montantReverseLoyerNetPartiel = $montantReverseLoyerNetPartiel;

        return $this;
    }

    public function getMontantReverseChargesPartiel(): ?float
    {
        return $this->montantReverseChargesPartiel;
    }

    public function setMontantReverseChargesPartiel(float $montantReverseChargesPartiel): self
    {
        $this->montantReverseChargesPartiel = $montantReverseChargesPartiel;

        return $this;
    }
    
    /**
     * Vérifie si le paiement est complètement reversé
     * @Groups({"payment"})
     */
    public function isPaymentFullyReversed(): bool
    {
        return 
            $this->montantReverseLoyerNetPartiel >= $this->loyer &&
            $this->montantReverseChargesPartiel >= $this->charge;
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

    public function getInvoice(): ?Invoice
    {
        return $this->invoice;
    }

    public function setInvoice(?Invoice $invoice): self
    {
        $this->invoice = $invoice;
        if (!$this->invoice->getPayments()->contains($this)) {
            $this->invoice->addPayment($this);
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

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'paiement_locataire/';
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

    public function getTransaction(): ?string
    {
        return $this->transaction;
    }

    public function setTransaction(string $transaction): self
    {
        $this->transaction = $transaction;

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
            $wallet->setPayment($this);
        }

        return $this;
    }

    public function removeWallet(OptionWallet $wallet): self
    {
        if ($this->wallets->removeElement($wallet)) {
            // set the owning side to null (unless already changed)
            if ($wallet->getPayment() === $this) {
                $wallet->setPayment(null);
            }
        }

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
