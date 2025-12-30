<?php

namespace App\Entity\Extra;

use App\Traits\EntityTrait;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Entity\Client\Prospect;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\Reservation;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Extra\CityRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=CityRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class City
{
    use EntityTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"country","city","agency"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"country","city","prospect","common"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\ManyToOne(targetEntity=Country::class, inversedBy="city")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"country", "common", "city"})
     *
     */
     
    private $country;

    /**
     * @ORM\OneToMany(targetEntity=Common::class, mappedBy="city")
     */
    private $commons;

    /**
     * @ORM\OneToMany(targetEntity=Reservation::class, mappedBy="city")
     */
    private $reservations;
    
    /**
     * @ORM\OneToMany(targetEntity=Prospect::class, mappedBy="city")
     */
    private $prospect;

    public function __construct()
    {
        $this->commons = new ArrayCollection();
        $this->reservations = new ArrayCollection();
        $this->prospect = new ArrayCollection();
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

    public function getCountry(): ?Country
    {
        return $this->country;
    }

    public function setCountry(?Country $country): self
    {
        $this->country = $country;

        return $this;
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

    /**
     * @return Collection<int, Common>
     */
    public function getCommons(): Collection
    {
        return $this->commons;
    }

    public function addCommon(Common $common): self
    {
        if (!$this->commons->contains($common)) {
            $this->commons[] = $common;
            $common->setCity($this);
        }

        return $this;
    }

    public function removeCommon(Common $common): self
    {
        if ($this->commons->removeElement($common)) {
            // set the owning side to null (unless already changed)
            if ($common->getCity() === $this) {
                $common->setCity(null);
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
            $reservation->setCity($this);
        }

        return $this;
    }

    public function removeReservation(Reservation $reservation): self
    {
        if ($this->reservations->removeElement($reservation)) {
            // set the owning side to null (unless already changed)
            if ($reservation->getCity() === $this) {
                $reservation->setCity(null);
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
        if (!$this->reservations->contains($prospect)) {
            $this->prospect[] = $prospect;
            $prospect->setCity($this);
        }

        return $this;
    }

    public function removeProspect(Prospect $prospect): self
    {
        if ($this->prospect->removeElement($prospect)) {
            // set the owning side to null (unless already changed)
            if ($prospect->getCity() === $this) {
                $prospect->setCity(null);
            }
        }

        return $this;
    }
}
