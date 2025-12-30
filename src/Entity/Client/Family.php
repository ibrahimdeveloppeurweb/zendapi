<?php

namespace App\Entity\Client;

use App\Annotation\Searchable;
use App\Entity\Admin\Agency;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectNoCodeTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;


/**
 * @ORM\Entity(repositoryClass=FamilyRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Family
{
    use SearchableTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"family", "product"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"family", "product", "sub-family"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="family")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=SubFamily::class, mappedBy="family", orphanRemoval=true, cascade={"remove"})
     */
    private $subFamily;

    public function __construct()
    {
        $this->subFamily = new ArrayCollection();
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

    /**
     * @Groups({"default","family", "product"})
     */
    function getSearchableTitle(): string
    {
        return $this->libelle;
    }

    /**
     * @Groups({"default","family", "product"})
     */
    function getSearchableDetail(): string
    {
        return $this->libelle;
    }

    /**
     * @Groups({"default"})
     */
    function getIsDelete(): bool
    {
        return count($this->subFamily) > 0 ? false : true;        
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
     * @return Collection<int, SubFamily>
     */
    public function getSubFamily(): Collection
    {
        return $this->subFamily;
    }

    public function addSubFamily(SubFamily $subFamily): self
    {
        if (!$this->subFamily->contains($subFamily)) {
            $this->subFamily[] = $subFamily;
            $subFamily->setFamily($this);
        }

        return $this;
    }

    public function removeSubFamily(SubFamily $subFamily): self
    {
        if ($this->subFamily->removeElement($subFamily)) {
            // set the owning side to null (unless already changed)
            if ($subFamily->getFamily() === $this) {
                $subFamily->setFamily(null);
            }
        }

        return $this;
    }
}
