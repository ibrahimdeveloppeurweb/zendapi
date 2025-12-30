<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Traits\FolderTrait;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Entity\Accounting\Account;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\Repayment;
use App\Entity\Trustee\FundsApeal;
use App\Entity\Trustee\FundsPayment;
use App\Entity\Trustee\HomeCo;
use App\Entity\Trustee\Trustee;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\OwnerRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OwnerRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Owner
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
     * @Groups({"default","owner", "list","house","rental", "contract", "gcontract"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner", "list","deposit", "withdrawll", "house", "rental", "mandate", "contract","construction","inventory","paymentC","repayment","ticket", "terminateM", "extend-contract", "spent", "gcontract"})
     * @Searchable()
     */
    private $nom;

    /**
     * @ORM\Column(type="string", length=255 ,nullable=true)
     * @Groups({"default","owner", "list", "contract","construction","inventory","repayment", "withdrawll", "gcontract"})
     */
    private $civilite;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list","deposit", "withdrawll"})
     */
    private $sexe;

    /**
     * @ORM\Column(type="datetime",nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $dateN;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $lieuN;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $domicile;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $nationalite;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $situationMatrimoniale;

    /**
     * @ORM\Column(type="integer",nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $enfant;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list", "dashboard"})
     */
    private $profession;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $naturePiece;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $autrePiece;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $numPiece;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $signatureAutorite;

    /**
     * @ORM\Column(type="datetime",nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $dateEmission;

    /**
     * @ORM\Column(type="datetime",nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $dateExpirePiece;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $nomUrgence;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $affiniteUrgence;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $autreAffinite;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $contactUrgence;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $ncc;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $nrc;

    /**
     * @ORM\Column(type="integer",nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $capital;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $siegeSocial;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $posteOccupe;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $nomResponsable;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $telResponsable;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","deposit", "withdrawll","owner", "list", "house", "rental","contract","construction","inventory", "dashboard","repayment","paymentR", "gcontract"})
     */
    private $type;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","deposit", "withdrawll","owner", "list", "house", "rental","contract","construction","inventory", "dashboard", "mandate","repayment","paymentR", "spent", "gcontract"})
     */
    private $telephone;

    /**
     * @ORM\Column(type="string", length=255,nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $codePostal;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\House", mappedBy="owner", cascade={"remove"})
     * @Groups({"default","owner", "list"})
     */
    private $houses;

    /**
     * @ORM\OneToOne(targetEntity=User::class, mappedBy="owner", cascade={"persist", "remove"})
     */
    private $user;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Repayment", mappedBy="owner", cascade={"persist", "remove"})
     * @Groups({"default","owner", "list"})
     */
    private $repayments;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="owners")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"default","owner", "list"})
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=Ticket::class, mappedBy="owner")
     */
    private $tickets;

    /**
     * @ORM\OneToMany(targetEntity=TerminateMandate::class, mappedBy="owner", orphanRemoval=true)
     */
    private $terminate;

    /**
     * @ORM\OneToMany(targetEntity=Activity::class, mappedBy="owner")
     */
    private $activities;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Trustee\FundsApeal", mappedBy="owner", cascade={"persist", "remove"})
     * @Groups({"owner"})
     */
    private $fundsApeals;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Trustee\FundsPayment", mappedBy="owner", cascade={"persist", "remove"})
     * @Groups({"owner"})
     */
    private $fundsPayments;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Trustee\HomeCo", mappedBy="owner", cascade={"persist", "remove"})
     * @Groups({"owner"})
     */
    private $homesCo;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Trustee\Trustee", inversedBy="owners")
     * @ORM\JoinColumn(name="syndic", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $trustee;

    /**
     * @ORM\Column(type="float")
     */
    private $quotation = 0;

    /**
     * @ORM\ManyToOne(targetEntity=Account::class, inversedBy="owners")
     */
    private $account;

    /**
     * @ORM\OneToOne(targetEntity=Account::class, inversedBy="owner", cascade={"persist", "remove"})
     */
    private $auxiliary;

    /**
     * @ORM\OneToMany(targetEntity=Rental::class, mappedBy="cowner")
     */
    private $rentals;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $conjoint;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $employeur;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $rib;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default","owner", "list"})
     */
    private $numbWhatsapp;

    /**
     * @ORM\OneToOne(targetEntity=Wallet::class, mappedBy="owner", cascade={"persist", "remove"})
     */
    private $wallet;

    /**
     * @ORM\OneToMany(targetEntity=Withdrawll::class, mappedBy="owner")
     */
    private $withdrawlls;

    /**
     * @ORM\OneToMany(targetEntity=Deposit::class, mappedBy="owner")
     */
    private $deposits;

    /**
     * @ORM\OneToMany(targetEntity=Spent::class, mappedBy="owner")
     */
    private $spents;

    /**
     * @ORM\OneToMany(targetEntity=Supply::class, mappedBy="owner")
     */
    private $supplies;

    public function __construct()
    {
        $this->houses = new ArrayCollection();
        $this->tickets = new ArrayCollection();
        $this->terminate = new ArrayCollection();
        $this->repayments = new ArrayCollection();
        $this->activities = new ArrayCollection();
        $this->homesCo = new ArrayCollection();
        $this->fundsPayments = new ArrayCollection();
        $this->fundsApeals = new ArrayCollection();
        $this->rentals = new ArrayCollection();
        $this->withdrawlls= new ArrayCollection();
        $this->deposits = new ArrayCollection();
        $this->spents = new ArrayCollection();
        $this->supplies = new ArrayCollection();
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

    public function getCivilite(): ?string
    {
        return $this->civilite;
    }

    public function setCivilite(string $civilite): self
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

    public function getDateN(): ?\DateTimeInterface
    {
        return $this->dateN;
    }

    public function setDateN(?\DateTimeInterface $dateN): self
    {
        $this->dateN = $dateN;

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

    public function getEnfant(): ?int
    {
        return $this->enfant;
    }

    public function setEnfant(?int $enfant): self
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

    public function getDateEmission(): ?\DateTimeInterface
    {
        return $this->dateEmission;
    }

    public function setDateEmission(?\DateTimeInterface $dateEmission): self
    {
        $this->dateEmission = $dateEmission;

        return $this;
    }

    public function getDateExpirePiece(): ?\DateTimeInterface
    {
        return $this->dateExpirePiece;
    }

    public function setDateExpirePiece(?\DateTimeInterface $dateExpirePiece): self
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

    public function getCapital(): ?int
    {
        return $this->capital;
    }

    public function setCapital(?int $capital): self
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

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): self
    {
        $this->telephone = $telephone;

        //Mettre a jour le telephone du user egalement
        if($this->getUser()) {
            $this->getUser()->setTelephone($telephone);
        }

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

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeInterface $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getCreateBy(): ?User
    {
        return $this->createBy;
    }

    public function setCreateBy(?User $createBy): self
    {
        $this->createBy = $createBy;

        return $this;
    }

    public function getUpdateBy(): ?User
    {
        return $this->updateBy;
    }

    public function setUpdateBy(?User $updateBy): self
    {
        $this->updateBy = $updateBy;

        return $this;
    }

    /**
     * @return Collection|House[]
     */
    public function getHouses()
    {
        return $this->houses;
    }

    public function addHouse(House $house): self
    {
        if (!$this->houses->contains($house)) {
            $this->houses[] = $house;
            $house->setOwner($this);
        }

        return $this;
    }

    public function removeHouse(House $house): self
    {
        if ($this->houses->contains($house)) {
            $this->houses->removeElement($house);
            // set the owning side to null (unless already changed)
            if ($house->getOwner() === $this) {
                $house->setOwner(null);
            }
        }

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

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'proprietaire/';
    }

    /**
     * @Groups({"owner","contract", "house", "rental", "gcontract"})
     */
    public function getEmail()
    {
        return $this->user ? $this->user->getEmail() : null;
    }

    public function setEmail(?string $email): self
    {
        if($this->user) {
            $this->getUser()->setEmail($email);
        }

        return $this;
    }

    /**
     * @Groups({"owner","tenant","deposit","house","invoice", "rent", "contract" ,"penality","payment","renew","construction","renewMandate",
     *  "paymentC","payment", "mandate","production","repayment","paymentR", "terminateM", "short-contract", "gcontract"})
     */
    function getSearchableTitle(): string
    {
        $title = $this->type === Owner::TYPE['PARTICULIER'] ? $this->civilite . ' ' . $this->nom : $this->nom;
        return $title;
    }

    /**
     * @Groups({"owner","house","deposit", "withdrawll", "mandate","repayment","paymentR", "terminateM", "short-contract","ticket", "gcontract"})
     */
    function getSearchableDetail(): string
    {
        return $this->type . ' ' . $this->telephone;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        // unset the owning side of the relation if necessary
        if ($user === null && $this->user !== null) {
            $this->user->setOwner(null);
        }

        // set the owning side of the relation if necessary
        if ($user !== null && $user->getOwner() !== $this) {
            $user->setOwner($this);
        }

        $this->user = $user;

        return $this;
    }

    /**
     * @Groups({"default","owner", "list", "house", "rental","contract","construction","inventory", "dashboard", "gcontract"})
     */
    public function getEtat(): string
    {
        $etat = 'INACTIF';
        $mandates = [];
        $houses = $this->houses;

        if ($houses && count($houses) > 0) {
            foreach ($houses as $house) {
                $check = $house->getMandate();
                if ($check) {
                    $mandates[] = $house->getMandate();
                }
            }
        }

        if ($mandates && count($mandates) > 0) {
            foreach ($mandates as $mandate) {
                if ($mandate->getEtat() === Mandate::ETAT['VALIDE']) {
                    $etat = "ACTIF";
                }
            }
        }

        if (count($mandates) === 0) {
            $etat = "AUCUN MANDAT";
        }
        return $etat;
    }

    /**
     * @Groups({"default","owner", "list", "house", "rental","contract","construction","inventory", "dashboard", "gcontract"})
     */
    public function getMandat(): int
    {
        $mandates = [];
        $houses = $this->houses;

        if ($houses && count($houses) > 0) {
            foreach ($houses as $house) {
                $check = $house->getMandate();
                if ($check) {
                    $mandates[] = $house->getMandate();
                }
            }
        }


        return  count($mandates);
    }

    /**
     * Le solde généré par l'ensemble des biens et non reverse
     * @Groups({"owner"})
     * @return float
     */
    public function getImpaye(): float
    {
        $montant = 0;
        foreach ($this->houses as $house) {
            foreach ($house->getRentals() as $rental) {
                $contracts = $rental->getContracts();
                $groupedContract = $rental->getGroupedContract();
                if ($contracts && count($contracts) > 0) {
                    foreach ($contracts as $contract) {
                        if ($contract->getEtat() === Contract::ETAT['ACTIF']) {
                            foreach ($contract->getInvoices() as $invoice) {
                                if ($invoice->getEtat() === Invoice::ETAT['SOLDE'] || $invoice->getEtat() === Invoice::ETAT['EN COURS']) {
                                    foreach ($invoice->getPayments() as $payment) {
                                        if ($payment->getStatus() === Payment::STATUS['CONFIRMER'] && $payment->getReverse() === Payment::REVERSE['NON']) {
                                            $montant += $payment->getMontant();
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
                if ($groupedContract) {
                    if ($groupedContract->getEtat() === Contract::ETAT['ACTIF']) {
                        foreach ($groupedContract->getInvoices() as $invoice) {
                            if ($invoice->getEtat() === Invoice::ETAT['SOLDE'] || $invoice->getEtat() === Invoice::ETAT['EN COURS']) {
                                foreach ($invoice->getPayments() as $payment) {
                                    if ($payment->getStatus() === Payment::STATUS['CONFIRMER'] && $payment->getReverse() === Payment::REVERSE['NON']) {
                                        $montant += $payment->getMontant();
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
        return $montant;
    }

    /**
     * Montant deja perçu par le proprietaire
     * @Groups({"owner"})
     * @return float
     */
    public function getReverse(): float
    {
        $total = 0;
        foreach ($this->repayments as $repayment) {
            if($repayment->getEtat() === Repayment::ETAT['VALIDE']) {
                $invoice = $repayment->getInvoice();
                if ($invoice) {
                    foreach ($invoice->getPayments() as $payment) {
                        $total += $payment->getMontant();
                    }
                }
            }
        }
        return $total;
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
            $repayment->setOwner($this);
        }

        return $this;
    }

    public function removeRepayment(Repayment $repayment): self
    {
        if ($this->repayments->removeElement($repayment)) {
            // set the owning side to null (unless already changed)
            if ($repayment->getOwner() === $this) {
                $repayment->setOwner(null);
            }
        }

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
            $ticket->setOwner($this);
        }

        return $this;
    }

    public function removeTicket(Ticket $ticket): self
    {
        if ($this->tickets->removeElement($ticket)) {
            // set the owning side to null (unless already changed)
            if ($ticket->getOwner() === $this) {
                $ticket->setOwner(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, TerminateMandate>
     */
    public function getTerminate(): Collection
    {
        return $this->terminate;
    }

    public function addTerminate(TerminateMandate $terminate): self
    {
        if (!$this->terminate->contains($terminate)) {
            $this->terminate[] = $terminate;
            $terminate->setOwner($this);
        }

        return $this;
    }

    public function removeTerminate(TerminateMandate $terminate): self
    {
        if ($this->terminate->removeElement($terminate)) {
            // set the owning side to null (unless already changed)
            if ($terminate->getOwner() === $this) {
                $terminate->setOwner(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"owner"})
     */
    function getIsDelete(): bool
    {
        return ($this->houses->count() > 0 || $this->tickets->count() > 0) ? false : true;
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
            $activity->setOwner($this);
        }

        return $this;
    }

    public function removeActivity(Activity $activity): self
    {
        if ($this->activities->removeElement($activity)) {
            // set the owning side to null (unless already changed)
            if ($activity->getOwner() === $this) {
                $activity->setOwner(null);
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
     * @Groups({"owner"})
     */
    public function isInTrustee(): ?bool
    {
        return ($this->trustee) ? true : false;
    }

    public function getQuotation(): ?float
    {
        return $this->quotation;
    }

    public function setQuotation(float $quotation): self
    {
        $this->quotation = $quotation;

        return $this;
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
            $fundsPayment->setOwner($this);
        }

        return $this;
    }

    public function removeFundsPayment(FundsPayment $fundsPayment): self
    {
        if ($this->fundsPayments->removeElement($fundsPayment)) {
            // set the owning side to null (unless already changed)
            if ($fundsPayment->getOwner() === $this) {
                $fundsPayment->setOwner(null);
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
            $fundsApeal->setOwner($this);
        }

        return $this;
    }

    public function removeFundsApeal(FundsApeal $fundsApeal): self
    {
        if ($this->fundsApeals->removeElement($fundsApeal)) {
            // set the owning side to null (unless already changed)
            if ($fundsApeal->getOwner() === $this) {
                $fundsApeal->setOwner(null);
            }
        }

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
            $homesCo->setOwner($this);
        }

        return $this;
    }

    public function removeHomesCo(HomeCo $homesCo): self
    {
        if ($this->homesCo->removeElement($homesCo)) {
            // set the owning side to null (unless already changed)
            if ($homesCo->getOwner() === $this) {
                $homesCo->setOwner(null);
            }
        }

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

    public function getAuxiliary(): ?Account
    {
        return $this->auxiliary;
    }

    public function setAuxiliary(?Account $auxiliary): self
    {
        $this->auxiliary = $auxiliary;

        return $this;
    }

    /**
     * Montant total débité
     * @Groups({"owner"})
     */
    public function getDebit()
    {
        $debit = 0;
        $payments = [];
        $etat = [];
        foreach ($this->homesCo as $k0 => $v0) {
            foreach ($this->homesCo[$k0]->getInvoices() as $k => $v) {
                $payments[] = $this->homesCo[$k0]->getInvoices()[$k]->getPayments();
                if($this->homesCo[$k0]->getInvoices()[$k]->getEtat() == 'VALIDE'){
                    foreach ($this->homesCo[$k0]->getInvoices()[$k]->getPayments() as $k1 => $v1) {
                        if($this->homesCo[$k0]->getInvoices()[$k]->getPayments()[$k1]->getEtat() == 'VALIDE') $debit += $this->homesCo[$k0]->getInvoices()[$k]->getPayments()[$k1]->getMontant();
                    }
                }
            }
        }

        return (float) $debit;
    }

    /**
     * Montant total crédité
     * @Groups({"owner"})
     */
    public function getCredit()
    {
        $credit = 0;
        foreach ($this->fundsPayments as $k => $v) {
            if($this->fundsPayments[$k]->getEtat() == FundsPayment::ETAT['VALIDE']) $credit += $this->fundsPayments[$k]->getMontant();
        }
        return (float) $credit;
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
            $rental->setCowner($this);
        }

        return $this;
    }

    public function removeRental(Rental $rental): self
    {
        if ($this->rentals->removeElement($rental)) {
            // set the owning side to null (unless already changed)
            if ($rental->getCowner() === $this) {
                $rental->setCowner(null);
            }
        }

        return $this;
    }

    public function getConjoint(): ?string
    {
        return $this->conjoint;
    }

    public function setConjoint(?string $conjoint): self
    {
        $this->conjoint = $conjoint;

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

    public function getRib(): ?string
    {
        return $this->rib;
    }

    public function setRib(?string $rib): self
    {
        $this->rib = $rib;

        return $this;
    }

    public function getNumbWhatsapp(): ?string
    {
        return $this->numbWhatsapp;
    }

    public function setNumbWhatsapp(?string $numbWhatsapp): self
    {
        $this->numbWhatsapp = $numbWhatsapp;

        return $this;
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
            $this->wallet->setOwner(null);
        }

        // set the owning side of the relation if necessary
        if ($wallet !== null && $wallet->getOwner() !== $this) {
            $wallet->setOwner($this);
        }

        $this->wallet = $wallet;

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
            $withdrawll->setOwner($this);
        }

        return $this;
    }

    public function removeWithdrawll(Withdrawll $withdrawll): self
    {
        if ($this->withdrawlls->removeElement($withdrawll)) {
            // set the owning side to null (unless already changed)
            if ($withdrawll->getOwner() === $this) {
                $withdrawll->setOwner(null);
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
            $deposit->setOwner($this);
        }

        return $this;
    }

    public function removeDeposit(Deposit $deposit): self
    {
        if ($this->deposits->removeElement($deposit)) {
            // set the owning side to null (unless already changed)
            if ($deposit->getOwner() === $this) {
                $deposit->setOwner(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"owner"})
     */
    function getSolde()
    {
        return $this->wallet ? $this->wallet->getSolde() : 0;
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
            $spent->setOwner($this);
        }

        return $this;
    }

    public function removeSpent(Spent $spent): self
    {
        if ($this->spents->removeElement($spent)) {
            // set the owning side to null (unless already changed)
            if ($spent->getOwner() === $this) {
                $spent->setOwner(null);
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
            $supply->setOwner($this);
        }

        return $this;
    }

    public function removeSupply(Supply $supply): self
    {
        if ($this->supplies->removeElement($supply)) {
            // set the owning side to null (unless already changed)
            if ($supply->getOwner() === $this) {
                $supply->setOwner(null);
            }
        }

        return $this;
    }
}
