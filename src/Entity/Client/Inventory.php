<?php

namespace App\Entity\Client;

use App\Traits\SignedTrait;
use App\Traits\FolderTrait;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\Contract;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\InventoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=InventoryRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Inventory
{
    use FolderTrait;
    use EntityTrait;
    use SignedTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'VALIDE' => 'VALIDE',
        'ATTENTE' => 'ATTENTE',
        'REJETE' => 'REJETE'
    ];
    const TYPE = [
        'ENTREE' => 'ENTREE',
        'SORTIE' => 'SORTIE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"inventory","contract"})
     */
    private $id;

    /**
     * @ORM\Column(type="date")
     * @Groups({"inventory","contract"})
     */
    private $date;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"inventory","contract"})
     */
    private $etat;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"inventory","contract"})
     */
    private $type = Inventory::TYPE['ENTREE'];

    /**
     * @ORM\Column(type="text",nullable=true)
     * @Groups({"inventory","contract"})
     */
    private $observation;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="houses")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"inventory","contract"})
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Contract", inversedBy="inventories")
     * @ORM\JoinColumn(name="contract", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"inventory"})
     */
    private $contract;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Piece", mappedBy="inventory", orphanRemoval=true, cascade={"persist","remove"})
     * @Groups({"inventory"})
     */
    private $pieces;

    /**
     * @ORM\ManyToOne(targetEntity=GroupedContract::class, inversedBy="inventories")
     */
    private $groupedContract;

    public function __construct()
    {
        $this->pieces = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'etat_lieux/';
    }

    /**
     * @Groups({"contract"})
     */
    public function getSignedPath(): string
    {
        return '';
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

    public function getContract(): ?Contract
    {
        return $this->contract;
    }

    public function setContract(?Contract $contract): self
    {
        $this->contract = $contract;
        return $this;
    }

    /**
     * @return Collection|Piece[]
     */
    public function getPieces(): Collection
    {
        return $this->pieces;
    }

    public function addPiece(Piece $piece): self
    {
        if (!$this->pieces->contains($piece)) {
            $this->pieces[] = $piece;
            $piece->setInventory($this);
        }

        return $this;
    }

    public function removePiece(Piece $piece): self
    {
        if ($this->pieces->removeElement($piece)) {
            // set the owning side to null (unless already changed)
            if ($piece->getInventory() === $this) {
                $piece->setInventory(null);
            }
        }

        return $this;
    }

    public function getObservation(): ?string
    {
        return $this->observation;
    }

    public function setObservation(?string $observation): self
    {
        $this->observation = $observation;

        return $this;
    }

    public function getGroupedContract(): ?GroupedContract
    {
        return $this->groupedContract;
    }

    public function setGroupedContract(?GroupedContract $groupedContract): self
    {
        $this->groupedContract = $groupedContract;

        return $this;
    }
}
