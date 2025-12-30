<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Repository\Client\TypeBienRepository;
use App\Traits\EntityTrait;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectNoCodeTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @ORM\Entity(repositoryClass=TypeBienRepository::class)
 *  @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class TypeBien
{

    use EntityTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    const TYPE = [
        'VENTE' => 'VENTE',
        'LOCATION' => 'LOCATION'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"type_bien","inventoryM","contract"})
     */
    private $type = TypeBien::TYPE['LOCATION'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"type_bien","inventoryM","contract"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"type_bien"})
     */
    private $description;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="typeBiens")
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=House::class, mappedBy="typeBien")
     */
    private $houses;

    /**
     * @ORM\OneToOne(targetEntity=InventoryModel::class, mappedBy="type", cascade={"persist", "remove"})
     * @Groups({"type_bien","contract"})
     */
    private $inventoryModel;

    public function __construct()
    {
        $this->houses = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(?string $libelle): self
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
     * @Groups({"type_bien","inventoryM","house"})
     */
    function getSearchableTitle(): string
    {
        return $this->libelle;
    }

    /**
     * @Groups({"type_bien","inventoryM","house"})
     */
    function getSearchableDetail(): string
    {
        return 'Description: ' . $this->description;
    }

    /**
     * @return Collection<int, House>
     */
    public function getHouses(): Collection
    {
        return $this->houses;
    }

    public function addHouse(House $house): self
    {
        if (!$this->houses->contains($house)) {
            $this->houses[] = $house;
            $house->setTypeBien($this);
        }

        return $this;
    }

    public function removeHouse(House $house): self
    {
        if ($this->houses->removeElement($house)) {
            // set the owning side to null (unless already changed)
            if ($house->getTypeBien() === $this) {
                $house->setTypeBien(null);
            }
        }

        return $this;
    }

    public function getInventoryModel(): ?InventoryModel
    {
        return $this->inventoryModel;
    }

    public function setInventoryModel(?InventoryModel $inventoryModel): self
    {
        // unset the owning side of the relation if necessary
        if ($inventoryModel === null && $this->inventoryModel !== null) {
            $this->inventoryModel->setType(null);
        }

        // set the owning side of the relation if necessary
        if ($inventoryModel !== null && $inventoryModel->getType() !== $this) {
            $inventoryModel->setType($this);
        }

        $this->inventoryModel = $inventoryModel;

        return $this;
    }
}
