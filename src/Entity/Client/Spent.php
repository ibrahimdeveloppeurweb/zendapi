<?php

namespace App\Entity\Client;

use App\Entity\Accounting\Log;
use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Entity\Admin\Agency;
use App\Entity\Budget\OptionBudget;
use App\Entity\Client\Treasury;
use App\Entity\Trustee\HomeCo;
use App\Entity\Trustee\HouseCo;
use App\Entity\Trustee\Infrastructure;
use App\Entity\Trustee\Trustee;
use App\Helpers\EntityHelper;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use App\Repository\Clien\FundRequestRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=SpentRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Spent
{
    use PhotoTrait;
    use FolderTrait;
    use QrCodeTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'VALIDE' => 'VALIDE',
        'INVALIDE' => 'INVALIDE'
    ];
    const STATUS = [
        'ATTENTE' => 'ATTENTE',
        'CONFIRMER' => 'CONFIRMER'
    ];
    const PRIORITE = [
        'URGENT' => 'URGENT',
        'MOYEN' => 'MOYEN',
        'NON' => 'NON'
    ];
    const TYPE = [
        'STANDARD' => 'STANDARD',
        'PROPRIETAIRE' => 'PROPRIETAIRE'
    ];

    const REVERSE = [
        'OUI' => 'OUI',
        'NON' => 'NON'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"spent","day"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"spent","day"})
     */
    private $type = self::TYPE['STANDARD'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"spent", "repayment"})
     */
    private $reverse = self::REVERSE['NON'];

    /**
     * @ORM\Column(type="date")
     * @Groups({"spent","day", "repayment"})
     */
    private $date;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"spent", "day", "repayment"})
     */
    private $motif;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"spent","day"})
     */
    private $priorite;

    /**
     * @ORM\Column(type="string", length=500, nullable=true)
     * @Groups({"spent","day"})
     */
    private $description;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"spent","day", "repayment"})
     */
    private $etat = Spent::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"spent","day"})
     */
    private $status = Spent::STATUS['ATTENTE'];

    /**
     * @ORM\Column(type="float")
     * @Groups({"spent","day", "repayment"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"spent","day"})
     */
    private $montantHt = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"spent","day"})
     */
    private $montantTva = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"spent","day"})
     */
    private $montantRemise = 0;

    /**
     * @ORM\ManyToOne(targetEntity=Treasury::class, inversedBy="spents")
     * @ORM\JoinColumn(name="treasury", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"spent"})
     */
    private $treasury;

    /**
     * @ORM\ManyToOne(targetEntity=Day::class, inversedBy="spents")
     * @ORM\JoinColumn(name="day", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"spent"})
     */
    private $day;

    /**
     * @ORM\OneToMany(targetEntity=OptionSpent::class, mappedBy="spent", cascade={"remove"})
     * @Groups({"spent"})
     */
    private $options;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="spents")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=House::class, inversedBy="spents")
     * @Groups({"spent"})
     */
    private $house;

    /**
     * @ORM\ManyToOne(targetEntity=Repayment::class, inversedBy="spents")
     */
    private $repayment;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"spent"})
     */
    private $receiver;


    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="spents")
     * @Groups({"spent"})
     */
    private $trustee;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"spent"})
     */
    private $concern = EntityHelper::CONCERN['AGENCY'];

    /**
     * @ORM\ManyToOne(targetEntity=Log::class, inversedBy="spents")
     * @Groups({"spent"})
     */
    private $log;

    /**
     * @ORM\ManyToOne(targetEntity=HouseCo::class, inversedBy="spents")
     * @Groups({"spent","budget"})
     */
    private $houseCo;

    /**
     * @ORM\ManyToOne(targetEntity=HomeCo::class, inversedBy="spents")
     * @Groups({"spent","budget"})
     */
    private $homeCo;

    /**
     * @ORM\ManyToOne(targetEntity=Infrastructure::class, inversedBy="spents")
     * @Groups({"spent","budget"})
     */
    private $infrastructure;

    /**
     * @ORM\ManyToOne(targetEntity=OptionBudget::class, inversedBy="spents")
     * @Groups({"spent"})
     */
    private $ligne;

    /**
     * @ORM\ManyToOne(targetEntity=Rental::class, inversedBy="spents")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"spent","budget"})
     */
    private $rental;

    /**
     * @ORM\OneToOne(targetEntity=Withdrawll::class, inversedBy="spent", cascade={"persist", "remove"})
     */
    private $withdrawll;

    /**
     * @ORM\ManyToOne(targetEntity=Owner::class, inversedBy="spents")
     */
    private $owner;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     */
    private $skipped = false;


    public function __construct()
    {
        $this->options = new ArrayCollection();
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

    public function getMotif(): ?string
    {
        return $this->motif;
    }

    public function setMotif(string $motif): self
    {
        $this->motif = $motif;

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

    public function getReverse(): ?string
    {
        return $this->reverse;
    }

    public function setReverse(string $reverse): self
    {
        $this->reverse = $reverse;

        return $this;
    }

    public function getPriorite(): ?string
    {
        return $this->priorite;
    }

    public function setPriorite(string $priorite): self
    {
        $this->priorite = $priorite;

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

    public function getMontantHt(): ?float
    {
        return $this->montantHt;
    }

    public function setMontantHt(float $montantHt): self
    {
        $this->montantHt = $montantHt;

        return $this;
    }

    public function getMontantTva(): ?float
    {
        return $this->montantTva;
    }

    public function setMontantTva(float $montantTva): self
    {
        $this->montantTva = $montantTva;

        return $this;
    }

    public function getMontantRemise(): ?float
    {
        return $this->montantRemise;
    }

    public function setMontantRemise(float $montantRemise): self
    {
        $this->montantRemise = $montantRemise;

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

    /**
     * @return Collection|OptionSpent[]
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionSpent $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setSpent($this);
        }

        return $this;
    }

    public function removeOption(OptionSpent $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getSpent() === $this) {
                $option->setSpent(null);
            }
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
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'depense/';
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

    public function getRepayment(): ?Repayment
    {
        return $this->repayment;
    }

    public function setRepayment(?Repayment $repayment): self
    {
        $this->repayment = $repayment;

        return $this;
    }

    public function getReceiver(): ?string
    {
        return $this->receiver;
    }

    public function setReceiver(?string $receiver): self
    {
        $this->receiver = $receiver;

        return $this;
    }

    public function getTrustee(): ?Trustee
    {
        return $this->trustee;
    }

    public function setTrustee(?Trustee $trustee): self
    {
        $this->trustee = $trustee;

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

    public function getLog(): ?Log
    {
        return $this->log;
    }

    public function setLog(?Log $log): self
    {
        $this->log = $log;

        return $this;
    }

    public function getHouseCo(): ?HouseCo
    {
        return $this->houseCo;
    }

    public function setHouseCo(?HouseCo $houseCo): self
    {
        $this->houseCo = $houseCo;

        return $this;
    }

    public function getHomeCo(): ?HomeCo
    {
        return $this->homeCo;
    }

    public function setHomeCo(?HomeCo $homeCo): self
    {
        $this->homeCo = $homeCo;

        return $this;
    }

    public function getInfrastructure(): ?Infrastructure
    {
        return $this->infrastructure;
    }

    public function setInfrastructure(?Infrastructure $infrastructure): self
    {
        $this->infrastructure = $infrastructure;

        return $this;
    }

    public function getLigne(): ?OptionBudget
    {
        return $this->ligne;
    }

    public function setLigne(?OptionBudget $ligne): self
    {
        $this->ligne = $ligne;

        return $this;
    }

    public function getRental(): ?Rental
    {
        return $this->rental;
    }

    public function setRental(?Rental $rental): self
    {
        $this->rental = $rental;

        return $this;
    }

    public function getWithdrawll(): ?Withdrawll
    {
        return $this->withdrawll;
    }

    public function setWithdrawll(?Withdrawll $withdrawll): self
    {
        $this->withdrawll = $withdrawll;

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
