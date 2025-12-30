<?php

namespace App\Entity\Client;

use App\Entity\Admin\User;
use App\Traits\QrCodeTrait;
use App\Traits\PhotoTrait;
use App\Traits\EntityTrait;
use App\Utils\TypeVariable;
use App\Traits\FolderTrait;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Entity\Trustee\Trustee;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\TenantRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=TenantRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Tenant
{

    use PhotoTrait;
    use FolderTrait;
    use QrCodeTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    const TYPE = [
        'ENTREPRISE' => 'ENTREPRISE',
        'PARTICULIER' => 'PARTICULIER'
    ];

    const ARCHIVE = [
        'OUI' => 'OUI',
        'NON' => 'NON'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"tenant","inventory", "contract", "gcontract"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"tenant","inventory", "contract","rent", "penality", "notice", "ticket", "rental", "gcontract"})
     * @Searchable()
     */
    private $nom;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"tenant","inventory", "contract", "penality" , "rent", "gcontract"})
     */
    private $civilite;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $sexe;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $dateN;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $lieuN;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $domicile;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $nationalite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $situationMatrimoniale;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $enfant;
    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $profession;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $naturePiece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $autrePiece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $numPiece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $signatureAutorite;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $dateEmission;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $dateExpirePiece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $nomUrgence;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $affiniteUrgence;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $autreAffinite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $contactUrgence;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $ncc;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $nrc;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $capital;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $siegeSocial;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $posteOccupe;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $nomResponsable;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $telResponsable;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"inventory","tenant", "contract", "penality", "rent", "invoice","payment","renew", "terminate", "notice", "short-contract", "extend-contract","renewPayment", "gcontract"})
     */
    private $type = Tenant::TYPE['PARTICULIER'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"inventory", "tenant", "contract", "penality", "rent", "invoice","payment","renew", "terminate", "notice", "short-contract", "extend-contract","renewPayment", "gcontract"})
     */
    private $telephone;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $codePostal;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="tenants")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"tenant"})
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Contract", mappedBy="tenant", cascade={"remove"})
     */
    private $contracts;

    /**
     * @ORM\OneToOne(targetEntity=User::class, mappedBy="tenant", cascade={"persist", "remove"})
     */
    private $user;

    /**
     * @ORM\OneToMany(targetEntity=Ticket::class, mappedBy="tenant", cascade={"persist", "remove"})
     */
    private $tickets;

    /**
     * @ORM\OneToMany(targetEntity=ShortContract::class, mappedBy="tenant")
     */
    private $shorts;

    /**
     * @ORM\OneToMany(targetEntity=Activity::class, mappedBy="tenant")
     */
    private $activities;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Trustee\Trustee", inversedBy="tenants")
     * @ORM\JoinColumn(name="syndic", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"default","tenant", "list"})
     */
    private $trustee;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tenant", "contract", "gcontract"})
     */
    private $numbWhatsapp;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"inventory", "tenant", "contract", "penality", "rent", "invoice","payment","renew", "terminate", "notice", "short-contract", "extend-contract","renewPayment", "gcontract"})
     */
    private $second_telephone;

    /**
     * @ORM\OneToOne(targetEntity=Wallet::class, mappedBy="tenant", cascade={"persist", "remove"})
     */
    private $wallet;

    /**
     * @ORM\OneToMany(targetEntity=GroupedContract::class, mappedBy="tenant", orphanRemoval=true)
     */
    private $groupedContracts;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $archive = Tenant::ARCHIVE['NON'];

    public function __construct()
    {
        $this->shorts = new ArrayCollection();
        $this->tickets = new ArrayCollection();
        $this->contracts = new ArrayCollection();
        $this->activities = new ArrayCollection();
        $this->groupedContracts = new ArrayCollection();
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

    /**
     * @Groups({"tenant", "contract", "gcontract"})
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
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'locataire/';
    }

    /**
     * @Groups({"tenant","inventory", "contract", "invoice", "rent" ,"penality","payment","renew", "notice", "terminate", "repayment", "notice", "short-contract", "extend-contract","renewPayment", "gcontract"})
     */
    function getSearchableTitle(): string
    {
        $title = $this->type === Tenant::TYPE['PARTICULIER'] ? $this->civilite . ' ' . $this->nom : $this->nom;
        return $title;
    }

    /**
     * @Groups({"inventory", "contract", "invoice", "payment", "terminate", "short-contract", "extend-contract","renewPayment", "gcontract"})
     */
    function getSearchableDetail(): string
    {
        return $this->type . ' ' . $this->telephone;
    }

    /**
     * @Groups({"tenant","inventory", "contract", "invoice", "rent" ,"penality","payment","renew","renewPayment", "gcontract"})
     */
    function getImpaye(): float
    {
        $impaye = 0;
        foreach ($this->contracts as $contract) {
            if ($contract->getEtat() === Contract::ETAT['ACTIF']) {
                foreach ($contract->getInvoices() as $invoice) {
                    //On recupere uniquement les facture de loyer (excepter les loyers d'avances)
                    if ($invoice->getRent() && $invoice->getType() === Invoice::TYPE['LOYER'] && $invoice->getRent()->getType() === Rent::TYPE['LOYER'] && $invoice->getEtat() === Invoice::ETAT['IMPAYE']) {
                        $impaye += $invoice->getImpaye();
                    }

                    if (
                        $invoice->getRent() === null &&
                        ($invoice->getType() === Invoice::TYPE['ENTREE'] ||
                            $invoice->getType() === Invoice::TYPE['PENALITE'] ||
                            $invoice->getType() === Invoice::TYPE['AUTRE'] ||
                            $invoice->getType() === Invoice::TYPE['RENOUVELLEMENT'])
                    ) { //Ici on recupere les autres type de factures
                        $impaye += $invoice->getImpaye();
                        // dump($invoice->getImpaye() . ' - ' . $invoice->getLibelle() . ' - ' . $invoice->getId());
                    }
                }
            }

            if ($contract->getEtat() === Contract::ETAT['RESILIE']) {
                $impaye += $contract->getTerminate() ? $contract->getTerminate()->getInvoice()->getImpaye() : 0;
            }
        }
        foreach ($this->shorts as $short) {
            if ($short->getEtat() === ShortContract::ETAT['ACTIF']) {
                $invoice = $short->getInvoice();
                $impaye += $invoice->getImpaye();
            }
        }
        foreach ($this->groupedContracts as $contract) {
            if ($contract->getEtat() === GroupedContract::ETAT['ACTIF']) {
                foreach ($contract->getInvoices() as $invoice) {
                    //On recupere uniquement les facture de loyer (excepter les loyers d'avances)
                    if ($invoice->getRent() && $invoice->getType() === Invoice::TYPE['LOYER'] && $invoice->getRent()->getType() === Rent::TYPE['LOYER']) {
                        $impaye += $invoice->getImpaye();
                    } else if (
                        $invoice->getRent() === null &&
                        ($invoice->getType() === Invoice::TYPE['ENTREE'] ||
                            $invoice->getType() === Invoice::TYPE['PENALITE'] ||
                            $invoice->getType() === Invoice::TYPE['AUTRE'] ||
                            $invoice->getType() === Invoice::TYPE['RENOUVELLEMENT'])
                    ) { //Ici on recupere les autres type de factures
                        $impaye += $invoice->getImpaye();
                        // dump($this->getNom() . ' -> ' . $invoice->getImpaye() . ' - ' . $invoice->getLibelle() . ' - ' . $invoice->getId());
                    }
                }
                // die($impaye);
            } else if ($contract->getEtat() === GroupedContract::ETAT['RESILIE']) {
                $impaye += $contract->getTerminate() ? $contract->getTerminate()->getInvoice()->getImpaye() : 0;
            }
        }
        return $impaye;
    }

    public function getContracts()
    {
        return $this->contracts;
    }

    public function addContract(Contract $contract): self
    {
        if (!$this->contracts->contains($contract)) {
            $this->contracts[] = $contract;
            $contract->setTenant($this);
        }
        return $this;
    }

    public function removeContract(Contract $contract): self
    {
        if ($this->contracts->contains($contract)) {
            $this->contracts->removeElement($contract);
            // set the owning side to null (unless already changed)
            if ($contract->getTenant() === $this) {
                $contract->setTenant(null);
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
            $ticket->setTenant($this);
        }

        return $this;
    }

    public function removeTicket(Ticket $ticket): self
    {
        if ($this->tickets->contains($ticket)) {
            if ($this->tickets->removeElement($ticket)) {
                // set the owning side to null (unless already changed)
                if ($ticket->getTenant() === $this) {
                    $ticket->setTenant(null);
                }
            }
        }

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
            $this->user->setTenant(null);
        }

        // set the owning side of the relation if necessary
        if ($user !== null && $user->getTenant() !== $this) {
            $user->setTenant($this);
        }

        $this->user = $user;

        return $this;
    }

    /**
     * @Groups({"tenant"})
     */
    public function getNbrContrat(): int
    {
        $nbr = 0;
        foreach ($this->contracts as $contact) {
            if ($contact->getEtat() === Contract::ETAT['ACTIF']) {
                $nbr += 1;
            }
        }
        foreach ($this->shorts as $short) {
            if ($short->getEtat() === ShortContract::ETAT['ACTIF']) {
                $nbr += 1;
            }
        }
        foreach ($this->groupedContracts as $contact) {
            if ($contact->getEtat() === GroupedContract::ETAT['ACTIF']) {
                $nbr += 1;
            }
        }
        return $nbr;
    }

    /**
     * @Groups({"tenant"})
     */
    public function getEtat(): string
    {
        $etat = 'INACTIF';
        foreach ($this->contracts as $contract) {
            if ($contract->getEtat() === Contract::ETAT['ACTIF']) {
                $etat = 'ACTIF';
            }
        }
        foreach ($this->shorts as $short) {
            if ($short->getEtat() === ShortContract::ETAT['ACTIF']) {
                $etat = 'ACTIF';
            }
        }
        foreach ($this->groupedContracts as $contract) {
            if ($contract->getEtat() === GroupedContract::ETAT['ACTIF']) {
                $etat = 'ACTIF';
            }
        }

        if (count($this->contracts) === 0 && count($this->groupedContracts) === 0) {
            $etat = "AUCUN CONTRAT";
        }
        return $etat;
    }

    /**
     * @Groups({"tenant"})
     */
    function getIsDelete(): bool
    {
        return ($this->contracts->count() > 0 || $this->shorts->count() > 0 || $this->tickets->count() > 0 || $this->groupedContracts->count() > 0 ) ? false : true;
    }

    /**
     * @return Collection<int, ShortContract>
     */
    public function getShorts(): Collection
    {
        return $this->shorts;
    }

    public function addShort(ShortContract $short): self
    {
        if (!$this->shorts->contains($short)) {
            $this->shorts[] = $short;
            $short->setTenant($this);
        }

        return $this;
    }

    public function removeShort(ShortContract $short): self
    {
        if ($this->shorts->removeElement($short)) {
            // set the owning side to null (unless already changed)
            if ($short->getTenant() === $this) {
                $short->setTenant(null);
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
            $activity->setTenant($this);
        }

        return $this;
    }

    public function removeActivity(Activity $activity): self
    {
        if ($this->activities->removeElement($activity)) {
            // set the owning side to null (unless already changed)
            if ($activity->getTenant() === $this) {
                $activity->setTenant(null);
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

    public function getSecondTelephone(): ?string
    {
        return $this->second_telephone;
    }

    public function setSecondTelephone(?string $second_telephone): self
    {
        $this->second_telephone = $second_telephone;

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
     * @Groups({"tenant"})
     */
    function getRentals()
    {
        $rentals = [];
        $contracts = $this->contracts;
        $groupedContracts = $this->groupedContracts;
        if ($contracts && count($contracts) > 0) {
            foreach ($this->contracts as $key => $contract) {
                if($contract->getEtat() === Contract::ETAT['ACTIF']){
                    $libelle = "Porte N° ".$contract->getRental()->getLibelle();
                    array_push($rentals, $libelle);
                }
            }
        }
        if ($groupedContracts && count($groupedContracts) > 0) {
            foreach ($this->groupedContracts as $key => $contract) {
                if($contract->getEtat() === GroupedContract::ETAT['ACTIF']){
                    foreach ($contract->getRentals() as $rental) {
                        $libelle = "Porte N° ".$rental->getLibelle();
                        array_push($rentals, $libelle);
                    }
                }
            }
        }
        return $rentals;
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
            $this->wallet->setTenant(null);
        }

        // set the owning side of the relation if necessary
        if ($wallet !== null && $wallet->getTenant() !== $this) {
            $wallet->setTenant($this);
        }

        $this->wallet = $wallet;

        return $this;
    }

    /**
     * @return Collection<int, GroupedContract>
     */
    public function getGroupedContracts(): Collection
    {
        return $this->groupedContracts;
    }

    public function addGroupedContract(GroupedContract $groupedContract): self
    {
        if (!$this->groupedContracts->contains($groupedContract)) {
            $this->groupedContracts[] = $groupedContract;
            $groupedContract->setTenant($this);
        }

        return $this;
    }

    public function removeGroupedContract(GroupedContract $groupedContract): self
    {
        if ($this->groupedContracts->removeElement($groupedContract)) {
            // set the owning side to null (unless already changed)
            if ($groupedContract->getTenant() === $this) {
                $groupedContract->setTenant(null);
            }
        }

        return $this;
    }

    public function getArchive(): ?string
    {
        return $this->archive;
    }

    public function setArchive(?string $archive): self
    {
        $this->archive = $archive;

        return $this;
    }
}
