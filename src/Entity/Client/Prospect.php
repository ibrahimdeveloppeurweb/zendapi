<?php

namespace App\Entity\Client;

use App\Entity\Extra\City;
use App\Entity\Extra\Common;
use App\Entity\Extra\Country;
use App\Entity\Admin\Domicile;
use App\Entity\Admin\Identite;
use App\Entity\Admin\Revenu;
use App\Traits\PhotoTrait;
use App\Entity\Admin\User;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Traits\QrCodeTrait;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Extra\Neighborhood;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\ProspectRepository;
use App\Entity\Admin\SituationProfessionnelle;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=ProspectRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Prospect
{
    use QrCodeTrait;
    use PhotoTrait;
    use FolderTrait;
    use EntityTrait;
    use SearchableTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    const ARCHIVER = [
        "NON" => "NON",
        "OUI" => "OUI"
    ];
    const SITE = [
        "SITE" => "SITE",
        "BACK-OFFICE" => "BACK-OFFICE"
    ];
    const STATUS = [
        "ACHAT" => "ACHAT",
        "LOCATION" => "LOCATION",
        "LOCATION_ACHAT" => "LOCATION_ACHAT"
    ];
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"prospect"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"prospect"})
     */
    private $archiver = Prospect::ARCHIVER["NON"];

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\User")
     * @Groups({"prospect"})
     */
    private $archiverBy;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"prospect"})
     */
    private $archiverAt;

    /**
     * @ORM\Column(type="string", length=1024, nullable=true)
     * @Groups({"prospect"})
     */
    private $motifArchiver;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"prospect"})
     */
    private $site = Prospect::SITE["SITE"];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $status;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"prospect"})
     */
    private $etape;


    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $sexe;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $civilite;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"prospect", "reservation", "folderR", "dashboard"})
     * @Searchable()
     */
    private $nom;


    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect", "reservation", "folderR"})
     * @Searchable()
     */
    private $email;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect", "reservation", "folderR"})
     */
    private $telephone;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect", "reservation", "folderR"})
     */
    private $source;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect", "reservation", "folderR"})
     */
    private $origine;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"prospect"})
     */
    private $dateN;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $lieuN;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $situation;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $statutM;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $enfant;

    /**
     * @ORM\Column(type="integer", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $nbEnfant = 0;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $nationalite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $profession;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $voiture;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $typeP;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $mobilite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $situationB;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $epargne;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $etablissementB;

    /**
     * @ORM\Column(type="float", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $pourcentage;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $autreSource;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $destinationA;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"prospect"})
     */
    private $bio;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $pays;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $adresse;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $paysDeli;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $piece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $numPiece;

    /**
     * @ORM\Column(type="date", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $dateExpire;

    /**
     * @ORM\Column(type="date", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $dateEmission;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $indicatif;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $typeL;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $ville;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $departement;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $lot;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $parcelle;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect", "reservation"})
     */
    private $quartier;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $maison;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $categorie;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $typologie;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"prospect"})
     */
    private $nbOccupant = 0;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $secteur;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $optionSecteur;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $autreSecteur;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $emploi;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $employeur;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $adresseEmployeur;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $numeroRccm;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     */
    private $secondaireRemuneration;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"prospect"})
     */
    private $revenuC = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"prospect"})
     */
    private $revenuS = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"prospect"})
     */
    private $revenuSC = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"prospect"})
     */
    private $pension = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"prospect"})
     */
    private $pensionC = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"prospect"})
     */
    private $pensionR = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"prospect"})
     */
    private $pensionRC = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"prospect"})
     */
    private $revenuF = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"prospect"})
     */
    private $revenuFC = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"prospect"})
     */
    private $autre = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"prospect"})
     */
    private $autreC = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"prospect"})
     */
    private $totalR = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"prospect"})
     */
    private $totalRC = 0;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="prospects")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"customer"})
     */
    private $agency;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Admin\User", inversedBy="prospect", cascade={"persist","remove"})
     * @Groups({"prospect"})
     * @ORM\JoinColumn(name="user", referencedColumnName="id", onDelete="CASCADE")
     */
    private $user;

    /**
     * @ORM\OneToMany(targetEntity=Attribuate::class, mappedBy="prospect")
     * @Groups({"prospect"})
     */
    private $attribuates;

    /**
     * @ORM\OneToMany(targetEntity=Reservation::class, mappedBy="prospect", orphanRemoval=true)     
     */
    private $reservations;

    
    /**
     * @ORM\ManyToOne(targetEntity=City::class, inversedBy="prospect")
     * @Groups({"prospect"})
     */
    private $city;

    
    /**
     * @ORM\ManyToOne(targetEntity=Common::class, inversedBy="prospect")
     * @Groups({"prospect"})
     * 
     */
    private $common;
    
    /**
     * @ORM\ManyToOne(targetEntity=Country::class, inversedBy="prospect")
     * @Groups({"prospect"})
     * 
     */
    private $country;

    
    /**
     * @ORM\ManyToOne(targetEntity=Neighborhood::class, inversedBy="prospect")
     * @Groups({"prospect"})
     * 
     */
    private $neighborhood;

    /**
     * @ORM\OneToMany(targetEntity=Activity::class, mappedBy="prospect")
     */
    private $activities;

    /**
     * @ORM\OneToMany(targetEntity=Rdv::class, mappedBy="prospect", orphanRemoval=true)
     */
    private $rdvs;

    /**
     * @ORM\ManyToMany(targetEntity=EtapeProspection::class, mappedBy="prospects")
     * @Groups({"prospect"})
     */
    private $etapes;

    /**
     * @ORM\OneToMany(targetEntity=Abonnement::class, mappedBy="prospect")
     */
    private $abonnements;

    /**
     * @ORM\OneToOne(targetEntity=Customer::class, mappedBy="prospect", cascade={"persist", "remove"})
     */
    private $customer;

    /**
     * @ORM\OneToMany(targetEntity=Identite::class, mappedBy="prospect")
     * @Groups({"prospect"})
     */
    private $identites;

    /**
     * @ORM\OneToMany(targetEntity=Domicile::class, mappedBy="prospect")
     * @Groups({"prospect"})
     */
    private $domiciles;

    /**
     * @ORM\OneToMany(targetEntity=SituationProfessionnelle::class, mappedBy="prospect")
     * @Groups({"prospect"})
     */
    private $situationProfessionnelles;

    /**
     * @ORM\OneToMany(targetEntity=Revenu::class, mappedBy="prospect")
     * @Groups({"prospect"})
     */
    private $revenuFiles;

    /**
     * @ORM\OneToMany(targetEntity=ActionCommercial::class, mappedBy="prospect", orphanRemoval=true)
     */
    private $actions;

    /**
     * @ORM\OneToMany(targetEntity=OptionProspect::class, mappedBy="prospect", orphanRemoval=true)
     * @Groups({"prospect"})
     */
    private $options;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     * 
     */
    private $bien;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     * 
     */
    private $bienM;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"prospect"})
     * 
     */
    private $nbrLocataire;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"prospect"})
     * 
     */
    private $niveau;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"prospect"})
     * 
     */
    private $budgetMax = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"prospect"})
     * 
     */
    private $budgetMin = 0;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"prospect"})
     * 
     */
    private $commentaire;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"prospect"})
     * 
     */
    private $superficie;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"prospect"})
     * 
     */
    private $nbrPiece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     * 
     */
    private $revenueL;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"prospect"})
     * 
     */
    private $besoin;
    
    public function __construct()
    {
        $this->attribuates = new ArrayCollection();
        $this->reservations = new ArrayCollection();
        $this->activities = new ArrayCollection();
        $this->rdvs = new ArrayCollection();
        $this->etapes = new ArrayCollection();
        $this->abonnements = new ArrayCollection();
        $this->identites = new ArrayCollection();
        $this->domiciles = new ArrayCollection();
        $this->situationProfessionnelles = new ArrayCollection();
        $this->revenuFiles = new ArrayCollection();
        $this->actions = new ArrayCollection();
        $this->options = new ArrayCollection();
        $this->options = new ArrayCollection();
        $this->options = new ArrayCollection();
    }


    public function getId(): ?int
    {
        return $this->id;
    }
    
    public function getMotifArchiver(): ?string
    {
        return $this->motifArchiver;
    }

    public function setMotifArchiver(?string $motifArchiver): self
    {
        $this->motifArchiver = $motifArchiver;

        return $this;
    }
    
    
    public function getSite(): ?string
    {
        return $this->site;
    }

    public function setSite(?string $site): self
    {
        $this->site = $site;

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
    
    public function getEtape(): ?string
    {
        return $this->etape;
    }

    public function setEtape(?string $etape): self
    {
        $this->etape = $etape;

        return $this;
    }
    
    public function getSexe(): ?string
    {
        return $this->sexe;
    }

    public function setSexe(?string $sexe): self
    {
        $this->sexe = $sexe;

        return $this;
    }
    
    public function getCivilite(): ?string
    {
        return $this->civilite;
    }

    public function setCivilite(?string $civilite): self
    {
        $this->civilite = $civilite;

        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): self
    {
        $this->nom = $nom;

        return $this;
    }


    public function getSource(): ?string
    {
        return $this->source;
    }

    public function setSource(string $source): self
    {
        $this->source = $source;

        return $this;
    }

    public function getOrigine(): ?string
    {
        return $this->origine;
    }

    public function setOrigine(?string $origine): self
    {
        $this->origine = $origine;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): self
    {
        $this->telephone = $telephone;

        return $this;
    }

    public function getDateN(): ?\DateTimeInterface
    {
        return $this->dateN;
    }

    public function setDateN(?\DateTimeInterface $dateN): self
    {
        $this->dateN = $dateN;

        return $this;
    }

    public function getSituation(): ?string
    {
        return $this->situation;
    }

    public function setSituation(?string $situation): self
    {
        $this->situation = $situation;

        return $this;
    }

    public function getEpargne(): ?string
    {
        return $this->epargne;
    }

    public function setEpargne(?string $epargne): self
    {
        $this->epargne = $epargne;

        return $this;
    }

    public function getStatutM(): ?string
    {
        return $this->statutM;
    }

    public function setStatutM(?string $statutM): self
    {
        $this->statutM = $statutM;

        return $this;
    }

    public function getEnfant(): ?string
    {
        return $this->enfant;
    }

    public function setEnfant(?string $enfant): self
    {
        $this->enfant = $enfant;

        return $this;
    }

    public function getNbEnfant(): ?int
    {
        return $this->nbEnfant;
    }

    public function setNbEnfant(?int $nbEnfant): self
    {
        $this->nbEnfant = $nbEnfant;

        return $this;
    }

    public function getNationalite(): ?string
    {
        return $this->nationalite;
    }

    public function setNationalite(?string $nationalite): self
    {
        $this->nationalite = $nationalite;

        return $this;
    }

    public function getProfession(): ?string
    {
        return $this->profession;
    }

    public function setProfession(?string $profession): self
    {
        $this->profession = $profession;

        return $this;
    }

    public function getVoiture(): ?string
    {
        return $this->voiture;
    }

    public function setVoiture(?string $voiture): self
    {
        $this->voiture = $voiture;

        return $this;
    }

    public function getTypeP(): ?string
    {
        return $this->typeP;
    }

    public function setTypeP(?string $typeP): self
    {
        $this->typeP = $typeP;

        return $this;
    }

    public function getMobilite(): ?string
    {
        return $this->mobilite;
    }

    public function setMobilite(?string $mobilite): self
    {
        $this->mobilite = $mobilite;

        return $this;
    }

    public function getSituationB(): ?string
    {
        return $this->situationB;
    }

    public function setSituationB(?string $situationB): self
    {
        $this->situationB = $situationB;

        return $this;
    }

    public function getEtablissementB(): ?string
    {
        return $this->etablissementB;
    }

    public function setEtablissementB(?string $etablissementB): self
    {
        $this->etablissementB = $etablissementB;

        return $this;
    }

    public function getDestinationA(): ?string
    {
        return $this->destinationA;
    }

    public function setDestinationA(?string $destinationA): self
    {
        $this->destinationA = $destinationA;

        return $this;
    }

    public function getPourcentage(): ?float
    {
        return $this->pourcentage;
    }

    public function setPourcentage(?float $pourcentage): self
    {
        $this->pourcentage = $pourcentage;

        return $this;
    }

    public function getAutreSource(): ?string
    {
        return $this->autreSource;
    }

    public function setAutreSource(?string $autreSource): self
    {
        $this->autreSource = $autreSource;

        return $this;
    }

    public function getLieuN(): ?string
    {
        return $this->lieuN;
    }

    public function setLieuN(?string $lieuN): self
    {
        $this->lieuN = $lieuN;

        return $this;
    }

    public function getBio(): ?string
    {
        return $this->bio;
    }

    public function setBio(?string $bio): self
    {
        $this->bio = $bio;

        return $this;
    }

    public function getPays(): ?string
    {
        return $this->pays;
    }

    public function setPays(?string $pays): self
    {
        $this->pays = $pays;

        return $this;
    }

    public function getAdresse(): ?string
    {
        return $this->adresse;
    }

    public function setAdresse(?string $adresse): self
    {
        $this->adresse = $adresse;

        return $this;
    }

    public function getArchiver(): ?string
    {
        return $this->archiver;
    }

    public function setArchiver(?string $archiver): self
    {
        $this->archiver = $archiver;

        return $this;
    }

    public function getPaysDeli(): ?string
    {
        return $this->paysDeli;
    }

    public function setPaysDeli(?string $paysDeli): self
    {
        $this->paysDeli = $paysDeli;

        return $this;
    }

    public function getPiece(): ?string
    {
        return $this->piece;
    }

    public function setPiece(?string $piece): self
    {
        $this->piece = $piece;

        return $this;
    }

    public function getNumPiece(): ?string
    {
        return $this->numPiece;
    }

    public function setNumPiece(?string $numPiece): self
    {
        $this->numPiece = $numPiece;

        return $this;
    }

    public function getDateExpire(): ?\DateTimeInterface
    {
        return $this->dateExpire;
    }

    public function setDateExpire(?\DateTimeInterface $dateExpire): self
    {
        $this->dateExpire = $dateExpire;

        return $this;
    }

    public function getDateEmission(): ?\DateTimeInterface
    {
        return $this->dateEmission;
    }

    public function setDateEmission(?\DateTimeInterface $dateEmission): self
    {
        $this->dateEmission = $dateEmission;

        return $this;
    }
    
    public function getCity(): ?City
    {
        return $this->city;
    }

    public function setCity(?City $city): self
    {
        $this->city = $city;
        return $this;
    }
    
    public function getCommon(): ?Common
    {
        return $this->common;
    }

    public function setCommon(?Common $common): self
    {
        $this->common = $common;

        return $this;
    }

    
    public function getNeighborhood(): ?Neighborhood
    {
        return $this->neighborhood;
    }

    public function setNeighborhood(?Neighborhood $neighborhood): self
    {
        $this->neighborhood = $neighborhood;

        return $this;
    }

    public function getCountry(): ?Country
    {
        return $this->country;
    }

    public function setCountry(?Country $country): self
    {
        $this->country = $country;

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

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        // unset the owning side of the relation if necessary
        if ($user === null && $this->user !== null) {
            $this->user->setProspect(null);
        }

        // set the owning side of the relation if necessary
        if ($user !== null && $user->getProspect() !== $this) {
            $user->setProspect($this);
        }

        $this->user = $user;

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
            $attribuate->setProspect($this);
        }

        return $this;
    }

    public function removeAttribuate(Attribuate $attribuate): self
    {
        if ($this->attribuates->removeElement($attribuate)) {
            // set the owning side to null (unless already changed)
            if ($attribuate->getProspect() === $this) {
                $attribuate->setProspect(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Reservation>
     */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(Reservation $reservation): self
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations[] = $reservation;
            $reservation->setProspect($this);
        }

        return $this;
    }

    public function removeReservation(Reservation $reservation): self
    {
        if ($this->reservations->removeElement($reservation)) {
            // set the owning side to null (unless already changed)
            if ($reservation->getProspect() === $this) {
                $reservation->setProspect(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Activity>
     */
    public function getActivities(): Collection
    {
        return $this->activities;
    }

    public function addActivity(Activity $activity): self
    {
        if (!$this->activities->contains($activity)) {
            $this->activities[] = $activity;
            $activity->setProspect($this);
        }

        return $this;
    }

    public function removeActivity(Activity $activity): self
    {
        if ($this->activities->removeElement($activity)) {
            // set the owning side to null (unless already changed)
            if ($activity->getProspect() === $this) {
                $activity->setProspect(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Rdv>
     */
    public function getRdvs(): Collection
    {
        return $this->rdvs;
    }

    public function addRdv(Rdv $rdv): self
    {
        if (!$this->rdvs->contains($rdv)) {
            $this->rdvs[] = $rdv;
            $rdv->setProspect($this);
        }

        return $this;
    }

    public function removeRdv(Rdv $rdv): self
    {
        if ($this->rdvs->removeElement($rdv)) {
            // set the owning side to null (unless already changed)
            if ($rdv->getProspect() === $this) {
                $rdv->setProspect(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, EtapeProspection>
     */
    public function getEtapes(): Collection
    {
        return $this->etapes;
    }

    public function addEtape(EtapeProspection $etape): self
    {
        if (!$this->etapes->contains($etape)) {
            $this->etapes[] = $etape;
            $etape->addProspect($this);
        }

        return $this;
    }

    public function removeEtape(EtapeProspection $etape): self
    {
        if ($this->etapes->removeElement($etape)) {
            $etape->removeProspect($this);
        }

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'prospect/';
    }

    /**
     * @Groups({"prospect", "reservation"})
     */
    function getSearchableTitle(): string
    {
        return $this->nom ? $this->nom : $this->email;
    }

    /**
     * @Groups({"prospect", "reservation"})
     */
    function getSearchableDetail(): string
    {
        return $this->telephone ? $this->telephone : "AUCUN";
    }

    /**
     * @return Collection<int, Abonnement>
     */
    public function getAbonnements(): Collection
    {
        return $this->abonnements;
    }

    public function addAbonnement(Abonnement $abonnement): self
    {
        if (!$this->abonnements->contains($abonnement)) {
            $this->abonnements[] = $abonnement;
            $abonnement->setProspect($this);
        }

        return $this;
    }

    public function removeAbonnement(Abonnement $abonnement): self
    {
        if ($this->abonnements->removeElement($abonnement)) {
            // set the owning side to null (unless already changed)
            if ($abonnement->getProspect() === $this) {
                $abonnement->setProspect(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"prospect"})
     */
    function getAbonnees(): array
    {
        $array = [];
        foreach ($this->getAbonnements() as $key => $item) {
            $array[$key]['email'] = $item->getUser()->getEmail();
            $array[$key]['nom'] = $item->getUser()->getNom();
            $array[$key]['file'] = $item->getUser()->getPhotoSrc();
        }
        return $array;
    }

    /**
     * @Groups({"prospect"})
     */
    function getCommerciaux(): array
    {
        $array = [];
        foreach ($this->getAttribuates() as $key => $item) {
            $array[$key]['email'] = $item->getUser()->getEmail();
            $array[$key]['nom'] = $item->getUser()->getNom();
            $array[$key]['file'] = $item->getUser()->getPhotoSrc();
        }
        return $array;
    }

     /**
     * @Groups({"prospect"}) 
     */
    function getReservationList(){
        $array = [];
        foreach ($this->reservations as $key => $item) {
            $array[$key]['id'] = $item->getId();
            $array[$key]['numero'] = $item->getNumero();
            $array[$key]['etat'] = $item->getEtat();
            $array[$key]['date'] = $item->getDate();
            $array[$key]['uuid'] = $item->getUuid();
        }
        return $array;   
    }

    /**
    * @Groups({"prospect", "reservation"}) 
    */
   function getLibelle(){
       return $this->civilite .' '.$this->nom;   
   }


    /**
     * @Groups({"prospect"})
     */
    function getLastActivity(): ?Activity
    {
        return count($this->getActivities()) > 0 ? $this->getActivities()->last() : null;
    }

    /**
     * @Groups({"prospect"})
     */
    function getNbAbonnees(): int
    {
        return count($this->getAbonnements());
    }

    /**
     * @Groups({"prospect"})
     */
    function getNbActivities(): int
    {
        return count($this->getActivities());
    }

    /**
     * @Groups({"prospect"})
     */
    function getIsCustomer(): bool
    {
        return $this->getCustomer() ? true : false;
    }


    /**
     * @Groups({"prospect"})
     */
    function getInfoProgress(): float
    {
        $count = 0;
        $prc = 0;
        if (isset($this->nom) && TypeVariable::is_not_null($this->nom)) {  $count++;  }
        if (isset($this->sexe) && TypeVariable::is_not_null($this->sexe)) {  $count++;  }
        if (isset($this->civilite) && TypeVariable::is_not_null($this->civilite)) {  $count++;  }
        if (isset($this->telephone) && TypeVariable::is_not_null($this->telephone)) {  $count++;  }
        if (isset($this->email) && TypeVariable::is_not_null($this->email)) {  $count++;  }
        if (isset($this->dateN) && TypeVariable::is_not_null($this->dateN)) {  $count++;  }
        if (isset($this->lieuN) && TypeVariable::is_not_null($this->lieuN)) {  $count++;  }
        if (isset($this->situation) && TypeVariable::is_not_null($this->situation)) {  $count++;  }
        if (isset($this->profession) && TypeVariable::is_not_null($this->profession)) {  $count++;  }
        if (isset($this->adresse) && TypeVariable::is_not_null($this->adresse)) {  $count++;  }
        if (isset($this->pays) && TypeVariable::is_not_null($this->pays)) {  $count++;  }
        if (isset($this->paysDeli) && TypeVariable::is_not_null($this->paysDeli)) {  $count++;  }
        if (isset($this->piece) && TypeVariable::is_not_null($this->piece)) {  $count++;  }
        if (isset($this->dateExpire) && TypeVariable::is_not_null($this->dateExpire)) {  $count++;  }
        if (isset($this->dateEmission) && TypeVariable::is_not_null($this->dateEmission)) {  $count++;  }
        if (isset($this->numPiece) && TypeVariable::is_not_null($this->numPiece)) {  $count++;  }
        if (isset($this->nationalite) && TypeVariable::is_not_null($this->nationalite)) {  $count++;  }
        $prc = ($count * 100) / 17;
        return round($prc, 2);
    }

    public function getCustomer(): ?Customer
    {
        return $this->customer;
    }

    public function setCustomer(?Customer $customer): self
    {
        // unset the owning side of the relation if necessary
        if ($customer === null && $this->customer !== null) {
            $this->customer->setProspect(null);
        }

        // set the owning side of the relation if necessary
        if ($customer !== null && $customer->getProspect() !== $this) {
            $customer->setProspect($this);
        }

        $this->customer = $customer;

        return $this;
    }

    public function getIndicatif(): ?string
    {
        return $this->indicatif;
    }

    public function setIndicatif(?string $indicatif): self
    {
        $this->indicatif = $indicatif;

        return $this;
    }

    public function getTypeL(): ?string
    {
        return $this->typeL;
    }

    public function setTypeL(?string $typeL): self
    {
        $this->typeL = $typeL;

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

    public function getDepartement(): ?string
    {
        return $this->departement;
    }

    public function setDepartement(?string $departement): self
    {
        $this->departement = $departement;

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

    public function getParcelle(): ?string
    {
        return $this->parcelle;
    }

    public function setParcelle(?string $parcelle): self
    {
        $this->parcelle = $parcelle;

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

    public function getMaison(): ?string
    {
        return $this->maison;
    }

    public function setMaison(?string $maison): self
    {
        $this->maison = $maison;

        return $this;
    }

    public function getCategorie(): ?string
    {
        return $this->categorie;
    }

    public function setCategorie(?string $categorie): self
    {
        $this->categorie = $categorie;

        return $this;
    }

    public function getTypologie(): ?string
    {
        return $this->typologie;
    }

    public function setTypologie(?string $typologie): self
    {
        $this->typologie = $typologie;

        return $this;
    }

    public function getNbOccupant(): ?int
    {
        return $this->nbOccupant;
    }

    public function setNbOccupant(?int $nbOccupant): self
    {
        $this->nbOccupant = $nbOccupant;

        return $this;
    }

    public function getSecteur(): ?string
    {
        return $this->secteur;
    }

    public function setSecteur(?string $secteur): self
    {
        $this->secteur = $secteur;

        return $this;
    }

    public function getOptionSecteur(): ?string
    {
        return $this->optionSecteur;
    }

    public function setOptionSecteur(?string $optionSecteur): self
    {
        $this->optionSecteur = $optionSecteur;

        return $this;
    }

    public function getAutreSecteur(): ?string
    {
        return $this->autreSecteur;
    }

    public function setAutreSecteur(?string $autreSecteur): self
    {
        $this->autreSecteur = $autreSecteur;

        return $this;
    }

    public function getEmploi(): ?string
    {
        return $this->emploi;
    }

    public function setEmploi(?string $emploi): self
    {
        $this->emploi = $emploi;

        return $this;
    }

    public function getEmployeur(): ?string
    {
        return $this->employeur;
    }

    public function setEmployeur(?string $employeur): self
    {
        $this->employeur = $employeur;

        return $this;
    }

    public function getAdresseEmployeur(): ?string
    {
        return $this->adresseEmployeur;
    }

    public function setAdresseEmployeur(?string $adresseEmployeur): self
    {
        $this->adresseEmployeur = $adresseEmployeur;

        return $this;
    }

    public function getNumeroRccm(): ?string
    {
        return $this->numeroRccm;
    }

    public function setNumeroRccm(?string $numeroRccm): self
    {
        $this->numeroRccm = $numeroRccm;

        return $this;
    }

    public function getSecondaireRemuneration(): ?string
    {
        return $this->secondaireRemuneration;
    }

    public function setSecondaireRemuneration(?string $secondaireRemuneration): self
    {
        $this->secondaireRemuneration = $secondaireRemuneration;

        return $this;
    }

    public function getRevenuC(): ?float
    {
        return $this->revenuC;
    }

    public function setRevenuC(?float $revenuC): self
    {
        $this->revenuC = $revenuC;

        return $this;
    }

    public function getRevenuS(): ?float
    {
        return $this->revenuS;
    }

    public function setRevenuS(?float $revenuS): self
    {
        $this->revenuS = $revenuS;

        return $this;
    }

    public function getRevenuSC(): ?float
    {
        return $this->revenuSC;
    }

    public function setRevenuSC(?float $revenuSC): self
    {
        $this->revenuSC = $revenuSC;

        return $this;
    }

    public function getPension(): ?float
    {
        return $this->pension;
    }

    public function setPension(?float $pension): self
    {
        $this->pension = $pension;

        return $this;
    }

    public function getPensionC(): ?float
    {
        return $this->pensionC;
    }

    public function setPensionC(?float $pensionC): self
    {
        $this->pensionC = $pensionC;

        return $this;
    }

    public function getPensionR(): ?float
    {
        return $this->pensionR;
    }

    public function setPensionR(?float $pensionR): self
    {
        $this->pensionR = $pensionR;

        return $this;
    }

    public function getPensionRC(): ?float
    {
        return $this->pensionRC;
    }

    public function setPensionRC(?float $pensionRC): self
    {
        $this->pensionRC = $pensionRC;

        return $this;
    }

    public function getRevenuF(): ?float
    {
        return $this->revenuF;
    }

    public function setRevenuF(?float $revenuF): self
    {
        $this->revenuF = $revenuF;

        return $this;
    }

    public function getRevenuFC(): ?float
    {
        return $this->revenuFC;
    }

    public function setRevenuFC(?float $revenuFC): self
    {
        $this->revenuFC = $revenuFC;

        return $this;
    }

    public function getAutre(): ?float
    {
        return $this->autre;
    }

    public function setAutre(?float $autre): self
    {
        $this->autre = $autre;

        return $this;
    }

    public function getAutreC(): ?float
    {
        return $this->autreC;
    }

    public function setAutreC(?float $autreC): self
    {
        $this->autreC = $autreC;

        return $this;
    }

    public function getTotalR(): ?float
    {
        return $this->totalR;
    }

    public function setTotalR(?float $totalR): self
    {
        $this->totalR = $totalR;

        return $this;
    }

    public function getTotalRC(): ?float
    {
        return $this->totalRC;
    }

    public function setTotalRC(?float $totalRC): self
    {
        $this->totalRC = $totalRC;

        return $this;
    }

    /**
     * @return Collection<int, Identite>
     */
    public function getIdentites(): Collection
    {
        return $this->identites;
    }

    public function addIdentite(Identite $identite): self
    {
        if (!$this->identites->contains($identite)) {
            $this->identites[] = $identite;
            $identite->setProspect($this);
        }

        return $this;
    }

    public function removeIdentite(Identite $identite): self
    {
        if ($this->identites->removeElement($identite)) {
            // set the owning side to null (unless already changed)
            if ($identite->getProspect() === $this) {
                $identite->setProspect(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Domicile>
     */
    public function getDomiciles(): Collection
    {
        return $this->domiciles;
    }

    public function addDomicile(Domicile $domicile): self
    {
        if (!$this->domiciles->contains($domicile)) {
            $this->domiciles[] = $domicile;
            $domicile->setProspect($this);
        }

        return $this;
    }

    public function removeDomicile(Domicile $domicile): self
    {
        if ($this->domiciles->removeElement($domicile)) {
            // set the owning side to null (unless already changed)
            if ($domicile->getProspect() === $this) {
                $domicile->setProspect(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, SituationProfessionnelle>
     */
    public function getSituationProfessionnelles(): Collection
    {
        return $this->situationProfessionnelles;
    }

    public function addSituationProfessionnelle(SituationProfessionnelle $situationProfessionnelle): self
    {
        if (!$this->situationProfessionnelles->contains($situationProfessionnelle)) {
            $this->situationProfessionnelles[] = $situationProfessionnelle;
            $situationProfessionnelle->setProspect($this);
        }

        return $this;
    }

    public function removeSituationProfessionnelle(SituationProfessionnelle $situationProfessionnelle): self
    {
        if ($this->situationProfessionnelles->removeElement($situationProfessionnelle)) {
            // set the owning side to null (unless already changed)
            if ($situationProfessionnelle->getProspect() === $this) {
                $situationProfessionnelle->setProspect(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Revenu>
     */
    public function getRevenuFiles(): Collection
    {
        return $this->revenuFiles;
    }

    public function addRevenuFile(Revenu $revenuFile): self
    {
        if (!$this->revenuFiles->contains($revenuFile)) {
            $this->revenuFiles[] = $revenuFile;
            $revenuFile->setProspect($this);
        }

        return $this;
    }

    public function removeRevenuFile(Revenu $revenuFile): self
    {
        if ($this->revenuFiles->removeElement($revenuFile)) {
            // set the owning side to null (unless already changed)
            if ($revenuFile->getProspect() === $this) {
                $revenuFile->setProspect(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ActionCommercial>
     */
    public function getActions(): Collection
    {
        return $this->actions;
    }

    public function addAction(ActionCommercial $action): self
    {
        if (!$this->actions->contains($action)) {
            $this->actions[] = $action;
            $action->setProspect($this);
        }

        return $this;
    }

    public function removeAction(ActionCommercial $action): self
    {
        if ($this->actions->removeElement($action)) {
            // set the owning side to null (unless already changed)
            if ($action->getProspect() === $this) {
                $action->setProspect(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionProspect>
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionProspect $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setProspect($this);
        }

        return $this;
    }

    public function removeOption(OptionProspect $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getProspect() === $this) {
                $option->setProspect(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"prospect"})
     */
    public function getIsMigrate()
    {
        $bool = false;
        // ce tableau represente les actions que le prospect doit faire a cette etape ex:["APPEL", "EMAIL", "VISITE"..]
        $arrayActions = [];
        foreach ($this->options as $item) {
            if($this->etape === $item->getEtape()->getLibelle()){
                $arrayActions = $item->getEtape()->getActions();
            }
        }
        // Si aucune action spécifique n'est requise à cette étape, considérez que le prospect peut migrer
        if (count($arrayActions) === 0) {
            return true;
        }
        // Créer un tableau pour suivre toutes les actions effectuées à cette étape
        $actionsEffectuees = [];
        foreach ($this->actions as $action) {
            if($action->getEtape() === $this->etape) {
                $actionsEffectuees[] = $action->getType();
            }
        }
    

        // Vérifier si toutes les actions requises sont dans le tableau des actions effectuées
        foreach ($arrayActions as $actionRequise) {
            if (!in_array($actionRequise, $actionsEffectuees)) {
                // Si une des actions requises n'est pas trouvée, le prospect ne peut pas migrer
                $bool = false;
            }
        }
    
        // Si le code atteint ce point, toutes les actions ont été effectuées
        return $bool;
    }
    
    /**
     * @Groups({"prospect"})
     */
    public function getMigrateItems()
    {
        // ce tableau représente les actions que le prospect doit faire à cette étape (ex: ["APPEL", "EMAIL", "VISITE"..])
        $arrayActionsRequises = [];
        foreach ($this->options as $option) {
            if ($this->etape === $option->getEtape()->getLibelle()) {
                $arrayActionsRequises = $option->getEtape()->getActions();
            }
        }

        // Si aucune action requise, retourne un tableau vide indiquant qu'il n'y a pas d'actions manquantes.
        if (count($arrayActionsRequises) === 0) {
            return [];
        }

        // Créer un tableau pour suivre toutes les actions effectuées à cette étape
        $actionsEffectuees = [];
        foreach ($this->actions as $action) {
            if ($action->getEtape() === $this->etape) {
                $actionsEffectuees[] = $action->getType(); // Assurez-vous que getType retourne bien le libellé comparé à $arrayActionsRequises
            }
        }

        // Construire un tableau d'actions manquantes
        $actionsManquantes = [];
        foreach ($arrayActionsRequises as $actionRequise) {
            // Utilisez le libellé ou l'identifiant de l'action requise en fonction de la structure de votre système
            if (!in_array($actionRequise, $actionsEffectuees)) {
                $actionsManquantes[] = $actionRequise; // Ajoute l'action à la liste des manquantes si elle n'est pas trouvée dans les actions effectuées
            }
        }

        return $actionsManquantes;
    }
    
    /**
     * @Groups({"prospect"})
     */
    public function getCurrent()
    {
        // ce tableau représente les actions que le prospect doit faire à cette étape (ex: ["APPEL", "EMAIL", "VISITE"..])
        if (count($this->options) > 0) {
            foreach ($this->options as $option) {
                if ($this->etape === $option->getEtape()->getLibelle()) {
                    return $option;
                }
            }
            return null;
        }
        return null;
    }

    public function getArchiverBy(): ?User
    {
        return $this->archiverBy;
    }

    /**
     * @Groups({"prospect"})
     */
    public function getArchive(): ?string
    {
        return $this->archiverBy ? $this->getArchiverBy()->getLibelle() : null;
    }

    public function setArchiveBy(?User $archiverBy): self
    {
        $this->archiverBy = $archiverBy;

        return $this;
    }

    public function getArchiverAt(): ?\DateTimeInterface
    {
        return $this->archiverAt;
    }

    public function setArchiverAt(?\DateTimeInterface $archiverAt): self
    {
        $this->archiverAt = $archiverAt;

        return $this;
    }

    public function getBien(): ?string
    {
        return $this->bien;
    }

    public function setBien(?string $bien): self
    {
        $this->bien = $bien;

        return $this;
    }

    public function getBienM(): ?string
    {
        return $this->bienM;
    }

    public function setBienM(?string $bienM): self
    {
        $this->bienM = $bienM;

        return $this;
    }

    public function getNbrLocataire(): ?int
    {
        return $this->nbrLocataire;
    }

    public function setNbrLocataire(?int $nbrLocataire): self
    {
        $this->nbrLocataire = $nbrLocataire;

        return $this;
    }

    public function getNiveau(): ?int
    {
        return $this->niveau;
    }

    public function setNiveau(?int $niveau): self
    {
        $this->niveau = $niveau;

        return $this;
    }

    public function getBudgetMax(): ?int
    {
        return $this->budgetMax;
    }

    public function setBudgetMax(?int $budgetMax): self
    {
        $this->budgetMax = $budgetMax;

        return $this;
    }

    public function getBudgetMin(): ?float
    {
        return $this->budgetMin;
    }

    public function setBudgetMin(?float $budgetMin): self
    {
        $this->budgetMin = $budgetMin;

        return $this;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function setCommentaire(?string $commentaire): self
    {
        $this->commentaire = $commentaire;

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

    public function getNbrPiece(): ?int
    {
        return $this->nbrPiece;
    }

    public function setNbrPiece(?int $nbrPiece): self
    {
        $this->nbrPiece = $nbrPiece;

        return $this;
    }

    public function getRevenueL(): ?string
    {
        return $this->revenueL;
    }

    public function setRevenueL(?string $revenueL): self
    {
        $this->revenueL = $revenueL;

        return $this;
    }

    public function getBesoin(): ?string
    {
        return $this->besoin;
    }

    public function setBesoin(?string $besoin): self
    {
        $this->besoin = $besoin;

        return $this;
    }


}
