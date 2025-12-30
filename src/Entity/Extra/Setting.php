<?php

namespace App\Entity\Extra;

use App\Traits\PhotoTrait;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Extra\SettingRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=SettingRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Setting
{
    use PhotoTrait;
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    const ETAT = [
        'ACTIVE' => 'ACTIVE',
        'DESACTIVE' => 'DESACTIVE'
    ];
    //Autoriser les paiement via Mobile Money
    const PAIEMENT = [
        'OUI' => 'OUI',
        'NON' => 'NON'
    ];

    //Mode utiliser lors de la génération des loyers
    const MODE_GENERATION = [
        'CALENDAIRE' => 'CALENDAIRE',
        'NON_CALENDAIRE' => 'NON_CALENDAIRE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"setting"})
     */
    private $id;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"setting","agency"})
     */
    private $agree = false;

    /** 
     * ENTREPRISE / PARTICULIER
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $type;

    /**
     * Jour de génération des avis écheances
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"setting"})
     */
    private $dateG;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $contact;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $contact2;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $adresse;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $faxe;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $domicile;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $responsable;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $ville;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $commune;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $quartier;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"setting"})
     */
    private $capital = 0;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $nom;

    /**
     * Utilisé pour activer les envois de mail et sms
     * @Groups({"setting"})
     * @ORM\Column(type="string", length=255)
     */
    private $etat = Setting::ETAT['DESACTIVE'];

    /**
     * Pourcentage d'imposition de l'impôt foncier
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"setting"})
     */
    private $impot = 12;

    /**
     * Prix unitaire de l'electricite en kilo watt
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"setting"})
     */
    private $puEnergie = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     */
    private $prcFraisOrange = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     */
    private $prcFraisMtn = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     */
    private $prcFraisMoov = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     */
    private $prcFraisWave = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     */
    private $prcFraisDebitcard = 0;

    /**
     * Nombre de jour de grace
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"setting"})
     */
    private $grace = 12;

    /**
     * Pourcentage d'imposition de la TVA
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"setting"})
     */
    private $tva = 18;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $email;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $nrc;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $ncc;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"setting","agency"})
     */
    private $piedPage;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"setting"})
     */
    private $entete;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $paiement = Setting::PAIEMENT['NON'];


    /**
     * @ORM\Column(type="string", options={"default" : "CALENDAIRE"})
     * @Groups({"house", "contract", "invoice", "rent", "penality", "payment", "dashboard"})
     */
    private $modeGeneration = Setting::MODE_GENERATION['CALENDAIRE'];

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"setting"})    
     */
    private $nbrSms = 0;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $sender;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="setting")
     * @ORM\JoinColumn(nullable=true)    
     */
    private $agency;

    /**
     * @ORM\OneToOne(targetEntity=SettingSms::class, inversedBy="setting", cascade={"persist", "remove"})
     */
    private $sms;

    /**
     * @ORM\OneToOne(targetEntity=SettingMail::class, inversedBy="setting", cascade={"persist", "remove"})
     */
    private $mail;

    /**
     * @ORM\OneToOne(targetEntity=SettingTemplate::class, inversedBy="setting", cascade={"persist", "remove"})
     */
    private $template;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Extra\Country", inversedBy="settings")
     * @ORM\JoinColumn(name="country", referencedColumnName="id")
     */
    private $country;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $secteur;

     /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"setting"})
     */
    private $latitude;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"setting"})
     */
    private $longitude;

      /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $lienFacebook;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $lienInstagram;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $lienTwitter;
    
    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"setting"})
     */
    private $lienYoutube;

    /**
     * @ORM\OneToOne(targetEntity=Signature::class, mappedBy="setting", cascade={"persist", "remove"})
     * @Groups({"setting"})
     */
    private $signature;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"setting"})
     */
    private $senderActivated = false;
    
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): self
    {
        $this->nom = $nom;

        return $this;
    }

    public function getAgree(): ?bool
    {
        return $this->agree;
    }

    public function setAgree(bool $agree): self
    {
        $this->agree = $agree;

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

    public function getNrc(): ?string
    {
        return $this->nrc;
    }

    public function setNrc(?string $nrc): self
    {
        $this->nrc = $nrc;

        return $this;
    }

    public function getNcc(): ?string
    {
        return $this->ncc;
    }

    public function setNcc(?string $ncc): self
    {
        $this->ncc = $ncc;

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

    public function getFaxe(): ?string
    {
        return $this->faxe;
    }

    public function setFaxe(?string $faxe): self
    {
        $this->faxe = $faxe;

        return $this;
    }

    public function getDomicile(): ?string
    {
        return $this->domicile;
    }

    public function setDomicile(?string $domicile): self
    {
        $this->domicile = $domicile;

        return $this;
    }

    public function getResponsable(): ?string
    {
        return $this->responsable;
    }

    public function setResponsable(?string $responsable): self
    {
        $this->responsable = $responsable;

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

    public function getQuartier(): ?string
    {
        return $this->quartier;
    }

    public function setQuartier(?string $quartier): self
    {
        $this->quartier = $quartier;

        return $this;
    }

    public function getCapital(): ?int
    {
        return $this->capital;
    }

    public function setCapital(?int $capital): self
    {
        $this->capital = $capital;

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


    public function getDateG(): ?int
    {
        return $this->dateG;
    }

    public function setDateG(?int $dateG): self
    {
        $this->dateG = $dateG;

        return $this;
    }

    public function getContact(): ?string
    {
        return $this->contact;
    }

    public function setContact(?string $contact): self
    {
        $this->contact = $contact;

        return $this;
    }

    public function getContact2(): ?string
    {
        return $this->contact2;
    }

    public function setContact2(?string $contact2): self
    {
        $this->contact2 = $contact2;

        return $this;
    }

    public function getPaiement(): ?string
    {
        return $this->paiement;
    }

    public function setPaiement(?string $paiement): self
    {
        $this->paiement = $paiement;

        return $this;
    }

    public function getEntete(): ?string
    {
        return $this->entete;
    }

    public function setEntete(?string $entete): self
    {
        $this->entete = $entete;

        return $this;
    }

    public function getPiedPage(): ?string
    {
        return $this->piedPage;
    }

    public function setPiedPage(?string $piedPage): self
    {
        $this->piedPage = $piedPage;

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

    public function getModeGeneration(): ?string
    {
        return $this->modeGeneration;
    }

    public function setModeGeneration(string $modeGeneration): self
    {
        $this->modeGeneration = $modeGeneration;

        return $this;
    }

    public function getSms(): ?SettingSms
    {
        return $this->sms;
    }

    public function setSms(?SettingSms $sms): self
    {
        $this->sms = $sms;

        return $this;
    }

    public function getMail(): ?SettingMail
    {
        return $this->mail;
    }

    public function setMail(?SettingMail $mail): self
    {
        $this->mail = $mail;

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

    public function getImpot(): ?int
    {
        return $this->impot;
    }

    public function setImpot(?int $impot): self
    {
        $this->impot = $impot;

        return $this;
    }

    public function getTva(): ?int
    {
        return $this->tva;
    }

    public function setTva(?int $tva): self
    {
        $this->tva = $tva;

        return $this;
    }

    public function getGrace(): ?int
    {
        return $this->grace;
    }

    public function setGrace(?int $grace): self
    {
        $this->grace = $grace;

        return $this;
    }

    public function getTemplate(): ?SettingTemplate
    {
        return $this->template;
    }

    public function setTemplate(?SettingTemplate $template): self
    {
        $this->template = $template;

        return $this;
    }

    public function getNbrSms(): ?int
    {
        return $this->nbrSms;
    }

    public function setNbrSms(?int $nbrSms): self
    {
        $this->nbrSms = $nbrSms;
        return $this;
    }

    public function getSender()
    {
        return $this->sender;
    }

    public function setSender(?string $sender): self
    {
        $this->sender = $sender;

        return $this;
    }

    /**     
     * @Groups({"setting"})
     */
    public function getCountry(): ?Country
    {
        return $this->country;
    }

    public function setCountry(?Country $country): self
    {
        $this->country = $country;

        return $this;
    }

    public function getType()
    {
        return $this->type;
    }

    public function setType(?string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getFolderPath(): string
    {
        if ($this->agency) {
            $path = 'uploads/' . $this->agency->getUuid() . '_' . str_replace(' ', '', $this->agency->getNom()) . '/' . 'setting/';
        } else {
            $path = 'uploads/admin/setting/';
        }
        return $path;
    }

    public function getPuEnergie(): ?float
    {
        return $this->puEnergie;
    }

    public function setPuEnergie(?float $puEnergie): self
    {
        $this->puEnergie = $puEnergie;

        return $this;
    }

    public function getPrcFraisOrange(): ?float
    {
        return $this->prcFraisOrange;
    }

    public function setPrcFraisOrange(?float $prcFraisOrange): self
    {
        $this->prcFraisOrange = $prcFraisOrange;

        return $this;
    }

    public function getPrcFraisMtn(): ?float
    {
        return $this->prcFraisMtn;
    }

    public function setPrcFraisMtn(?float $prcFraisMtn): self
    {
        $this->prcFraisMtn = $prcFraisMtn;

        return $this;
    }

    public function getPrcFraisMoov(): ?float
    {
        return $this->prcFraisMoov;
    }

    public function setPrcFraisMoov(?float $prcFraisMoov): self
    {
        $this->prcFraisMoov = $prcFraisMoov;

        return $this;
    }

    public function getPrcFraisWave(): ?float
    {
        return $this->prcFraisWave;
    }

    public function setPrcFraisWave(?float $prcFraisWave): self
    {
        $this->prcFraisWave = $prcFraisWave;

        return $this;
    }

    public function getPrcFraisDebitcard(): ?float
    {
        return $this->prcFraisDebitcard;
    }

    public function setPrcFraisDebitcard(?float $prcFraisDebitcard): self
    {
        $this->prcFraisDebitcard = $prcFraisDebitcard;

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

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function setLatitude(?float $latitude): self
    {
        $this->latitude = $latitude;

        return $this;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setLongitude(?float $longitude): self
    {
        $this->longitude = $longitude;

        return $this;
    }
    
    public function getLienFacebook(): ?string
    {
        return $this->lienFacebook;
    }

    public function setLienFacebook(?string $lienFacebook): self
    {
        $this->lienFacebook = $lienFacebook;

        return $this;
    }

    public function getLienInstagram(): ?string
    {
        return $this->lienInstagram;
    }

    public function setLienInstagram(?string $lienInstagram): self
    {
        $this->lienInstagram = $lienInstagram;

        return $this;
    }

    public function getLienTwitter(): ?string
    {
        return $this->lienTwitter;
    }

    public function setLienTwitter(?string $lienTwitter): self
    {
        $this->lienTwitter = $lienTwitter;

        return $this;
    }

    public function getLienYoutube(): ?string
    {
        return $this->lienYoutube;
    }

    public function setLienYoutube(?string $lienYoutube): self
    {
        $this->lienYoutube = $lienYoutube;

        return $this;
    }

    public function getSignature(): ?Signature
    {
        return $this->signature;
    }

    public function setSignature(?Signature $signature): self
    {
        // unset the owning side of the relation if necessary
        if ($signature === null && $this->signature !== null) {
            $this->signature->setSetting(null);
        }

        // set the owning side of the relation if necessary
        if ($signature !== null && $signature->getSetting() !== $this) {
            $signature->setSetting($this);
        }

        $this->signature = $signature;

        return $this;
    }

    public function getSenderActivated(): ?bool
    {
        return $this->senderActivated;
    }

    public function setSenderActivated(?bool $senderActivated): self
    {
        $this->senderActivated = $senderActivated;

        return $this;
    }

}
