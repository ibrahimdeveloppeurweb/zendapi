<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\OffreParentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OffreParentRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OffreParent
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    const TYPE = [
        'BIEN' => 'BIEN',
        'LIBRE' => 'LIBRE',
        'PROMOTION' => 'PROMOTION',
        'LOTISSEMENT' => 'LOTISSEMENT'
    ]; 

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private $type;

    /**
     * @ORM\OneToMany(targetEntity=Offre::class, mappedBy="parent")
     */
    private $offres;

    /**
     * @ORM\OneToOne(targetEntity=Promotion::class, inversedBy="offreParent", cascade={"persist", "remove"})
     */
    private $promotion;

    /**
     * @ORM\OneToOne(targetEntity=Subdivision::class, inversedBy="offreParent", cascade={"persist", "remove"})
     */
    private $subdivision;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="offreParents")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\Column(type="integer", nullable=true)
     */
    private $qte;

    /**
     * @ORM\OneToOne(targetEntity=House::class, inversedBy="offreParent", cascade={"persist", "remove"})
     */
    private $house;

    public function __construct()
    {
        $this->offres = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getQte(): ?int
    {
        return $this->qte;
    }

    public function setQte(?int $qte): self
    {
        $this->qte = $qte;

        return $this;
    }

    /**
     * @return Collection<int, Offre>
     */
    public function getOffres(): Collection
    {
        return $this->offres;
    }

    public function addOffre(Offre $offre): self
    {
        if (!$this->offres->contains($offre)) {
            $this->offres[] = $offre;
            $offre->setParent($this);
        }

        return $this;
    }

    public function removeOffre(Offre $offre): self
    {
        if ($this->offres->removeElement($offre)) {
            // set the owning side to null (unless already changed)
            if ($offre->getParent() === $this) {
                $offre->setParent(null);
            }
        }

        return $this;
    }

    public function getPromotion(): ?Promotion
    {
        return $this->promotion;
    }

    public function setPromotion(?Promotion $promotion): self
    {
        $this->promotion = $promotion;

        return $this;
    }

    public function getSubdivision(): ?Subdivision
    {
        return $this->subdivision;
    }

    public function setSubdivision(?Subdivision $subdivision): self
    {
        $this->subdivision = $subdivision;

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

    public function getHouse(): ?House
    {
        return $this->house;
    }

    public function setHouse(?House $house): self
    {
        $this->house = $house;

        return $this;
    }

    /**
     * @Groups({"offreP:list", "folderR"}) 
     */
    function getList()
    {
        $data = [];
        $data["id"] = $this->id;
        $data["uuid"] = $this->uuid;
        $data["code"] = $this->code;
        $data["type"] = $this->type;
        if($this->type === self::TYPE['PROMOTION'] && $this->promotion){
            $data["libelle"] = $this->promotion->getSearchableTitle();
            $data["montant"] = $this->promotion->getMontantCa();
            $data["type"] = $this->promotion->getType();
            $data["superficie"] = $this->promotion->getSuperficie();
            $data["ville"] = $this->promotion->getVille();
            $data["commune"] = $this->promotion->getCommune();
            $data["quartier"] = $this->promotion->getQuartier();
            $data["lat"] = $this->promotion->getLat();
            $data["lng"] = $this->promotion->getLng();
            $data["nbBatiment"] = count($this->promotion->getBuildings());
            $data["nbMaison"] = count($this->promotion->getHomes());
            $data["img"] = $this->promotion->getPhotoSrc();
            
        }
        if($this->type === self::TYPE['LOTISSEMENT'] && $this->subdivision){
            $data["libelle"] = $this->subdivision->getSearchableTitle();
            $data["valeur"] = $this->subdivision->getValeur();
            $data["type"] = $this->subdivision->getType();
            $data["hectare"] = $this->subdivision->getHectare();
            $data["aire"] = $this->subdivision->getAre();
            $data["centiare"] = $this->subdivision->getCentiare();
            $data["ville"] = $this->subdivision->getVille();
            $data["commune"] = $this->subdivision->getCommune();
            $data["quartier"] = $this->subdivision->getQuartier();
            $data["lat"] = $this->subdivision->getLat();
            $data["lng"] = $this->subdivision->getLng();
            $data["nbIlot"] = $this->subdivision->getNbrIlot();
            $data["nbLot"] = $this->subdivision->getNbrLot();
            $data["img"] = $this->subdivision->getPhotoSrc();
        }
        return $data;
    }
}
