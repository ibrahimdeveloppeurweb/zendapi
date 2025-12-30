<?php

namespace App\Entity\Budget;

use App\Entity\Admin\User;
use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\Quote;
use App\Entity\Client\Spent;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Provider\InvoiceCo;
use App\Entity\Trustee\TypeTantieme;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;


/**
 * @ORM\Entity(repositoryClass=LoadCategoryRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class LoadCategory
{
    use PhotoTrait;
    use QrCodeTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"load-category"})
     */
    private $id;


    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"load-category", "budget", "quote", "invoiceCo", "tantieme-type"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\OneToMany(targetEntity=TypeLoad::class, mappedBy="loadCategory", orphanRemoval=true, cascade={"remove"})
     * @Groups({"load-category", "tantieme-type"})
     */
    private $typeLoad;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="typeLoad")
     */
    private $agency;


    /**
     * @ORM\OneToMany(targetEntity=TypeTantieme::class, mappedBy="loadCategory", cascade={"remove"})
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"load-category"})
     */
    private $typeTantiemes;

    public function __construct()
    {
        $this->typeLoad = new ArrayCollection();
        $this->typeTantiemes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): self
    {
        $this->code = $code;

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
     * @return Collection<int, TypeLoad>
     */
    public function getTypeLoad(): Collection
    {
        return $this->typeLoad;
    }

    public function addTypeLoad(TypeLoad $typeLoad): self
    {
        if (!$this->typeLoad->contains($typeLoad)) {
            $this->typeLoad[] = $typeLoad;
            $typeLoad->setLoadCategory($this);
        }

        return $this;
    }

    public function removeTypeLoad(TypeLoad $typeLoad): self
    {
        if ($this->typeLoad->removeElement($typeLoad)) {
            // set the owning side to null (unless already changed)
            if ($typeLoad->getLoadCategory() === $this) {
                $typeLoad->setLoadCategory(null);
            }
        }

        return $this;
    }



    /**
     * @Groups({"default", "load-category", "load"})                                     
     */
    function getSearchableTitle(): string
    {
        return $this->libelle;
    }

    /**
     * @Groups({"default", "load-category", "load"})                    
     */
    function getSearchableDetail(): string
    {
        return "Code: " . $this->code;
    }
    /**
     * @Groups({"default", "load-category", "load"})                    
     */
    public function getIsDelete(): bool
    {
        return count($this->typeLoad) > 0 ? false : true;
    }

    /**
     * @return Collection<int, TypeTantieme>
     */
    public function getTypeTantiemes(): Collection
    {
        return $this->typeTantiemes;
    }

    public function addTypeTantieme(TypeTantieme $typeTantieme): self
    {
        if (!$this->typeTantiemes->contains($typeTantieme)) {
            $this->typeTantiemes[] = $typeTantieme;
            $typeTantieme->setLoadCategory($this);
        }

        return $this;
    }

    public function removeTypeTantieme(TypeTantieme $typeTantieme): self
    {
        if ($this->typeTantiemes->removeElement($typeTantieme)) {
            $typeTantieme->setLoadCategory(null);
        }

        return $this;
    }

    public function getCreateBy(): ?User
    {
        return $this->createBy;
    }

    public function setCreateBy(?User $createBy): self
    {
        $this->createBy = $createBy;

        return $this;
    }

    public function getUpdateBy(): ?User
    {
        return $this->updateBy;
    }

    public function setUpdateBy(?User $updateBy): self
    {
        $this->updateBy = $updateBy;

        return $this;
    }

    public function getRemoveBy(): ?User
    {
        return $this->removeBy;
    }

    public function setRemoveBy(?User $removeBy): self
    {
        $this->removeBy = $removeBy;

        return $this;
    }

    /**
     * Retourne le tantieme de la categorie de charge
     * @Groups({"load-category","budget"})  
     */
    public function getCurrentTantieme()
    {
        $typeTantieme = $this->typeTantiemes->toArray();
        return end($typeTantieme);
    }

    public function getFolderPath(): string
    {
        return '';
    }
}
