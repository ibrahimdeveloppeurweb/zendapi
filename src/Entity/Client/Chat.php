<?php

namespace App\Entity\Client;

use App\Entity\Admin\User;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Entity\Admin\Agency;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\ChatRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=ChatRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Chat
{
    use FolderTrait {
        getFolder as protected getFolderFromTrait;
    }
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    const TYPE = [
        'EMIT' => 'EMIT',
        'RECUS' => 'RECUS'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"ticket","chat"})
     */
    private $id;

    /**
     * @ORM\Column(type="text")
     * @Groups({"ticket","chat"})
     */
    private $message;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"ticket","chat"})
     */
    private $type = Chat::TYPE['EMIT'];

    /**
     * @ORM\Column(type="date")
     */
    private $date;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"ticket","chat"})
     */
    private $isFirst = false;

    /**
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="chats")
     * @ORM\JoinColumn(name="user", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"ticket","chat"})
     */
    private $user;

    /**
     * @ORM\ManyToOne(targetEntity=Ticket::class, inversedBy="chats")
     * @ORM\JoinColumn(name="ticket", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"chat"})
     */
    private $ticket;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="chats")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"chat"})
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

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

    public function getIsFirst(): ?bool
    {
        return $this->isFirst;
    }

    public function setIsFirst(bool $isFirst): self
    {
        $this->isFirst = $isFirst;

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

    public function getTicket(): ?Ticket
    {
        return $this->ticket;
    }

    public function setTicket(?Ticket $ticket): self
    {
        $this->ticket = $ticket;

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
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'chat/';
    }

    public function getFolder()
    {
        if ($this->isFirst) {
            return $this->ticket->getFolder();
        } else {
            return $this->getFolderFromTrait();
        }
    }
}
