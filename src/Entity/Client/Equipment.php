<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\EquipmentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=EquipmentRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Equipment
{
    use EntityTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"equipment", "inventory"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"equipment", "inventory","opt-piece", "piece-rental","rental", "inventoryM"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\Column(type="text", nullable=true, length=500)
     * @Groups({"equipment", "inventory", "inventoryM"})
     */
    private $description;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="houses")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"house"})
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=OptionInventory::class, mappedBy="equipment", orphanRemoval=true)
     */
    private $options;

    /**
     * @ORM\OneToMany(targetEntity=OptionPiece::class, mappedBy="equipement")
     */
    private $pieces;

    /**
     * @ORM\OneToMany(targetEntity=OptionInventoryModel::class, mappedBy="equipment")
     */
    private $optionInventoryModels;

    /**
     * @ORM\OneToMany(targetEntity=OptionInventoryModel::class, mappedBy="equipment")
     */
    private $optionInventorieModels;

    public function __construct()
    {
        $this->options = new ArrayCollection();
        $this->pieces = new ArrayCollection();
        $this->optionInventoryModels = new ArrayCollection();
        $this->optionInventorieModels = new ArrayCollection();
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
     * @return Collection<int, OptionInventory>
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionInventory $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setEquipment($this);
        }

        return $this;
    }

    public function removeOption(OptionInventory $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getEquipment() === $this) {
                $option->setEquipment(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"equipment", "inventory","inventoryM"})
     */
    function getSearchableTitle(): string
    {
        return $this->libelle;
    }

    /**
     * @Groups({"equipment", "inventory","inventoryM"})
     */
    function getSearchableDetail(): string
    {
        return 'Description: ' . $this->description;
    }

    /**
     * @Groups({"equipment"})
     */
    function getIsDelete(): bool
    {
        return count($this->options) > 0 ? false : true;
    }

    /**
     * @return Collection<int, OptionPiece>
     */
    public function getPieces(): Collection
    {
        return $this->pieces;
    }

    public function addPiece(OptionPiece $piece): self
    {
        if (!$this->pieces->contains($piece)) {
            $this->pieces[] = $piece;
            $piece->setEquipement($this);
        }

        return $this;
    }

    public function removePiece(OptionPiece $piece): self
    {
        if ($this->pieces->removeElement($piece)) {
            // set the owning side to null (unless already changed)
            if ($piece->getEquipement() === $this) {
                $piece->setEquipement(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionInventoryModel>
     */
    public function getOptionInventoryModels(): Collection
    {
        return $this->optionInventoryModels;
    }

    public function addOptionInventoryModel(OptionInventoryModel $optionInventoryModel): self
    {
        if (!$this->optionInventoryModels->contains($optionInventoryModel)) {
            $this->optionInventoryModels[] = $optionInventoryModel;
            $optionInventoryModel->setEquipment($this);
        }

        return $this;
    }

    public function removeOptionInventoryModel(OptionInventoryModel $optionInventoryModel): self
    {
        if ($this->optionInventoryModels->removeElement($optionInventoryModel)) {
            // set the owning side to null (unless already changed)
            if ($optionInventoryModel->getEquipment() === $this) {
                $optionInventoryModel->setEquipment(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionInventoryModel>
     */
    public function getOptionInventorieModels(): Collection
    {
        return $this->optionInventorieModels;
    }

    public function addOptionInventorieModel(OptionInventoryModel $optionInventorieModel): self
    {
        if (!$this->optionInventorieModels->contains($optionInventorieModel)) {
            $this->optionInventorieModels[] = $optionInventorieModel;
            $optionInventorieModel->setEquipment($this);
        }

        return $this;
    }

    public function removeOptionInventorieModel(OptionInventoryModel $optionInventorieModel): self
    {
        if ($this->optionInventorieModels->removeElement($optionInventorieModel)) {
            // set the owning side to null (unless already changed)
            if ($optionInventorieModel->getEquipment() === $this) {
                $optionInventorieModel->setEquipment(null);
            }
        }

        return $this;
    }
}
