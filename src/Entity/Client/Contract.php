<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\SignedTrait;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\ContractRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=ContractRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Contract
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
     * @Groups({"house", "contract","inventory","dashboard"})
     */
    private $id;

    /**
     * Contrat de bail habitation => HABITATION, Contract de bail commercial => COMMERCIAL
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "contract", "inventory", "rent", "payment", "dashboard", "notice"})
     * @Searchable()
     */
    private $type = Contract::TYPE['HABITATION'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"contract","dashboard"})
     */
    private $periodicite = Contract::PERIODICITE['MENSUEL'];

    /**
     * Le champs indique a qui la caution doit etre reverser
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"contract","dashboard"})
     */
    private $cautionReverser = Contract::CAUTION['AGENCE'];

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"house", "contract","dashboard"})
     */
    private $moratoire = false;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"house", "contract","dashboard"})
     */
    private $nbrMoratoire = 0;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"contract","dashboard"})
     */
    private $renouveler = false;

    /**
     * @ORM\Column(type="float")
     * @Groups({"house", "contract","inventory","rent","dashboard", "notice"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"house", "contract", "rent","invoice","dashboard", "rental", "notice"})
     */
    private $loyer = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"house", "contract", "rent","invoice","dashboard", "rental", "notice"})
     */
    private $charge = 0;

    /**
     * Equivaut au montant du total du loyer (Loyer + charge)
     * @ORM\Column(type="float")
     * @Groups({"house", "contract", "rent", "invoice","dashboard", "rental", "notice"})
     */
    private $loyerCharge = 0;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"house", "contract", "dashboard", "terminate"})
     */
    private $moisCaution = 0;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"house", "contract", "dashboard", "terminate"})
     */
    private $moisAvance = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"house", "contract", "invoice", "dashboard", "terminate"})
     */
    private $caution = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"house", "contract", "invoice", "dashboard", "terminate"})
     */
    private $pasPorte = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"house", "contract", "invoice", "dashboard", "terminate"})
     */
    private $avance = 0;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"house", "contract", "rent", "dashboard"})
     */
    private $limite = 0;

    /**
     * @ORM\Column(type="string")
     * @Groups({"house", "contract", "invoice", "rent", "penality", "payment", "dashboard"})
     */
    private $etat = Contract::ETAT['INACTIF'];

    /**
     * @ORM\Column(type="string", options={"default" : "AVANT_CONSOMMATION"})
     * @Groups({"house", "contract", "invoice", "rent", "penality", "payment", "dashboard"})
     */
    private $modePaiement = Contract::MODE_PAIEMENT['AVANT_CONSOMMATION'];

    /**
     * @ORM\Column(type="date")
     * @Groups({"contract","dashboard"})
     */
    private $dateSign;

    /**
     * @ORM\Column(type="date")
     * @Groups({"contract", "dashboard"})
     */
    private $dateEntr;

    /**
     * @ORM\Column(type="date")
     * @Groups({"contract", "dashboard"})
     */
    private $dateFin;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"contract", "dashboard"})
     */
    private $dateF;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"contract", "dashboard"})
     */
    private $dateE;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"house", "contract", "rent", "penality","dashboard"})
     */
    private $prcRetard = 0;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"contract","dashboard"})
     */
    private $isSigned = false;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Tenant", inversedBy="contracts")
     * @ORM\JoinColumn(name="tenant", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"contract","inventory","rent", "invoice","penality", "payment","renew", "notice", "terminate", "repayment", "notice", "rental","renewPayment"})
     */
    private $tenant;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Rental", inversedBy="contracts")
     * @ORM\JoinColumn(name="rental", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"contract","inventory", "invoice", "rent", "penality", "payment", "renew", "notice", "terminate", "repayment", "tenant"})
     */
    private $rental;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Invoice", mappedBy="contract", cascade={"remove"})
     */
    private $invoices;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Rent", mappedBy="contract", cascade={"remove"})
     */
    private $rents;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Inventory", mappedBy="contract", cascade={"remove"})
     * @Groups({"contract"})
     */
    private $inventories;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="contracts")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Renew", mappedBy="contract", cascade={"remove"})
     */
    private $renews;

    /**
     * @ORM\OneToMany(targetEntity=Terminate::class, mappedBy="contract", cascade={"persist", "remove"})
     */
    private $terminates;

    /**
     * @ORM\OneToMany(targetEntity=Notice::class, mappedBy="contract", cascade={"remove"})
     */
    private $notices;

    /**
     * @ORM\OneToOne(targetEntity=Wallet::class, mappedBy="contract", cascade={"persist", "remove"})
     */
    private $wallet;

    /**
     * @ORM\Column(type="date", nullable=true)
     */
    private $dateEcheance;

    public function __construct()
    {
        $this->invoices = new ArrayCollection();
        $this->rents = new ArrayCollection();
        $this->inventories = new ArrayCollection();
        $this->renews = new ArrayCollection();
        $this->notices = new ArrayCollection();
        $this->terminates = new ArrayCollection();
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

    public function getCautionReverser(): ?string 
    {
        return $this->cautionReverser;
    }

    public function setCautionReverser(?string $cautionReverser): self
    {
        $this->cautionReverser = $cautionReverser;

        return $this;
    }

    public function getCaution(): ?int
    {
        return $this->caution;
    }

    public function setCaution(int $caution): self
    {
        $this->caution = $caution;

        return $this;
    }

    public function getAvance(): ?float
    {
        return $this->avance;
    }

    public function setAvance(float $avance): self
    {
        $this->avance = $avance;

        return $this;
    }

    public function getPasPorte(): ?float
    {
        return $this->pasPorte;
    }

    public function setPasPorte(float $pasPorte): self
    {
        $this->pasPorte = $pasPorte;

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

    public function getPrcRetard(): ?int
    {
        return $this->prcRetard;
    }

    public function setPrcRetard(int $prcRetard): self
    {
        $this->prcRetard = $prcRetard;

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

    public function getIsSigned(): ?bool
    {
        return $this->isSigned;
    }

    public function setIsSigned(bool $isSigned): self
    {
        $this->isSigned = $isSigned;

        return $this;
    }

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(float $montant): self
    {
        $this->montant = $montant;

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

    public function getLoyer(): ?float
    {
        return $this->loyer;
    }

    public function setLoyer(float $loyer): self
    {
        $this->loyer = $loyer;

        return $this;
    }

    public function getCharge(): ?float
    {
        return $this->charge;
    }

    public function setCharge(float $charge): self
    {
        $this->charge = $charge;

        return $this;
    }

    public function getLoyerCharge(): ?float
    {
        return $this->loyerCharge;
    }

    public function setLoyerCharge(float $loyerCharge): self
    {
        $this->loyerCharge = $loyerCharge;

        return $this;
    }

    /**
     * @return Invoice
     * @Groups({"contract", "terminate"})
     */
    public function getEntranceInvoice(): ?Invoice
    {
        return $this->getInvoices()->first() ? $this->getInvoices()->first() : null;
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


    public function getDateF(): ?\DateTimeInterface
    {
        return $this->dateF;
    }

    public function setDateF(\DateTimeInterface $dateF): self
    {
        $this->dateF = $dateF;

        return $this;
    }

    public function getDateE(): ?\DateTimeInterface
    {
        return $this->dateE;
    }

    public function setDateE(\DateTimeInterface $dateE): self
    {
        $this->dateE = $dateE;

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

    public function getRental(): ?Rental
    {
        return $this->rental;
    }

    public function setRental(?Rental $rental): self
    {
        $this->rental = $rental;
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
     * @return ArrayCollection
     */
    public function getInvoices()
    {
        return $this->invoices;
    }

    public function addInvoice(Invoice $invoice): self
    {
        if (!$this->invoices->contains($invoice)) {
            $this->invoices[] = $invoice;
            $invoice->setContract($this);
        }
        return $this;
    }

    public function removeInvoice(Invoice $invoice): self
    {
        if ($this->invoices->contains($invoice)) {
            $this->invoices->removeElement($invoice);
            // set the owning side to null (unless already changed)
            if ($invoice->getContract() === $this) {
                $invoice->setContract(null);
            }
        }
        return $this;
    }

    /**
     * @return ArrayCollection
     */
    public function getRents()
    {
        return $this->rents;
    }

    public function addRent(Rent $rent): self
    {
        if (!$this->rents->contains($rent)) {
            $this->invoices[] = $rent;
            $rent->setContract($this);
        }
        return $this;
    }

    public function removeRent(Rent $rent): self
    {
        if ($this->rents->contains($rent)) {
            $this->rents->removeElement($rent);
            // set the owning side to null (unless already changed)
            if ($rent->getContract() === $this) {
                $rent->setContract(null);
            }
        }
        return $this;
    }

    /**
     * @return ArrayCollection
     */
    public function getInventories()
    {
        return $this->inventories;
    }

    public function addInventory(Inventory $inventory): self
    {
        if (!$this->inventories->contains($inventory)) {
            $this->inventories[] = $inventory;
            $inventory->setContract($this);
        }
        return $this;
    }

    public function removeInventory(Inventory $inventory): self
    {
        if ($this->inventories->removeElement($inventory)) {
            // set the owning side to null (unless already changed)
            if ($inventory->getContract() === $this) {
                $inventory->setContract(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"contract"})
     */
    public function getSignedPath(): string
    {
        return '';
    }

    /**
     * @Groups({"contract", "invoice", "rent", "inventory", "penality", "renew", "payment", "terminate","renewPayment"})
     */
    public function getLibelle(): ?string
    {
        $libelle = "Contrat de la locative du bien " . $this->getRental()->getHouse()->getNom() . ' Porte N°' . $this->getRental()->getPorte();
        return $libelle;
    }

    /**
     * @Groups({"contract", "penality", "payment","renewPayment"})
     */
    public function getPeriode(): string
    {
        $periode = ($this->etat === Contract::ETAT['ACTIF']) ? "Fin d'écheance dans " . $this->getDateFin()->diff($this->getDateEntr())->format("%a") . " jours" : "Période non déterminé.";
        return $periode;
    }

    /**
     * @Groups({"contract", "rental"})
     */
    public function getDuree(): int
    {
        $duree = ($this->etat === Contract::ETAT['ACTIF']) ? (int)$this->getDateFin()->diff($this->getDateEntr())->format("%a") : 0;
        return $duree;
    }

    /**
     * @Groups({"contract"})
     */
    public function getStatut(): string
    {
        $etat = Contract::STATUT["INACTIF"];
        //INACTIF, EN COURS, EXPIRE, EN TERME
        if ($this->etat === Contract::ETAT["INACTIF"]) {
            $etat = Contract::STATUT["INACTIF"];
        } elseif ($this->etat === Contract::ETAT["ACTIF"] && $this->getDuree() > 0) {
            if ($this->getDuree() < 90) {
                $etat = Contract::STATUT["EN TERME"];
            } elseif ($this->getDuree() > 90) {
                $etat = Contract::STATUT["EN COURS"];
            }
        } elseif ($this->etat === Contract::ETAT["ACTIF"] && $this->getDuree() === 0) {
            $etat = Contract::STATUT["EXPIRE"];
        }
        return $etat;
    }

    /**
     * @Groups({"contract"})
     */
    public function getImpaye(): float
    {
        $impaye = 0;
        if ($this->getEtat() === Contract::ETAT['ACTIF']) {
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
        } else if ($this->getEtat() === Contract::ETAT['RESILIE']) {
            $impaye += $this->getTerminate() ? $this->getTerminate()->getInvoice()->getImpaye() : 0;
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

    /**
     * @return Collection|Renew[]
     */
    public function getRenews(): Collection
    {
        return $this->renews;
    }

    public function addRenews(Renew $renews): self
    {
        if (!$this->renews->contains($renews)) {
            $this->renews[] = $renews;
            $renews->setContract($this);
        }

        return $this;
    }

    public function removeRenews(Renew $renews): self
    {
        if ($this->renews->removeElement($renews)) {
            // set the owning side to null (unless already changed)
            if ($renews->getContract() === $this) {
                $renews->setContract(null);
            }
        }

        return $this;
    }

    public function getMontantPenality(): ?float
    {
        return ($this->loyer * $this->prcRetard) / 100;
    }

    /**
     * @return Terminate
     */
    public function getTerminate()
    {
        return $this->terminates->count() > 0 ? $this->terminates->last() : null;
    }

    /**
     * @return ArrayCollection
     */
    public function getTerminates()
    {
        return $this->terminates;
    }

    public function addTerminate(Terminate $terminate): self
    {
        if (!$this->terminates->contains($terminate)) {
            $this->terminates[] = $terminate;
            $terminate->setContract($this);
        }
        return $this;
    }

    public function removeTerminate(Terminate $terminate): self
    {
        if ($this->terminates->removeElement($terminate)) {
            // set the owning side to null (unless already changed)
            if ($terminate->getContract() === $this) {
                $terminate->setContract($this);
            }
        }

        return $this;
    }

    /**
     * @Groups({"contract"})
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
     * @return Collection|Notice[]
     */
    public function getNotices(): Collection
    {
        return $this->notices;
    }

    public function addNotice(Notice $notice): self
    {
        if (!$this->notices->contains($notice)) {
            $this->notices[] = $notice;
            $notice->setContract($this);
        }

        return $this;
    }

    public function removeNotice(Notice $notice): self
    {
        if ($this->notices->removeElement($notice)) {
            // set the owning side to null (unless already changed)
            if ($notice->getContract() === $this) {
                $notice->setContract(null);
            }
        }

        return $this;
    }
    
    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'contrat/';
    }

    /**
     * @Groups({"house", "contract", "rent","invoice","dashboard", "rental"})
     */
    public function getCommission() {
        return $this->rental ? ($this->rental->getHouse()->getMandate() ? $this->rental->getHouse()->getMandate()->getCommission() : 0) : 0;
    }

    /**
     * @Groups({"contract"})
     */
    public function getLastRent() {
        return count($this->rents) > 0 && $this->rents->last() ? $this->rents->last() : null;
    }

    public function getWallet(): ?Wallet
    {
        return $this->wallet;
    }

    public function setWallet(?Wallet $wallet): self
    {
        // unset the owning side of the relation if necessary
        if ($wallet === null && $this->wallet !== null) {
            $this->wallet->setContract(null);
        }

        // set the owning side of the relation if necessary
        if ($wallet !== null && $wallet->getContract() !== $this) {
            $wallet->setContract($this);
        }

        $this->wallet = $wallet;

        return $this;
    }

    public function getDateEcheance(): ?\DateTimeInterface
    {
        return $this->dateEcheance;
    }

    public function setDateEcheance(?\DateTimeInterface $dateEcheance): self
    {
        $this->dateEcheance = $dateEcheance;

        return $this;
    }

    /**
     * @Groups({"house", "contract", "rent","invoice","rental","tenant"})
     */
    function getSearchableTitle(): string
    {
        $title = $this->type . ' ' . $this->rental->getLibelle();
        return $title;
    }

    /**
     * @Groups({"house", "contract", "rent","invoice","rental","tenant"})
     */
    function getSearchableDetail(): string
    {
        return $this->tenant->getCivilite() . ' ' . $this->tenant->getNom();
    }
}
