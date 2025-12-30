<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\EntityTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\Contract;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use App\Repository\Client\RenewRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;


/**
 * @ORM\Entity(repositoryClass=RenewRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Renew
{
    use PhotoTrait;
    use QrCodeTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'INACTIF' => 'INACTIF',
        'ACTIF' => 'ACTIF',
        'EXPIRER' => 'EXPIRER',
        'REJETE' => 'REJETE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="float")
     * @Groups({"renew"})
     */
    private $loyer;

    /**
     * @ORM\Column(type="float")
     * @Groups({"renew"})
     */
    private $charge;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"renew"})
     */
    private $limite;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"renew"})
     */
    private $prcRetard;

    /**
     * @ORM\Column(type="date")
     * @Groups({"renew"})
     */
    private $date;

    /**
     * @ORM\Column(type="date")
     * @Groups({"renew"})
     */
    private $dateFin;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"renew"})
     */
    private $pPrcRetard;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"renew"})
     */
    private $pLimite;

    /**
     * @ORM\Column(type="float")
     * @Groups({"renew"})
     */
    private $pLoyer;

    /**
     * @ORM\Column(type="float")
     * @Groups({"renew"})
     */
    private $pCharge;

    /**
     * @ORM\Column(type="date")
     * @Groups({"renew"})
     */
    private $pDateFin;

    /**
     * @ORM\Column(type="string")
     * @Groups({"renew"})
     */
    private $etat = Renew::ETAT['INACTIF'];

    /**
     * @ORM\OneToOne(targetEntity=Invoice::class, inversedBy="renew", cascade={"persist", "remove"})
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     * @Groups({"renew"})
     */
    private $invoice;

    /**
     * @ORM\ManyToOne(targetEntity=Contract::class, inversedBy="renews")
     * @ORM\JoinColumn(name="contract", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"renew"})
     */
    private $contract;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="renews")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"renew"})
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=GroupedContract::class, inversedBy="renews")
     */
    private $groupedContract;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getLimite(): ?int
    {
        return $this->limite;
    }

    public function setLimite(int $limite): self
    {
        $this->limite = $limite;

        return $this;
    }

    public function getPrcRetard(): ?int
    {
        return $this->prcRetard;
    }

    public function setPrcRetard(int $prcRetard): self
    {
        $this->prcRetard = $prcRetard;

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

    public function getDateFin(): ?\DateTimeInterface
    {
        return $this->dateFin;
    }

    public function setDateFin(\DateTimeInterface $dateFin): self
    {
        $this->dateFin = $dateFin;

        return $this;
    }

    public function getPLoyer(): ?float
    {
        return $this->pLoyer;
    }

    public function setPLoyer(float $pLoyer): self
    {
        $this->pLoyer = $pLoyer;

        return $this;
    }

    public function getPCharge(): ?float
    {
        return $this->pCharge;
    }

    public function setPCharge(float $pCharge): self
    {
        $this->pCharge = $pCharge;

        return $this;
    }

    public function getPLimite(): ?int
    {
        return $this->pLimite;
    }

    public function setPLimite(int $pLimite): self
    {
        $this->pLimite = $pLimite;

        return $this;
    }

    public function getPPrcRetard(): ?int
    {
        return $this->pPrcRetard;
    }

    public function setPPrcRetard(int $pPrcRetard): self
    {
        $this->pPrcRetard = $pPrcRetard;

        return $this;
    }

    public function getPDateFin(): ?\DateTimeInterface
    {
        return $this->pDateFin;
    }

    public function setPDateFin(\DateTimeInterface $pDateFin): self
    {
        $this->pDateFin = $pDateFin;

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

    public function getInvoice(): ?Invoice
    {
        return $this->invoice;
    }

    public function setInvoice(?Invoice $invoice): self
    {
        $this->invoice = $invoice;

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
        return '';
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
