<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Traits\EntityTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\DataRepository;
use App\Repository\Client\ChatRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=DataRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Data
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"data"})
     */
    private $id;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"data"})
     */
    private $point;

    /**
     * @ORM\Column(type="float")
     * @Groups({"data"})
     */
    private $lng;

    /**
     * @ORM\Column(type="float")
     * @Groups({"data"})
     */
    private $lat;

    /**
     * @ORM\ManyToOne(targetEntity=Subdivision::class, inversedBy="datas")
     * @ORM\JoinColumn(nullable=true)
     */
    private $subdivision;

    /**
     * @ORM\ManyToOne(targetEntity=Islet::class, inversedBy="datas")
     * @ORM\JoinColumn(nullable=true)
     */
    private $islet;

    /**
     * @ORM\ManyToOne(targetEntity=Lot::class, inversedBy="datas")
     * @ORM\JoinColumn(nullable=true)
     */
    private $lot;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="datas")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPoint(): ?int
    {
        return $this->point;
    }

    public function setPoint(int $point): self
    {
        $this->point = $point;

        return $this;
    }

    public function getLng(): ?float
    {
        return $this->lng;
    }

    public function setLng(float $lng): self
    {
        $this->lng = $lng;

        return $this;
    }

    public function getLat(): ?float
    {
        return $this->lat;
    }

    public function setLat(float $lat): self
    {
        $this->lat = $lat;

        return $this;
    }

    public function getSubdivision(): ?Subdivision
    {
        return $this->subdivision;
    }

    public function setSubdivision(?Subdivision $subdivision): self
    {
        $this->subdivision = $subdivision;

        return $this;
    }

    public function getIslet(): ?Islet
    {
        return $this->islet;
    }

    public function setIslet(?Islet $islet): self
    {
        $this->islet = $islet;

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
