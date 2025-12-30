<?php

namespace App\Entity\Client;

use App\Annotation\Searchable;
use App\Entity\Admin\Agency;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\SousFamilleRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use PhpParser\Node\Expr\Cast\Int_;

/**
 * @ORM\Entity(repositoryClass=SousFamilleRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class SousFamille
{
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"famille", "sous-famille"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"famille", "sous-famille","ressource"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\ManyToOne(targetEntity=Famille::class, inversedBy="sousFamilles")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"sous-famille","ressource"})
     */
    private $famille;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="sousFamilles")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=Ressource::class, mappedBy="sousFamille")
     */
    private $ressources;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"sous-famille","ressource"})
     */
    private $codification;

    public function __construct()
    {
        $this->ressources = new ArrayCollection();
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

    public function getFamille(): ?Famille
    {
        return $this->famille;
    }

    public function setFamille(?Famille $famille): self
    {
        $this->famille = $famille;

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
        return $this->libelle;
    }

    /**
     * @return Collection<int, Ressource>
     */
    public function getRessources(): Collection
    {
        return $this->ressources;
    }

    public function addRessource(Ressource $ressource): self
    {
        if (!$this->ressources->contains($ressource)) {
            $this->ressources[] = $ressource;
            $ressource->setSousFamille($this);
        }

        return $this;
    }

    public function removeRessource(Ressource $ressource): self
    {
        if ($this->ressources->removeElement($ressource)) {
            // set the owning side to null (unless already changed)
            if ($ressource->getSousFamille() === $this) {
                $ressource->setSousFamille(null);
            }
        }

        return $this;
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

     /**
     * @Groups({"famille", "sous-famille","ressource"})
     */
    public function getCountRessource(): int
    {
        $count =  count($this->ressources) +1 ;

        return $count;
    }
}
