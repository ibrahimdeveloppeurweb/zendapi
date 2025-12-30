<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\FolderTrait;
use App\Traits\EntityTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\OffreRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OffreRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Offre
{
    use QrCodeTrait;
    use EntityTrait;
    use FolderTrait;
    use PhotoTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    const TYPE = [
        'LIBRE' => 'LIBRE',
        'LOCATIVE' => 'LOCATIVE',
        'BIEN EN VENTE' => 'BIEN EN VENTE',
        'MAISON' => 'MAISON',
        'HOUSE' => 'HOUSE',
        'LOT' => 'LOT'
    ]; 
     const ETAT = [
        'DISPONIBLE' => 'DISPONIBLE',
        'VENDU' => 'VENDU',
        'RESERVE' => 'RESERVE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"offre", "reservation", "folderR"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"offre", "reservation", "folderR", "home","lot"})
     */
    private $type;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"offre", "reservation", "folderR", "home","lot"})
     */
    private $chambre = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"offre", "reservation", "folderR", "home","lot"})
     */
    private $salon = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"offre", "reservation", "folderR", "home","lot"})
     */
    private $douche = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"offre", "reservation", "folderR", "home","lot"})
     */
    private $cuisine = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"offre", "reservation", "folderR", "home","lot"})
     */
    private $garage = 0;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"offre", "reservation", "folderR", "home","lot"})
     */
    private $wifi = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"offre", "reservation", "folderR", "home","lot"})
     */
    private $clim = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"offre", "reservation", "folderR", "home","lot"})
     */
    private $securite = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"offre", "reservation", "folderR", "home","lot"})
     */
    private $parking = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"offre", "reservation", "folderR", "home"})
     */
    private $incendie = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"offre", "reservation", "folderR", "home"})
     */
    private $urgence = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"offre", "reservation", "folderR", "home","lot"})
     */
    private $piscine = false;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"offre", "reservation", "folderR", "home","lot"})
     */
    private $video;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"offre", "reservation", "folderR", "home","lot"})
     */
    private $isPublie;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $ville;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $commune;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $quartier;

    /**
     * @ORM\Column(type="float", nullable=true)
     */
    private $montant;

    /**
     * @ORM\Column(type="float", nullable=true)
     */
    private $surfaceB;

    /**
     * @ORM\Column(type="integer", nullable=true)
     */
    private $nbPiece;

    /**
     * @ORM\Column(type="float", nullable=true)
     */
    private $superficie;

    /**
     * @ORM\Column(type="float", nullable=true)
     */
    private $salleEau;

    /**
     * @ORM\Column(type="float", nullable=true)
     */
    private $lng;

    /**
     * @ORM\Column(type="float", nullable=true)
     */
    private $lat;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"offre", "reservation", "folderR", "home","lot"})
     */
    private $description;

    /**
     * @ORM\OneToMany(targetEntity=Gallery::class, mappedBy="offre")
     * @Groups({"offre", "reservation", "folderR", "home","lot"})
     */
    private $gallery;

    /**
     * @ORM\OneToMany(targetEntity=Plan::class, mappedBy="offre")
     * @Groups({"offre", "reservation", "folderR", "home","lot"})
     */
    private $plan;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="offres")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"offre", "reservation", "folderR"})
     */
    private $agency;

    /**
     * @ORM\OneToOne(targetEntity=Rental::class, inversedBy="offre", cascade={"persist", "remove"})
     * @Groups({"offre", "reservation", "folderR"})
     */
    private $rental;

    /**
     * @ORM\OneToOne(targetEntity=House::class, inversedBy="offre", cascade={"persist", "remove"})
     * @Groups({"offre", "reservation", "folderR"})
     */
    private $house;

    /**
     * @ORM\OneToOne(targetEntity=Lot::class, inversedBy="offre", cascade={"persist", "remove"})
     * @Groups({"offre", "reservation", "folderR"})
     */
    private $lot;

    /**
     * @ORM\OneToOne(targetEntity=Home::class, inversedBy="offre", cascade={"persist", "remove"})
     * @Groups({"offre", "reservation", "folderR"})
     */
    private $home;

    /**
     * @ORM\ManyToOne(targetEntity=OffreParent::class, inversedBy="offres")
     * @Groups({"offre", "reservation", "folderR"})
     */
    private $parent;

    /**
     * @ORM\ManyToOne(targetEntity=HomeType::class, inversedBy="offres")
     * @ORM\JoinColumn(nullable=true)
     */
    private $typeBien;

    /**
     * @ORM\OneToMany(targetEntity=Comment::class, mappedBy="offre")
     */
    private $comments;

      /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"offre", "reservation", "folderR"})
     */
    private $isFeatured = false;

     /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"offre", "reservation", "folderR"})
     */
    private $etat = Offre::ETAT['DISPONIBLE'];

       /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"offre", "reservation", "folderR"})
     */
    private $dateFeatured;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $status;

    /**
     * @ORM\ManyToMany(targetEntity=Reservation::class, inversedBy="offres")
     * @Groups({"offre", "folderR"})
     */
    private $reservation;

   

    public function __construct()
    {
        $this->gallery = new ArrayCollection();
        $this->plan = new ArrayCollection();
        $this->comments = new ArrayCollection();
        $this->reservation = new ArrayCollection();
        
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

    public function getChambre(): ?float
    {
        return $this->chambre;
    }

    public function setChambre(?float $chambre): self
    {
        $this->chambre = $chambre;

        return $this;
    }

    public function getSalon(): ?float
    {
        return $this->salon;
    }

    public function setSalon(?float $salon): self
    {
        $this->salon = $salon;

        return $this;
    }

    public function getDouche(): ?float
    {
        return $this->douche;
    }

    public function setDouche(?float $douche): self
    {
        $this->douche = $douche;

        return $this;
    }

    public function getCuisine(): ?float
    {
        return $this->cuisine;
    }

    public function setCuisine(?float $cuisine): self
    {
        $this->cuisine = $cuisine;

        return $this;
    }

    public function getGarage(): ?float
    {
        return $this->garage;
    }

    public function setGarage(?float $garage): self
    {
        $this->garage = $garage;

        return $this;
    }

    public function getWifi(): ?bool
    {
        return $this->wifi;
    }

    public function setWifi(?bool $wifi): self
    {
        $this->wifi = $wifi;

        return $this;
    }

    public function getClim(): ?bool
    {
        return $this->clim;
    }

    public function setClim(?bool $clim): self
    {
        $this->clim = $clim;

        return $this;
    }

    public function getSecurite(): ?bool
    {
        return $this->securite;
    }

    public function setSecurite(?bool $securite): self
    {
        $this->securite = $securite;

        return $this;
    }

    public function getParking(): ?bool
    {
        return $this->parking;
    }

    public function setParking(?bool $parking): self
    {
        $this->parking = $parking;

        return $this;
    }

    public function getIncendie(): ?bool
    {
        return $this->incendie;
    }

    public function setIncendie(?bool $incendie): self
    {
        $this->incendie = $incendie;

        return $this;
    }

    public function getUrgence(): ?bool
    {
        return $this->urgence;
    }

    public function setUrgence(?bool $urgence): self
    {
        $this->urgence = $urgence;

        return $this;
    }

    public function getPiscine(): ?bool
    {
        return $this->piscine;
    }

    public function setPiscine(?bool $piscine): self
    {
        $this->piscine = $piscine;

        return $this;
    }

    public function getVideo(): ?string
    {
        return $this->video;
    }

    public function setVideo(?string $video): self
    {
        $this->video = $video;

        return $this;
    }

    public function getIsPublie(): ?bool
    {
        return $this->isPublie;
    }

    public function setIsPublie(?bool $isPublie): self
    {
        $this->isPublie = $isPublie;

        return $this;
    }

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(?string $libelle): self
    {
        $this->libelle = $libelle;

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(?string $ville): self
    {
        $this->ville = $ville;

        return $this;
    }

    public function getCommune(): ?string
    {
        return $this->commune;
    }

    public function setCommune(?string $commune): self
    {
        $this->commune = $commune;

        return $this;
    }

    public function getQuartier(): ?string
    {
        return $this->quartier;
    }

    public function setQuartier(?string $quartier): self
    {
        $this->quartier = $quartier;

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

    public function getSurfaceB(): ?float
    {
        return $this->surfaceB;
    }

    public function setSurfaceB(?float $surfaceB): self
    {
        $this->surfaceB = $surfaceB;

        return $this;
    }

    public function getNbPiece(): ?int
    {
        return $this->nbPiece;
    }

    public function setNbPiece(?int $nbPiece): self
    {
        $this->nbPiece = $nbPiece;

        return $this;
    }

    public function getSuperficie(): ?float
    {
        return $this->superficie;
    }

    public function setSuperficie(?float $superficie): self
    {
        $this->superficie = $superficie;

        return $this;
    }

    public function getSalleEau(): ?float
    {
        return $this->salleEau;
    }

    public function setSalleEau(?float $salleEau): self
    {
        $this->salleEau = $salleEau;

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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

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

    public function getRental(): ?Rental
    {
        return $this->rental;
    }

    public function setRental(?Rental $rental): self
    {
        $this->rental = $rental;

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

    public function getLot(): ?Lot
    {
        return $this->lot;
    }

    public function setLot(?Lot $lot): self
    {
        $this->lot = $lot;

        return $this;
    }

    public function getHome(): ?Home
    {
        return $this->home;
    }

    public function setHome(?Home $home): self
    {
        $this->home = $home;

        return $this;
    }

    /**
     * @Groups({"folder", "lot"})
     */
    function getSearchableTitle(): string
    {
        return ' Lot N°: ';
    }

    /**
     * @Groups({"folder", "lot"})
     */
    function getSearchableDetail(): string
    {
        return '';
    }

    public function getParent(): ?OffreParent
    {
        return $this->parent;
    }

    public function setParent(?OffreParent $parent): self
    {
        $this->parent = $parent;

        return $this;
    }

 

    /**
     * @return Collection<int, Gallery>
     */
    public function getGallery(): Collection
    {
        return $this->gallery;
    }

    public function addGallery(Gallery $gallery): self
    {
        if (!$this->gallery->contains($gallery)) {
            $this->gallery[] = $gallery;
            $gallery->setOffre($this);
        }

        return $this;
    }

    public function removeGallery(Gallery $gallery): self
    {
        if ($this->gallery->removeElement($gallery)) {
            // set the owning side to null (unless already changed)
            if ($gallery->getOffre() === $this) {
                $gallery->setOffre(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Plan>
     */
    public function getPlan(): Collection
    {
        return $this->plan;
    }

    public function addPlan(Plan $plan): self
    {
        if (!$this->plan->contains($plan)) {
            $this->plan[] = $plan;
            $plan->setOffre($this);
        }

        return $this;
    }

    public function removePlan(Plan $plan): self
    {
        if ($this->plan->removeElement($plan)) {
            // set the owning side to null (unless already changed)
            if ($plan->getOffre() === $this) {
                $plan->setOffre(null);
            }
        }

        return $this;
    }

    public function getTypeBien(): ?HomeType
    {
        return $this->typeBien;
    }

    public function setTypeBien(?HomeType $typeBien): self
    {
        $this->typeBien = $typeBien;

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'offre/';
    }

    /**
     * @Groups({"offre:list", "reservation", "folderR", "invoiceP","prospect","offre"}) 
     */
    function getList()
    {
        $data = [];
        if($this->type === Offre::TYPE['LOCATIVE'] && $this->rental){

        }
        if($this->type === Offre::TYPE['BIEN EN VENTE'] && $this->house){
            
        }
        if($this->type === Offre::TYPE['LIBRE']){
            // $data["parent"] =  $this->libelle;
            $data["libelle"] = $this->libelle;
            $data["montant"] = $this->montant;
            //$data["typeBien"] = $this->typeBien->getLibelle();
            $data["superficie"] = $this->superficie;
            $data["superficieB"] = $this->surfaceB;
            $data["ville"] = $this->ville;
            $data["commune"] = $this->commune;
            $data["quartier"] = $this->quartier;
            $data["nbPiece"] = $this->nbPiece;
            $data["eau"] = $this->salleEau;
            
        }
        if($this->type === Offre::TYPE['MAISON'] && $this->home){
            $data["parent"] = $this->home->getPromotion()->getSearchableTitle();
            $data["libelle"] = $this->home->getSearchableTitle();
            $data["montant"] = $this->home->getMontant();
            $data["typeBien"] =  $this->home->getType()->getUuid();
            $data["typeBienUuid"] =  $this->home->getType()->getUuid();
            $data["superficie"] = $this->home->getSuperficie();
            $data["commune"] = $this->home->getPromotion()->getCommune();
            $data["ville"] = $this->home->getPromotion()->getVille();
            $data["village"] = $this->home->getPromotion()->getQuartier();
            $data["promotion"] = $this->home->getPromotion();
            $data["building"] = $this->home && $this->home->getBuilding() ? $this->home->getBuilding()->getUuid() :null;
            $data["home"] = $this->home->getUuid();
            
        }

        if($this->type === Offre::TYPE['HOUSE'] && $this->house){
            $data["parent"] = $this->house->getSearchableTitle();
            $data["libelle"] = $this->house->getSearchableTitle();
            $data["montant"] = $this->house->getValeur();
            // $data["typeBien"] = $this->house->getType()->getLibelle();
            $data["superficie"] = $this->house->getSuperficie();
            $data["commune"] = $this->house->getCommune();
            $data["ville"] = $this->house->getVille();
            $data["village"] = $this->house->getQuartier();
            
        }
        if($this->type === Offre::TYPE['LOT'] && $this->lot){
            $data["parent"] = $this->lot->getIslet()->getSubdivision()->getSearchableTitle();
            $data["ilot"] = $this->lot->getIslet()->getSearchableTitle();
            $data["libelle"] = $this->lot->getSearchableTitle();
            $data["montant"] = $this->lot->getMontant();
            $data["typeBien"] = $this->lot->getIslet()->getSubdivision()->getUuid();
            $data["situation"] = $this->lot->getIslet()->getSubdivision()->getType();
            $data["superficie"] = $this->lot->getSuperficie();
            $data["commune"] = $this->lot->getIslet()->getSubdivision()->getCommune();
            $data["ville"] = $this->lot->getIslet()->getSubdivision()->getVille();
            $data["village"] = $this->lot->getIslet()->getSubdivision()->getQuartier();
            $data["subdivision"] = $this->lot->getIslet()->getSubdivision();
            $data["islet"] = $this->lot->getIslet()->getUuid();
            $data["lot"] = $this->lot->getUuid();
        }
        $gallery = [];
        foreach ($this->gallery as $key => $item) {
            $gallery[$key]['path'] = $item->getPhotoSrc();
            $gallery[$key]['uuid'] = $item->getUuid();
        }
        $plan = [];
        foreach ($this->plan as $key => $item) {
            $plan[$key]['path'] = $item->getPhotoSrc();
            $plan[$key]['uuid'] = $item->getUuid();
        }
        $data["id"] = $this->id;
        $data["uuid"] = $this->uuid;
        $data["code"] = $this->code;
        $data["type"] = $this->type;
        $data["description"] = $this->description;
        $data["chambre"] = $this->chambre;
        $data["douche"] = $this->douche;
        $data["salon"] = $this->salon;
        $data["cuisine"] = $this->cuisine;
        $data["garage"] = $this->garage;
        $data["lng"] = -0.376;
        $data["lat"] = 4.98;
        $data["wifi"] = $this->chambre;
        $data["clim"] = $this->clim;
        $data["piscine"] = $this->piscine;
        $data["securite"] = $this->securite;
        $data["incendie"] = $this->incendie;
        $data["urgence"] = $this->urgence;
        $data["video"] = $this->video;
        $data["gallery"] = $gallery;
        $data["plan"] = $plan;
        return $data;
    }



    /**
     * @Groups({"offre", "folderR","reservation"}) 
     */
    function getQteR()
    {
        return 0;
    }

    /**
     * @Groups({"offre", "folderR","reservation"}) 
     */
    function getRestant()
    {
        return 0;
    }

    /**
     * @Groups({"offre", "folderR","reservation"}) 
     */
    function getOptions()
    {
        return [];
    }

    /**
     * @return Collection<int, Comment>
     */
    public function getComments(): Collection
    {
        return $this->comments;
    }

    public function addComment(Comment $comment): self
    {
        if (!$this->comments->contains($comment)) {
            $this->comments[] = $comment;
            $comment->setOffre($this);
        }

        return $this;
    }

    public function removeComment(Comment $comment): self
    {
        if ($this->comments->removeElement($comment)) {
            // set the owning side to null (unless already changed)
            if ($comment->getOffre() === $this) {
                $comment->setOffre(null);
            }
        }

        return $this;
    }

    public function getIsFeatured(): ?bool
    {
        return $this->isFeatured;
    }

    public function setIsFeatured(?bool $isFeatured): self
    {
        $this->isFeatured = $isFeatured;

        return $this;
    }

     public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(?string $etat): self
    {
        $this->etat = $etat;

        return $this;
    }

    public function getDateFeatured(): ?\DateTimeInterface
    {
        return $this->dateFeatured;
    }

    public function setDateFeatured(?\DateTimeInterface $dateFeatured): self
    {
        $this->dateFeatured = $dateFeatured;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): self
    {
        $this->status = $status;

        return $this;
    }

    /**
     * @return Collection<int, Reservation>
     */
    public function getReservation(): Collection
    {
        return $this->reservation;
    }

    public function addReservation(Reservation $reservation): self
    {
        if (!$this->reservation->contains($reservation)) {
            $this->reservation[] = $reservation;
        }

        return $this;
    }

    public function removeReservation(Reservation $reservation): self
    {
        $this->reservation->removeElement($reservation);

        return $this;
    }

   
}
