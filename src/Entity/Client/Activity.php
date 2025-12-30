<?php

namespace App\Entity\Client;

use App\Entity\Admin\User;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\ActivityRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=ActivityRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Activity
{
    use FolderTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"activity"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"activity", "prospect"})
     */
    private $objet;

    /**
     * @ORM\Column(type="text", nullable=true, length=500)
     * @Groups({"activity"})
     */
    private $description;

    /**
     * @ORM\ManyToOne(targetEntity=Prospect::class, inversedBy="activities")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"activity"})
     */
    private $prospect;

    /**
     * @ORM\ManyToOne(targetEntity=Owner::class, inversedBy="activities")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"activity"})
     */
    private $owner;

    /**
     * @ORM\ManyToOne(targetEntity=Tenant::class, inversedBy="activities")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"activity"})
     */
    private $tenant;

    /**
     * @ORM\ManyToOne(targetEntity=Customer::class, inversedBy="activities")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"activity"})
     */
    private $customer;

    /**
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="activities")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"activity"})
     */
    private $user;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="activities")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"agent"})
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getObjet(): ?string
    {
        return $this->objet;
    }

    public function setObjet(string $objet): self
    {
        $this->objet = $objet;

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

    public function getProspect(): ?Prospect
    {
        return $this->prospect;
    }

    public function setProspect(?Prospect $prospect): self
    {
        $this->prospect = $prospect;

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

    public function getTenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function setTenant(?Tenant $tenant): self
    {
        $this->tenant = $tenant;

        return $this;
    }

    public function getCustomer(): ?Customer
    {
        return $this->customer;
    }

    public function setCustomer(?Customer $customer): self
    {
        $this->customer = $customer;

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
    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'activity/';
    }
}
