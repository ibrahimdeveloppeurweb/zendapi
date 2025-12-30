<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Repository\Client\PieceInventoryModelRepository;
use App\Traits\EntityTrait;
use App\Traits\UserObjectNoCodeTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @ORM\Entity(repositoryClass=PieceInventoryModelRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class PieceInventoryModel
{

    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"pieceI", "inventoryM"})
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity=InventoryModel::class, inversedBy="pieces")
     * @Groups({"pieceI"})
     */
    private $inventoryModel;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"pieceI", "inventoryM"})
     */
    private $libelle;

    /**
     * @ORM\OneToMany(targetEntity=OptionInventoryModel::class, mappedBy="pieceInventoryModel")
     * @Groups({"pieceI", "inventoryM"})
     */
    private $options;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="pieceInventoryModels")
     */
    private $agency;



    public function __construct()
    {
        $this->options = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getInventoryModel(): ?InventoryModel
    {
        return $this->inventoryModel;
    }

    public function setInventoryModel(?InventoryModel $inventoryModel): self
    {
        $this->inventoryModel = $inventoryModel;

        return $this;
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

    /**
     * @return Collection<int, OptionInventoryModel>
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionInventoryModel $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setPieceInventoryModel($this);
        }

        return $this;
    }

    public function removeOption(OptionInventoryModel $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getPieceInventoryModel() === $this) {
                $option->setPieceInventoryModel(null);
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





 


  



 
}
