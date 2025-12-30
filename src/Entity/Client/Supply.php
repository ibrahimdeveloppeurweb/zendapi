<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Entity\Accounting\Log;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use App\Repository\Client\SupplyRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=SupplyRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Supply
{
    use PhotoTrait;
    use QrCodeTrait;
    use EntityTrait;
    use FolderTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'ATTENTE' => 'ATTENTE',
        'VALIDE' => 'VALIDE',
    ];
    const MODE = [
        'ESPECE' => 'ESPECE',
        'VIREMENT' => 'VIREMENT',
        'CHEQUE' => 'CHEQUE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"supply","day"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"supply","day"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"supply","day"})
     */
    private $etat = Supply::ETAT['ATTENTE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"supply","day"})
     */
    private $mode;

    /**
     * @ORM\Column(type="float")
     * @Groups({"supply","day"})
     */
    private $montant;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"supply","day"})
     */
    private $source;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"supply","day"})
     */
    private $numero;

    /**
     * @ORM\Column(type="date")
     * @Groups({"supply","day"})
     */
    private $date;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="supplies")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"supply"})
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Day::class, inversedBy="supplies")
     * @ORM\JoinColumn(name="day", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    private $day;

    /**
     * @ORM\ManyToOne(targetEntity=Treasury::class, inversedBy="suppliesR")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"supply","day"})
     */
    private $recepteur;

    /**
     * @ORM\ManyToOne(targetEntity=Treasury::class, inversedBy="suppliesE")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"supply","day"})
     */
    private $emetteur;

    /**
     * @ORM\ManyToOne(targetEntity=Log::class, inversedBy="supplies")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"supply","day"})
     */
    private $log;

    /**
     * indique la journée de la caisse qui receptrice
     * 
     * @ORM\ManyToOne(targetEntity=Day::class, inversedBy="suppliesR")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"supply"})
     */
    private $dayR;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"supply","day"})
     */
    private $type;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"supply","day"})
     */
    private $description;

    /**
     * @ORM\OneToOne(targetEntity=Deposit::class, inversedBy="supply", cascade={"persist", "remove"})
     */
    private $deposit;

    /**
     * @ORM\ManyToOne(targetEntity=Owner::class, inversedBy="supplies")
     */
    private $owner;

    /**
     * @ORM\ManyToOne(targetEntity=House::class, inversedBy="supplies")
     */
    private $house;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     */
    private $skipped = false;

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

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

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

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(float $montant): self
    {
        $this->montant = $montant;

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

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): self
    {
        $this->date = $date;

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

    public function getDay(): ?Day
    {
        return $this->day;
    }

    public function setDay(?Day $day): self
    {
        $this->day = $day;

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

    public function getRecepteur(): ?Treasury
    {
        return $this->recepteur;
    }

    public function setRecepteur(?Treasury $recepteur): self
    {
        $this->recepteur = $recepteur;

        return $this;
    }

    public function getEmetteur(): ?Treasury
    {
        return $this->emetteur;
    }

    public function setEmetteur(?Treasury $emetteur): self
    {
        $this->emetteur = $emetteur;

        return $this;
    }

    public function getDayR(): ?Day
    {
        return $this->dayR;
    }

    public function setDayR(?Day $dayR): self
    {
        $this->dayR = $dayR;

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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'approvisionement/';
    }

    public function getDeposit(): ?Deposit
    {
        return $this->deposit;
    }

    public function setDeposit(?Deposit $deposit): self
    {
        $this->deposit = $deposit;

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

    public function getHouse(): ?House
    {
        return $this->house;
    }

    public function setHouse(?House $house): self
    {
        $this->house = $house;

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
