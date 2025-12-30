<?php

namespace App\Entity\Client;


use App\Entity\Admin\User;
use App\Traits\PhotoTrait;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\OptionPieceRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionPieceRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class OptionPiece
{
    use PhotoTrait;
    use FolderTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"opt-piece", "piece-rental","rental"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"opt-piece", "piece-rental","rental"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"opt-piece", "piece-rental","rental"})
     */
    private $emplacement;

    /**
     * @ORM\ManyToOne(targetEntity=Equipment::class, inversedBy="pieces")
     * @Groups({"opt-piece","rental"})
     */
    private $equipement;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionPieces")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=PieceRental::class, inversedBy="options")
     * @Groups({"opt-piece","rental"})
     */
    private $piece;

    /**
     * @ORM\ManyToOne(targetEntity=Ressource::class, inversedBy="pieces")
     */
    private $ressource;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"opt-piece","rental"})
     * @Gedmo\Timestampable(on="create")
     */
    private $assignAt;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\User")
     */
    private $assignBy;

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

    public function getEmplacement(): ?string
    {
        return $this->emplacement;
    }

    public function setEmplacement(?string $emplacement): self
    {
        $this->emplacement = $emplacement;

        return $this;
    }

    public function getEquipement(): ?Equipment
    {
        return $this->equipement;
    }

    public function setEquipement(?Equipment $equipement): self
    {
        $this->equipement = $equipement;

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
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'piece-locative/';
    }

    public function getPiece(): ?PieceRental
    {
        return $this->piece;
    }

    public function setPiece(?PieceRental $piece): self
    {
        $this->piece = $piece;

        return $this;
    }

    public function getRessource(): ?Ressource
    {
        return $this->ressource;
    }

    public function setRessource(?Ressource $ressource): self
    {
        $this->ressource = $ressource;

        return $this;
    }

    public function getAssignAt(): ?\DateTimeInterface
    {
        return $this->assignAt;
    }

    public function setAssignAt(\DateTimeInterface $assignAt): self
    {
        $this->assignAt = $assignAt;

        return $this;
    }
    public function getAssignBy(): ?User
    {
        return $this->assignBy;
    }

    /**
     * @Groups({"opt-piece", "piece-rental","rental"})
     */
    public function getAssign(): ?string
    {
        return $this->assignBy ? $this->getAssignBy()->getLibelle() : null;
    }

    public function setAssignBy(?User $assignBy): self
    {
        $this->assignBy = $assignBy;

        return $this;
    }
}
