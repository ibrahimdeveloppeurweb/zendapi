<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Traits\EntityTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\AttribuateRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=AttribuateRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Attribuate
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"attibuate","agent","prospect"})
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity=Agent::class, inversedBy="attribuates")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"attibuate","prospect"})
     */
    private $agent;

    /**
     * @ORM\ManyToOne(targetEntity=Prospect::class, inversedBy="attribuates")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"attibuate","agent"})
     */
    private $prospect;

    /**
     * @ORM\ManyToOne(targetEntity=House::class, inversedBy="attribuates")
     * @ORM\JoinColumn(name="house", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"attibuate","prospect"})
     */
    private $house;

    /**
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="attribuates")
     * @ORM\JoinColumn(name="user", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"attibuate","agent","house","prospect"})
     */
    private $user;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="attribuates")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"agent"})
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAgent(): ?Agent
    {
        return $this->agent;
    }

    public function setAgent(?Agent $agent): self
    {
        $this->agent = $agent;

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

    public function getHouse(): ?House
    {
        return $this->house;
    }

    public function setHouse(?House $house): self
    {
        $this->house = $house;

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

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(?Agency $agency): self
    {
        $this->agency = $agency;

        return $this;
    }
}
