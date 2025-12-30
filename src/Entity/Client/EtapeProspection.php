<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Traits\EntityTrait;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Repository\Client\EtapeProspectionRepository;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=EtapeProspectionRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class EtapeProspection
{
    use EntityTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"etape", "tunnel"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"etape", "tunnel", "prospect"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\ManyToMany(targetEntity=Tunnel::class, mappedBy="etapes")
     * @Groups({"etape"})
     */
    private $tunnels;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"etape", "tunnel", "prospect"})
     */
    private $durer = 2;

    /**
     * @ORM\ManyToMany(targetEntity=Prospect::class, inversedBy="etapes")
     */
    private $prospects;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="etapeProspections")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\Column(type="array", nullable=true)
     * @Groups({"etape", "tunnel", "prospect"})
     */
    private $actions = [];

    /**
     * @ORM\OneToMany(targetEntity=OptionProspect::class, mappedBy="etape")
     */
    private $optionProspects;

    public function __construct()
    {
        $this->prospects = new ArrayCollection();
        $this->tunnels = new ArrayCollection();
        $this->optionProspects = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(string $libelle): self
    {
        $this->libelle = $libelle;

        return $this;
    }

    public function getDurer(): ?int
    {
        return $this->durer;
    }

    public function setDurer(?int $durer): self
    {
        $this->durer = $durer;

        return $this;
    }

    public function getActions(): ?array
    {
        return $this->actions;
    }

    public function setActions(?array $actions): self
    {
        $this->actions = $actions;

        return $this;
    }

    /**
     * @return Collection<int, Prospect>
     */
    public function getProspects(): Collection
    {
        return $this->prospects;
    }

    public function addProspect(Prospect $prospect): self
    {
        if (!$this->prospects->contains($prospect)) {
            $this->prospects[] = $prospect;
        }

        return $this;
    }

    public function removeProspect(Prospect $prospect): self
    {
        $this->prospects->removeElement($prospect);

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
     * @Groups({"etape"})
     */
    function getSearchableTitle(): string
    {
        return $this->libelle;
    }

    /**
     * @Groups({"etape"})
     */
    function getSearchableDetail(): string
    {
        return $this->libelle;
    }

    /**
     * @return Collection<int, Tunnel>
     */
    public function getTunnels(): Collection
    {
        return $this->tunnels;
    }

    public function addTunnel(Tunnel $tunnel): self
    {
        if (!$this->tunnels->contains($tunnel)) {
            $this->tunnels[] = $tunnel;
            $tunnel->addEtape($this);
        }

        return $this;
    }

    public function removeTunnel(Tunnel $tunnel): self
    {
        if ($this->tunnels->removeElement($tunnel)) {
            $tunnel->removeEtape($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionProspect>
     */
    public function getOptionProspects(): Collection
    {
        return $this->optionProspects;
    }

    public function addOptionProspect(OptionProspect $optionProspect): self
    {
        if (!$this->optionProspects->contains($optionProspect)) {
            $this->optionProspects[] = $optionProspect;
            $optionProspect->setEtape($this);
        }

        return $this;
    }

    public function removeOptionProspect(OptionProspect $optionProspect): self
    {
        if ($this->optionProspects->removeElement($optionProspect)) {
            // set the owning side to null (unless already changed)
            if ($optionProspect->getEtape() === $this) {
                $optionProspect->setEtape(null);
            }
        }

        return $this;
    }
}
