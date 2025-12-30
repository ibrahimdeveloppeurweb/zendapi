<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Traits\UserObjectTrait;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\PublicationTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\LotRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;


/**
 * @ORM\Entity(repositoryClass=LotRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Lot
{
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use PublicationTrait;
    use SoftDeleteableEntity;
    const ETAT = [
        'INDISPONIBLE' => 'INDISPONIBLE',
        'DISPONIBLE' => 'DISPONIBLE',
        'RESERVE' => 'RESERVE',
        'VENDU' => 'VENDU'
    ];  

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"lot", "folderC","offre"})
     */
    private $id;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"lot", "islet:i", "folderC","offre"})
     * @Searchable()
     */
    private $numero;

    /**
     * Espace vert => true / Non espace vert => false
     * @ORM\Column(type="boolean")
     * @Groups({"lot", "islet:i", "folderC","offre"})
     */
    private $espace = false;

    /**
     * @ORM\Column(type="float")
     * @Groups({"lot", "islet:i", "folderC","offre"})
     */
    private $montant = 0;

    /**
     * DISPONIBLE ou VENDU
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"lot", "islet:i", "folderC","offre"})
     */
    private $etat = Lot::ETAT['DISPONIBLE'];

    /**
     * @ORM\Column(type="integer")
     * @Groups({"lot", "islet", "folderC","offre"})
     * @Searchable()
     */
    private $superficie = 0;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="lots")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Islet::class, inversedBy="lots")
     * @ORM\JoinColumn(referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"lot", "lot:c"})     
     */
    private $islet;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\OptionHouse", mappedBy="lot", cascade={"remove"})
     * @Groups({"lot", "lot:c"})   
     */
    private $optionHouses;

    /**
     * @ORM\OneToMany(targetEntity=Data::class, mappedBy="lot")
     * @Groups({"lot"})   
     */
    private $datas;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\OptionMutate", mappedBy="newLot", cascade={"remove"})
     */
    private $optionMutates;

    /**
     * @ORM\OneToOne(targetEntity=Offre::class, mappedBy="lot", cascade={"persist", "remove"})
     * @Groups({"lot"})
     */
    private $offre;

    /**
     * @ORM\OneToMany(targetEntity=OptionReservation::class, mappedBy="lot")
     */
    private $reservations;

    public function __construct()
    {
        $this->datas = new ArrayCollection();      
        $this->optionHouses = new ArrayCollection();
        $this->optionMutates = new ArrayCollection();  
        $this->reservations = new ArrayCollection();  
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumero(): ?int
    {
        return $this->numero;
    }

    public function setNumero(?int $numero): self
    {
        $this->numero = $numero;

        return $this;
    }

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(?float $montant): self
    {
        $this->montant = $montant;

        return $this;
    }

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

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

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(?Agency $agency): self
    {
        $this->agency = $agency;

        return $this;
    }

    public function getIslet(): ?Islet
    {
        return $this->islet;
    }

    public function setIslet(?Islet $islet): self
    {
        $this->islet = $islet;

        return $this;
    }

    /**
     * @return Collection|OptionHouse[]
     */
    public function getOptionHouses()
    {
        return $this->optionHouses;
    }

    public function addOptionHouse(OptionHouse $optionHouse): self
    {
        if (!$this->optionHouses->contains($optionHouse)) {
            $this->optionHouses[] = $optionHouse;
            $optionHouse->setLot($this);
        }

        return $this;
    }

    public function removeOptionHouse(OptionHouse $optionHouse): self
    {
        if ($this->optionHouses->contains($optionHouse)) {
            $this->optionHouses->removeElement($optionHouse);
            // set the owning side to null (unless already changed)
            if ($optionHouse->getLot() === $this) {
                $optionHouse->setLot(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|OptionMutate[]
     */
    public function getOptionMutates()
    {
        return $this->optionMutates;
    }

    public function addOptionMutate(OptionMutate $optionMutate): self
    {
        if (!$this->optionMutates->contains($optionMutate)) {
            $this->optionMutates[] = $optionMutate;
            $optionMutate->setNewLot($this);
        }

        return $this;
    }

    public function removeOptionMutate(OptionMutate $optionMutate): self
    {
        if ($this->optionMutates->contains($optionMutate)) {
            $this->optionMutates->removeElement($optionMutate);
            // set the owning side to null (unless already changed)
            if ($optionMutate->getNewLot() === $this) {
                $optionMutate->setNewLot(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"folder", "lot"})
     */
    function getSearchableTitle(): string
    {
        return ' Lot N°: ' . $this->numero . ' Superficie : ' . $this->superficie;
    }

    /**
     * @Groups({"folder", "lot"})
     */
    function getSearchableDetail(): string
    {
        return $this->numero . ' Ilot N°: ' . $this->islet->getNumero() . ' - Lotissement: ' . $this->islet->getSubdivision()->getNom();
    }

    /**
     * @Groups({"lot", "islet:i"})
     */
    function getAcquereur(): string
    {
        $acquereur = "AUCUN ACQUEREUR";
        if (
            $this->optionHouses->last() &&
            ($this->optionHouses->last()->getFolder()->getEtat() === FolderCustomer::ETAT['VALIDE'] || $this->etat === Lot::ETAT['RESERVE'])
        ) {
            $acquereur = $this->optionHouses->last()->getFolder()->getCustomer()->getNom();
        }
        return $acquereur;
    }

    /**
     * @Groups({"lot", "islet:i"})
     */
    public function getFolderCustomer(): ?FolderCustomer
    {
        $option = count($this->optionHouses) === 1 ? $this->optionHouses->last() : null;
        if ($option && $option->getFolder()->getEtat() === FolderCustomer::ETAT['VALIDE']) {
            $folder = $option->getFolder();
        } else {
            $folder = null;
        }
        return $folder;
    }

    /**
     * @Groups({"lot"})
     */
    function getIsDelete(): bool
    {
        return ($this->optionHouses->count() > 0 || $this->optionMutates->count() > 0) ? false : true;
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
            $data->setLot($this);
        }

        return $this;
    }

    public function removeData(Data $data): self
    {
        if ($this->datas->removeElement($data)) {
            // set the owning side to null (unless already changed)
            if ($data->getLot() === $this) {
                $data->setLot(null);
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

    public function getOffre(): ?Offre
    {
        return $this->offre;
    }

    public function setOffre(?Offre $offre): self
    {
        // unset the owning side of the relation if necessary
        if ($offre === null && $this->offre !== null) {
            $this->offre->setLot(null);
        }

        // set the owning side of the relation if necessary
        if ($offre !== null && $offre->getLot() !== $this) {
            $offre->setLot($this);
        }

        $this->offre = $offre;

        return $this;
    }

    /**
     * @return Collection<int, OptionReservation>
     */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(OptionReservation $reservation): self
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations[] = $reservation;
            $reservation->setLot($this);
        }

        return $this;
    }

    public function removeReservation(OptionReservation $reservation): self
    {
        if ($this->reservations->removeElement($reservation)) {
            // set the owning side to null (unless already changed)
            if ($reservation->getLot() === $this) {
                $reservation->setLot(null);
            }
        }

        return $this;
    }
}

