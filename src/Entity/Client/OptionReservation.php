<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use App\Repository\Client\OptionReservationRepository;

/**
 * @ORM\Entity(repositoryClass=OptionReservationRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionReservation
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"opt", "reservation"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"opt", "reservation"})
     */
    private $choix;

    /**
     * @ORM\ManyToOne(targetEntity=Lot::class, inversedBy="reservations")
     * @Groups({"opt", "reservation"})
     */
    private $lot;

    /**
     * @ORM\ManyToOne(targetEntity=Home::class, inversedBy="reservations")
     * @Groups({"opt", "reservation"})
     */
    private $home;

    /**
     * @ORM\ManyToOne(targetEntity=Rental::class, inversedBy="reservations")
     * @Groups({"opt", "reservation"})
     */
    private $rental;

    /**
     * @ORM\ManyToOne(targetEntity=House::class, inversedBy="reservation")
     * @Groups({"opt", "reservation"})
     */
    private $house;

    /**
     * @ORM\ManyToOne(targetEntity=Reservation::class, inversedBy="options")
     * @ORM\JoinColumn(nullable=false)
     */
    private $reservation;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionReservations")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getChoix(): ?string
    {
        return $this->choix;
    }

    public function setChoix(?string $choix): self
    {
        $this->choix = $choix;

        return $this;
    }

    public function getLot(): ?Lot
    {
        return $this->lot;
    }

    public function setLot(?Lot $lot): self
    {
        $this->lot = $lot;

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

    public function getRental(): ?Rental
    {
        return $this->rental;
    }

    public function setRental(?Rental $rental): self
    {
        $this->rental = $rental;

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

    public function getReservation(): ?Reservation
    {
        return $this->reservation;
    }

    public function setReservation(?Reservation $reservation): self
    {
        $this->reservation = $reservation;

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
     * @Groups({"prospect", "reservation"})
     */
    function getParent()
    {
        if ($this->lot) {
            return $this->lot->getIslet()->getSubdivision();
        }elseif ($this->home) {
            return $this->home->getPromotion();
        }elseif ($this->house) {
            return $this->house;
        }else {
            return null;
        }
    }
}
