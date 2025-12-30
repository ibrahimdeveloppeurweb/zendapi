<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Traits\UserObjectTrait;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\IsletRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=IsletRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Islet
{
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"islet", "lot:c"})
     */
    private $id;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"islet", "lot", "lot:c"})
     * @Searchable()
     */
    private $numero;

    /**
     * Espace vert => true / Non espace vert => false
     * @ORM\Column(type="boolean")
     * @Groups({"islet"})
     */
    private $espace = false;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"islet"})
     * @Searchable()
     */
    private $superficie = 0;

    /**
     * @ORM\OneToMany(targetEntity=Lot::class, mappedBy="islet", cascade={"remove"})
     * @Groups({"islet:i"})          
     */
    private $lots;

    /**
     * @ORM\ManyToOne(targetEntity=Subdivision::class, inversedBy="islets")
     * @ORM\JoinColumn(referencedColumnName="id", onDelete="CASCADE", nullable=false)     
     * @Groups({"islet", "lot"})
     */
    private $subdivision;

    /**
     * @ORM\OneToMany(targetEntity=Data::class, mappedBy="islet")
     * @Groups({"islet"})
     */
    private $datas;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="lots")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    public function __construct()
    {
        $this->lots = new ArrayCollection();
        $this->datas = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumero(): ?int
    {
        return $this->numero;
    }

    public function setNumero(int $numero): self
    {
        $this->numero = $numero;

        return $this;
    }

    public function getEspace(): ?bool
    {
        return $this->espace;
    }

    public function setEspace(bool $espace): self
    {
        $this->espace = $espace;

        return $this;
    }

    public function getSuperficie(): ?int
    {
        return $this->superficie;
    }

    public function setSuperficie(int $superficie): self
    {
        $this->superficie = $superficie;

        return $this;
    }

    /**
     * @return Collection|Lot[]
     */
    public function getLots(): Collection
    {
        return $this->lots;
    }

    public function addLot(Lot $lot): self
    {
        if (!$this->lots->contains($lot)) {
            $this->lots[] = $lot;
            $lot->setIslet($this);
        }

        return $this;
    }

    public function removeLot(Lot $lot): self
    {
        if ($this->lots->removeElement($lot)) {
            // set the owning side to null (unless already changed)
            if ($lot->getIslet() === $this) {
                $lot->setIslet(null);
            }
        }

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

    /**
     * @Groups({"islet", "lot:c","lot"})
     */
    function getSearchableTitle(): string
    {
        return 'Ilot N°'.$this->numero. ' Lotissement: ' . $this->subdivision->getNom();
    }

    /**
     * @Groups({"islet", "lot:c","lot"})
     */
    function getSearchableDetail(): string
    {
        return $this->getNbrLot() . ' Lot(s) - Superficie: ' . $this->superficie;
    }

    /**
     * Nombre de lots
     * @Groups({"islet"})
     */
    public function getNbrLot(): int
    {
        return $this->etatLot(null, 'COUNT');
    }

    /**
     * Valeur des lots
     * @Groups({"islet"})
     */
    public function getValeurLot(): float
    {
        return $this->etatLot(null, 'AMOUNT');
    }

    /**
     * Nombre de lot disponibles
     * @Groups({"islet"})
     */
    public function getNbrLotD(): int
    {
        return $this->etatLot('DISPONIBLE', 'COUNT');
    }

    /**
     * Valeur des lots disponibles
     * @Groups({"islet"})
     */
    public function getValeurLotD(): float
    {
        return $this->etatLot('DISPONIBLE', 'AMOUNT');
    }

    /**
     * Nombre de lot reservés
     * @Groups({"islet"})
     */
    public function getNbrLotR(): int
    {
        return $this->etatLot('RESERVE', 'COUNT');
    }

    /**
     * Valeur des lots reservés
     * @Groups({"islet"})
     */
    public function getValeurLotR(): float
    {
        return $this->etatLot('RESERVE', 'AMOUNT');
    }

    /**
     * Nombre de lot vendus
     * @Groups({"islet"})
     */
    public function getNbrLotV(): int
    {
        return $this->etatLot('VENDU', 'COUNT');
    }

    /**
     * Valeur des lots vendus
     * @Groups({"islet"})
     */
    public function getValeurLotV(): float
    {
        return $this->etatLot('VENDU', 'AMOUNT');
    }
    
    public function etatLot($etat, $type)
    {
        $total = 0;
        foreach ($this->lots as $lot) {
            if ($type === 'COUNT') {
                if($etat !== null && $lot->getEtat() === Lot::ETAT[$etat]){
                    $total += 1;
                } else if($etat === null) { $total += 1; }
            } elseif ($type === 'AMOUNT') {
                if($etat !== null && $lot->getEtat() === Lot::ETAT[$etat]){
                    $total += $lot->getMontant();
                } else if($etat === null) { $total += $lot->getMontant(); }
            }
        }
        return $total;
    }

    /**
     * @return Collection<int, Data>
     */
    public function getDatas(): Collection
    {
        return $this->datas;
    }

    public function addData(Data $data): self
    {
        if (!$this->datas->contains($data)) {
            $this->datas[] = $data;
            $data->setIslet($this);
        }

        return $this;
    }

    public function removeData(Data $data): self
    {
        if ($this->datas->removeElement($data)) {
            // set the owning side to null (unless already changed)
            if ($data->getIslet() === $this) {
                $data->setIslet(null);
            }
        }

        return $this;
    }
    
    /**
     * @Groups({"data"})
     */
    public function getCoordonnees(): array
    {
        $array = [];
        foreach ($this->datas as $key => $item) {
            $array[] = [$item->getLng(), $item->getLat()];
        }
        return $array;
    }
}
