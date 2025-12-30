<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\SignedTrait;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\House;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\MandateRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=MandateRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Mandate
{
    use QrCodeTrait;
    use PhotoTrait;
    use EntityTrait;
    use SignedTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const TYPE = [
        'VENTE' => 'VENTE',
        'LOCATION' => 'LOCATION'
    ];
    const ETAT = [
        'INVALIDE' => 'INVALIDE',
        'VALIDE' => 'VALIDE',
        'RESILIE' => 'RESILIE',
        'REJETE' => 'REJETE'
    ];
    const TAXE = [
        'TAXES' => 'TAXES', //APRES TOUTES LES TAXES
        'LOYERS' => 'LOYERS', //SUR LE TOTAL DES LOYERS
        'OUI' => 'OUI', // TAXE SUR COMMISIION
        'NON' => 'NON', //PAS DE TA SUR COMMISIION
    ];
    const YES_OR_NO = [
        'OUI' => 'OUI', //APRES TOUTES LES TAXES
        'NON' => 'NON', //SUR LE TOTAL DES LOYERS
    ];
    const AGENCE_OR_OWNER = [
        'AGENCE' => 'AGENCE', 
        'PROPRIETAIRE' => 'PROPRIETAIRE'
    ];
    const TVA = [
        'NON' => 'NON', 
        'AGENCE' => 'AGENCE', 
        'PROPRIETAIRE' => 'PROPRIETAIRE'
    ];
    const VERSE = [
        'TOTALITE' => 'TOTALITE', //COMMISSION RETIRE AU PREMIER PAIEMENT
        'PRORATA' => 'PRORATA', //COMMISSION RETIRE AU PRORATA DES PAIEMENTS
    ];
    const FACTURATION = [
        'PRC' => 'PRC', //facturation par pourcentage
        'MTN' => 'MTN', //facturation par montant fixe
        'GRT_LOYER' => 'GRT_LOYER', //Garantie de loyer
    ];
    const PERIODICITE = [
        'JOURNALIER' => 'JOURNALIER',
        'MENSUEL' => 'MENSUEL',
        'TRIMESTRIEL' => 'TRIMESTRIEL',
        'SEMESTRIEL' => 'SEMESTRIEL',
        'ANNUEL' => 'ANNUEL'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"mandate", "house", "renewMandate", "dashboard", "repayment", "terminateM"})
     */
    private $type;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mandate", "house", "terminateM"})
     */
    private $etat = Mandate::ETAT['INVALIDE'];

    /**
     * LA VARIABLE TAXE DESIGNE SI L IMPOT FONCIER EST AU CHARGE DE L AGENCE OU AU PROPRIETAIRE
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mandate", "house", "terminateM"})
     */
    private $taxe;

    /**
     * DATE LIMITE POUR TIRER LE REVERSEMENT
     * @ORM\Column(type="integer")
     * @Groups({"mandate", "house", "terminateM"})
     */
    private $limiteR = 0;

    /**
     * TYPE DE FACTURATION DE LA COMMISSION SOI EN MONTANT FIXE OU EN POURCENTAGE
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mandate", "house", "terminateM"})
     */
    private $facturation = Mandate::FACTURATION['PRC'];

    /**
     * PERIODICITE DE FACTURATION L'IMPOT FONCIER (MENSUEL - TRIMESTRTIELLE - ANNUEL- SEMESTRIELLE)
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mandate", "house", "terminateM"})
     */
    private $periodicite = Mandate::PERIODICITE['MENSUEL'];

    /**
     * PERIODICITE DE FACTURATION DU REVERSEMENT
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mandate", "house", "terminateM"})
     */
    private $periodiciteR = Mandate::PERIODICITE['MENSUEL'];

    /**
     * CETTE VARIABLE DESIGNE SI UNE TVA EST APPLIQUE SUR LA COMMISSION
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mandate", "terminateM"})
     */
    private $taxeCommission  = Mandate::YES_OR_NO['OUI'];


    /**
     * LES CHARRGES SONT ELLES REVERSER AU PROPRIETAIRE OU A L AGNECE
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mandate", "terminateM"})
     */
    private $charge;

    /**
     * En cas de garantie de loyer, la partie charge est la difference entre le loyer et la garantie de loyer plus la commission de l'agence
     * LES CHARRGES SONT ELLES REVERSER AU PROPRIETAIRE OU A L AGNECE
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mandate", "terminateM"})
     */
    private $partCharge = 0;

    /**
     * LA TVA SUR COMMISSION EST A LA CHARGE DE L AGENCE OU DU PROPRIETAIRE
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mandate", "terminateM"})
     */
    private $tvaCommissionCharge;

    /**
     * LA VALEUR DE LA GARANTIE DE LOYER
     * @ORM\Column(type="float")
     * @Groups({"folderC","mandate", "house","repayment", "terminateM", "terminateM"})
     */
    private $montantGarantie = 0;

    /**
     * LA VALEUR DE LA GARANTIE DE LOYER
     * @ORM\Column(type="float")
     * @Groups({"folderC","mandate", "house","repayment", "terminateM", "terminateM"})
     */
    private $commission = 0;

    /**
     * DATE DE SIGNATURE DU MANDAT
     * @ORM\Column(type="date", length=255, nullable=true)
     * @Groups({"mandate", "terminateM"})
     */
    private $date;

    /**
     * DATE DE DEBUT DU MANDAT
     * @ORM\Column(type="date", length=255, nullable=true)
     * @Groups({"mandate", "terminateM"})
     */
    private $dateD;

    /**
     * DATE DE PRELEVEMENT DU MONTANT FIXE DE LA COMMISSION
     * @ORM\Column(type="integer", length=255, nullable=true)
     * @Groups({"mandate", "terminateM"})
     */
    private $dateP;

    /**
     * DATE DE FIN DU MANDAT
     * @ORM\Column(type="date", length=255, nullable=true)
     * @Groups({"mandate", "terminateM"})
     */
    private $dateF;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"folderC","mandate", "house","repayment", "terminateM"})
     */
    private $valeur = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"folderC","mandate", "dashboard", "house","repayment", "terminateM"})
     */
    private $montantCom = 0;

    /**
     * Pourcentage de la commission sur l impot foncier
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"folderC","mandate", "dashboard", "house","repayment", "terminateM"})
     */
    private $prcCommFoncier = 0;
    
    /**
    * RENOUVELLEMENT TACITE DU MANDAT true OU false
    * @ORM\Column(type="boolean")
    * @Groups({"mandate", "terminateM"})
    */
   private $tacite = false;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"folderC","mandate", "dashboard", "house","repayment", "terminateM"})
     */
    private $isSigned = false;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mandate", "terminateM"})
     */
    private $opportunite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mandate", "terminateM"})
     */
    private $intermediaire;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mandate", "terminateM"})
     */
    private $contactInter;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $tva;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mandate", "house","repayment", "folderC", "terminateM"})
     */
    private $verseCom;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Client\House", mappedBy="mandate")
     * @ORM\JoinColumn(name="house", referencedColumnName="id", onDelete="CASCADE")
     * @Groups({"mandate","renewMandate", "terminateM"})
     */
    private $house;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\RenewMandate", mappedBy="mandate", orphanRemoval=true)
     * @Groups({"mandate"})
     */
    private $renews;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="mandates")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"mandate"})
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=TerminateMandate::class, mappedBy="mandate", orphanRemoval=true)
     */
    private $terminates;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCommission::class, mappedBy="mandate", orphanRemoval=true)
     */
    private $invoice;

    /**
     * @ORM\OneToMany(targetEntity=YearImpotFoncier::class, mappedBy="mandat")
     * @Groups({"mandate"})
     */
    private $yearImpotfonciers;

    public function __construct()
    {
        $this->renews = new ArrayCollection();
        $this->terminates = new ArrayCollection();
        $this->invoice = new ArrayCollection();
        $this->yearImpotfonciers = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getOpportunite(): ?string
    {
        return $this->opportunite;
    }

    public function setOpportunite(string $opportunite): self
    {
        $this->opportunite = $opportunite;

        return $this;
    }

    public function getIntermediaire(): ?string
    {
        return $this->intermediaire;
    }

    public function setIntermediaire(?string $intermediaire): self
    {
        $this->intermediaire = $intermediaire;
        if (!empty($intermediaire)) {
            $this->opportunite = 'INDIRECT';
        } else {
            $this->opportunite = 'DIRECT';
        }

        return $this;
    }

    public function getContactInter(): ?string
    {
        return $this->contactInter;
    }

    public function setContactInter(?string $contactInter): self
    {
        $this->contactInter = $contactInter;

        return $this;
    }

    public function getTaxe(): ?string
    {
        return $this->taxe;
    }

    public function setTaxe(?string $taxe): self
    {
        $this->taxe = $taxe;

        return $this;
    }

    public function getLimiteR(): ?int
    {
        return $this->limiteR;
    }

    public function setLimiteR(int $limiteR): self
    {
        $this->limiteR = $limiteR;

        return $this;
    }

    public function getTva(): ?string
    {
        return $this->tva;
    }

    public function setTva(?string $tva): self
    {
        $this->tva = $tva;

        return $this;
    }

    public function getFacturation(): ?string
    {
        return $this->facturation;
    }

    public function setFacturation(?string $facturation): self
    {
        $this->facturation = $facturation;

        return $this;
    }

    public function getPeriodicite(): ?string
    {
        return $this->periodicite;
    }

    public function setPeriodicite(?string $periodicite): self
    {
        $this->periodicite = $periodicite;

        return $this;
    }

    public function getPeriodiciteR(): ?string
    {
        return $this->periodiciteR;
    }

    public function setPeriodiciteR(?string $periodiciteR): self
    {
        $this->periodiciteR = $periodiciteR;

        return $this;
    }

    public function getTaxeCommission(): ?string
    {
        return $this->taxeCommission;
    }

    public function setTaxeCommission(?string $taxeCommission): self
    {
        $this->taxeCommission = $taxeCommission;

        return $this;
    }

    public function getTacite(): ?bool
    {
        return $this->tacite;
    }

    public function setTacite(?bool $tacite): self
    {
        $this->tacite = $tacite;

        return $this;
    }

    public function getCharge(): ?string 
    {
        return $this->charge;
    }

    public function setCharge(?string $charge): self
    {
        $this->charge = $charge;

        return $this;
    }

    public function getPartCharge(): ?float
    {
        return $this->partCharge;
    }

    public function setPartCharge(?float $partCharge): self
    {
        $this->partCharge = $partCharge;

        return $this;
    }

    public function getTvaCommissionCharge(): ?string 
    {
        return $this->tvaCommissionCharge;
    }

    public function setTvaCommissionCharge(?string $tvaCommissionCharge): self
    {
        $this->tvaCommissionCharge = $tvaCommissionCharge;

        return $this;
    }


    public function getVerseCom(): ?string
    {
        return $this->verseCom;
    }

    public function setVerseCom(?string $verseCom): self
    {
        $this->verseCom = $verseCom;

        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(?\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getDateD(): ?\DateTimeInterface
    {
        return $this->dateD;
    }

    public function setDateD(?\DateTimeInterface $dateD): self
    {
        $this->dateD = $dateD;

        return $this;
    }

    public function getDateP(): ?int
    {
        return $this->dateP;
    }

    public function setDateP(?int $dateP): self
    {
        $this->dateP = $dateP;

        return $this;
    }

    public function getDateF(): ?\DateTimeInterface
    {
        return $this->dateF;
    }

    public function setDateF(?\DateTimeInterface $dateF): self
    {
        $this->dateF = $dateF;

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

    public function getCommission(): ?int
    {
        return $this->commission;
    }

    public function setCommission(int $commission): self
    {
        $this->commission = $commission;

        return $this;
    }

    public function getMontantGarantie(): ?float
    {
        return $this->montantGarantie;
    }

    public function setMontantGarantie(?float $montantGarantie): self
    {
        $this->montantGarantie = $montantGarantie;
        return $this;
    }

    public function getPrcCommFoncier(): ?int
    {
        return $this->prcCommFoncier;
    }

    public function setPrcCommFoncier(int $prcCommFoncier): self
    {
        $this->prcCommFoncier = $prcCommFoncier;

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

    public function getMontantCom(): ?float
    {
        $montant = 0;
        if ($this->type === 'VENTE') {
            $montant = $this->montantCom;
        } else if ($this->type === 'LOCATION') {
            if ($this->facturation === 'MTN' || $this->facturation === 'GRT_LOYER') {
                $montant = $this->commission;
            }else{
                $montant = ($this->house->getValeurLocatives() * $this->commission) / 100;
            }
        }
        return $montant;
    }

    public function setMontantCom(?float $montantCom): self
    {
        $this->montantCom = $montantCom;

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

    public function getHouse(): ?House
    {
        return $this->house;
    }

    public function setHouse(?House $house): self
    {
        // unset the owning side of the relation if necessary
        if ($house === null && $this->house !== null) {
            $this->house->setMandate(null);
        }

        // set the owning side of the relation if necessary
        if ($house !== null && $house->getMandate() !== $this) {
            $house->setMandate($this);
        }

        $this->house = $house;

        return $this;
    }

    /**
     * @return mixed
     */
    public function getEtat()
    {
        return $this->etat;
    }

    public function setEtat($etat)
    {
        $this->etat = $etat;
        return $this;
    }

    /**
     * @Groups({"mandate","renewMandate", "terminateM"})
     */
    public function getLibelle(): ?string
    {
        $libelle = "Mandat du bien " . $this->getHouse()->getNom();
        return $libelle;
    }

    /**
     * @return Collection|RenewMandate[]
     */
    public function getRenews(): Collection
    {
        return $this->renews;
    }

    public function addRenew(RenewMandate $renew): self
    {
        if (!$this->renews->contains($renew)) {
            $this->renews[] = $renew;
            $renew->setMandate($this);
        }
        return $this;
    }

    public function removeRenew(RenewMandate $renew): self
    {
        if ($this->renews->removeElement($renew)) {
            // set the owning side to null (unless already changed)
            if ($renew->getMandate() === $this) {
                $renew->setMandate(null);
            }
        }

        return $this;
    }

    public function addRenews(RenewMandate $renews): self
    {
        if (!$this->renews->contains($renews)) {
            $this->renews[] = $renews;
            $renews->setMandate($this);
        }

        return $this;
    }

    public function removeRenews(RenewMandate $renews): self
    {
        if ($this->renews->removeElement($renews)) {
            // set the owning side to null (unless already changed)
            if ($renews->getMandate() === $this) {
                $renews->setMandate(null);
            }
        }

        return $this;
    }

    public function getFolderPath(): string
    {
        return '';
    }

    /**
     * @Groups({"contract"})
     */
    public function getSignedPath(): string
    {
        return '';
    }

    /**
     * @return Collection<int, TerminateMandate>
     */
    public function getTerminates(): Collection
    {
        return $this->terminates;
    }

    public function addTerminate(TerminateMandate $terminate): self
    {
        if (!$this->terminates->contains($terminate)) {
            $this->terminates[] = $terminate;
            $terminate->setMandate($this);
        }

        return $this;
    }

    public function removeTerminate(TerminateMandate $terminate): self
    {
        if ($this->terminates->removeElement($terminate)) {
            // set the owning side to null (unless already changed)
            if ($terminate->getMandate() === $this) {
                $terminate->setMandate(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, InvoiceCommission>
     */
    public function getInvoice(): Collection
    {
        return $this->invoice;
    }

    public function addInvoice(InvoiceCommission $invoice): self
    {
        if (!$this->invoice->contains($invoice)) {
            $this->invoice[] = $invoice;
            $invoice->setMandate($this);
        }

        return $this;
    }

    public function removeInvoice(InvoiceCommission $invoice): self
    {
        if ($this->invoice->removeElement($invoice)) {
            // set the owning side to null (unless already changed)
            if ($invoice->getMandate() === $this) {
                $invoice->setMandate(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, YearImpotFoncier>
     */
    public function getYearImpotfonciers(): Collection
    {
        return $this->yearImpotfonciers;
    }

    public function addYearImpotfoncier(YearImpotFoncier $yearImpotfoncier): self
    {
        if (!$this->yearImpotfonciers->contains($yearImpotfoncier)) {
            $this->yearImpotfonciers[] = $yearImpotfoncier;
            $yearImpotfoncier->setMandat($this);
        }

        return $this;
    }

    public function removeYearImpotfoncier(YearImpotFoncier $yearImpotfoncier): self
    {
        if ($this->yearImpotfonciers->removeElement($yearImpotfoncier)) {
            // set the owning side to null (unless already changed)
            if ($yearImpotfoncier->getMandat() === $this) {
                $yearImpotfoncier->setMandat(null);
            }
        }

        return $this;
    }
}
