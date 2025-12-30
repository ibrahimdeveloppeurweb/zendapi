<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Repository\SubFamilyRepository;
use App\Traits\UserObjectNoCodeTrait;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=SubFamilyRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class SubFamily
{

    use SearchableTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"sub-family", "product"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"sub-family", "product"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="subFamiily")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Family::class, inversedBy="subFamily")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"sub-family", "product"})
     */
    private $family;

    /**
     * @ORM\OneToMany(targetEntity=Product::class, mappedBy="subFamily", orphanRemoval=true, cascade={"remove"})
     */
    private $product;

    public function __construct()
    {
        $this->product = new ArrayCollection();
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
     * @Groups({"sub-family", "default", "product"})
     */
    function getSearchableTitle(): string
    {
        return $this->libelle;
    }


    /**
     * @Groups({"sub-family","default", "product"})
     */
    function getSearchableDetail(): string
    {
        return 'Famille: '.$this->family->getLibelle();
    }

    /**
     * @Groups({"sub-family", "product"})
     */
    function getIsDelete(): bool
    {
        return count($this->product) > 0 ? false : true;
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

    public function getFamily(): ?Family
    {
        return $this->family;
    }

    public function setFamily(?Family $family): self
    {
        $this->family = $family;

        return $this;
    }

    /**
     * @return Collection<int, Product>
     */
    public function getProduct(): Collection
    {
        return $this->product;
    }

    public function addProduct(Product $product): self
    {
        if (!$this->product->contains($product)) {
            $this->product[] = $product;
            $product->setSubFamily($this);
        }

        return $this;
    }

    public function removeProduct(Product $product): self
    {
        if ($this->product->removeElement($product)) {
            // set the owning side to null (unless already changed)
            if ($product->getSubFamily() === $this) {
                $product->setSubFamily(null);
            }
        }

        return $this;
    }
}
