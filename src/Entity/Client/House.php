<?php

namespace App\Entity\Client;

use App\Entity\Admin\User;
use App\Entity\Provider\InvoiceCoOwner;
use App\Traits\PhotoTrait;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Owner;
use App\Entity\Client\Rental;
use App\Entity\Client\Ticket;
use App\Annotation\Searchable;
use App\Entity\Client\Mandate;
use App\Entity\Trustee\Trustee;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use App\Entity\Trustee\Tantieme;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\OptionHouse;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\HouseRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=HouseRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class House
{
    use PhotoTrait;
    use FolderTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    const ETAT = [
        'DISPONIBLE' => 'DISPONIBLE',
        'RESERVE' => 'RESERVE',
        'OCCUPE' => 'OCCUPE',
        'VENDU' => 'VENDU'
    ];
    const DISPONIBLE = [
        'LOCATION' => 'LOCATION',
        'VENTE' => 'VENTE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"owner","house","inventory", "contract", "folderC", "gcontract"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "rental", "renewMandate", "paymentC", "mandate", "owner","inventory", "contract", "construction",
     *  "rent", "invoice", "penality", "payment", "renew", "repayment", "terminateM", "folderC", "short-contract", "spent","offre","ticket", "gcontract","quote_owner","invoiceCo_owner"})
     * @Searchable()
     */
    private $nom;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "rental", "mandate", "owner", "inventory", "contract", "construction", "payment" ,"terminateM", "folderC","offre", "gcontract","quote_owner", "invoiceCo_owner"})
     */
    private $type;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"house", "rental", "mandate", "owner", "inventory", "contract", "construction", "payment", "folderC","offre", "gcontract"})
     */
    private $autreType;

    /**
     * Fait état de la disponibilité du bien
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "rental", "mandate","owner", "contract", "folderC","offre", "gcontract"})
     */
    private $disponible = House::DISPONIBLE['LOCATION'];

    /**
     * Cet état concerne seulement les biens en vente
     * DISPONIBLE ou VENDU
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"house", "rental", "mandate", "owner", "contract", "folderC","offre", "gcontract"})
     */
    private $etat = House::ETAT['DISPONIBLE'];

    /**
     * true => Lorsque le mandat de gestion est resilie
     * @ORM\Column(type="boolean")
     * @Groups({"house", "rental", "mandate", "owner", "contract", "folderC","offre", "gcontract"})
     */
    private $resilie = false;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "rental", "owner", "contract", "folderC","offre", "gcontract"})
     */
    private $ville;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "rental", "owner", "contract", "folderC","offre", "gcontract"})
     */
    private $commune;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "owner", "contract", "mandate", "folderC","offre", "gcontract"})
     */
    private $quartier;

    /**
     * @ORM\Column(type="float", length=255, nullable=true)
     * @Groups({"house", "contract", "folderC","offre", "gcontract"})
     */
    private $lng;

    /**
     * @ORM\Column(type="float", length=255, nullable=true)
     * @Groups({"house", "contract", "folderC","offre", "gcontract"})
     */
    private $lat;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"house", "contract", "folderC","offre", "gcontract"})
     */
    private $lot;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"house", "contract", "folderC","offre", "gcontract"})
     */
    private $ilot;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"house", "owner", "contract", "folderC","offre", "gcontract"})
     */
    private $domaine;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"house", "contract", "folderC","offre", "gcontract"})
     */
    private $numTitre;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"house", "contract", "folderC","offre", "gcontract"})
     */
    private $optionTitre;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"house", "contract", "folderC", "gcontract"})
     */
    private $village;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"house", "contract", "folderC", "gcontract"})
     */
    private $approuve;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"house", "contract", "folderC", "gcontract"})
     */
    private $numApprobation;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"house", "contract", "folderC", "gcontract"})
     */
    private $dateApprobation;

    /**
     * @ORM\Column(type="string", length=500, nullable=true)
     * @Groups({"house", "contract", "folderC", "gcontract"})
     */
    private $description;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house", "owner", "mandate", "contract" ,"payment", "construction", "terminateM", "folderC", "gcontract"})
     */
    private $superficie;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house", "contract", "folderC", "gcontract"})
     */
    private $distanceEau;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house", "contract", "folderC", "gcontract"})
     */
    private $distanceRoute;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house", "contract", "folderC", "gcontract"})
     */
    private $hauteur;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house", "contract", "folderC", "gcontract"})
     */
    private $altitude;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house", "owner", "contract", "folderC", "gcontract"})
     */
    private $nbrLocative;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house", "rental", "contract", "folderC", "gcontract"})
     */
    private $numerotation;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house", "contract","payment", "construction", "folderC", "gcontract"})
     */
    private $nbrPiece;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house", "contract", "folderC", "gcontract"})
     */
    private $nbrParking;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house", "contract", "folderC", "gcontract"})
     */
    private $salleEau;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"house", "contract", "folderC", "gcontract"})
     */
    private $nbrNiveau;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"house", "folderC"})
     */
    private $angle = false;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"house", "folderC"})
     */
    private $presEau = false;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"house", "folderC"})
     */
    private $piedsEau = false;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"house", "folderC"})
     */
    private $bordureVoie = false;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"house", "folderC"})
     */
    private $terreFerme = false;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"house", "folderC"})
     */
    private $basFond = false;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"house", "folderC"})
     */
    private $ecole = false;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"house", "folderC"})
     */
    private $marche = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"house", "folderC"})
     */
    private $titre = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"house", "folderC"})
     */
    private $bornage = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({ "house", "folderC"})
     */
    private $viabilisation = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"house", "folderC"})
     */
    private $jardin = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"house", "folderC"})
     */
    private $piscine = false;

    /**
     * @ORM\Column(type="float", precision=10, scale=0)
     * @Groups({"house", "owner","rent" ,"penality", "folderC"})
     */
    private $valeur;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "owner","rent" ,"penality", "folderC"})
     */
    private $isOffre = 'NON';
    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"house", "owner","rent" ,"penality", "folderC"})
     */
    private $dateOffre;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Rental", mappedBy="house", cascade={"remove"})
     * @Groups({"house", "mandate", "owner", "folderC"})
     */
    private $rentals;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Construction", mappedBy="house", cascade={"remove"})
     * @Groups({"house", "mandate", "folderC"})
     */
    private $constructions;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Client\Mandate", inversedBy="house")
     * @ORM\JoinColumn(name="mandate", referencedColumnName="id", nullable=true)
     * @Groups({"house","repayment"})
     */
    private $mandate;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\OptionHouse", mappedBy="house", cascade={"remove"})
     */
    private $optionHouses;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\OptionMutate", mappedBy="newHouse", cascade={"remove"})
     */
    private $optionMutates;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Owner", inversedBy="houses")
     * @ORM\JoinColumn(name="owner", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"house", "paymentC", "mandate","renewMandate","rental", "contract","inventory","invoice", "rent" ,
     *  "penality","payment","renew","construction","production", "terminateM", "short-contract", "extend-contract", "spent", "tenant", "gcontract"})
     */
    private $owner;

    /**
     * @ORM\OneToMany(targetEntity=Repayment::class, mappedBy="house", cascade={"remove"})
     * @Groups({"house", "paymentC", "mandate","renewMandate","rental", "contract","inventory","invoice", "rent" ,
     *  "penality","payment","renew","construction","production", "gcontract"})
     */
    private $repayments;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="houses")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"house","folderC"})
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=Spent::class, mappedBy="house")
     */
    private $spents;

    /**
     * @ORM\OneToMany(targetEntity=Tantieme::class, mappedBy="house", cascade={"remove"})
     * @Groups({"house"})
     */
    private $tantiemes;

    /**
     * @ORM\OneToMany(targetEntity=Attribuate::class, mappedBy="house", cascade={"remove"})
     * @Groups({"house"})
     */
    private $attribuates;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="houses")
     */
    private $trustee;

    /**
     * @ORM\OneToOne(targetEntity=Offre::class, mappedBy="house", cascade={"persist", "remove"})
     */
    private $offre;

    /**
     * @ORM\ManyToMany(targetEntity=User::class, inversedBy="houses")
     * @Groups({"house"})
     */
    private $validateurs;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"house", "owner","rent" ,"penality", "folderC"})
     */
    private $numCie;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"house", "owner","rent" ,"penality", "folderC"})
     */
    private $numSodeci;

    /**
     * @ORM\OneToMany(targetEntity=Ticket::class, mappedBy="house")
     */
    private $tickets;

    /**
     * @ORM\OneToOne(targetEntity=Wallet::class, mappedBy="house", cascade={"persist", "remove"})
     */
    private $wallet;

    /**
     * @ORM\OneToMany(targetEntity=OptionWallet::class, mappedBy="house")
     */
    private $optionWallets;

    /**
     * @ORM\OneToMany(targetEntity=Deposit::class, mappedBy="house", orphanRemoval=true)
     */
    private $deposits;

    /**
     * @ORM\OneToMany(targetEntity=Withdrawll::class, mappedBy="house", orphanRemoval=true)
     */
    private $withdrawlls;

    /**
     * @ORM\OneToMany(targetEntity=Supply::class, mappedBy="house")
     */
    private $supplies;


    /**
     * @ORM\ManyToOne(targetEntity=HomeType::class, inversedBy="houses")
     * @Groups({"house", "owner","rent" ,"penality", "folderC","contract", "gcontract"})
     */
    private $hometype;

    /**
     * @ORM\ManyToOne(targetEntity=TypeBien::class, inversedBy="houses")
     * @ORM\JoinColumn(name="typeBien", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"house", "owner","rent" ,"penality", "folderC","contract", "gcontract"})
     */
    private $typeBien;

    /**
     * @ORM\OneToMany(targetEntity=BlockHouse::class, mappedBy="house")
     * @Groups({"house"})
     */
    private $blockHouses;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     */
    private $isBlock;

    /**
     * @ORM\OneToMany(targetEntity=ImpotFoncierRepayment::class, mappedBy="house")
     */
    private $impotsFonciers;

    /**
     * @ORM\OneToMany(targetEntity=QuoteOwner::class, mappedBy="house")
     */
    private $quoteOwners;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCoOwner::class, mappedBy="house")
     */
    private $invoiceCoOwners;


    public function __construct()
    {
        $this->tickets = new ArrayCollection();
        $this->attribuates = new ArrayCollection();
        $this->optionHouses = new ArrayCollection();
        $this->optionMutates = new ArrayCollection();
        $this->rentals = new ArrayCollection();
        $this->repayments = new ArrayCollection();
        $this->constructions = new ArrayCollection();
        $this->spents = new ArrayCollection();
        $this->tantiemes = new ArrayCollection();
        $this->validateurs = new ArrayCollection();
        $this->optionWallets = new ArrayCollection();
        $this->deposits = new ArrayCollection();
        $this->withdrawlls = new ArrayCollection();
        $this->supplies = new ArrayCollection();
        $this->blockHouses = new ArrayCollection();
        $this->impotsFonciers = new ArrayCollection();
        $this->quoteOwners = new ArrayCollection();
        $this->invoiceCoOwners = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getAutreType(): ?string
    {
        return $this->autreType;
    }

    public function setAutreType(?string $autreType): self
    {
        $this->autreType = $autreType;

        return $this;
    }

    public function getDisponible(): ?string
    {
        return $this->disponible;
    }

    public function setDisponible(string $disponible): self
    {
        $this->disponible = $disponible;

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

    public function getResilie(): bool
    {
        return $this->resilie;
    }

    public function setResilie(bool $resilie): self
    {
        $this->resilie = $resilie;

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

    public function getIlot(): ?string
    {
        return $this->ilot;
    }

    public function setIlot(?string $ilot): self
    {
        $this->ilot = $ilot;

        return $this;
    }

    public function getLot(): ?string
    {
        return $this->lot;
    }

    public function setLot(?string $lot): self
    {
        $this->lot = $lot;

        return $this;
    }

    public function getDomaine(): ?string
    {
        return $this->domaine;
    }

    public function setDomaine(?string $domaine): self
    {
        $this->domaine = $domaine;

        return $this;
    }

    public function getNumTitre(): ?string
    {
        return $this->numTitre;
    }

    public function setNumTitre(?string $numTitre): self
    {
        $this->numTitre = $numTitre;

        return $this;
    }

    public function getOptionTitre(): ?string
    {
        return $this->optionTitre;
    }

    public function setOptionTitre(?string $optionTitre): self
    {
        $this->optionTitre = $optionTitre;

        return $this;
    }

    public function getVillage(): ?string
    {
        return $this->village;
    }

    public function setVillage(?string $village): self
    {
        $this->village = $village;

        return $this;
    }

    public function getApprouve(): ?bool
    {
        return $this->approuve;
    }

    public function setApprouve(?bool $approuve): self
    {
        $this->approuve = $approuve;

        return $this;
    }

    public function getNumApprobation(): ?string
    {
        return $this->numApprobation;
    }

    public function setNumApprobation(?string $numApprobation): self
    {
        $this->numApprobation = $numApprobation;

        return $this;
    }

    public function getDateApprobation(): ?\DateTimeInterface
    {
        return $this->dateApprobation;
    }

    public function setDateApprobation(?\DateTimeInterface $dateApprobation): self
    {
        $this->dateApprobation = $dateApprobation;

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

    public function getSuperficie(): ?int
    {
        return $this->superficie;
    }

    public function setSuperficie(?int $superficie): self
    {
        $this->superficie = $superficie;

        return $this;
    }

    public function getDistanceEau(): ?int
    {
        return $this->distanceEau;
    }

    public function setDistanceEau(?int $distanceEau): self
    {
        $this->distanceEau = $distanceEau;

        return $this;
    }

    public function getDistanceRoute(): ?int
    {
        return $this->distanceRoute;
    }

    public function setDistanceRoute(?int $distanceRoute): self
    {
        $this->distanceRoute = $distanceRoute;

        return $this;
    }

    public function getHauteur(): ?int
    {
        return $this->hauteur;
    }

    public function setHauteur(?int $hauteur): self
    {
        $this->hauteur = $hauteur;

        return $this;
    }

    public function getAltitude(): ?int
    {
        return $this->altitude;
    }

    public function setAltitude(?int $altitude): self
    {
        $this->altitude = $altitude;

        return $this;
    }

    public function getNbrLocative(): ?int
    {
        return $this->nbrLocative;
    }

    public function setNbrLocative(?int $nbrLocative): self
    {
        $this->nbrLocative = $nbrLocative;

        return $this;
    }

    public function getNumerotation(): ?int
    {
        return $this->numerotation;
    }

    public function setNumerotation(?int $numerotation): self
    {
        $this->numerotation = $numerotation;

        return $this;
    }

    public function getNbrPiece(): ?int
    {
        return $this->nbrPiece;
    }

    public function setNbrPiece(?int $nbrPiece): self
    {
        $this->nbrPiece = $nbrPiece;

        return $this;
    }

    public function getNbrParking(): ?int
    {
        return $this->nbrParking;
    }

    public function setNbrParking(?int $nbrParking): self
    {
        $this->nbrParking = $nbrParking;

        return $this;
    }

    public function getSalleEau(): ?int
    {
        return $this->salleEau;
    }

    public function setSalleEau(int $salleEau): self
    {
        $this->salleEau = $salleEau;

        return $this;
    }

    public function getNbrNiveau(): ?int
    {
        return $this->nbrNiveau;
    }

    public function setNbrNiveau(?int $nbrNiveau): self
    {
        $this->nbrNiveau = $nbrNiveau;

        return $this;
    }

    public function getAngle(): ?bool
    {
        return $this->angle;
    }

    public function setAngle(bool $angle): self
    {
        $this->angle = $angle;

        return $this;
    }

    public function getPresEau(): ?bool
    {
        return $this->presEau;
    }

    public function setPresEau(bool $presEau): self
    {
        $this->presEau = $presEau;

        return $this;
    }

    public function getPiedsEau(): ?bool
    {
        return $this->piedsEau;
    }

    public function setPiedsEau(bool $piedsEau): self
    {
        $this->piedsEau = $piedsEau;

        return $this;
    }

    public function getBordureVoie(): ?bool
    {
        return $this->bordureVoie;
    }

    public function setBordureVoie(bool $bordureVoie): self
    {
        $this->bordureVoie = $bordureVoie;

        return $this;
    }

    public function getTerreFerme(): ?bool
    {
        return $this->terreFerme;
    }

    public function setTerreFerme(bool $terreFerme): self
    {
        $this->terreFerme = $terreFerme;

        return $this;
    }

    public function getBasFond(): ?bool
    {
        return $this->basFond;
    }

    public function setBasFond(bool $basFond): self
    {
        $this->basFond = $basFond;

        return $this;
    }

    public function getEcole(): ?bool
    {
        return $this->ecole;
    }

    public function setEcole(bool $ecole): self
    {
        $this->ecole = $ecole;

        return $this;
    }

    public function getMarche(): ?bool
    {
        return $this->marche;
    }

    public function setMarche(bool $marche): self
    {
        $this->marche = $marche;

        return $this;
    }

    public function getTitre(): ?bool
    {
        return $this->titre;
    }

    public function setTitre(?bool $titre): self
    {
        $this->titre = $titre;

        return $this;
    }

    public function getBornage(): ?bool
    {
        return $this->bornage;
    }

    public function setBornage(?bool $bornage): self
    {
        $this->bornage = $bornage;

        return $this;
    }

    public function getViabilisation(): ?bool
    {
        return $this->viabilisation;
    }

    public function setViabilisation(?bool $viabilisation): self
    {
        $this->viabilisation = $viabilisation;

        return $this;
    }

    public function getJardin(): ?bool
    {
        return $this->jardin;
    }

    public function setJardin(?bool $jardin): self
    {
        $this->jardin = $jardin;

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

    public function getValeur(): ?float
    {
        return $this->valeur;
    }

    public function setValeur(?float $valeur): self
    {
        $this->valeur = $valeur;

        return $this;
    }

    /**
     * @return Collection|Rental[]
     */
    public function getRentals()
    {
        return $this->rentals;
    }

    public function addRental(Rental $rental): self
    {
        if (!$this->rentals->contains($rental)) {
            $this->rentals[] = $rental;
            $rental->setHouse($this);
        }

        return $this;
    }

    public function removeRental(Rental $rental): self
    {
        if ($this->rentals->contains($rental)) {
            $this->rentals->removeElement($rental);
            // set the owning side to null (unless already changed)
            if ($rental->getHouse() === $this) {
                $rental->setHouse(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Construction[]
     */
    public function getConstructions()
    {
        return $this->constructions;
    }

    public function addConstruction(Construction $construction): self
    {
        if (!$this->constructions->contains($construction)) {
            $this->constructions[] = $construction;
            $construction->setHouse($this);
        }

        return $this;
    }

    public function removeConstruction(Construction $construction): self
    {
        if ($this->constructions->contains($construction)) {
            $this->constructions->removeElement($construction);
            // set the owning side to null (unless already changed)
            if ($construction->getHouse() === $this) {
                $construction->setHouse(null);
            }
        }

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
            $optionHouse->setHouse($this);
        }

        return $this;
    }

    public function removeOptionHouse(OptionHouse $optionHouse): self
    {
        if ($this->optionHouses->contains($optionHouse)) {
            $this->optionHouses->removeElement($optionHouse);
            // set the owning side to null (unless already changed)
            if ($optionHouse->getHouse() === $this) {
                $optionHouse->setHouse(null);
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
            $optionMutate->setNewHouse($this);
        }

        return $this;
    }

    public function removeOptionMutate(OptionMutate $optionMutate): self
    {
        if ($this->optionMutates->contains($optionMutate)) {
            $this->optionMutates->removeElement($optionMutate);
            // set the owning side to null (unless already changed)
            if ($optionMutate->getNewHouse() === $this) {
                $optionMutate->setNewHouse(null);
            }
        }

        return $this;
    }

    public function getMandate(): ?Mandate
    {
        return $this->mandate;
    }

    public function setMandate(?Mandate $mandate): self
    {
        $this->mandate = $mandate;

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'bien/';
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

    public function getOwner(): ?Owner
    {
        return $this->owner;
    }

    public function setOwner(?Owner $owner): self
    {
        $this->owner = $owner;

        return $this;
    }

    /**
     * @Groups({"house", "renewMandate", "paymentC", "construction", "quote", "funding", "production", "paymentF", "mandate", "terminateM", "rental","deposit","withdrawll", "quote_owner", "invoiceCo_owner"})
     */
    function getSearchableTitle(): string
    {
        return $this->nom;
    }

    /**
     * @Groups({"house", "folderC", "mandate", "terminateM", "rental","deposit","withdrawll"})
     */
    function getSearchableDetail(): string
    {
        return $this->type . ' ' . $this->getOwner()->getNom();
    }

    /**
     * @Groups({"house"})
     */
    public function getIsMandat(): bool
    {
        $mandat = ($this->mandate && $this->mandate->getEtat() === Mandate::ETAT['VALIDE']) ? true : false;
        return $mandat;
    }

    /**
     * Nombre de locative
     * @Groups({"house"})
     */
    public function getNbrLocatives(): int
    {
        return $this->etatLocative(null, 'COUNT');
    }

    /**
     * Valeur des locatives
     * @Groups({"house"})
     */
    public function getValeurLocatives(): float
    {
        return $this->etatLocative(null, 'AMOUNT');
    }

    /**
     * Nombre de locative disponibles
     * @Groups({"house"})
     */
    public function getNbrLocativeD(): int
    {
        return $this->etatLocative('DISPONIBLE', 'COUNT');
    }

    /**
     * Valeur des locatives disponibles
     * @Groups({"house"})
     */
    public function getValeurLocativeD(): float
    {
        return $this->etatLocative('DISPONIBLE', 'AMOUNT');
    }

    /**
     * Nombre de locative reservés
     * @Groups({"house"})
     */
    public function getNbrLocativeR(): int
    {
        return $this->etatLocative('RESERVE', 'COUNT');
    }

    /**
     * Valeur des locatives reservés
     * @Groups({"house"})
     */
    public function getValeurLocativeR(): float
    {
        return $this->etatLocative('RESERVE', 'AMOUNT');
    }

    /**
     * Nombre de locative occupes
     * @Groups({"house"})
     */
    public function getNbrLocativeO(): int
    {
        return $this->etatLocative('OCCUPE', 'COUNT');
    }

    /**
     * Valeur de locatives occupes
     * @Groups({"house"})
     */
    public function getValeurLocativeO(): int
    {
        return $this->etatLocative('OCCUPE', 'AMOUNT');
    }

    public function etatLocative($etat, $type)
    {
        $total = 0;
        foreach ($this->rentals as $rental) {
            if ($type === 'COUNT') {
                if ($etat !== null && $rental->getEtat() === Rental::ETAT[$etat]) {
                    $total += 1;
                } else if ($etat === null) {
                    $total += 1;
                }
            } elseif ($type === 'AMOUNT') {
                if ($etat !== null && $rental->getEtat() === Rental::ETAT[$etat]) {
                    $total += $rental->getMontant();
                } else if ($etat === null) {
                    $total += $rental->getMontant();
                }
            }
        }
        return $total;
    }

    /**
     * Le solde généré par le bien et non reverse
     * @Groups({"house"})
     */
    public function getImpaye(): float
    {
        return 0;
    }

    /**
     * Montant de la vente
     * @Groups({"house"})
     */
    public function getMontantV(): float
    {
        $montant = 0;
        $vente = count($this->optionHouses) === 1 ? $this->optionHouses->last() : null;
        if ($vente && $vente->getFolder()->getEtat() === FolderCustomer::ETAT['VALIDE']) {
            $montant = $vente->getTotal();
        }
        return $montant;
    }

    /**
     * @Groups({"house"})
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
     * @Groups({"house"})
     */
    public function getAcquereur(): ?string
    {
        $acquereur = "AUCUN ACQUEREUR";
        if (
            $this->disponible === House::DISPONIBLE['VENTE'] &&
            $this->optionHouses->last() &&
            ($this->optionHouses->last()->getFolder()->getEtat() === FolderCustomer::ETAT['VALIDE'] || $this->etat === House::ETAT['RESERVE'])
        ) {
            $acquereur = $this->optionHouses->last()->getFolder()->getCustomer()->getNom();
        }
        return $acquereur;
    }

    /**
     * @return Collection|Repayment[]
     */
    public function getRepayments(): Collection
    {
        return $this->repayments;
    }

    public function addRepayment(Repayment $repayment): self
    {
        if (!$this->repayments->contains($repayment)) {
            $this->repayments[] = $repayment;
            $repayment->setHouse($this);
        }

        return $this;
    }

    public function removeRepayment(Repayment $repayment): self
    {
        if ($this->repayments->removeElement($repayment)) {
            // set the owning side to null (unless already changed)
            if ($repayment->getHouse() === $this) {
                $repayment->setHouse(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"house"})
     */
    public function getIsDelete(): bool
    {
        $etat = true;
        if ($this->disponible === House::DISPONIBLE['LOCATION']) {
            foreach ($this->rentals as $rental) {
                if ($rental->getEtat() === Rental::ETAT['OCCUPE']) {
                    $etat =  false;
                }
            }
        }
        return $etat;
    }

    /**
     * @return Collection<int, Spent>
     */
    public function getSpents(): Collection
    {
        return $this->spents;
    }

    public function addSpent(Spent $spent): self
    {
        if (!$this->spents->contains($spent)) {
            $this->spents[] = $spent;
            $spent->setHouse($this);
        }

        return $this;
    }

    public function removeSpent(Spent $spent): self
    {
        if ($this->spents->removeElement($spent)) {
            // set the owning side to null (unless already changed)
            if ($spent->getHouse() === $this) {
                $spent->setHouse(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Attribuate>
     */
    public function getAttribuates(): Collection
    {
        return $this->attribuates;
    }

    public function addAttribuate(Attribuate $attribuate): self
    {
        if (!$this->attribuates->contains($attribuate)) {
            $this->attribuates[] = $attribuate;
            $attribuate->setHouse($this);
        }

        return $this;
    }

    public function removeAttribuate(Attribuate $attribuate): self
    {
        if ($this->attribuates->removeElement($attribuate)) {
            // set the owning side to null (unless already changed)
            if ($attribuate->getHouse() === $this) {
                $attribuate->setHouse(null);
            }
        }

        return $this;
    }

    public function getOffre(): ?Offre
    {
        return $this->offre;
    }

    public function setOffre(?Offre $offre): self
    {
        // unset the owning side of the relation if necessary
        if ($offre === null && $this->offre !== null) {
            $this->offre->setHouse(null);
        }

        // set the owning side of the relation if necessary
        if ($offre !== null && $offre->getHouse() !== $this) {
            $offre->setHouse($this);
        }

        $this->offre = $offre;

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
            $tantieme->setHouse($this);
        }

        return $this;
    }

    public function removeTantieme(Tantieme $tantieme): self
    {
        if ($this->tantiemes->removeElement($tantieme)) {
            // set the owning side to null (unless already changed)
            if ($tantieme->getHouse() === $this) {
                $tantieme->setHouse(null);
            }
        }

        return $this;
    }

    public function getTrustee(): ?Trustee
    {
        return $this->trustee;
    }

    public function setTrustee(?Trustee $trustee): self
    {
        $this->trustee = $trustee;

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

    public function getNumCie(): ?string
    {
        return $this->numCie;
    }

    public function setNumCie(?string $numCie): self
    {
        $this->numCie = $numCie;

        return $this;
    }

    public function getNumSodeci(): ?string
    {
        return $this->numSodeci;
    }

    public function setNumSodeci(?string $numSodeci): self
    {
        $this->numSodeci = $numSodeci;

        return $this;
    }

    /**
     * @return Collection|Ticket[]
     */
    public function getTickets(): Collection
    {
        return $this->tickets;
    }

    public function addTicket(Ticket $ticket): self
    {
        if (!$this->tickets->contains($ticket)) {
            $this->tickets[] = $ticket;
            $ticket->setHouse($this);
        }

        return $this;
    }

    public function removeTicket(Ticket $ticket): self
    {
        if ($this->tickets->removeElement($ticket)) {
            // set the owning side to null (unless already changed)
            if ($ticket->getHouse() === $this) {
                $ticket->setHouse(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"house"})
     */
    public function getLoyer()
    {
        $mtn = 0;
        foreach ($this->rentals as $rental) {
            $mtn += $rental->getMontant();
        }
        return $mtn;
    }

    /**
     * @Groups({"house"})
     */
    public function getCharges()
    {
        $mtn = 0;
        foreach ($this->rentals as $rental) {
            $mtn += $rental->getCharge();
        }
        return $mtn;
    }

    /**
     * @Groups({"filter"})
     */
    function getList()
    {
        $array = [];
        $array['uuid'] = $this->id;
        $array['code'] = $this->code;
        $array['libelle'] = $this->getSearchableTitle();
        $array['owner'] = $this->getOwner()->getUuid();
        return $array;
    }

    public function getWallet(): ?Wallet
    {
        return $this->wallet;
    }

    public function setWallet(?Wallet $wallet): self
    {
        // unset the owning side of the relation if necessary
        if ($wallet === null && $this->wallet !== null) {
            $this->wallet->setHouse(null);
        }

        // set the owning side of the relation if necessary
        if ($wallet !== null && $wallet->getHouse() !== $this) {
            $wallet->setHouse($this);
        }

        $this->wallet = $wallet;

        return $this;
    }

    /**
     * @return Collection<int, OptionWallet>
     */
    public function getOptionWallets(): Collection
    {
        return $this->optionWallets;
    }

    public function addOptionWallet(OptionWallet $optionWallet): self
    {
        if (!$this->optionWallets->contains($optionWallet)) {
            $this->optionWallets[] = $optionWallet;
            $optionWallet->setHouse($this);
        }

        return $this;
    }

    public function removeOptionWallet(OptionWallet $optionWallet): self
    {
        if ($this->optionWallets->removeElement($optionWallet)) {
            // set the owning side to null (unless already changed)
            if ($optionWallet->getHouse() === $this) {
                $optionWallet->setHouse(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Deposit>
     */
    public function getDeposits(): Collection
    {
        return $this->deposits;
    }

    public function addDeposit(Deposit $deposit): self
    {
        if (!$this->deposits->contains($deposit)) {
            $this->deposits[] = $deposit;
            $deposit->setHouse($this);
        }

        return $this;
    }

    public function removeDeposit(Deposit $deposit): self
    {
        if ($this->deposits->removeElement($deposit)) {
            // set the owning side to null (unless already changed)
            if ($deposit->getHouse() === $this) {
                $deposit->setHouse(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Withdrawll>
     */
    public function getWithdrawlls(): Collection
    {
        return $this->withdrawlls;
    }

    public function addWithdrawll(Withdrawll $withdrawll): self
    {
        if (!$this->withdrawlls->contains($withdrawll)) {
            $this->withdrawlls[] = $withdrawll;
            $withdrawll->setHouse($this);
        }

        return $this;
    }

    public function removeWithdrawll(Withdrawll $withdrawll): self
    {
        if ($this->withdrawlls->removeElement($withdrawll)) {
            // set the owning side to null (unless already changed)
            if ($withdrawll->getHouse() === $this) {
                $withdrawll->setHouse(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Supply>
     */
    public function getSupplies(): Collection
    {
        return $this->supplies;
    }

    public function addSupply(Supply $supply): self
    {
        if (!$this->supplies->contains($supply)) {
            $this->supplies[] = $supply;
            $supply->setHouse($this);
        }

        return $this;
    }

    public function removeSupply(Supply $supply): self
    {
        if ($this->supplies->removeElement($supply)) {
            // set the owning side to null (unless already changed)
            if ($supply->getHouse() === $this) {
                $supply->setHouse(null);
            }
        }

        return $this;
    }


    public function getHometype(): ?HomeType
    {
        return $this->hometype;
    }

    public function setHometype(?HomeType $hometype): self
    {
        $this->hometype = $hometype;

        return $this;
    }

    public function getTypeBien(): ?TypeBien
    {
        return $this->typeBien;
    }

    public function setTypeBien(?TypeBien $typeBien): self
    {
        $this->typeBien = $typeBien;

        return $this;
    }

    /**
     * @return Collection<int, BlockHouse>
     */
    public function getBlockHouses(): Collection
    {
        return $this->blockHouses;
    }

    public function addBlockHouse(BlockHouse $blockHouse): self
    {
        if (!$this->blockHouses->contains($blockHouse)) {
            $this->blockHouses[] = $blockHouse;
            $blockHouse->setHouse($this);
        }

        return $this;
    }

    public function removeBlockHouse(BlockHouse $blockHouse): self
    {
        if ($this->blockHouses->removeElement($blockHouse)) {
            // set the owning side to null (unless already changed)
            if ($blockHouse->getHouse() === $this) {
                $blockHouse->setHouse(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"house"})
     */
    public function getIsBlock(): ?bool
    {
        return count($this->blockHouses) > 0 ? true : false;
    }

    public function setIsBlock(?bool $isBlock): self
    {
        $this->isBlock = $isBlock;

        return $this;
    }

    /**
     * @return Collection<int, ImpotFoncierRepayment>
     */
    public function getImpotsFonciers(): Collection
    {
        return $this->impotsFonciers;
    }
      /**
     * @return Collection<int, QuoteOwner>
     */
    public function getQuoteOwners(): Collection
    {
        return $this->quoteOwners;
    }

    public function addQuoteOwner(QuoteOwner $quoteOwner): self
    {
        if (!$this->quoteOwners->contains($quoteOwner)) {
            $this->quoteOwners[] = $quoteOwner;
            $quoteOwner->setHouse($this);
        }

        return $this;
    }

    public function removeQuoteOwner(QuoteOwner $quoteOwner): self
    {
        if ($this->quoteOwners->removeElement($quoteOwner)) {
            // set the owning side to null (unless already changed)
            if ($quoteOwner->getHouse() === $this) {
                $quoteOwner->setHouse(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, InvoiceCoOwner>
     */
    public function getInvoiceCoOwners(): Collection
    {
        return $this->invoiceCoOwners;
    }

    public function addInvoiceCoOwner(InvoiceCoOwner $invoiceCoOwner): self
    {
        if (!$this->invoiceCoOwners->contains($invoiceCoOwner)) {
            $this->invoiceCoOwners[] = $invoiceCoOwner;
            $invoiceCoOwner->setHouse($this);
        }

        return $this;
    }

    public function removeInvoiceCoOwner(InvoiceCoOwner $invoiceCoOwner): self
    {
        if ($this->invoiceCoOwners->removeElement($invoiceCoOwner)) {
            // set the owning side to null (unless already changed)
            if ($invoiceCoOwner->getHouse() === $this) {
                $invoiceCoOwner->setHouse(null);
            }
        }

        return $this;
    }

}
