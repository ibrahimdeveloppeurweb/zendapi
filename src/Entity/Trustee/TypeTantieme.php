<?php

namespace App\Entity\Trustee;

use App\Entity\Admin\User;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Entity\Budget\LoadCategory;
use App\Traits\UserObjectTrait;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use App\Repository\Trustee\TypeTantiemeRepository;

/**
 * @ORM\Entity(repositoryClass=TypeTantiemeRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class TypeTantieme
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;

    const STATUT = [
        'RESERVE' => 'RESERVE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"funds-apeal", "tantieme-type", "trustee", "load-category","budget", "tantieme", "home_co"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"funds-apeal","tantieme-type", "trustee", "load-category"})
     */
    private $statut;

    /**
     * @ORM\ManyToMany(targetEntity="Trustee", inversedBy="typeTantiemes")
     * @ORM\JoinColumn(name="trustee", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"tantieme-type"})
     */
    private $trustees;

    /**
     * @ORM\OneToMany(targetEntity=Tantieme::class, mappedBy="typeTantieme", cascade={"remove"})
     * @Groups({"tantieme-type"})
     */
    private $tantiemes;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Budget\LoadCategory", inversedBy="typeTantiemes")
     * @ORM\JoinColumn(name="loadCategory", referencedColumnName="id", onDelete="CASCADE",nullable=true)
     * @Groups({"tantieme-type"})
     */
    private $loadCategory;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="typeTantiemes")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    public function __construct()
    {
        $this->trustees = new ArrayCollection();
        $this->tantiemes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): self
    {
        $this->statut = $statut;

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
     * @return Collection<int, Trustee>
     */
    public function getTrustees(): Collection
    {
        return $this->trustees;
    }

    public function addTrustee(Trustee $trustee): self
    {
        if (!$this->trustees->contains($trustee)) {
            $this->trustees[] = $trustee;
        }

        return $this;
    }

    public function removeTrustee(Trustee $trustee): self
    {
        $this->trustees->removeElement($trustee);

        return $this;
    }

    public function getLoadCategory(): ?LoadCategory
    {
        return $this->loadCategory;
    }

    public function setLoadCategory(?LoadCategory $loadCategory): self
    {
        $this->loadCategory = $loadCategory;

        return $this;
    }

    /**
     * @return Collection<int, Tantieme>
     */
    public function getTantiemes(): Collection
    {
        return $this->tantiemes;
    }

    public function addTantieme(Tantieme $tantieme): self
    {
        if (!$this->tantiemes->contains($tantieme)) {
            $this->tantiemes[] = $tantieme;
            $tantieme->setTypeTantieme($this);
        }

        return $this;
    }

    public function removeTantieme(Tantieme $tantieme): self
    {
        if ($this->tantiemes->removeElement($tantieme)) {
            // set the owning side to null (unless already changed)
            if ($tantieme->getTypeTantieme() === $this) {
                $tantieme->setTypeTantieme(null);
            }
        }

        return $this;
    }


    /**
     * 
     */
    public function getTotalTantiemes()
    {
        $montant = 0;
        foreach ($this->tantiemes as $k => $v) {
            if($this->getStatut() !== 'RESERVE') $montant += $this->tantiemes[$k]->getValeur();
        }
        return $montant;
    }

    /**
     * 
     */
    public function getTotalTantiemesReserve()
    {
        $montant = 0;
        foreach ($this->tantiemes as $k => $v) {
            if($this->getStatut() === 'RESERVE') $montant += $this->tantiemes[$k]->getValeur();
        }
        return $montant;
    }

    public function getIsDelete(): bool
    {
        return (count($this->trustees) > 0 ||
            count($this->tantiemes) > 0 
        ) ? false : true;
    }
    

}
