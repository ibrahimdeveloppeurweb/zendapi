<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\BlockHouseRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=BlockHouseRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class BlockHouse
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"blockHouse", "house"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"blockHouse", "house"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"blockHouse", "house"})
     */
    private $type;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"blockHouse", "house"})
     */
    private $loyer = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"blockHouse", "house"})
     */
    private $pasPorte = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"blockHouse", "house"})
     */
    private $superficie = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"blockHouse", "house"})
     */
    private $charge = 0;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"blockHouse", "house"})
     */
    private $nbLocatives = 0;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"blockHouse", "house"})
     */
    private $nbPieces = 0;

    /**
     * @ORM\ManyToOne(targetEntity=House::class, inversedBy="blockHouses")
     * @Groups({"blockHouse"})
     */
    private $house;

    /**
     * @ORM\OneToMany(targetEntity=Rental::class, mappedBy="blockHouse")
     * @Groups({"blockHouse"})
     */
    private $rentals;

    public function __construct()
    {
        $this->rentals = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(?string $libelle): self
    {
        $this->libelle = $libelle;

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

    public function getLoyer(): ?float
    {
        return $this->loyer;
    }

    public function setLoyer(?float $loyer): self
    {
        $this->loyer = $loyer;

        return $this;
    }

    public function getCharge(): ?float
    {
        return $this->charge;
    }

    public function setCharge(?float $charge): self
    {
        $this->charge = $charge;

        return $this;
    }

    public function getPasPorte(): ?float
    {
        return $this->pasPorte;
    }

    public function setPasPorte(?float $pasPorte): self
    {
        $this->pasPorte = $pasPorte;

        return $this;
    }

    public function getSuperficie(): ?float
    {
        return $this->superficie;
    }

    public function setSuperficie(?float $superficie): self
    {
        $this->superficie = $superficie;

        return $this;
    }

    public function getNbLocatives(): ?int
    {
        return $this->nbLocatives;
    }

    public function setNbLocatives(?int $nbLocatives): self
    {
        $this->nbLocatives = $nbLocatives;

        return $this;
    }

    public function getNbPieces(): ?int
    {
        return $this->nbPieces;
    }

    public function setNbPieces(?int $nbPieces): self
    {
        $this->nbPieces = $nbPieces;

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

    /**
     * @return Collection<int, Rental>
     */
    public function getRentals(): Collection
    {
        return $this->rentals;
    }

    public function addRental(Rental $rental): self
    {
        if (!$this->rentals->contains($rental)) {
            $this->rentals[] = $rental;
            $rental->setBlockHouse($this);
        }

        return $this;
    }

    public function removeRental(Rental $rental): self
    {
        if ($this->rentals->removeElement($rental)) {
            // set the owning side to null (unless already changed)
            if ($rental->getBlockHouse() === $this) {
                $rental->setBlockHouse(null);
            }
        }

        return $this;
    }
}
