<?php

namespace App\Entity\Extra;

use App\Traits\EntityTrait;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Entity\Client\Prospect;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\Reservation;
use App\Traits\UserObjectNoCodeTrait;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;


/**
 * @ORM\Entity(repositoryClass=CommonRepository::class)
 */
class Common
{
    use EntityTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"common"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"country","common","city", "prospect"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\ManyToOne(targetEntity=City::class, inversedBy="common")
     * @Groups({"common","country","city"})
     * @ORM\JoinColumn(nullable=true)
     */
    private $city;

    /**
     * @ORM\OneToMany(targetEntity=Neighborhood::class, mappedBy="common")
     */
    private $neighborhoods;

    /**
     * @ORM\OneToMany(targetEntity=Reservation::class, mappedBy="common")
     */
    private $reservations;
    
    /**
     * @ORM\OneToMany(targetEntity=Prospect::class, mappedBy="common")
     */
    private $prospect;

    /**
     * @ORM\Column(type="boolean", options={"default": true})
     */
    private bool $isDelete = true;

    public function __construct()
    {
        $this->neighborhoods = new ArrayCollection();
        $this->reservations = new ArrayCollection();
        $this->prospect = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @Groups({"country","city","common"})
     */
    function getSearchableTitle(): string
    {
        return $this->libelle;
    }

    /**
     * @Groups({"country","city","common"})
     */
    function getSearchableDetail(): string
    {
        
        return $this->libelle;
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

    public function getCity(): ?City
    {
        return $this->city;
    }

    public function setCity(?City $city): self
    {
        $this->city = $city;

        return $this;
    }
    public function getIsDelete(): bool
    {
        return $this->isDelete;
    }

    public function setIsDelete(bool $isDelete): self
    {
        $this->isDelete = $isDelete;
        return $this;
    }

    /**
     * @return Collection<int, Neighborhood>
     */
    public function getNeighborhoods(): Collection
    {
        return $this->neighborhoods;
    }

    public function addNeighborhood(Neighborhood $neighborhood): self
    {
        if (!$this->neighborhoods->contains($neighborhood)) {
            $this->neighborhoods[] = $neighborhood;
            $neighborhood->setCommon($this);
        }

        return $this;
    }

    public function removeNeighborhood(Neighborhood $neighborhood): self
    {
        if ($this->neighborhoods->removeElement($neighborhood)) {
            if ($neighborhood->getCommon() === $this) {
                $neighborhood->setCommon(null);
            }
        }

        return $this;
    }
    


    /**
     * @return Collection<int, Reservation>
     */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(Reservation $reservation): self
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations[] = $reservation;
            $reservation->setCommon($this);
        }

        return $this;
    }

    public function removeReservation(Reservation $reservation): self
    {
        if ($this->reservations->removeElement($reservation)) {
            if ($reservation->getCommon() === $this) {
                $reservation->setCommon(null);
            }
        }

        return $this;
    }
    
    /**
     * @return Collection<int, Prospect>
     */
    public function getProspect(): Collection
    {
        return $this->prospect;
    }

    public function addProspect(Prospect $prospect): self
    {
        if (!$this->prospect->contains($prospect)) {
            $this->prospect[] = $prospect;
            $prospect->setCommon($this);
        }

        return $this;
    }

    public function removeProspect(Prospect $prospect): self
    {
        if ($this->prospect->removeElement($prospect)) {
            if ($prospect->getCommon() === $this) {
                $prospect->setCommon(null);
            }
        }

        return $this;
    }
}
