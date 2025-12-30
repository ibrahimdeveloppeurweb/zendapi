<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Entity\Admin\User;
use App\Traits\FolderTrait;
use App\Utils\TypeVariable;
use App\Traits\EntityTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Traits\UserObjectTrait;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\FolderCustomer;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=CustomerRepository::class )
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Customer
{
    use QrCodeTrait;
    use PhotoTrait;
    use FolderTrait;
    use EntityTrait;
    use SearchableTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    const TYPE = [
        'ENTREPRISE' => 'ENTREPRISE',
        'PARTICULIER' => 'PARTICULIER'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"invoiceF","customer"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer", "folder","mutate","invoiceF","repayment","ticket", "folderC","construction"})
     * @Searchable()
     */
    private $nom;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $civilite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $sexe;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"customer"})
     */
    private $dateN;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $lieuN;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $domicile;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $nationalite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $situationMatrimoniale;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"customer"})
     */
    private $enfant;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $profession;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $naturePiece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $autrePiece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $numPiece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $signatureAutorite;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"customer"})
     */
    private $dateEmission;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"customer"})
     */
    private $dateExpirePiece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $nomUrgence;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $affiniteUrgence;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract"})
     */
    private $autreAffinite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $contactUrgence;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $ncc;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $nrc;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"customer"})
     */
    private $capital;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $siegeSocial;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $posteOccupe;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $nomResponsable;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer","terminateF"})
     */
    private $telResponsable;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer","invoiceF","paymentC","mutate","terminateF","repayment"})
     */
    private $type;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer","invoiceF","paymentC","mutate","terminateF","repayment"})
     */
    private $telephone;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer"})
     */
    private $codePostal;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Admin\User", inversedBy="customer", cascade={"persist","remove"})
     * @ORM\JoinColumn(name="user", referencedColumnName="id", onDelete="CASCADE")
     * @Groups({"customer"})
     */
    private $user;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="customers")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"customer"})
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\FolderCustomer", mappedBy="customer", cascade={"remove"})
     */
    private $folders;

    /**
     * @ORM\OneToMany(targetEntity=Ticket::class, mappedBy="customer")
     */
    private $tickets;

    /**
     * @ORM\OneToMany(targetEntity=Activity::class, mappedBy="customer")
     */
    private $activities;

    /**
     * @ORM\OneToOne(targetEntity=Prospect::class, inversedBy="customer", cascade={"persist", "remove"})
     * @ORM\JoinColumn(name="prospect", referencedColumnName="id", onDelete="CASCADE")
     */
    private $prospect;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"customer","invoiceF","paymentC","mutate","terminateF","repayment"})
     */
    private $numbWhatsapp;

    /**
     * @ORM\OneToOne(targetEntity=Wallet::class, mappedBy="customer", cascade={"persist", "remove"})
     */
    private $wallet;

    public function __construct()
    {
        $this->folders = new ArrayCollection();
        $this->tickets = new ArrayCollection();
        $this->activities = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return TypeVariable::htmlDecode($this->nom);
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
        if ($this->getUser()) {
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

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        // unset the owning side of the relation if necessary
        if ($user === null && $this->user !== null) {
            $this->user->setCustomer(null);
        }

        // set the owning side of the relation if necessary
        if ($user !== null && $user->getCustomer() !== $this) {
            $user->setCustomer($this);
        }

        $this->user = $user;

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
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'client/';
    }

    /**
     * @Groups({"customer"})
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
     * @return Collection|FolderCustomer[]
     */
    public function getFolders(): Collection
    {
        return $this->folders;
    }

    public function addFolder(FolderCustomer $folder): self
    {
        if (!$this->folders->contains($folder)) {
            $this->folders[] = $folder;
            $folder->setCustomer($this);
        }

        return $this;
    }

    public function removeFolder(FolderCustomer $folder): self
    {
        if ($this->folders->removeElement($folder)) {
            // set the owning side to null (unless already changed)
            if ($folder->getCustomer() === $this) {
                $folder->setCustomer(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"folder","invoiceF", "paymentC","mutate","terminateF","repayment"})
     */
    function getSearchableTitle(): string
    {
        $title = $this->type === Customer::TYPE['PARTICULIER'] ? $this->civilite . ' ' . $this->nom : $this->nom;
        return $title;
    }

    /**
     * @Groups({"folder","invoiceF","terminateF","repayment"})
     */
    function getSearchableDetail(): string
    {
        return $this->type . ' ' . $this->telephone;
    }

    /**
     * @Groups({"customer"})
     */
    public function getNbrDossier(): int
    {
        $nbr = 0;
        foreach ($this->folders as $folder) {
            if ($folder->getEtat() === FolderCustomer::ETAT['VALIDE']) {
                $nbr += 1;
            }
        }
        return $nbr;
    }

    /**
     * @Groups({"customer"})
     */
    public function getEtat(): string
    {
        $etat = 'INACTIF';
        foreach ($this->folders as $folder) {
            if ($folder->getEtat() === FolderCustomer::ETAT['VALIDE']) {
                $etat = 'ACTIF';
            }
        }
        return $etat;
    }

    /**
     * @Groups({"customer"})
     */
    function getImpaye(): float
    {
        $impaye = 0;
        foreach ($this->getFolders() as  $item) {
            $invoice = $item->getInvoice();
            $impaye += $invoice ? $invoice->getImpaye() : 0;
        }
        return $impaye;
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
            $ticket->setCustomer($this);
        }

        return $this;
    }

    public function removeTicket(Ticket $ticket): self
    {
        if ($this->tickets->removeElement($ticket)) {
            // set the owning side to null (unless already changed)
            if ($ticket->getCustomer() === $this) {
                $ticket->setCustomer(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"tenant"})
     */
    function getIsDelete(): bool
    {
        return ($this->folders->count() > 0 || $this->tickets->count() > 0) ? false : true;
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
            $activity->setCustomer($this);
        }

        return $this;
    }

    public function removeActivity(Activity $activity): self
    {
        if ($this->activities->removeElement($activity)) {
            // set the owning side to null (unless already changed)
            if ($activity->getCustomer() === $this) {
                $activity->setCustomer(null);
            }
        }

        return $this;
    }

    public function getProspect(): ?Prospect
    {
        return $this->prospect;
    }

    public function setProspect(?Prospect $prospect): self
    {
        $this->prospect = $prospect;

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

    public function getWallet(): ?Wallet
    {
        return $this->wallet;
    }

    public function setWallet(?Wallet $wallet): self
    {
        // unset the owning side of the relation if necessary
        if ($wallet === null && $this->wallet !== null) {
            $this->wallet->setCustomer(null);
        }

        // set the owning side of the relation if necessary
        if ($wallet !== null && $wallet->getCustomer() !== $this) {
            $wallet->setCustomer($this);
        }

        $this->wallet = $wallet;

        return $this;
    }
}
