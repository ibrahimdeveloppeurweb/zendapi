<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Repository\Client\RenewPaymentRepository;
use App\Traits\FolderTrait;
use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\UserObjectTrait;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=RenewPaymentRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class RenewPayment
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
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"renewPayment", "invoice", "day"})
     */
    private $etat= RenewPayment::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"renewPayment", "invoice", "day"})
     */
    private $status = RenewPayment::STATUS['ATTENTE'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"renewPayment", "invoice", "day"})
     */
    private $annuler = RenewPayment::ANNULER['NON'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"renewPayment", "invoice", "day"})
     */
    private $cree = RenewPayment::CREE['WEB'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"renewPayment"})
     */
    private $reverse = RenewPayment::REVERSE['NON'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"renewPayment", "invoice", "day"})
     */
    private $compte = RenewPayment::COMPTE['CREDIT'];

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"renewPayment", "invoice", "day"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"renewPayment", "invoice", "day"})
     */
    private $loyer = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"renewPayment", "invoice", "day"})
     */
    private $charge = 0;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"renewPayment", "invoice", "day"})
     */
    private $date;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"renewPayment", "invoice", "day"})
     */
    private $mode = Payment::MODE['ESPECE'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"renewPayment", "invoice", "day"})
     */
    private $effectue = Payment::EFFECTUE['LUI MEME'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"renewPayment", "invoice"})
     */
    private $transaction;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"renewPayment", "invoice", "day"})
     */
    private $tiers;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"renewPayment", "invoice", "day"})
     */
    private $source;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"renewPayment", "invoice", "day"})
     */
    private $numero;

    /**
     * @ORM\ManyToOne(targetEntity=Invoice::class, inversedBy="renewPayments")
     * @Groups({"renewPayment", "invoice"})
     */
    private $invoice;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="renewPayments")
     * @Groups({"renewPayment", "invoice"})
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Treasury::class, inversedBy="renewPayments")
     * @ORM\JoinColumn(name="treasury", referencedColumnName="id", nullable=true)
     */
    private $treasury;

    /**
     * @ORM\ManyToOne(targetEntity=Day::class, inversedBy="renewPayments")
     * @ORM\JoinColumn(name="treasury", referencedColumnName="id", nullable=true)
     */
    private $day;

    /**
     * @ORM\OneToMany(targetEntity=OptionWallet::class, mappedBy="renewPayment")
     */
    private $wallets;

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

    public function setEtat(?string $etat): self
    {
        $this->etat = $etat;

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

    public function getAnnuler(): ?string
    {
        return $this->annuler;
    }

    public function setAnnuler(?string $annuler): self
    {
        $this->annuler = $annuler;

        return $this;
    }

    public function getCree(): ?string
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

    public function setReverse(?string $reverse): self
    {
        $this->reverse = $reverse;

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

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(?float $montant): self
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

    public function setCharge(?float $charge): self
    {
        $this->charge = $charge;

        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(?\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getMode(): ?string
    {
        return $this->mode;
    }

    public function setMode(?string $mode): self
    {
        $this->mode = $mode;

        return $this;
    }

    public function getEffectue(): ?string
    {
        return $this->effectue;
    }

    public function setEffectue(?string $effectue): self
    {
        $this->effectue = $effectue;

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

    public function getInvoice(): ?Invoice
    {
        return $this->invoice;
    }

    public function setInvoice(?Invoice $invoice): self
    {
        $this->invoice = $invoice;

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
            $wallet->setRenewPayment($this);
        }

        return $this;
    }

    public function removeWallet(OptionWallet $wallet): self
    {
        if ($this->wallets->removeElement($wallet)) {
            // set the owning side to null (unless already changed)
            if ($wallet->getRenewPayment() === $this) {
                $wallet->setRenewPayment(null);
            }
        }

        return $this;
    }
}
