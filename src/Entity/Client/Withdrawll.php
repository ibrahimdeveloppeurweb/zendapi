<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\WithdrawllRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=WithdrawllRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Withdrawll
{       
    use QrCodeTrait;
    use FolderTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;

    const ETAT = [
        'ATTENTE' => 'ATTENTE',
        'VALIDE' => 'VALIDE',
        'INVALIDE' => 'INVALIDE',
        'REJETE' => 'REJETE'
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
     * @Groups({"withdrawll"})
     */
    private $id;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"withdrawll"})
     */
    private $date;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"withdrawll"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"withdrawll"})
     */
    private $mode;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"withdrawll"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"withdrawll"})
     */
    private $etat = Withdrawll::ETAT["ATTENTE"];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"withdrawll"})
     */
    private $reverse = Withdrawll::REVERSE["NON"];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"withdrawll","payment","invoice", "day"})
     */
    private $effectue = Payment::EFFECTUE['LUI MEME'];

    /**
     * Reference de la transaction du paiement VIA le paiement en ligne
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"withdrawll"})
     */
    private $transaction;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"withdrawll", "day"})
     */
    private $tiers;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"withdrawll", "day"})
     */
    private $source;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"withdrawll", "day"})
     */
    private $numero;


    /**
     * @ORM\ManyToOne(targetEntity=Owner::class, inversedBy="withdrawll")
     * @Groups({"withdrawll"})
     */
    private $owner;

    /**
     * @ORM\ManyToOne(targetEntity=Treasury::class, inversedBy="withdrawll")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"withdrawll"})
     */
    private $treasury;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="withdrawll")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"withdrawll"})
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=OptionWallet::class, inversedBy="")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"withdrawll"})
     */
    private $optionWallet;

    /**
     * @ORM\ManyToOne(targetEntity=Day::class, inversedBy="withdrawll")
     * @ORM\JoinColumn(name="day", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"withdrawll"})
     */
    private $day;

    /**
     * @ORM\ManyToOne(targetEntity=House::class, inversedBy="withdrawlls")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"withdrawll"})
     */
    private $house;

    /**
     * @ORM\OneToOne(targetEntity=Spent::class, mappedBy="withdrawll", cascade={"persist", "remove"})
     */
    private $spent;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     */
    private $skipped = false;

    /**
     * @ORM\ManyToOne(targetEntity=Repayment::class, inversedBy="withdrawlls")
     * @ORM\JoinColumn(nullable=true)
     */
    private $repayment;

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

    public function getMontant(): ?string
    {
        return $this->montant;
    }

    public function setMontant(?string $montant): self
    {
        $this->montant = $montant;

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

    public function setEffectue(string $effectue): self
    {
        $this->effectue = $effectue;

        return $this;
    }

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(?string $libelle): self
    {
        $this->libelle = $libelle;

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

    public function getTransaction(): ?string
    {
        return $this->transaction;
    }

    public function setTransaction(string $transaction): self
    {
        $this->transaction = $transaction;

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

    public function getOwner(): ?Owner
    {
        return $this->owner;
    }

    public function setOwner(?Owner $owner): self
    {
        $this->owner = $owner;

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

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(?Agency $agency): self
    {
        $this->agency = $agency;

        return $this;
    }

    public function getOptionWallet(): ?OptionWallet
    {
        return $this->optionWallet;
    }

    public function setOptionWallet(?OptionWallet $optionWallet): self
    {
        $this->optionWallet = $optionWallet;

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

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'ressource/';
    }

    public function getHouse(): ?House
    {
        return $this->house;
    }

    public function setHouse(?House $house): self
    {
        $this->house = $house;

        return $this;
    }

    public function getSpent(): ?Spent
    {
        return $this->spent;
    }

    public function setSpent(?Spent $spent): self
    {
        // unset the owning side of the relation if necessary
        if ($spent === null && $this->spent !== null) {
            $this->spent->setWithdrawll(null);
        }

        // set the owning side of the relation if necessary
        if ($spent !== null && $spent->getWithdrawll() !== $this) {
            $spent->setWithdrawll($this);
        }

        $this->spent = $spent;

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

    public function getReverse(): ?string
    {
        return $this->reverse;
    }

    public function setReverse(string $reverse): self
    {
        $this->reverse = $reverse;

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
}
