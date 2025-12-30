<?php

namespace App\Entity\Extra;

use App\Entity\Client\Prospect;
use App\Entity\Client\Reservation;
use App\Traits\EntityTrait;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectNoCodeTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use App\Repository\Extra\NeighborhoodRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\Mapping\Annotation as Gedmo;



/**
 * @ORM\Entity(repositoryClass=NeighborhoodRepository::class)
 */
class Neighborhood
{
    use EntityTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"country","city","prospect", "neighborhood"})
     * @Searchable()
     * 
     */
    private $libelle;

    /**
     * @ORM\ManyToOne(targetEntity=Common::class, inversedBy="neighborhoods")
     * @Groups({"neighborhood", "city", "common"})
     * 
     */
    private $common;

    
    /**
     * @ORM\ManyToOne(targetEntity=City::class, inversedBy="neighborhoods")
     * @Groups({"neighborhood", "city"})
     * 
     */
    private $city;

    
    /**
     * @ORM\ManyToOne(targetEntity=Country::class, inversedBy="neighborhoods")
     * @Groups({"neighborhood", "country"})
     * 
     */
    private $country;

    /**
     * @ORM\OneToMany(targetEntity=Reservation::class, mappedBy="neighborhood")
     */
    private $reservations;
    
    /**
     * @ORM\OneToMany(targetEntity=Prospect::class, mappedBy="neighborhood")
     */
    private $prospect;
    
    /**
     * @ORM\Column(type="boolean", options={"default": true})
     */
    private bool $isDelete = true;

    public function __construct()
    {
        $this->reservations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @Groups({"country","city"})
     */
    function getSearchableTitle(): string
    {
        return $this->libelle;
    }

    /**
     * @Groups({"country","city"})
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

    public function getCommon(): ?Common
    {
        return $this->common;
    }

    public function setCommon(?Common $common): self
    {
        $this->common = $common;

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

    public function getCountry(): ?Country
    {
        return $this->country;
    }

    public function setCountry(?Country $country): self
    {
        $this->country = $country;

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
            $reservation->setNeighborhood($this);
        }

        return $this;
    }

    public function removeReservation(Reservation $reservation): self
    {
        if ($this->reservations->removeElement($reservation)) {
            // set the owning side to null (unless already changed)
            if ($reservation->getNeighborhood() === $this) {
                $reservation->setNeighborhood(null);
            }
        }

        return $this;
    }
    
    public function addProspect(Prospect $prospect): self
    {
        if (!$this->prospect->contains($prospect)) {
            $this->prospect[] = $prospect;
            $prospect->setNeighborhood($this);
        }

        return $this;
    }

    public function removeProspect(Prospect $prospect): self
    {
        if ($this->prospect->removeElement($prospect)) {
            // set the owning side to null (unless already changed)
            if ($prospect->getNeighborhood() === $this) {
                $prospect->setNeighborhood(null);
            }
        }

        return $this;
    }
}
