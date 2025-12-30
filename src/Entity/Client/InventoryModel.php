<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Repository\Client\InventoryModelRepository;
use App\Traits\EntityTrait;
use App\Traits\UserObjectNoCodeTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @ORM\Entity(repositoryClass=InventoryModelRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class InventoryModel
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"inventoryM","inventory"})
     */
    private $id;

  
    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="inventoryModels")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"inventoryM"})
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=PieceInventoryModel::class, mappedBy="inventoryModel")
     * @Groups({"inventoryM","inventory"})
     */
    private $pieces;

    /**
     * @ORM\OneToOne(targetEntity=TypeBien::class, inversedBy="inventoryModel", cascade={"persist", "remove"})
     * @Groups({"inventoryM"})
     */
    private $type;
    
   

    public function __construct()
    {
        $this->pieces = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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
     * @return Collection<int, PieceInventoryModel>
     */
    public function getPieces(): Collection
    {
        return $this->pieces;
    }

    public function addPiece(PieceInventoryModel $piece): self
    {
        if (!$this->pieces->contains($piece)) {
            $this->pieces[] = $piece;
            $piece->setInventoryModel($this);
        }

        return $this;
    }

    public function removePiece(PieceInventoryModel $piece): self
    {
        if ($this->pieces->removeElement($piece)) {
            // set the owning side to null (unless already changed)
            if ($piece->getInventoryModel() === $this) {
                $piece->setInventoryModel(null);
            }
        }

        return $this;
    }

    public function getType(): ?TypeBien
    {
        return $this->type;
    }

    public function setType(?TypeBien $type): self
    {
        $this->type = $type;

        return $this;
    }




}
