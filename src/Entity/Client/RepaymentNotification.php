<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\RepaymentNotificationRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=RepaymentNotificationRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class RepaymentNotification
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;

    const TYPE = [
        'UPCOMING' => 'UPCOMING',      // Reversement à venir (avant la date limite)
        'OVERDUE' => 'OVERDUE',        // Reversement en retard (après la date limite)
        'REMINDER' => 'REMINDER'       // Rappel (quelques jours avant)
    ];

    const STATUS = [
        'PENDING' => 'PENDING',        // En attente de lecture
        'READ' => 'READ',              // Lue
        'DISMISSED' => 'DISMISSED'     // Ignorée
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * Type de notification (UPCOMING, OVERDUE, REMINDER)
     * @ORM\Column(type="string", length=50)
     * @Groups({"notification"})
     */
    private $type;

    /**
     * Statut de la notification (PENDING, READ, DISMISSED)
     * @ORM\Column(type="string", length=50)
     * @Groups({"notification"})
     */
    private $status = self::STATUS['PENDING'];

    /**
     * Titre de la notification
     * @ORM\Column(type="string", length=255)
     * @Groups({"notification"})
     */
    private $title;

    /**
     * Message détaillé de la notification
     * @ORM\Column(type="text")
     * @Groups({"notification"})
     */
    private $message;

    /**
     * Date limite du reversement concerné
     * @ORM\Column(type="datetime")
     * @Groups({"notification"})
     */
    private $repaymentDueDate;

    /**
     * Montant du reversement
     * @ORM\Column(type="float")
     * @Groups({"notification"})
     */
    private $amount;

    /**
     * Date de lecture de la notification
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"notification"})
     */
    private $readAt;

    /**
     * Mandat concerné par le reversement
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Mandate")
     * @ORM\JoinColumn(name="mandate_id", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"notification"})
     */
    private $mandate;

    /**
     * Propriétaire concerné
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Owner")
     * @ORM\JoinColumn(name="owner_id", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"notification"})
     */
    private $owner;

    /**
     * Agence concernée
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency")
     * @ORM\JoinColumn(name="agency_id", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"notification"})
     */
    private $agency;

    /**
     * Utilisateur destinataire (optionnel, si on veut cibler des utilisateurs spécifiques)
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\User")
     * @ORM\JoinColumn(name="user_id", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"notification"})
     */
    private $user;

    /**
     * Nombre de jours de retard (pour les notifications OVERDUE)
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"notification"})
     */
    private $daysOverdue;

    /**
     * Reversement lié (optionnel, si le reversement a déjà été créé)
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Repayment")
     * @ORM\JoinColumn(name="repayment_id", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"notification"})
     */
    private $repayment;

    public function __construct()
    {
        $this->uuid = \Ramsey\Uuid\Uuid::uuid4()->toString();
    }

    public function getId(): ?int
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

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        
        // Si on marque comme lue, enregistrer la date de lecture
        if ($status === self::STATUS['READ'] && $this->readAt === null) {
            $this->readAt = new \DateTime();
        }
        
        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(string $message): self
    {
        $this->message = $message;
        return $this;
    }

    public function getRepaymentDueDate(): ?\DateTimeInterface
    {
        return $this->repaymentDueDate;
    }

    public function setRepaymentDueDate(\DateTimeInterface $repaymentDueDate): self
    {
        $this->repaymentDueDate = $repaymentDueDate;
        return $this;
    }

    public function getAmount(): ?float
    {
        return $this->amount;
    }

    public function setAmount(float $amount): self
    {
        $this->amount = $amount;
        return $this;
    }

    public function getReadAt(): ?\DateTimeInterface
    {
        return $this->readAt;
    }

    public function setReadAt(?\DateTimeInterface $readAt): self
    {
        $this->readAt = $readAt;
        return $this;
    }

    public function getMandate(): ?Mandate
    {
        return $this->mandate;
    }

    public function setMandate(?Mandate $mandate): self
    {
        $this->mandate = $mandate;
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

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(?Agency $agency): self
    {
        $this->agency = $agency;
        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getDaysOverdue(): ?int
    {
        return $this->daysOverdue;
    }

    public function setDaysOverdue(?int $daysOverdue): self
    {
        $this->daysOverdue = $daysOverdue;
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

    /**
     * @Groups({"notification"})
     */
    public function isRead(): bool
    {
        return $this->status === self::STATUS['READ'];
    }

    /**
     * @Groups({"notification"})
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS['PENDING'];
    }

    /**
     * @Groups({"notification"})
     */
    public function isOverdue(): bool
    {
        return $this->type === self::TYPE['OVERDUE'];
    }
}
