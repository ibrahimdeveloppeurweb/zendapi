<?php

namespace App\Entity\Client;


use App\Entity\Accounting\Account;
use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Trustee\FundsApeal;
use App\Entity\Trustee\FundsPayment;
use App\Entity\Trustee\HomeCo;
use App\Entity\Trustee\Trustee;
use App\Repository\Client\OwnerCoRepository;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Annotation\Searchable;

/**
 * @ORM\Entity(repositoryClass=OwnerCoRepository::class)
 */
class OwnerCo
{

    use PhotoTrait;
    use QrCodeTrait;
    use FolderTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use SearchableTrait;

    const TYPE = [
        'ENTREPRISE' => 'ENTREPRISE',
        'PARTICULIER' => 'PARTICULIER'
    ];

    const AUTORISATION_NOTIFIER = [
        'AUCUNE' => 'NON',
        'SMS' => 'SMS',
        'MAIL' => 'EMAIL',
        'SMS_MAIL' => 'SMS & EMAIL'
    ];
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"default","owner-co"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     * @Searchable()
     */
    private $nom;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $civilite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $sexe;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $lieuN;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $domicile;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $nationalite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $situationMatrimoniale;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $enfant;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $profession;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $naturePiece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $autrePiece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $numPiece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $signatureAutorite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $dateEmission;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $dateExpirePiece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $nomUrgence;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $affiniteUrgence;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $autreAffinite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $contactUrgence;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $ncc;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $nrc;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $capital;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $siegeSocial;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $posteOccupe;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $nomResponsable;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $telResponsable;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $type;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $autorisationNotif;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $telephone;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $email;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner-co"})
     */
    private $codePostal;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="ownerCos")
     * @Groups({"default","owner-co"})
     */
    private $agency;

    /**
     * @ORM\OneToOne(targetEntity=User::class, inversedBy="ownerCo", cascade={"persist", "remove"})
     */
    private $user;

    /**
     * @ORM\OneToOne(targetEntity=Account::class, inversedBy="ownerCo", cascade={"persist", "remove"})
     */
    private $auxiliary;

    /**
     * @ORM\ManyToOne(targetEntity=Account::class, inversedBy="ownerCos")
     */
    private $account;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="syndics")
     * @Groups({"default","owner-co"})
     */
    private $trustee;

    /**
     * @ORM\OneToMany(targetEntity=HomeCo::class, mappedBy="ownerCo")
     */
    private $homesCo;

    /**
     * @ORM\OneToMany(targetEntity=Rental::class, mappedBy="ownerCo")
     */
    private $rentals;

    /**
     * @ORM\OneToMany(targetEntity=FundsApeal::class, mappedBy="ownerCo")
     */
    private $fundsApeals;

    /**
     * @ORM\OneToMany(targetEntity=FundsPayment::class, mappedBy="ownerCo")
     */
    private $fundsPayments;
  
    public function __construct()
    {
        $this->homesCo = new ArrayCollection();
        $this->rentals = new ArrayCollection();
        $this->fundsApeals = new ArrayCollection();
        $this->fundsPayments = new ArrayCollection();
    }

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

    public function getCivilite(): ?string
    {
        return $this->civilite;
    }

    public function setCivilite(?string $civilite): self
    {
        $this->civilite = $civilite;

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

    public function getLieuN(): ?string
    {
        return $this->lieuN;
    }

    public function setLieuN(?string $lieuN): self
    {
        $this->lieuN = $lieuN;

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

    public function getNationalite(): ?string
    {
        return $this->nationalite;
    }

    public function setNationalite(?string $nationalite): self
    {
        $this->nationalite = $nationalite;

        return $this;
    }

    public function getSituationMatrimoniale(): ?string
    {
        return $this->situationMatrimoniale;
    }

    public function setSituationMatrimoniale(?string $situationMatrimoniale): self
    {
        $this->situationMatrimoniale = $situationMatrimoniale;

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

    public function getProfession(): ?string
    {
        return $this->profession;
    }

    public function setProfession(?string $profession): self
    {
        $this->profession = $profession;

        return $this;
    }

    public function getNaturePiece(): ?string
    {
        return $this->naturePiece;
    }

    public function setNaturePiece(?string $naturePiece): self
    {
        $this->naturePiece = $naturePiece;

        return $this;
    }

    public function getAutrePiece(): ?string
    {
        return $this->autrePiece;
    }

    public function setAutrePiece(?string $autrePiece): self
    {
        $this->autrePiece = $autrePiece;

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

    public function getSignatureAutorite(): ?string
    {
        return $this->signatureAutorite;
    }

    public function setSignatureAutorite(?string $signatureAutorite): self
    {
        $this->signatureAutorite = $signatureAutorite;

        return $this;
    }

    public function getDateEmission(): ?string
    {
        return $this->dateEmission;
    }

    public function setDateEmission(?string $dateEmission): self
    {
        $this->dateEmission = $dateEmission;

        return $this;
    }

    public function getDateExpirePiece(): ?string
    {
        return $this->dateExpirePiece;
    }

    public function setDateExpirePiece(?string $dateExpirePiece): self
    {
        $this->dateExpirePiece = $dateExpirePiece;

        return $this;
    }

    public function getNomUrgence(): ?string
    {
        return $this->nomUrgence;
    }

    public function setNomUrgence(?string $nomUrgence): self
    {
        $this->nomUrgence = $nomUrgence;

        return $this;
    }

    public function getAffiniteUrgence(): ?string
    {
        return $this->affiniteUrgence;
    }

    public function setAffiniteUrgence(?string $affiniteUrgence): self
    {
        $this->affiniteUrgence = $affiniteUrgence;

        return $this;
    }

    public function getAutreAffinite(): ?string
    {
        return $this->autreAffinite;
    }

    public function setAutreAffinite(?string $autreAffinite): self
    {
        $this->autreAffinite = $autreAffinite;

        return $this;
    }

    public function getContactUrgence(): ?string
    {
        return $this->contactUrgence;
    }

    public function setContactUrgence(?string $contactUrgence): self
    {
        $this->contactUrgence = $contactUrgence;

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

    public function getNrc(): ?string
    {
        return $this->nrc;
    }

    public function setNrc(?string $nrc): self
    {
        $this->nrc = $nrc;

        return $this;
    }

    public function getCapital(): ?string
    {
        return $this->capital;
    }

    public function setCapital(?string $capital): self
    {
        $this->capital = $capital;

        return $this;
    }

    public function getSiegeSocial(): ?string
    {
        return $this->siegeSocial;
    }

    public function setSiegeSocial(?string $siegeSocial): self
    {
        $this->siegeSocial = $siegeSocial;

        return $this;
    }

    public function getPosteOccupe(): ?string
    {
        return $this->posteOccupe;
    }

    public function setPosteOccupe(?string $posteOccupe): self
    {
        $this->posteOccupe = $posteOccupe;

        return $this;
    }

    public function getNomResponsable(): ?string
    {
        return $this->nomResponsable;
    }

    public function setNomResponsable(?string $nomResponsable): self
    {
        $this->nomResponsable = $nomResponsable;

        return $this;
    }

    public function getTelResponsable(): ?string
    {
        return $this->telResponsable;
    }

    public function setTelResponsable(?string $telResponsable): self
    {
        $this->telResponsable = $telResponsable;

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

    public function getAutorisationNotif(): ?string
    {
        return $this->autorisationNotif;
    }

    public function setAutorisationNotif(?string $autorisationNotif): self
    {
        $this->autorisationNotif = $autorisationNotif;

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

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getCodePostal(): ?string
    {
        return $this->codePostal;
    }

    public function setCodePostal(?string $codePostal): self
    {
        $this->codePostal = $codePostal;

        return $this;
    }

    /**
     * @Groups({"owner-co","tenant","deposit","house","invoice", "rent", "contract" ,"penality","payment","renew","construction","renewMandate",
     *  "paymentC","payment", "mandate","production","repayment","paymentR", "terminateM", "short-contract"})
     */
    function getSearchableTitle(): string
    {
        $title = $this->type === OwnerCo::TYPE['PARTICULIER'] ? $this->civilite . ' ' . $this->nom : $this->nom;
        return $title;
    }

    /**
     * @Groups({"owner-co","house","deposit", "withdrawll", "mandate","repayment","paymentR", "terminateM", "short-contract","ticket"})
     */
    function getSearchableDetail(): string
    {
        return $this->type . ' ' . $this->telephone;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'ownerco/';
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
        $this->user = $user;

        return $this;
    }

    public function getAuxiliary(): ?Account
    {
        return $this->auxiliary;
    }

    public function setAuxiliary(?Account $auxiliary): self
    {
        $this->auxiliary = $auxiliary;

        return $this;
    }

    public function getAccount(): ?Account
    {
        return $this->account;
    }

    public function setAccount(?Account $account): self
    {
        $this->account = $account;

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
     * @return Collection<int, HomeCo>
     */
    public function getHomesCo(): Collection
    {
        return $this->homesCo;
    }

    public function addHomesCo(HomeCo $homesCo): self
    {
        if (!$this->homesCo->contains($homesCo)) {
            $this->homesCo[] = $homesCo;
            $homesCo->setOwnerCo($this);
        }

        return $this;
    }

    public function removeHomesCo(HomeCo $homesCo): self
    {
        if ($this->homesCo->removeElement($homesCo)) {
            // set the owning side to null (unless already changed)
            if ($homesCo->getOwnerCo() === $this) {
                $homesCo->setOwnerCo(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Rental>
     */
    public function getRentals(): Collection
    {
        return $this->rentals;
    }

    public function addRental(Rental $rental): self
    {
        if (!$this->rentals->contains($rental)) {
            $this->rentals[] = $rental;
            $rental->setOwnerCo($this);
        }

        return $this;
    }

    public function removeRental(Rental $rental): self
    {
        if ($this->rentals->removeElement($rental)) {
            // set the owning side to null (unless already changed)
            if ($rental->getOwnerCo() === $this) {
                $rental->setOwnerCo(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, FundsApeal>
     */
    public function getFundsApeals(): Collection
    {
        return $this->fundsApeals;
    }

    public function addFundsApeal(FundsApeal $fundsApeal): self
    {
        if (!$this->fundsApeals->contains($fundsApeal)) {
            $this->fundsApeals[] = $fundsApeal;
            $fundsApeal->setOwnerCo($this);
        }

        return $this;
    }

    public function removeFundsApeal(FundsApeal $fundsApeal): self
    {
        if ($this->fundsApeals->removeElement($fundsApeal)) {
            // set the owning side to null (unless already changed)
            if ($fundsApeal->getOwnerCo() === $this) {
                $fundsApeal->setOwnerCo(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"owner-co"})
     */
    function getIsDelete(): bool
    {
        return ($this->homesCo->count() > 0 || $this->fundsApeals->count() > 0) ? false : true;
    }

    /**
     * @return Collection<int, FundsPayment>
     */
    public function getFundsPayments(): Collection
    {
        return $this->fundsPayments;
    }

    public function addFundsPayment(FundsPayment $fundsPayment): self
    {
        if (!$this->fundsPayments->contains($fundsPayment)) {
            $this->fundsPayments[] = $fundsPayment;
            $fundsPayment->setOwnerCo($this);
        }

        return $this;
    }

    public function removeFundsPayment(FundsPayment $fundsPayment): self
    {
        if ($this->fundsPayments->removeElement($fundsPayment)) {
            // set the owning side to null (unless already changed)
            if ($fundsPayment->getOwnerCo() === $this) {
                $fundsPayment->setOwnerCo(null);
            }
        }

        return $this;
    }

  

   



    

}
