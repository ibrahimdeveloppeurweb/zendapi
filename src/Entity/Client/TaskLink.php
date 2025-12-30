<?php

namespace App\Entity\Client;


use App\Entity\Admin\Agency;
use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;


/**
 * @ORM\Entity(repositoryClass=TaskLinkRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()  
 */
class TaskLink
{

    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;


    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

     /**
     * @ORM\OneToOne(targetEntity=Task::class, cascade={"persist", "remove"})
     * @Groups({"task-link", "home"})
     */
    private $taskFrom;

    /**
     * @ORM\OneToOne(targetEntity=Task::class, cascade={"persist", "remove"})
     * @Groups({"task-link", "home"})
     */
    private $taskTo;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"task-link", "home"})
     */
    private $type;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="taskLink")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Home::class, inversedBy="taskLinks")
     */
    private $home;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTaskFrom(): ?Task
    {
        return $this->taskFrom;
    }

    public function setTaskFrom(?Task $taskFrom): self
    {
        $this->taskFrom = $taskFrom;

        return $this;
    }

    public function getTaskTo(): ?Task
    {
        return $this->taskTo;
    }

    public function setTaskTo(?Task $taskTo): self
    {
        $this->taskTo = $taskTo;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): self
    {
        $this->type = $type;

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

    public function getHome(): ?Home
    {
        return $this->home;
    }

    public function setHome(?Home $home): self
    {
        $this->home = $home;

        return $this;
    }
}

