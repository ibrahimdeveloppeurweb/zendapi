<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Repository\Client\OptionInventoryModelRepository;
use App\Traits\EntityTrait;
use App\Traits\UserObjectNoCodeTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @ORM\Entity(repositoryClass=OptionInventoryModelRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionInventoryModel
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"optionIM", "pieceI", "inventoryM"})
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity=PieceInventoryModel::class, inversedBy="options")
     */
    private $pieceInventoryModel;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionInventoryModels")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Equipment::class, inversedBy="optionInventorieModels")
     * @Groups({"optionIM", "pieceI", "inventoryM"})
     */
    private $equipment;

  

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPieceInventoryModel(): ?PieceInventoryModel
    {
        return $this->pieceInventoryModel;
    }

    public function setPieceInventoryModel(?PieceInventoryModel $pieceInventoryModel): self
    {
        $this->pieceInventoryModel = $pieceInventoryModel;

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

    public function getEquipment(): ?Equipment
    {
        return $this->equipment;
    }

    public function setEquipment(?Equipment $equipment): self
    {
        $this->equipment = $equipment;

        return $this;
    }

 


}
