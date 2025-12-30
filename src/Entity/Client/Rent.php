<?php

namespace App\Entity\Client;

use App\Traits\FolderTrait;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\RentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;


/**
 * @ORM\Entity(repositoryClass=RentRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Rent
{
    use QrCodeTrait;
    use FolderTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    const TYPE = [
        'LOYER' => 'LOYER',
        'AVANCE' => 'AVANCE'
    ];
    const TRIMESTRE = [
        'PREMIER' => 'PREMIER',
        'DEUXIEME' => 'DEUXIEME',
        'TROISIEME' => 'TROISIEME',
        'QUATRIEME ' => 'QUATRIEME'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"house", "rent", "penality","contract"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"rent", "penality", "invoice","contract"})
     */
    private $type = Rent::TYPE['LOYER'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"rent", "penality", "invoice","contract"})
     */
    private $trimestre;

    /**
     * @ORM\Column(type="string", length=500, nullable=true)
     * @Groups({"rent", "penality", "notice","contract"})
     */
    private $mois;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"rent", "penality","contract"})
     */
    private $date;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"rent", "penality", "notice","contract"})
     */
    private $loyer;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"rent", "penality", "notice","contract"})
     */
    private $charge;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"rent", "penality", "notice","contract"})
     */
    private $montant;

    /**
     * @ORM\OneToOne(targetEntity=Invoice::class, inversedBy="rent", cascade={"persist", "remove"})
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     * @Groups({"rent","dashboard", "notice","contract"})
     */
    private $invoice;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Contract", inversedBy="rents")
     * @ORM\JoinColumn(name="contract", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"rent"})
     */
    private $contract;

    /**
     * @ORM\OneToOne(targetEntity=Penality::class, mappedBy="rent", cascade={"remove"})
     * @Groups({"rent"})
     */
    private $penality;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="rents")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Notice", mappedBy="rent", cascade={"remove"})
     */
    private $notices;

    /**
     * @ORM\OneToOne(targetEntity=Electricite::class, mappedBy="rent", cascade={"persist", "remove"})
     */
    private $electricite;

    /**
     * @ORM\ManyToOne(targetEntity=GroupedContract::class, inversedBy="rents")
     * @ORM\JoinColumn(name="GroupedContract", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"rent"})
     */
    private $groupedContract;

    public function __construct()
    {
        $this->notices = new ArrayCollection();
    }

    public function getId(): ?float
    {
        return $this->id;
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

    public function getTrimestre(): ?string
    {
        return $this->trimestre;
    }

    public function setTrimestre(?string $trimestre): self
    {
        $this->trimestre = $trimestre;

        return $this;
    }

    public function getMois(): ?string
    {
        return $this->mois;
    }

    public function setMois(string $mois): self
    {
        $this->mois = $mois;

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

    public function getInvoice(): ?Invoice
    {
        return $this->invoice;
    }

    public function setInvoice(?Invoice $invoice): self
    {
        $this->invoice = $invoice;

        return $this;
    }

    public function getPenality(): ?Penality
    {
        return $this->penality;
    }

    public function setPenality(?Penality $penality): self
    {
        // unset the owning side of the relation if necessary
        if ($penality === null && $this->penality !== null) {
            $this->penality->setRent(null);
        }

        // set the owning side of the relation if necessary
        if ($penality !== null && $penality->getRent() !== $this) {
            $penality->setRent($this);
        }

        $this->penality = $penality;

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

    public function getContract(): ?Contract
    {
        return $this->contract;
    }

    public function setContract(?Contract $contract): self
    {
        $this->contract = $contract;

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

    /**
     * @return ArrayCollection
     */
    public function getNotices()
    {
        return $this->notices;
    }

    public function addNotice(?Notice $notice): self
    {
        if (!$this->notices->contains($notice)) {
            $this->notices[] = $notice;
            $notice->setRent($this);
        }
        return $this;
    }

    public function removeNotice(Notice $notice): self
    {
        if ($this->notices->contains($notice)) {
            $this->notices->removeElement($notice);
            // set the owning side to null (unless already changed)
            if ($notice->getRent() === $this) {
                $notice->setRent(null);
            }
        }
        return $this;
    }
    public function getFolderPath(): string
    {
        return '';
    }

    /**
     * @Groups({"rent", "penality", "notice","contract"})
     */
    public function getDateFP() { 
        $year = $this->date->format('Y');
        $month = $this->date->format('m');
        $firstDayOfNextMonth = new \DateTime("$year-$month-01");
        $firstDayOfNextMonth->modify('+1 month');
        $lastDayOfGivenMonth = $firstDayOfNextMonth->modify('-1 day');
        return $lastDayOfGivenMonth;
    }

    public function lastPaiement() { 
        $paiement = null;
        if($this->type === 'AVANCE'){
            $paiement = $this->contract && $this->contract->getEntranceInvoice() && $this->contract->getEntranceInvoice()->getPayments()->count() > 0 ? $this->contract->getEntranceInvoice()->getPayments()->last() : null;
        } else {
            $paiement = $this->invoice && $this->invoice->getPayments()->count() > 0 ? $this->invoice->getPayments()->last() : null;
        }
        return $paiement;
    }

    public function getElectricite(): ?Electricite
    {
        return $this->electricite;
    }

    public function setElectricite(Electricite $electricite): self
    {
        // set the owning side of the relation if necessary
        if ($electricite->getRent() !== $this) {
            $electricite->setRent($this);
        }

        $this->electricite = $electricite;

        return $this;
    }

    public function getGroupedContract(): ?GroupedContract
    {
        return $this->groupedContract;
    }

    public function setGroupedContract(?GroupedContract $groupedContract): self
    {
        $this->groupedContract = $groupedContract;

        return $this;
    }
}
