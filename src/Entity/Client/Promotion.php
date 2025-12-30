<?php

namespace App\Entity\Client;

use App\Entity\Admin\User;
use App\Traits\PhotoTrait;
use App\Utils\TypeVariable;
use App\Entity\Client\Home;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Traits\UserObjectTrait;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\PromotionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=PromotionRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Promotion
{
    use QrCodeTrait;
    use PhotoTrait;
    use FolderTrait;
    use EntityTrait;
    use SearchableTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    const ETAT = [
        'INDISPONIBLE' => 'INDISPONIBLE',
        'DISPONIBLE' => 'DISPONIBLE'
    ];
    const TYPE = [
        'TYPE_A' => 'TYPE_A', //Type de promotion de maison base
        'TYPE_B' => 'TYPE_B', //Type de promotion de maison en hauteur
        'TYPE_C' => 'TYPE_C' //Type de promotion qui renferme les deux precedents type (Type A et Type B)
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"promotion"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"promotion", "home", "lot", "folderC", "building","offre"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"promotion", "folderC","offre"})
     */
    private $etat = Promotion::ETAT['INDISPONIBLE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"promotion", "folderC","offre"})
     */
    private $isOffre = 'NON';

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"promotion", "folderC", "building", "offre"})
     */
    private $type = Promotion::TYPE['TYPE_C'];

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"promotion", "folderC","offre"})
     */
    private $date;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"promotion", "folderC","offre"})
     */
    private $dateOffre;


    /**
     * @ORM\Column(type="integer")
     * @Groups({"promotion", "home", "folderC","offre", "building"})
     * @Searchable()
     */
    private $superficie = 0;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"promotion", "folderC", "building","offre"})
     */
    private $ville;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"promotion", "folderC", "building","offre"})
     */
    private $commune;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"promotion", "folderC", "building","offre"})
     */
    private $quartier;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"promotion", "folderC", "building","offre"})
     */
    private $lng;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"promotion", "folderC", "building","offre"})
     */
    private $lat;

    /**
     * @ORM\Column(type="float")
     * @Groups({"promotion", "folderC","offre"})
     */
    private $surfaceBati = 0;

    /**
     * Montant coût de revient
     * @ORM\Column(type="float")
     * @Groups({"promotion", "folderC","offre"})
     */
    private $montantCr = 0;

    /**
     * Montant coût de construction
     * @ORM\Column(type="float")
     * @Groups({"promotion", "folderC","offre"})
     */
    private $montantCc = 0;

    /**
     * Montant coût adminsintratif
     * @ORM\Column(type="float")
     * @Groups({"promotion", "folderC","offre"})
     */
    private $montantAdmin = 0;

    /**
     * Montant coût de VRD
     * @ORM\Column(type="float")
     * @Groups({"promotion", "folderC","offre"})
     */
    private $montantVrd = 0;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="promotions")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=Home::class, mappedBy="promotion", cascade={"remove"})
     * @Groups({"promotion","building"})
     */
    private $homes;

    /**
     * @ORM\OneToMany(targetEntity=Building::class, mappedBy="promotion", orphanRemoval=true)
     * @Groups({"promotion"})
     */
    private $buildings;

    /**
     * @ORM\ManyToOne(targetEntity=Promotion::class, inversedBy="sousPromotions")
     */
    private $parent;

    /**
     * @ORM\OneToMany(targetEntity=Promotion::class, mappedBy="parent")
     */
    private $sousPromotions;

    /**
     * @ORM\OneToOne(targetEntity=OffreParent::class, mappedBy="promotion", cascade={"persist", "remove"})
     */
    private $offreParent;

    /**
     * @ORM\ManyToMany(targetEntity=User::class, inversedBy="promotions")
     */
    private $validateurs;

    public function __construct()
    {
        $this->homes = new ArrayCollection();
        $this->buildings = new ArrayCollection();
        $this->sousPromotions = new ArrayCollection();
        $this->validateurs = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): ?string
    {
        return TypeVariable::htmlDecode($this->libelle);
    }

    public function setLibelle(?string $libelle): self
    {
        $this->libelle = $libelle;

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

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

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

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(?\DateTimeInterface $date): self
    {
        $this->date = $date;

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

    public function getSuperficie(): ?int
    {
        return $this->superficie;
    }

    public function setSuperficie(int $superficie): self
    {
        $this->superficie = $superficie;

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
     * @return Collection|Home[]
     */
    public function getHomes(): Collection
    {
        foreach ($this->sousPromotions as $key => $value) {
            foreach ($value->getHomes() as $row => $home) {
                $this->homes[] = $home;
            }
        }
        return $this->homes;
    }

    public function addHome(Home $home): self
    {
        if (!$this->homes->contains($home)) {
            $this->homes[] = $home;
            $home->setPromotion($this);
        }

        return $this;
    }

    public function removeHome(Home $home): self
    {
        if ($this->homes->removeElement($home)) {
            // set the owning side to null (unless already changed)
            if ($home->getPromotion() === $this) {
                $home->setPromotion(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"home", "building","offre:list"})
     */
    function getSearchableTitle(): string
    {
        return $this->libelle;
    }

    /**
     * @Groups({"home", "building","offre:list"})
     */
    function getSearchableDetail(): string
    {
        return $this->superficie . ' M² - ' . $this->getNbrMaison() . ($this->type === 'TYPE_A' ? ' Maison(s)' : 'Maison(s)/Appartement(s)');
    }

    /**
     * @Groups({"promotion", "building"})
     */
    function getLocalisation(): string
    {
        return $this->quartier . ' - ' . $this->commune . ' - ' . $this->ville;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'promotion/';
    }

    /**
     * Nombre de maison
     * @Groups({"promotion", "building","offre"})
     */
    public function getNbrMaison(): int
    {
        return $this->etatMaison(null, 'COUNT');
    }

    /**
     * Valeur des maisons
     * @Groups({"promotion","offre"})
     */
    public function getValeurMaison(): float
    {
        return $this->etatMaison(null, 'AMOUNT');
    }

    /**
     * Nombre de home disponibles
     * @Groups({"promotion","offre"})
     */
    public function getNbrMaisonD(): int
    {
        return $this->etatMaison('DISPONIBLE', 'COUNT');
    }

    /**
     * Valeur des maisons disponibles
     * @Groups({"promotion","offre"})
     */
    public function getValeurMaisonD(): float
    {
        return $this->etatMaison('DISPONIBLE', 'AMOUNT');
    }

    /**
     * Nombre de maison reservés
     * @Groups({"promotion","offre"})
     */
    public function getNbrMaisonR(): int
    {
        return $this->etatMaison('RESERVE', 'COUNT');
    }

    /**
     * Valeur des homes reservés
     * @Groups({"promotion","offre"})
     */
    public function getValeurMaisonR(): float
    {
        return $this->etatMaison('RESERVE', 'AMOUNT');
    }

    /**
     * Nombre de maison vendus
     * @Groups({"promotion","offre"})
     */
    public function getNbrMaisonV(): int
    {
        return $this->etatMaison('VENDU', 'COUNT');
    }

    /**
     * Valeur des maisons vendus
     * @Groups({"promotion","offre"})
     */
    public function getValeurMaisonV(): float
    {
        return $this->etatMaison('VENDU', 'AMOUNT');
    }

    /**
     * Calcul du chiffre d'affaire
     * @Groups({"promotion","offre"})
     */
    public function getMontantCa()
    {
        $total = 0;
        foreach ($this->homes as $home) {
            foreach ($home->getOptionHouses() as $option) {
                if ($option->getFolder() && $option->getFolder()->getEtat() === FolderCustomer::ETAT['VALIDE']) {
                    $total += $option->getTotal();
                }
            }
        }
        return $total;
    }

    /**
     * Calcul de marge
     * @Groups({"promotion","offre"})
     */
    public function getMontantMarge()
    {
        $total = 0;
        $total = $this->getMontantCa() - $this->montantCr;
        return $total;
    }

    /**
     * Pourcentage de l'état d'avancement
     * @Groups({"promotion"})
     */
    public function getPrcEtatA()
    {
        $nbr = 0;
        $total = 0;
        foreach ($this->homes as $home) {
            if ($home->getFolderCustomer()) {
                if ($home->getFolderCustomer()->getModalite() === FolderCustomer::MODALITE['AVANCEMENT'] && count($home->getFolderCustomer()->getAdvances()) > 0) {
                    $total += $home->getFolderCustomer()->getPrcEtatA();
                    $nbr++;
                }
            }
        }
        $prc = round($total / ($nbr === 0 ? 1 : $nbr));
        return $prc;
    }

    /**
     * Pourcentage de l'état d'avancement
     * @Groups({"promotion"})
     */
    public function getPrcEcheancier()
    {
        $nbr = 0;
        $total = 0;
        foreach ($this->homes as $home) {
            if ($home->getFolderCustomer()) {
                if ($home->getFolderCustomer()->getModalite() === FolderCustomer::MODALITE['ECHEANCE'] && count($home->getFolderCustomer()->getEcheances()) > 0) {
                    $total += $home->getFolderCustomer()->getPrcEcheancier();
                    $nbr++;
                }
            }
        }
        $prc = round($total / ($nbr === 0 ? 1 : $nbr));
        return $prc;
    }

    public function etatMaison($etat, $type)
    {
        $total = 0;
        foreach ($this->homes as $home) {
            if ($type === 'COUNT') {
                if ($etat !== null && $home->getEtat() === Home::ETAT[$etat]) {
                    $total += 1;
                } else if ($etat === null) {
                    $total += 1;
                }
            } elseif ($type === 'AMOUNT') {
                if ($etat !== null && $home->getEtat() === Home::ETAT[$etat]) {
                    $total += $home->getMontant();
                } else if ($etat === null) {
                    $total += $home->getMontant();
                }
            }
        }
        // dd($total);
        return $total;
    }

    public function getSurfaceBati(): ?float
    {
        return $this->surfaceBati;
    }

    public function setSurfaceBati(float $surfaceBati): self
    {
        $this->surfaceBati = $surfaceBati;

        return $this;
    }

    public function getMontantCr(): ?float
    {
        return $this->montantCr;
    }

    public function setMontantCr(float $montantCr): self
    {
        $this->montantCr = $montantCr;

        return $this;
    }

    public function getMontantCc(): ?float
    {
        return $this->montantCc;
    }

    public function setMontantCc(float $montantCc): self
    {
        $this->montantCc = $montantCc;

        return $this;
    }

    public function getMontantAdmin(): ?float
    {
        return $this->montantAdmin;
    }

    public function setMontantAdmin(float $montantAdmin): self
    {
        $this->montantAdmin = $montantAdmin;

        return $this;
    }

    public function getMontantVrd(): ?float
    {
        return $this->montantVrd;
    }

    public function setMontantVrd(float $montantVrd): self
    {
        $this->montantVrd = $montantVrd;

        return $this;
    }

    /**
     * @Groups({"promotion"})
     */
    public function getIsDelete(): bool
    {
        $etat = true;
        foreach ($this->homes as $home) {
            if ($home->getEtat() === Home::ETAT['VENDU'] || $home->getEtat() === Home::ETAT['RESERVE']) {
                $etat = false;
            }
        }
        return $etat;
    }

    /**
     * @return Collection<int, Building>
     */
    public function getBuildings(): Collection
    {
        foreach ($this->sousPromotions as $key => $value) {
            foreach ($value->getBuildings() as $key => $building) {
                $this->buildings[] = $building;
            }
        }
        return $this->buildings;
    }

    public function addBuilding(Building $building): self
    {
        if (!$this->buildings->contains($building)) {
            $this->buildings[] = $building;
            $building->setPromotion($this);
        }

        return $this;
    }

    public function removeBuilding(Building $building): self
    {
        if ($this->buildings->removeElement($building)) {
            // set the owning side to null (unless already changed)
            if ($building->getPromotion() === $this) {
                $building->setPromotion(null);
            }
        }

        return $this;
    }

   /**
     * @Groups({"promotion", "home", "building"})
     */
    public function getParent()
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
    public function getSousPromotions(): Collection
    {
        return $this->sousPromotions;
    }

    public function addSousPromotion(self $sousPromotion): self
    {
        if (!$this->sousPromotions->contains($sousPromotion)) {
            $this->sousPromotions[] = $sousPromotion;
            $sousPromotion->setParent($this);
        }

        return $this;
    }

    public function removeSousPromotion(self $sousPromotion): self
    {
        if ($this->sousPromotions->removeElement($sousPromotion)) {
            // set the owning side to null (unless already changed)
            if ($sousPromotion->getParent() === $this) {
                $sousPromotion->setParent(null);
            }
        }

        return $this;
    }

    public function getOffreParent(): ?OffreParent
    {
        return $this->offreParent;
    }

    public function setOffreParent(?OffreParent $offreParent): self
    {
        // unset the owning side of the relation if necessary
        if ($offreParent === null && $this->offreParent !== null) {
            $this->offreParent->setPromotion(null);
        }

        // set the owning side of the relation if necessary
        if ($offreParent !== null && $offreParent->getPromotion() !== $this) {
            $offreParent->setPromotion($this);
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
