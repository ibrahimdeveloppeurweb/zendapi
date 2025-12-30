<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Traits\EntityTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\TunnelRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=TunnelRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Tunnel
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"tunnel"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"tunnel"})
     */
    private $type;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="tunnels")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToMany(targetEntity=EtapeProspection::class, inversedBy="tunnels")
     * @Groups({"tunnel"})
     */
    private $etapes;

    public function __construct()
    {
        $this->etapes = new ArrayCollection();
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

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(?Agency $agency): self
    {
        $this->agency = $agency;

        return $this;
    }

    /**
     * @return Collection<int, EtapeProspection>
     */
    public function getEtapes(): Collection
    {
        return $this->etapes;
    }

    public function addEtape(EtapeProspection $etape): self
    {
        if (!$this->etapes->contains($etape)) {
            $this->etapes[] = $etape;
        }

        return $this;
    }

    public function removeEtape(EtapeProspection $etape): self
    {
        $this->etapes->removeElement($etape);

        return $this;
    }

}
