<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Repository\Client\OptionInventoryRepository;
use App\Traits\FolderTrait;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionInventoryRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionInventory
{
    use EntityTrait;
    use FolderTrait;
    use UserObjectNoCodeTrait;
    use SoftDeleteableEntity;
    const ETAT = [
        'BON' => 'BON',
        'INTERMEDIAIRE' => 'INTERMEDIAIRE',
        'MAUVAIS' => 'MAUVAIS'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"inventory"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"inventory"})
     */
    private $etat = self::ETAT['BON'];

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"inventory"})
     */
    private $qte = 0;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"inventory"})
     */
    private $description;

    /**
     * @ORM\ManyToOne(targetEntity=Piece::class, inversedBy="options")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     */
    private $piece;

    /**
     * @ORM\ManyToOne(targetEntity=Equipment::class, inversedBy="options")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"inventory"})
     */
    private $equipment;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionInventories")
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(?string $etat): self
    {
        $this->etat = $etat;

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

    public function getQte(): ?int
    {
        return $this->qte;
    }

    public function setQte(?int $qte): self
    {
        $this->qte = $qte;

        return $this;
    }

    public function getPiece(): ?Piece
    {
        return $this->piece;
    }

    public function setPiece(?Piece $piece): self
    {
        $this->piece = $piece;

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

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(?Agency $agency): self
    {
        $this->agency = $agency;

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'equipenment_pieces/';
    }
}
