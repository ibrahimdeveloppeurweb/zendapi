<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionWorksiteRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionWorksite
{
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"option-worksite"})     
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"option-worksite"})
     */
    private $numero;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"option-worksite"})     
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"option-worksite"})     
     */
    private $unite;

    /**
     * @ORM\ManyToOne(targetEntity=Worksite::class, inversedBy="options")
     * @ORM\JoinColumn(nullable=false)
     */
    private $worksite;

     /**
     * @ORM\ManyToOne(targetEntity=OptionWorksite::class, inversedBy="fils")
     * @Groups({"option-worksite"})
     */
    private $parent;

    /**
     * @ORM\OneToMany(targetEntity=OptionWorksite::class, mappedBy="parent")     
     */
    private $fils;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionWorksite")
     */
    private $agency;

    public function __construct()
    {
        $this->fils = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumero(): ?string
    {
        return $this->numero;
    }

    public function setNumero(?string $numero): self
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

    public function getUnite(): ?string
    {
        return $this->unite;
    }

    public function setUnite(?string $unite): self
    {
        $this->unite = $unite;

        return $this;
    }

    public function getWorksite(): ?Worksite
    {
        return $this->worksite;
    }

    public function setWorksite(?Worksite $worksite): self
    {
        $this->worksite = $worksite;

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


    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function setParent(?self $parent): self
    {
        $this->parent = $parent;

        return $this;
    }

    /**
     * @return Collection<int, self>
     */
    public function getFils(): Collection
    {
        return $this->fils;
    }

    public function addFils(self $fils): self
    {
        if (!$this->fils->contains($fils)) {
            $this->fils[] = $fils;
            $fils->setParent($this);
        }

        return $this;
    }

    public function removeFil(self $fils): self
    {
        if ($this->fils->removeElement($fils)) {
            // set the owning side to null (unless already changed)
            if ($fils->getParent() === $this) {
                $fils->setParent(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"option-worksite"})               
     */
    function getSearchableTitle(): string
    {
        return 'Type chantier: ' . $this->libelle;
    }

    /**
     * @Groups({"option-worksite"})                    
     */
    function getSearchableDetail(): string
    {
        return 'N°: ' . $this->numero;
    }
    
}
