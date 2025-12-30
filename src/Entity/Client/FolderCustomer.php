<?php

namespace App\Entity\Client;

use App\Utils\Constants;
use App\Traits\PhotoTrait;
use App\Entity\Admin\User;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\Mutate;
use App\Traits\UserObjectTrait;
use App\Entity\Client\Customer;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\OptionFolder;
use App\Entity\Client\InvoiceFolder;
use App\Entity\Client\EcheanceFolder;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use App\Repository\Client\FolderCustomerRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=FolderCustomerRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class FolderCustomer
{
    use QrCodeTrait;
    use PhotoTrait;
    use EntityTrait;
    use FolderTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'INVALIDE' => 'INVALIDE',
        'VALIDE' => 'VALIDE',
        'RESILIE' => 'RESILIE',
        'REJETE' => 'REJETE'
    ];
    const MUTATION = [
        'MUTER' => 'MUTER',
        'NON MUTER' => 'NON MUTER'
    ];
    const MOTIF = [
        'PROPRIETAIRE' => 'PROPRIETAIRE',
        'LOT' => 'LOT',
        'MAISON' => 'MAISON'
    ];
    const MODALITE = [
        'ECHEANCE' => 'ECHEANCE',
        'AVANCEMENT' => 'AVANCEMENT',
        'COMPTANT' => 'COMPTANT'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"folderC","mutate"})
     */
    private $id;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"folderC","mutate","lot", "lot:c"})
     */
    private $date;

    /**
     *  AUPRES D'UN PROPRIETAIRE => PROPRIETAIRE, LOTISSEMENT => LOT, PROMOTION => MAISON
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"folderC","mutate","terminateF", "home", "lot", "house", "customer"})
     */
    private $motif = FolderCustomer::MOTIF['PROPRIETAIRE'];

    /**
     * @ORM\Column(type="string", nullable=true)
     * @Groups({"folderC","mutate","terminateF", "home", "lot", "house", "customer"})
     */
    private $etat = FolderCustomer::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="string", nullable=true)
     * @Groups({"folderC","mutate", "customer"})
     */
    private $mutation = FolderCustomer::MUTATION['NON MUTER'];

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"folderC","mutate","terminateF","repayment", "home", "lot", "house", "customer"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"folderC","mutate", "home", "lot", "house", "customer"})
     */
    private $montantHt = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"folderC","mutate", "home", "lot", "house", "customer"})
     */
    private $montantTva = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"folderC","mutate", "home", "lot", "house", "customer"})
     */
    private $remise = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"folderC","invoiceF","mutate","terminateF", "home", "lot", "house", "customer"})
     */
    private $montantAvance = 0;

    /**
     * @ORM\Column(type="string", nullable=true)
     * @Groups({"folderC","mutate","terminateF", "house", "home", "lot", "customer"})
     */
    private $modalite = FolderCustomer::MODALITE['COMPTANT'];

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"folderC","mutate","invoiceF","terminateF","house","repayment", "home", "lot", "customer"})
     */
    private $montantFrais = 0;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"folderC","mutate","terminateF", "home", "lot", "house", "customer"})
     */
    private $nbrMois;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"folderC","mutate","terminateF", "house","repayment", "customer"})
     */
    private $montantBien = 0;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"folderC", "paymentC", "home", "lot", "house", "customer"})
     */
    private $isSigned = false;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Customer", inversedBy="folders")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     * @Groups({"folderC", "paymentC","invoiceF","mutate","terminateF","repayment", "home", "lot", "house", "customer"})
     */
    private $customer;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\User")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     * @Groups({"folderC", "paymentC", "home", "lot", "house", "customer"})
     */
    private $charge;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\OptionHouse", mappedBy="folder", cascade={"remove"})
     * @Groups({"folderC", "paymentC", "terminateF", "repayment", "customer"})
     */
    private $houses;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\EcheanceFolder", mappedBy="folder", cascade={"remove"})
     * @Groups({"folderC", "home", "lot", "house", "customer"})
     */
    private $echeances;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\AdvanceFolder", mappedBy="folder", cascade={"remove"})
     * @Groups({"folderC", "home", "lot", "house", "customer"})
     */
    private $advances;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\OptionFolder", mappedBy="folder", cascade={"remove"})
     * @Groups({"folderC", "mutate", "repayment", "customer"})
     */
    private $options;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Client\InvoiceFolder", mappedBy="folder", cascade={"persist", "remove"})
     * @Groups({"folderC", "dashboard", "house", "terminateF", "repayment", "home", "lot", "customer"})
     */
    private $invoice;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Client\Mutate", mappedBy="folder", cascade={"persist", "remove"})
     * @Groups({"folderC", "dashboard", "house", "customer"})
     */
    private $mutate;

    /**
     * @ORM\OneToOne(targetEntity=FolderTerminate::class, mappedBy="folder", cascade={"persist", "remove"})
     */
    private $terminate;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Repayment", mappedBy="folder", cascade={"persist", "remove"})
     * @Groups({"folderC", "dashboard", "house", "customer"})
     */
    private $repayments;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="folders")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    public function __construct()
    {
        $this->houses = new ArrayCollection();
        $this->options = new ArrayCollection();
        $this->echeances = new ArrayCollection();
        $this->advances = new ArrayCollection();
        $this->repayments = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getMotif(): ?string
    {
        return $this->motif;
    }

    public function setMotif(?string $motif): self
    {
        $this->motif = $motif;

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

    public function getMutation(): ?string
    {
        return $this->mutation;
    }

    public function setMutation(?string $mutation): self
    {
        $this->mutation = $mutation;

        return $this;
    }

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(?float $montant): self
    {
        $this->montant = $montant;

        return $this;
    }

    public function getMontantAvance(): ?float
    {
        return $this->montantAvance;
    }

    public function setMontantAvance(?float $montantAvance): self
    {
        $this->montantAvance = $montantAvance;

        return $this;
    }

    public function getMontantHt(): ?float
    {
        return $this->montantHt;
    }

    public function setMontantHt(?float $montantHt): self
    {
        $this->montantHt = $montantHt;

        return $this;
    }

    public function getModalite(): ?string
    {
        return $this->modalite;
    }

    public function setModalite(?string $modalite): self
    {
        $this->modalite = $modalite;

        return $this;
    }

    public function getMontantFrais(): ?float
    {
        return $this->montantFrais;
    }

    public function setMontantFrais(?float $montantFrais): self
    {
        $this->montantFrais = $montantFrais;

        return $this;
    }

    public function getNbrMois(): ?int
    {
        return $this->nbrMois;
    }

    public function setNbrMois(?int $nbrMois): self
    {
        $this->nbrMois = $nbrMois;

        return $this;
    }

    public function getMontantBien(): ?float
    {
        return $this->montantBien;
    }

    public function setMontantBien(?float $montantBien): self
    {
        $this->montantBien = $montantBien;

        return $this;
    }

    public function getMontantTva(): ?float
    {
        return $this->montantTva;
    }

    public function setMontantTva(?float $montantTva): self
    {
        $this->montantTva = $montantTva;

        return $this;
    }

    public function getRemise(): ?float
    {
        return $this->remise;
    }

    public function setRemise(?float $remise): self
    {
        $this->remise = $remise;

        return $this;
    }

    public function getCustomer(): ?Customer
    {
        return $this->customer;
    }

    public function setCustomer(?Customer $customer): self
    {
        $this->customer = $customer;

        return $this;
    }

    public function getCharge(): ?User
    {
        return $this->charge;
    }

    public function setCharge(?User $charge): self
    {
        $this->charge = $charge;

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
     * @return Collection|OptionHouse[]
     */
    public function getHouses()
    {
        return $this->houses;
    }

    public function addHouse(OptionHouse $house): self
    {
        if (!$this->houses->contains($house)) {
            $this->houses[] = $house;
            $house->setFolder($this);
        }

        return $this;
    }

    public function removeHouse(OptionHouse $house): self
    {
        if ($this->houses->contains($house)) {
            $this->houses->removeElement($house);
            // set the owning side to null (unless already changed)
            if ($house->getFolder() === $this) {
                $house->setFolder(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|EcheanceFolder[]
     */
    public function getEcheances()
    {
        return $this->echeances;
    }

    public function addEcheance(EcheanceFolder $echeance): self
    {
        if (!$this->echeances->contains($echeance)) {
            $this->echeances[] = $echeance;
            $echeance->setFolder($this);
        }

        return $this;
    }

    public function removeEcheance(EcheanceFolder $echeance): self
    {
        if ($this->echeances->contains($echeance)) {
            $this->echeances->removeElement($echeance);
            // set the owning side to null (unless already changed)
            if ($echeance->getFolder() === $this) {
                $echeance->setFolder(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|AdvanceFolder[]
     */
    public function getAdvances()
    {
        return $this->advances;
    }

    public function addAdvance(AdvanceFolder $advance): self
    {
        if (!$this->advances->contains($advance)) {
            $this->advances[] = $advance;
            $advance->setFolder($this);
        }

        return $this;
    }

    public function removeAdvance(AdvanceFolder $advance): self
    {
        if ($this->advances->contains($advance)) {
            $this->advances->removeElement($advance);
            // set the owning side to null (unless already changed)
            if ($advance->getFolder() === $this) {
                $advance->setFolder(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|OptionFolder[]
     */
    public function getOptions()
    {
        return $this->options;
    }

    public function addOption(OptionFolder $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setFolder($this);
        }

        return $this;
    }

    public function removeOption(OptionFolder $option): self
    {
        if ($this->options->contains($option)) {
            $this->options->removeElement($option);
            // set the owning side to null (unless already changed)
            if ($option->getFolder() === $this) {
                $option->setFolder(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"folderC","invoiceF", "paymentC", "house", "mutate","terminateF","repayment","lot", "lot:c"})
     */
    public function getLibelle(): ?string
    {
        return "Dossier N° " . $this->code;
    }

    public function getInvoice(): ?InvoiceFolder
    {
        return $this->invoice;
    }

    public function setInvoice(?InvoiceFolder $invoice): self
    {
        // unset the owning side of the relation if necessary
        if ($invoice === null && $this->invoice !== null) {
            $this->invoice->setFolder(null);
        }
        // set the owning side of the relation if necessary
        if ($invoice !== null && $invoice->getFolder() !== $this) {
            $invoice->setFolder($this);
        }
        $this->invoice = $invoice;
        return $this;
    }

    public function getMutate(): ?Mutate
    {
        return $this->mutate;
    }

    public function setMutate(?Mutate $mutate): self
    {
        // unset the owning side of the relation if necessary
        if ($mutate === null && $this->mutate !== null) {
            $this->mutate->setFolder(null);
        }
        // set the owning side of the relation if necessary
        if ($mutate !== null && $mutate->getFolder() !== $this) {
            $mutate->setFolder($this);
        }
        $this->mutate = $mutate;
        return $this;
    }

    public function getTerminate(): ?FolderTerminate
    {
        return $this->terminate;
    }

    public function setTerminate(FolderTerminate $terminate): self
    {
        // set the owning side of the relation if necessary
        if ($terminate->getFolder() !== $this) {
            $terminate->setFolder($this);
        }
        $this->terminate = $terminate;
        return $this;
    }

    /**
     * @Groups({"house", "folderC","repayment"})
     */
    public function getFrais(): ?float
    {
        $montant = 0;
        foreach ($this->getOptions() as $opt) {
            $montant += $opt->getTotal();
        }
        return $montant + $this->getMontantFrais();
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
            $repayment->setFolder($this);
        }

        return $this;
    }

    public function removeRepayment(Repayment $repayment): self
    {
        if ($this->repayments->removeElement($repayment)) {
            // set the owning side to null (unless already changed)
            if ($repayment->getFolder() === $this) {
                $repayment->setFolder(null);
            }
        }

        return $this;
    }

    /**
     * LE POURCENTAGE D'UNE LIGNE D'OPTIONS ECHEANCIER
     * @Groups({"folderC","echeance"})
     */
    public function getPrc(): float
    {
        $prc = 0;
        if (count($this->echeances) > 0) {
            $echeance = $this->echeances->last() ? $this->echeances->last() : null;
            $prc = ($echeance->getMontant() * 100) / (count($this->echeances) * $echeance->getMontant());
        }
        return $prc;
    }

    /**
     * Pourcentage de l'état d'avancement
     * @Groups({"folderC","advance","home","lot","house"})
     */
    public function getPrcEtatA()
    {
        $prc = 0;
        if (count($this->advances) > 0) {
            foreach ($this->advances as $advance) {
                if ($advance->getEtat() === AdvanceFolder::ETAT['PAYE'])
                    $prc += $advance->getPrc();
            }
        }
        return $prc;
    }

    /**
     * Pourcentage de l'echeancier
     * @Groups({"folderC","echeancier","home","lot","house"})
     */
    public function getPrcEcheancier()
    {
        $prc = 0;
        if (count($this->echeances) > 0) {
            foreach ($this->echeances as $echeancier) {
                if ($echeancier->getEtat() === EcheanceFolder::ETAT['PAYE'])
                    $prc += $this->getPrc();
            }
        }
        return $prc;
    }

    public function getProjet(): ?string
    {
        $i = 0;
        $projet = null;
        $nbr = count($this->houses);
        if ($this->motif === FolderCustomer::MOTIF['PROPRIETAIRE']) {
            foreach ($this->houses as $option) {
                $i++;
                $projet .= $option->getHouse()->getNom() . Constants::END($i, $nbr);
            }
        } elseif ($this->motif === FolderCustomer::MOTIF['LOT']) {
            foreach ($this->houses as $option) {
                $i++;
                $projet .= $option->getLot() && $option->getLot()->getIslet() && $option->getLot()->getIslet()->getSubdivision() ? $option->getLot()->getIslet()->getSubdivision()->getNom() . Constants::END($i, $nbr) : null;
            }
        } elseif ($this->motif === FolderCustomer::MOTIF['MAISON']) {
            foreach ($this->houses as $option) {
                $i++;
                $projet .= $option->getHome()->getPromotion()->getLibelle() . Constants::END($i, $nbr);
            }
        }
        return $projet;
    }

    public function getLot(): ?string
    {
        $i = 0;
        $libelle = null;
        $nbr = count($this->houses);
        if ($this->motif === FolderCustomer::MOTIF['PROPRIETAIRE']) {
            foreach ($this->houses as $option) {
                $i++;
                // $libelle .= "Lot N°" . $option->getHouse()->getLot() . Constants::END($i, $nbr);
                $libelle .= $option->getHouse()->getCode();
            }
        } elseif ($this->motif === FolderCustomer::MOTIF['LOT']) {
            foreach ($this->houses as $option) {
                $i++;
                // $libelle .= "Lot N°" . ($option->getLot() && $option->getLot()->getNumero() ? $option->getLot()->getNumero() . Constants::END($i, $nbr) : null);
                $libelle .= $option->getLot() && $option->getLot()->getCode() ? $option->getLot()->getCode()  : null;
            }
        } elseif ($this->motif === FolderCustomer::MOTIF['MAISON']) {
            foreach ($this->houses as $option) {
                $i++;
                // $libelle .= "Lot N°" . $option->getHome()->getLot() . Constants::END($i, $nbr);
                $libelle .= $option->getHome()->getCode();
            }
        }
        return $libelle;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'dossier/';
    }

    public function getIsSousPromotion(): bool
    {
        $trueOrFalse = false;
        $houses = $this->houses;
        if ($houses && count($houses) > 0) {
            foreach ($this->houses as $option) {
                $home = $option->getHome();
                if ($home) {
                    $promotion = $home->getPromotion();
                    if ($promotion) {
                        $hasParent = $promotion->getParent();
                        if ($hasParent) {
                            $trueOrFalse = true;
                            return $trueOrFalse;
                        }
                    }
                }
            }
        }
        return $trueOrFalse;
    }

    public function getSousPromotion(): ?string
    {
        $i = 0;
        $sousPromotion = null;
        $nbr = count($this->houses);
        if ($this->motif === FolderCustomer::MOTIF['MAISON']) {
            foreach ($this->houses as $option) {
                $i++;
                $hasParent = $option->getHome()->getPromotion()->getParent();
                if ($hasParent) {
                    $sousPromotion .= $option->getHome()->getPromotion()->getLibelle() . Constants::END($i, $nbr);
                }
            }
        }
        return $sousPromotion ? $sousPromotion : 'N/A';
    }
}
