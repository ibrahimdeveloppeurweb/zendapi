<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Repository\Client\GroupedContractRepository;
use App\Traits\EntityTrait;
use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\SearchableTrait;
use App\Traits\SignedTrait;
use App\Traits\UserObjectTrait;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Annotation\Searchable;

/**
 * @ORM\Entity(repositoryClass=GroupedContractRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class GroupedContract
{
    use PhotoTrait;
    use SignedTrait;
    use QrCodeTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const STATUT = [
        'INACTIF' => 'INACTIF',
        'EN COURS' => 'EN COURS',
        'EN TERME' => 'EN TERME',
        'EXPIRE' => 'EXPIRE'
    ];
    const ETAT = [
        'INACTIF' => 'INACTIF',
        'ACTIF' => 'ACTIF',
        'RESILIE' => 'RESILIE',
        'REJETE' => 'REJETE'
    ];
    const TYPE = [
        'HABITATION' => 'HABITATION',
        'COMMERCIAL' => 'COMMERCIAL'
    ];
    const CAUTION = [
        'AGENCE' => 'AGENCE',
        'PROPRIETAIRE' => 'PROPRIETAIRE'
    ];
    const PERIODICITE = [
        'JOURNALIER' => 'JOURNALIER',
        'MENSUEL' => 'MENSUEL',
        'TRIMESTRIEL' => 'TRIMESTRIEL',
        'SEMESTRIEL' => 'SEMESTRIEL',
        'ANNUEL' => 'ANNUEL'
    ];
    const MODE_PAIEMENT = [
        'AVANT_CONSOMMATION' => 'AVANT_CONSOMMATION',
        'APRES_CONSOMMATION' => 'APRES_CONSOMMATION'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "gcontract", "inventory", "rent", "payment", "dashboard", "notice"})
     * @Searchable()
     */
    private $type =  GroupedContract::TYPE['COMMERCIAL'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"gcontract","dashboard"})
     */
    private $periodicite = GroupedContract::PERIODICITE['MENSUEL']  ;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"gcontract","dashboard"})
     */
    private $cautionReverse = GroupedContract::CAUTION['AGENCE'];

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"house", "gcontract","dashboard"})
     */
    private $moratoire = false;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"house", "gcontract","dashboard"})
     */
    private $nbrMoratoire = 0;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"gcontract","dashboard"})
     */
    private $renouveler = false;

    /**
     * @ORM\Column(type="bigint")
     * @Groups({"house", "gcontract","inventory","rent","dashboard", "notice"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="bigint")
     * @Groups({"house", "gcontract", "rent","invoice","dashboard", "rental", "notice"})
     */
    private $loyer = 0;

    /**
     * @ORM\Column(type="bigint")
     * @Groups({"house", "gcontract", "rent","invoice","dashboard", "rental", "notice"})
     */
    private $charge = 0;

    /**
     * @ORM\Column(type="bigint")
     * @Groups({"house", "gcontract", "rent", "invoice","dashboard", "rental", "notice"})
     */
    private $loyerCharge = 0;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"house", "gcontract", "dashboard", "terminate"})
     */
    private $moisCaution = 0;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"house", "gcontract", "dashboard", "terminate"})
     */
    private $moisAvance = 0;

    /**
     * @ORM\Column(type="bigint")
     * @Groups({"house", "gcontract", "invoice", "dashboard", "terminate"})
     */
    private $caution = 0;

    /**
     * @ORM\Column(type="bigint")
     * @Groups({"house", "gcontract", "invoice", "dashboard", "terminate"})
     */
    private $pasPorte = 0;

    /**
     * @ORM\Column(type="bigint")
     * @Groups({"house", "gcontract", "invoice", "dashboard", "terminate"})
     */
    private $avance = 0;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"house", "gcontract", "rent", "dashboard"})
     */
    private $limite = 0;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "gcontract", "invoice", "rent", "penality", "payment", "dashboard"})
     */
    private $etat = GroupedContract::ETAT['INACTIF'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"gcontract","dashboard"})
     */
    private $modePaiement = GroupedContract::MODE_PAIEMENT['AVANT_CONSOMMATION'];

    /**
     * @ORM\Column(type="date")
     * @Groups({"gcontract", "dashboard"})
     */
    private $dateSign;

    /**
     * @ORM\Column(type="date")
     * @Groups({"gcontract", "dashboard"})
     */
    private $dateEntr;

    /**
     * @ORM\Column(type="date")
     * @Groups({"gcontract", "dashboard"})
     */
    private $dateFin;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"house", "gcontract", "rent", "penality","dashboard"})
     */
    private $prcRetard = 0;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"gcontract","dashboard"})
     */
    private $isSigned = false;

    /**
     * @ORM\ManyToOne(targetEntity=Tenant::class, inversedBy="groupedContracts")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"gcontract","inventory","rent", "invoice","penality", "payment","renew", "notice", "terminate", "repayment", "notice", "rental","renewPayment"})
     */
    private $tenant;

    /**
     * @ORM\OneToMany(targetEntity=Rental::class, mappedBy="groupedContract")
     * @Groups({"gcontract", "invoice", "rent", "payment"})
     */
    private $rentals;

    /**
     * @ORM\OneToMany(targetEntity=Invoice::class, mappedBy="groupedContract")
     */
    private $invoices;

    /**
     * @ORM\OneToMany(targetEntity=Rent::class, mappedBy="groupedContract")
     */
    private $rents;

    /**
     * @ORM\OneToMany(targetEntity=Inventory::class, mappedBy="groupedContract")
     * @Groups({"gcontract"})
     */
    private $inventories;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="groupedContracts")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=Renew::class, mappedBy="groupedContract")
     */
    private $renews;

    /**
     * @ORM\OneToMany(targetEntity=Terminate::class, mappedBy="groupedContract")
     */
    private $terminates;

    /**
     * @ORM\OneToMany(targetEntity=Notice::class, mappedBy="groupedContract")
     */
    private $notices;

    /**
     * @ORM\OneToOne(targetEntity=Wallet::class, inversedBy="groupedContract", cascade={"persist", "remove"})
     */
    private $wallet;

    /**
     * @ORM\Column(type="date")
     */
    private $dateEcheance;

    public function __construct()
    {
        $this->rentals = new ArrayCollection();
        $this->invoices = new ArrayCollection();
        $this->rents = new ArrayCollection();
        $this->inventories = new ArrayCollection();
        $this->renews = new ArrayCollection();
        $this->terminates = new ArrayCollection();
        $this->notices = new ArrayCollection();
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

    public function getPeriodicite(): ?string
    {
        return $this->periodicite;
    }

    public function setPeriodicite(string $periodicite): self
    {
        $this->periodicite = $periodicite;

        return $this;
    }

    public function getCautionReverse(): ?string
    {
        return $this->cautionReverse;
    }

    public function setCautionReverse(string $cautionReverse): self
    {
        $this->cautionReverse = $cautionReverse;

        return $this;
    }

    public function getMoratoire(): ?bool
    {
        return $this->moratoire;
    }

    public function setMoratoire(bool $moratoire): self
    {
        $this->moratoire = $moratoire;

        return $this;
    }

    public function getNbrMoratoire(): ?int
    {
        return $this->nbrMoratoire;
    }

    public function setNbrMoratoire(int $nbrMoratoire): self
    {
        $this->nbrMoratoire = $nbrMoratoire;

        return $this;
    }

    public function getRenouveler(): ?bool
    {
        return $this->renouveler;
    }

    public function setRenouveler(bool $renouveler): self
    {
        $this->renouveler = $renouveler;

        return $this;
    }

    public function getMontant(): ?string
    {
        return $this->montant;
    }

    public function setMontant(string $montant): self
    {
        $this->montant = $montant;

        return $this;
    }

    public function getLoyer(): ?string
    {
        return $this->loyer;
    }

    public function setLoyer(string $loyer): self
    {
        $this->loyer = $loyer;

        return $this;
    }

    public function getCharge(): ?string
    {
        return $this->charge;
    }

    public function setCharge(string $charge): self
    {
        $this->charge = $charge;

        return $this;
    }

    public function getLoyerCharge(): ?string
    {
        return $this->loyerCharge;
    }

    public function setLoyerCharge(string $loyerCharge): self
    {
        $this->loyerCharge = $loyerCharge;

        return $this;
    }

    public function getMoisCaution(): ?int
    {
        return $this->moisCaution;
    }

    public function setMoisCaution(int $moisCaution): self
    {
        $this->moisCaution = $moisCaution;

        return $this;
    }

    public function getMoisAvance(): ?int
    {
        return $this->moisAvance;
    }

    public function setMoisAvance(int $moisAvance): self
    {
        $this->moisAvance = $moisAvance;

        return $this;
    }

    public function getCaution(): ?string
    {
        return $this->caution;
    }

    public function setCaution(string $caution): self
    {
        $this->caution = $caution;

        return $this;
    }

    public function getPasPorte(): ?string
    {
        return $this->pasPorte;
    }

    public function setPasPorte(string $pasPorte): self
    {
        $this->pasPorte = $pasPorte;

        return $this;
    }

    public function getAvance(): ?string
    {
        return $this->avance;
    }

    public function setAvance(string $avance): self
    {
        $this->avance = $avance;

        return $this;
    }

    public function getLimite(): ?int
    {
        return $this->limite;
    }

    public function setLimite(int $limite): self
    {
        $this->limite = $limite;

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

    public function getModePaiement(): ?string
    {
        return $this->modePaiement;
    }

    public function setModePaiement(string $modePaiement): self
    {
        $this->modePaiement = $modePaiement;

        return $this;
    }

    public function getDateSign(): ?\DateTimeInterface
    {
        return $this->dateSign;
    }

    public function setDateSign(\DateTimeInterface $dateSign): self
    {
        $this->dateSign = $dateSign;

        return $this;
    }

    public function getDateEntr(): ?\DateTimeInterface
    {
        return $this->dateEntr;
    }

    public function setDateEntr(\DateTimeInterface $dateEntr): self
    {
        $this->dateEntr = $dateEntr;

        return $this;
    }

    public function getDateFin(): ?\DateTimeInterface
    {
        return $this->dateFin;
    }

    public function setDateFin(\DateTimeInterface $dateFin): self
    {
        $this->dateFin = $dateFin;

        return $this;
    }

    public function getPrcRetard(): ?string
    {
        return $this->prcRetard;
    }

    public function setPrcRetard(string $prcRetard): self
    {
        $this->prcRetard = $prcRetard;

        return $this;
    }

    public function getIsSigned(): ?bool
    {
        return $this->isSigned;
    }

    public function setIsSigned(bool $isSigned): self
    {
        $this->isSigned = $isSigned;

        return $this;
    }

    public function getTenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function setTenant(?Tenant $tenant): self
    {
        $this->tenant = $tenant;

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
            $rental->setGroupedContract($this);
        }

        return $this;
    }

    public function removeRental(Rental $rental): self
    {
        if ($this->rentals->removeElement($rental)) {
            // set the owning side to null (unless already changed)
            if ($rental->getGroupedContract() === $this) {
                $rental->setGroupedContract(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Invoice>
     */
    public function getInvoices(): Collection
    {
        return $this->invoices;
    }

    public function addInvoice(Invoice $invoice): self
    {
        if (!$this->invoices->contains($invoice)) {
            $this->invoices[] = $invoice;
            $invoice->setGroupedContract($this);
        }

        return $this;
    }

    public function removeInvoice(Invoice $invoice): self
    {
        if ($this->invoices->removeElement($invoice)) {
            // set the owning side to null (unless already changed)
            if ($invoice->getGroupedContract() === $this) {
                $invoice->setGroupedContract(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Rent>
     */
    public function getRents(): Collection
    {
        return $this->rents;
    }

    public function addRent(Rent $rent): self
    {
        if (!$this->rents->contains($rent)) {
            $this->rents[] = $rent;
            $rent->setGroupedContract($this);
        }

        return $this;
    }

    public function removeRent(Rent $rent): self
    {
        if ($this->rents->removeElement($rent)) {
            // set the owning side to null (unless already changed)
            if ($rent->getGroupedContract() === $this) {
                $rent->setGroupedContract(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Inventory>
     */
    public function getInventories(): Collection
    {
        return $this->inventories;
    }

    public function addInventory(Inventory $inventory): self
    {
        if (!$this->inventories->contains($inventory)) {
            $this->inventories[] = $inventory;
            $inventory->setGroupedContract($this);
        }

        return $this;
    }

    public function removeInventory(Inventory $inventory): self
    {
        if ($this->inventories->removeElement($inventory)) {
            // set the owning side to null (unless already changed)
            if ($inventory->getGroupedContract() === $this) {
                $inventory->setGroupedContract(null);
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

    /**
     * @return Collection<int, Renew>
     */
    public function getRenews(): Collection
    {
        return $this->renews;
    }

    public function addRenews(Renew $renews): self
    {
        if (!$this->renews->contains($renews)) {
            $this->renews[] = $renews;
            $renews->setGroupedContract($this);
        }

        return $this;
    }

    public function removeRenews(Renew $renews): self
    {
        if ($this->renews->removeElement($renews)) {
            // set the owning side to null (unless already changed)
            if ($renews->getGroupedContract() === $this) {
                $renews->setGroupedContract(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Terminate>
     */
    public function getTerminates(): Collection
    {
        return $this->terminates;
    }

    public function addTerminate(Terminate $terminate): self
    {
        if (!$this->terminates->contains($terminate)) {
            $this->terminates[] = $terminate;
            $terminate->setGroupedContract($this);
        }

        return $this;
    }

    public function removeTerminate(Terminate $terminate): self
    {
        if ($this->terminates->removeElement($terminate)) {
            // set the owning side to null (unless already changed)
            if ($terminate->getGroupedContract() === $this) {
                $terminate->setGroupedContract(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Notice>
     */
    public function getNotices(): Collection
    {
        return $this->notices;
    }

    public function addNotice(Notice $notice): self
    {
        if (!$this->notices->contains($notice)) {
            $this->notices[] = $notice;
            $notice->setGroupedContract($this);
        }

        return $this;
    }

    public function removeNotice(Notice $notice): self
    {
        if ($this->notices->removeElement($notice)) {
            // set the owning side to null (unless already changed)
            if ($notice->getGroupedContract() === $this) {
                $notice->setGroupedContract(null);
            }
        }

        return $this;
    }

    public function getWallet(): ?Wallet
    {
        return $this->wallet;
    }

    public function setWallet(?Wallet $wallet): self
    {
        $this->wallet = $wallet;

        return $this;
    }

    public function getDateEcheance(): ?\DateTimeInterface
    {
        return $this->dateEcheance;
    }

    public function setDateEcheance(\DateTimeInterface $dateEcheance): self
    {
        $this->dateEcheance = $dateEcheance;

        return $this;
    }

    /**
     * @Groups({"gcontract"})
     */
    public function getSignedPath(): string
    {
        return '';
    }

    /**
     * @Groups({"gcontract", "house", "rent","invoice","rental","tenant"})
     */
    function getSearchableTitle(): string
    {
        $title = 'Contrat groupé de type ' . $this->type;
        return $title;
    }

    /**
     * @Groups({"gcontract", "house", "rent","invoice","rental","tenant"})
     */
    function getSearchableDetail(): string
    {
        return $this->tenant->getCivilite() . ' ' . $this->tenant->getNom();
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'gcontrat/';
    }

    /**
     * @Groups({"gcontract", "invoice", "rent", "payment"})
     */
    public function getOwner() {
        $owner = null;
        if ($this->rentals && $this->rentals->count() > 0) {
            $rental = $this->rentals->first();
            $owner = $rental->getHouse()->getOwner();
        }
        return $owner;
    }

    /**
     * @Groups({"gcontract", "invoice", "rent", "payment"})
     */
    public function getHouse() {
        $house = null;
        if ($this->rentals && $this->rentals->count() > 0) {
            $rental = $this->rentals->first();
            $house = $rental->getHouse();
        }
        return $house;
    }

    /**
     * @return Invoice
     * @Groups({"gcontract", "terminate"})
     */
    public function getEntranceInvoice(): ?Invoice
    {
        return $this->getInvoices()->first() ? $this->getInvoices()->first() : null;
    }

    /**
     * @Groups({"gcontract"})
     */
    public function getEtatLieux()
    {
        $total = 0;
        $msg = '';
        $total = count($this->inventories);

        if ($total === 0  && $this->etat === "ACTIF" || $this->etat === "INACTIF")
            $msg = "Aucun état des lieux d'entrée";
        if ($total === 0 && $this->etat === "RESILIE")
            $msg = "Aucun état des lieux effectué";
        if ($total === 1 && $this->etat === "RESILIE")
            $msg = "Aucun état des lieux de sortie";
        return $msg;
    }

    /**
     * @Groups({"gcontract", "invoice", "rent", "inventory", "penality", "renew", "payment", "terminate","renewPayment"})
     */
    public function getLibelle(): ?string
    {
        $libelle = "Contrat du bien " . $this->rentals[0]->getHouse()->getNom();
        if ($this->rentals && count($this->rentals) > 0) {
            $portes = [];
            foreach ($this->rentals as $rental) {
                $portes[] = 'Porte N°' . $rental->getPorte();
            }
            $libelle .= ' ' . implode(' - ', $portes);
        }
        return $libelle;
    }

    /**
     * @Groups({"gcontract", "penality", "payment","renewPayment"})
     */
    public function getPeriode(): string
    {
        $periode = ($this->etat === Contract::ETAT['ACTIF']) ? "Fin d'écheance dans " . $this->getDateFin()->diff($this->getDateEntr())->format("%a") . " jours" : "Période non déterminé.";
        return $periode;
    }

    /**
     * @Groups({"gcontract", "rental"})
     */
    public function getDuree(): int
    {
        $duree = ($this->etat === GroupedContract::ETAT['ACTIF']) ? (int)$this->getDateFin()->diff($this->getDateEntr())->format("%a") : 0;
        return $duree;
    }

    /**
     * @Groups({"gcontract"})
     */
    public function getStatut(): string
    {
        $etat = GroupedContract::STATUT["INACTIF"];
        //INACTIF, EN COURS, EXPIRE, EN TERME
        if ($this->etat === GroupedContract::ETAT["INACTIF"]) {
            $etat = GroupedContract::STATUT["INACTIF"];
        } elseif ($this->etat === GroupedContract::ETAT["ACTIF"] && $this->getDuree() > 0) {
            if ($this->getDuree() < 90) {
                $etat = GroupedContract::STATUT["EN TERME"];
            } elseif ($this->getDuree() > 90) {
                $etat = GroupedContract::STATUT["EN COURS"];
            }
        } elseif ($this->etat === GroupedContract::ETAT["ACTIF"] && $this->getDuree() === 0) {
            $etat = GroupedContract::STATUT["EXPIRE"];
        }
        return $etat;
    }

    /**
     * @Groups({"gcontract"})
     */
    public function getImpaye(): float
    {
        $impaye = 0;
        if ($this->getEtat() === GroupedContract::ETAT['ACTIF']) {
            foreach ($this->getInvoices() as $invoice) {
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
                }
            }
        } else if ($this->getEtat() === GroupedContract::ETAT['RESILIE']) {
            // $impaye += $this->getTerminate() ? $this->getTerminate()->getInvoice()->getImpaye() : 0;
        }
        return $impaye;
    }

    /**
     * Nombre de mois a generer lors de la generation des loyer
     */
    public function getMonthGenerate()
    {
        $mois = 0;
        switch ($this->periodicite) {
            case "MENSUEL":
                $mois = 1;
                break;
            case "TRIMESTRIEL":
                $mois = 3;
                break;
            case "SEMESTRIEL":
                $mois = 6;
                break;
            case "ANNUEL":
                $mois = 12;
                break;
            default:
        }

        return $mois;
    }
}
