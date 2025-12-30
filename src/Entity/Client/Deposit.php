<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\DepositRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=DepositRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Deposit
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

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"deposit"})
     */
    private $id;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"deposit"})
     */
    private $date;

    /**
     * @ORM\Column(type="float")
     * @Groups({"deposit"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"deposit"})
     */
    private $mode;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"deposit"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"deposit"})
     */
    private $etat = Deposit::ETAT["ATTENTE"];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"deposit" ,"payment","invoice", "day"})
     */
    private $effectue = Payment::EFFECTUE['LUI MEME'];

    /**
     * Reference de la transaction du paiement VIA le paiement en ligne
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"deposit"})
     */
    private $transaction;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"deposit", "day"})
     */
    private $tiers;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"deposit", "day"})
     */
    private $source;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"deposit", "day"})
     */
    private $numero;

    /**
     * @ORM\ManyToOne(targetEntity=Owner::class, inversedBy="deposits")
     * @Groups({"deposit"})
     */
    private $owner;

    /**
     * @ORM\ManyToOne(targetEntity=Treasury::class, inversedBy="deposits")
     * @Groups({"deposit"})
     */
    private $treasury;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="deposits")
     * @Groups({"deposit"})
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=OptionWallet::class, inversedBy="deposits")
     * @Groups({"deposit"})
     */
    private $optionWallet;

    /**
     * @ORM\ManyToOne(targetEntity=Day::class, inversedBy="deposits")
     * @Groups({"deposit"})
     */
    private $day;

    /**
     * @ORM\ManyToOne(targetEntity=House::class, inversedBy="deposits")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"deposit"})
     */
    private $house;

    /**
     * @ORM\OneToOne(targetEntity=Supply::class, mappedBy="deposit", cascade={"persist", "remove"})
     */
    private $supply;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     */
    private $skipped = false;

    public function getId(): ?int
    {
        return $this->id;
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

    public function setMode(?string $mode): self
    {
        $this->mode = $mode;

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

    public function getSupply(): ?Supply
    {
        return $this->supply;
    }

    public function setSupply(?Supply $supply): self
    {
        // unset the owning side of the relation if necessary
        if ($supply === null && $this->supply !== null) {
            $this->supply->setDeposit(null);
        }

        // set the owning side of the relation if necessary
        if ($supply !== null && $supply->getDeposit() !== $this) {
            $supply->setDeposit($this);
        }

        $this->supply = $supply;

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
