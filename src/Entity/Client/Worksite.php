<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Traits\UserObjectTrait;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=WorksiteRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Worksite
{
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"worksite"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"worksite", "promotion"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"worksite"})
     * @Searchable()
     */
    private $numero;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="worksites")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=OptionWorksite::class, mappedBy="worksite")
     */
    private $options;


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
    

    public function getNumero(): ?string
    {
        return $this->numero;
    }

    public function setNumero(string $numero): self
    {
        $this->numero = $numero;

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
     * @Groups({"worksite", "promotion"})               
     */
    function getSearchableTitle(): string
    {
        return 'Type chantier: ' . $this->libelle;
    }

    /**
     * @Groups({"worksite", "promotion"})                    
     */
    function getSearchableDetail(): string
    {
        return 'N°: ' . $this->numero;
    }

    /**
     * @return Collection<int, OptionWorksite>
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionWorksite $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setWorksite($this);
        }

        return $this;
    }

    public function removeOption(OptionWorksite $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getWorksite() === $this) {
                $option->setWorksite(null);
            }
        }

        return $this;
    }

}
