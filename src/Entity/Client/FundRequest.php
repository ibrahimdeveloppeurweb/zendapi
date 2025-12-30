<?php

namespace App\Entity\Client;

use App\Entity\Accounting\Log;
use App\Entity\Admin\User;
use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Entity\Admin\Agency;
use App\Entity\Budget\TypeLoad;
use App\Entity\Client\Treasury;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=FundRequestRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class FundRequest
{
    use QrCodeTrait;
    use PhotoTrait;
    use EntityTrait;
    use FolderTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'REJETER' => 'REJETER',
        'DECAISSER' => 'DECAISSER',
        'ATTENTE' => 'ATTENTE'
    ];
    const STATUS = [
        'ATTENTE' => 'ATTENTE',
        'TRANSMIS' => 'TRANSMIS',
        'CONFIRMER' => 'CONFIRMER'
    ];
    const VALID = [
        'VALIDE' => 'VALIDE',
        'ATTENTE' => 'ATTENTE',
        'INVALIDE' => 'INVALIDE'
    ];
    const PRIORITE = [
        'URGENT' => 'URGENT',
        'MOYEN' => 'MOYEN',
        'NON' => 'NON'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"fund","day"})
     */
    private $id;

    /**
     * @ORM\Column(type="date")
     * @Groups({"fund","day"})
     */
    private $date;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"fund","day"})
     */
    private $dateD;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"fund","day"})
     */
    private $motif;

    /**
     * @ORM\Column(type="float")
     * @Groups({"fund","day"})
     */
    private $montantD = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"fund","day"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"fund","day"})
     */
    private $etat = FundRequest::ETAT['ATTENTE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"fund","day"})
     */
    private $status = FundRequest::STATUS['ATTENTE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"fund","day"})
     */
    private $priorite;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"fund","day"})
     */
    private $valid = FundRequest::VALID['INVALIDE'];

    /**
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="fundRequests")
     * @ORM\JoinColumn(name="demandeur", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"fund"})
     */
    private $demandeur;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="fundRequests")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Treasury::class, inversedBy="fundRequests")
     * @ORM\JoinColumn(name="treasury", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"fund"})
     */
    private $treasury;

    /**
     * @ORM\ManyToOne(targetEntity=Day::class, inversedBy="fundRequests")
     * @ORM\JoinColumn(name="day", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"fund"})
     */
    private $day;

    /**
     * @ORM\ManyToOne(targetEntity=TypeLoad::class, inversedBy="fundRequests")
     * @Groups({"fund"})
     */
    private $ligne;

    /**
     * @ORM\ManyToOne(targetEntity=Log::class, inversedBy="fundRequests")
     */
    private $log;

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

    public function setDate(\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getDateD(): ?\DateTimeInterface
    {
        return $this->dateD;
    }

    public function setDateD(?\DateTimeInterface $dateD): self
    {
        $this->dateD = $dateD;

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

    public function getMontantD(): ?float
    {
        return $this->montantD;
    }

    public function setMontantD(float $montantD): self
    {
        $this->montantD = $montantD;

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

    public function getValid(): ?string
    {
        return $this->valid;
    }

    public function setValid(string $valid): self
    {
        $this->valid = $valid;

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

    public function getDemandeur(): ?User
    {
        return $this->demandeur;
    }

    public function setDemandeur(?User $demandeur): self
    {
        $this->demandeur = $demandeur;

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

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'demande/';
    }

    public function getLigne(): ?TypeLoad
    {
        return $this->ligne;
    }

    public function setLigne(?TypeLoad $ligne): self
    {
        $this->ligne = $ligne;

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
