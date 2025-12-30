<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\FamilleRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=FamilleRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Famille
{
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"famille","sous-famille"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"famille","sous-famille","ressource"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="familles")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"famille"})
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=SousFamille::class, mappedBy="famille")
     */
    private $sousFamilles;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"famille","sous-famille"})
     */
    private $codification;

    public function __construct()
    {
        $this->sousFamilles = new ArrayCollection();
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
     * @return Collection<int, SousFamille>
     */
    public function getSousFamilles(): Collection
    {
        return $this->sousFamilles;
    }

    public function addSousFamille(SousFamille $sousFamille): self
    {
        if (!$this->sousFamilles->contains($sousFamille)) {
            $this->sousFamilles[] = $sousFamille;
            $sousFamille->setFamille($this);
        }

        return $this;
    }

    public function removeSousFamille(SousFamille $sousFamille): self
    {
        if ($this->sousFamilles->removeElement($sousFamille)) {
            // set the owning side to null (unless already changed)
            if ($sousFamille->getFamille() === $this) {
                $sousFamille->setFamille(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"default","famille", "product"})
     */
    function getSearchableTitle(): string
    {
        return $this->libelle;
    }

    /**
     * @Groups({"default","famille", "product"})
     */
    function getSearchableDetail(): string
    {
        return $this->codification;
    }

    public function getCodification(): ?string
    {
        return $this->codification;
    }

    public function setCodification(?string $codification): self
    {
        $this->codification = $codification;

        return $this;
    }
}
