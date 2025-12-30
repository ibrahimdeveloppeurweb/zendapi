<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use App\Repository\Client\PieceRentalRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=PieceRentalRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class PieceRental
{
    use FolderTrait;
    use EntityTrait;
    use SearchableTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"piece-rental","rental"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"piece-rental","rental"})
     * @Searchable()
     */
    private $numero;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"piece-rental","rental"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"piece-rental","rental"})
     */
    private $description;

    /**
     * @ORM\ManyToOne(targetEntity=Rental::class, inversedBy="pieces")
     * @Groups({"piece-rental"})
     */
    private $rental;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="piecesRental")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=OptionPiece::class, mappedBy="piece")
     * @Groups({"piece-rental"})
     */
    private $options;

    public function __construct()
    {
        $this->options = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumero(): ?string
    {
        return $this->numero;
    }

    public function setNumero(string $numero): self
    {
        $this->numero = $numero;

        return $this;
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

    public function getRental(): ?Rental
    {
        return $this->rental;
    }

    public function setRental(?Rental $rental): self
    {
        $this->rental = $rental;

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
    /**
     * @Groups({"piece-rental"})
     */
    function getSearchableTitle(): string
    {
        return $this->numero;
    }

    /**
     * @Groups({"piece-rental"})
     */
    function getSearchableDetail(): string
    {
        return $this->libelle;
    }

    /**
     * @return Collection<int, OptionPiece>
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionPiece $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setPiece($this);
        }

        return $this;
    }

    public function removeOption(OptionPiece $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getPiece() === $this) {
                $option->setPiece(null);
            }
        }

        return $this;
    }
}
