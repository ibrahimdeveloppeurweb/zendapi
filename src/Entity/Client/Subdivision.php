<?php

namespace App\Entity\Client;

use App\Entity\Admin\User;

use App\Traits\PhotoTrait;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Traits\CoordonneeTrait;
use App\Traits\UserObjectTrait;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use App\Repository\Client\SubdivisionRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=SubdivisionRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Subdivision
{
    use PhotoTrait;
    use FolderTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    const TYPE = [
        'RURAL' => 'RURAL',
        'URBAIN' => 'URBAIN'
    ];
    const ETAT = [
        'INDISPONIBLE' => 'INDISPONIBLE',
        'DISPONIBLE' => 'DISPONIBLE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"subdivision"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"subdivision", "islet", "lot", "offre"})
     * @Searchable()
     */
    private $type = Subdivision::TYPE['RURAL'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"subdivision", "islet", "lot", "lot:c", "offre"})
     * @Searchable()
     */
    private $nom;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"subdivision", "islet"})
     */
    private $etat = Subdivision::ETAT['INDISPONIBLE'];

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"subdivision"})
     */
    private $date;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"subdivision", "islet", "offre"})
     */
    private $hectare;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"subdivision", "islet", "offre"})
     */
    private $are;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"subdivision", "offre"})
     */
    private $centiare;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"subdivision", "islet", "offre"})
     */
    private $ville;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"subdivision", "islet", "offre"})
     */
    private $commune;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"subdivision", "islet", "offre"})
     */
    private $quartier;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"subdivision"})
     */
    private $lng;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"subdivision", "offre"})
     */
    private $valeur = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"subdivision"})
     */
    private $lat;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"subdivision"})
     */
    private $isOffre = 'NON';
    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"subdivision"})
     */
    private $dateOffre;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="lots")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=Islet::class, mappedBy="subdivision", cascade={"remove"})
     * @Groups({"subdivision", "offre"})
     */
    private $islets;

    /**
     * @ORM\OneToMany(targetEntity=Data::class, mappedBy="subdivision", cascade={"remove"})
     * @Groups({"subdivision"})
     */
    private $datas;

    /**
     * @ORM\OneToOne(targetEntity=OffreParent::class, mappedBy="subdivision", cascade={"persist", "remove"})
     */
    private $offreParent;

    /**
     * @ORM\ManyToMany(targetEntity=User::class, inversedBy="subdivisions")
     */
    private $validateurs;

    public function __construct()
    {
        $this->datas = new ArrayCollection();
        $this->islets = new ArrayCollection();
        $this->validateurs = new ArrayCollection();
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

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(?\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getNom(): ?string
    {
        return TypeVariable::htmlDecode($this->nom);
    }

    public function setNom(string $nom): self
    {
        $this->nom = $nom;

        return $this;
    }

    public function getHectare(): ?int
    {
        return $this->hectare;
    }

    public function setHectare(?int $hectare): self
    {
        $this->hectare = $hectare;

        return $this;
    }

    public function getAre(): ?int
    {
        return $this->are;
    }

    public function setAre(?int $are): self
    {
        $this->are = $are;

        return $this;
    }

    public function getCentiare(): ?int
    {
        return $this->centiare;
    }

    public function setCentiare(?int $centiare): self
    {
        $this->centiare = $centiare;

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(string $ville): self
    {
        $this->ville = $ville;

        return $this;
    }

    public function getCommune(): ?string
    {
        return $this->commune;
    }

    public function setCommune(string $commune): self
    {
        $this->commune = $commune;

        return $this;
    }

    public function getQuartier(): ?string
    {
        return $this->quartier;
    }

    public function setQuartier(string $quartier): self
    {
        $this->quartier = $quartier;

        return $this;
    }

    public function getLng(): ?float
    {
        return $this->lng;
    }

    public function setLng(?float $lng): self
    {
        $this->lng = $lng;

        return $this;
    }

    public function getValeur(): ?float
    {
        return $this->valeur;
    }

    public function setValeur(?float $valeur): self
    {
        $this->valeur = $valeur;

        return $this;
    }

    public function getIsOffre(): ?string
    {
        return $this->isOffre;
    }

    public function setIsOffre(string $isOffre): self
    {
        $this->isOffre = $isOffre;

        return $this;
    }

    public function getDateOffre(): ?\DateTimeInterface
    {
        return $this->dateOffre;
    }

    public function setDateOffre(?\DateTimeInterface $dateOffre): self
    {
        $this->dateOffre = $dateOffre;

        return $this;
    }

    public function getLat(): ?float
    {
        return $this->lat;
    }

    public function setLat(?float $lat): self
    {
        $this->lat = $lat;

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
     * @return Collection|Islet[]
     */
    public function getIslets(): Collection
    {
        return $this->islets;
    }

    public function addIslet(Islet $islet): self
    {
        if (!$this->islets->contains($islet)) {
            $this->islets[] = $islet;
            $islet->setSubdivision($this);
        }

        return $this;
    }

    public function removeIslet(Islet $islet): self
    {
        if ($this->islets->removeElement($islet)) {
            // set the owning side to null (unless already changed)
            if ($islet->getSubdivision() === $this) {
                $islet->setSubdivision(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"subdivision", "offre"})
     */
    public function getNbrIlot(): int
    {
        $nbr = 0;
        foreach ($this->islets as $ilot) {
            $nbr += 1;
        }
        return $nbr;
    }

    /**
     * @Groups({"subdivision", "offre"})
     */
    public function getNbrLot(): int
    {
        $nbr = 0;
        foreach ($this->islets as $ilot) {
            foreach ($ilot->getLots() as $lot) {
                $nbr += 1;
            }
        }
        return $nbr;
    }

    /**
     * @Groups({"subdivision", "islet", "lot","offre:list","offre"})
     */
    function getSearchableTitle(): string
    {
        return $this->nom;
    }

    /**
     * @Groups({"subdivision", "islet", "lot", "offre:list","offre"})
     */
    function getSearchableDetail(): string
    {
        return $this->getNbrLot() . ' Lot(s) - ' . $this->hectare . ' Ha';
    }

    /**
     * @Groups({"subdivision"})
     */
    function getLocalisation(): string
    {
        return $this->quartier . ' - ' . $this->commune . ' - ' . $this->ville;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'lotissement/';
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
            $data->setSubdivision($this);
        }

        return $this;
    }

    public function removeData(Data $data): self
    {
        if ($this->datas->removeElement($data)) {
            // set the owning side to null (unless already changed)
            if ($data->getSubdivision() === $this) {
                $data->setSubdivision(null);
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

    public function getOffreParent(): ?OffreParent
    {
        return $this->offreParent;
    }

    public function setOffreParent(?OffreParent $offreParent): self
    {
        // unset the owning side of the relation if necessary
        if ($offreParent === null && $this->offreParent !== null) {
            $this->offreParent->setSubdivision(null);
        }

        // set the owning side of the relation if necessary
        if ($offreParent !== null && $offreParent->getSubdivision() !== $this) {
            $offreParent->setSubdivision($this);
        }

        $this->offreParent = $offreParent;

        return $this;
    }

    /**
     * @return Collection<int, User>
     */
    public function getValidateurs(): Collection
    {
        return $this->validateurs;
    }

    public function addValidateur(User $validateur): self
    {
        if (!$this->validateurs->contains($validateur)) {
            $this->validateurs[] = $validateur;
        }

        return $this;
    }

    public function removeValidateur(User $validateur): self
    {
        $this->validateurs->removeElement($validateur);

        return $this;
    }
}
