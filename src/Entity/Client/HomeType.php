<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\HomeTypeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=HomeTypeRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class HomeType
{
    use SearchableTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"homeType", "home", "promotion"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"homeType", "home", "promotion", "folderC","inventoryM","contract"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\Column(type="text", nullable=true, length=500)
     * @Groups({"homeType", "home", "promotion", "folderC"})
     */
    private $description;

    /**
     * @ORM\OneToMany(targetEntity=Home::class, mappedBy="type")
     */
    private $homes;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="homeTypes")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"homeType"})
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=Offre::class, mappedBy="typeBien")
     */
    private $offres;

  

    /**
     * @ORM\OneToMany(targetEntity=House::class, mappedBy="hometype")
     */
    private $houses;

  

    public function __construct()
    {
        $this->homes = new ArrayCollection();
        $this->offres = new ArrayCollection();
        $this->houses = new ArrayCollection();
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    /**
     * @return Collection|Home[]
     */
    public function getHomes(): Collection
    {
        return $this->homes;
    }

    public function addHome(Home $home): self
    {
        if (!$this->homes->contains($home)) {
            $this->homes[] = $home;
            $home->setType($this);
        }

        return $this;
    }

    public function removeHome(Home $home): self
    {
        if ($this->homes->removeElement($home)) {
            // set the owning side to null (unless already changed)
            if ($home->getType() === $this) {
                $home->setType(null);
            }
        }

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
     * @Groups({"home","inventoryM"})
     */
    function getSearchableTitle(): string
    {
        return $this->libelle;
    }

    /**
     * @Groups({"home","inventoryM"})
     */
    function getSearchableDetail(): string
    {
        return $this->description ? $this->description : "NEAN";
    }

    /**
     * @Groups({"homeType"})
     */
    function getIsDelete(): bool
    {
        return count($this->homes) > 0 ? false : true;
    }

    /**
     * @return Collection<int, Offre>
     */
    public function getOffres(): Collection
    {
        return $this->offres;
    }

    public function addOffre(Offre $offre): self
    {
        if (!$this->offres->contains($offre)) {
            $this->offres[] = $offre;
            $offre->setTypeBien($this);
        }

        return $this;
    }

    public function removeOffre(Offre $offre): self
    {
        if ($this->offres->removeElement($offre)) {
            // set the owning side to null (unless already changed)
            if ($offre->getTypeBien() === $this) {
                $offre->setTypeBien(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, House>
     */
    public function getHouses(): Collection
    {
        return $this->houses;
    }

    public function addHouse(House $house): self
    {
        if (!$this->houses->contains($house)) {
            $this->houses[] = $house;
            $house->setHometype($this);
        }

        return $this;
    }

    public function removeHouse(House $house): self
    {
        if ($this->houses->removeElement($house)) {
            // set the owning side to null (unless already changed)
            if ($house->getHometype() === $this) {
                $house->setHometype(null);
            }
        }

        return $this;
    }



}
