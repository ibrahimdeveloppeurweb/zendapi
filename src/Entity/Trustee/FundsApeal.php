<?php

namespace App\Entity\Trustee;

use App\Entity\Client\House;
use App\Entity\Client\OwnerCo;
use App\Entity\Client\Rental;
use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\User;
use App\Traits\EntityTrait;
use App\Entity\Client\Owner;
use App\Entity\Admin\Agency;
use App\Entity\Budget\Budget;

use App\Traits\UserObjectTrait;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use App\Repository\Trustee\FundsApealRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=FundsApealRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class FundsApeal
{
    use PhotoTrait;
    use EntityTrait;
    use QrCodeTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;

    const ETAT = [
        'ATTENTE' => 'ATTENTE',
        'EN COURS' => 'EN COURS',
        'PAYER' => 'PAYER',
        'IMPAYER' => 'IMPAYER'
    ];

    const TYPE = [
        'GENERAL' => 'GENERAL',
        'RESERVE' => 'RESERVE'
    ];

    /**
     * @ORM\Id 
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"funds-apeal", "owner", "funds-payment"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"funds-apeal","tantieme-type", "trustee", "load-category", "owner"})
     */
    private $type = FundsApeal::TYPE['GENERAL'];

    /**
     * @ORM\Column(type="float")
     * @Groups({"funds-apeal", "owner"})
     */
    private $quotePart = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"funds-apeal", "owner"})
     */
    private $montant = 0;

    /**
     * Montant Payé
     * @ORM\Column(type="float")
     * @Groups({"funds-apeal", "owner", "budget"})
     */
    private $payer = 0;

    /**
     * Montant restant
     * @ORM\Column(type="float")
     * @Groups({"funds-apeal", "owner"})
     */
    private $reste = 0;

    /**
     * Somme des Montants impayés
     * @ORM\Column(type="float")
     * @Groups({"funds-apeal", "owner"})
     */
    private $impayes = 0;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"funds-apeal", "owner"})
     */
    private $numLot;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"funds-apeal", "owner"})
     */
    private $numPorte;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"funds-apeal", "owner"})
     */
    private $etage;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"funds-apeal", "owner"})
     */
    private $periode;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"funds-apeal", "owner"})
     */
    private $annee;

    /**
     * @ORM\Column(type="date", length=255)
     * @Groups({"funds-apeal", "owner"})
     */
    private $dateD;

    /**
     * @ORM\Column(type="date", length=255)
     * @Groups({"funds-apeal", "owner"})
     */
    private $delai;

    /**
     * @ORM\Column(type="date", length=255)
     * @Groups({"funds-apeal", "owner"})
     */
    private $dateF;

    /**
     * @ORM\Column(type="date", length=255)
     * @Groups({"funds-apeal", "owner"})
     */
    private $date;

    /**
     * @ORM\Column(type="date", length=255, nullable=true)
     * @Groups({"funds-apeal", "owner"})
     */
    private $notifDate;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"funds-apeal", "owner"})
     */
    private $etat = FundsApeal::ETAT['ATTENTE'];

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"funds-apeal", "owner", "funds-payment"})
     */
    private $numReserve;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Owner", inversedBy="fundsApeals")
     * @Groups({"funds-apeal"})
     * @ORM\JoinColumn(nullable=true)
     */
    private $owner;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\House", inversedBy="fundsApeals")
     * @Groups({"funds-apeal"})
     * @ORM\JoinColumn(nullable=true)
     */
    private $house;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Rental", inversedBy="fundsApeals")
     * @Groups({"funds-apeal"})
     * @ORM\JoinColumn(nullable=true)
     */
    private $rental;

    /**
     * @ORM\OneToMany(targetEntity=OptionFundsApeal::class, mappedBy="fundsApeal")
     * @Groups({"funds-apeal"})
     */
    private $optionFundsApeals;

    /**
     * @ORM\OneToMany(targetEntity=FundsPayment::class, mappedBy="fundsApeal")
     * @Groups({"funds-apeal", "owner"})
     */
    private $fundsPayments;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Budget\Budget", inversedBy="fundsApeals")
     * @Groups({"funds-apeal"})
     */
    private $budget;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="fundsApeals")
     * @Groups({"funds-apeal"})
     */
    private $trustee;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="fundsApeals")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=OwnerCo::class, inversedBy="fundsApeals")
     * @Groups({"funds-apeal"})
     * @ORM\JoinColumn(nullable=true)
     */
    private $ownerCo;

    /**
     * @ORM\ManyToOne(targetEntity=HomeCo::class, inversedBy="fundsApeals")
     * @Groups({"funds-apeal"})
     * @ORM\JoinColumn(nullable=true)
     */
    private $homeCo;

   
    public function __construct()
    {
        $this->optionFundsApeals = new ArrayCollection();
        $this->fundsPayments = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(string $libelle): self
    {
        $this->libelle = $libelle;

        return $this;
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

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(float $montant): self
    {
        $this->montant = $montant;

        return $this;
    }

    public function getPayer(): ?float
    {
        return $this->payer;
    }

    public function setPayer(float $payer): self
    {
        $this->payer = $payer;

        return $this;
    }

    public function getReste(): ?float
    {
        return $this->reste;
    }

    public function setReste(float $reste): self
    {
        $this->reste = $reste;

        return $this;
    }

    public function getImpayes(): ?float
    {
        return $this->impayes;
    }

    public function setImpayes(float $impayes): self
    {
        $this->impayes = $impayes;

        return $this;
    }

    public function getPeriode(): ?string
    {
        return $this->periode;
    }

    public function setPeriode(?string $periode): self
    {
        $this->periode = $periode;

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

    /**
     * @return Collection<int, OptionFundsApeal>
     */
    public function getOptionFundsApeals(): Collection
    {
        return $this->optionFundsApeals;
    }

    public function addOptionFundsApeal(OptionFundsApeal $optionFundsApeal): self
    {
        if (!$this->optionFundsApeals->contains($optionFundsApeal)) {
            $this->optionFundsApeals[] = $optionFundsApeal;
            $optionFundsApeal->setFundsApeal($this);
        }

        return $this;
    }

    public function removeOptionFundsApeal(OptionFundsApeal $optionFundsApeal): self
    {
        if ($this->optionFundsApeals->removeElement($optionFundsApeal)) {
            // set the owning side to null (unless already changed)
            if ($optionFundsApeal->getFundsApeal() === $this) {
                $optionFundsApeal->setFundsApeal(null);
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

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(?Agency $agency): self
    {
        $this->agency = $agency;

        return $this;
    }

    public function getAnnee(): ?int
    {
        return $this->annee;
    }

    public function setAnnee(?int $annee): self
    {
        $this->annee = $annee;

        return $this;
    }

    public function getOwner(): ?Owner
    {
        return $this->owner;
    }

    public function setOwner(?Owner $owner): self
    {
        $this->owner = $owner;

        return $this;
    }

    public function getNumLot(): ?string
    {
        return $this->numLot;
    }

    public function setNumLot(?string $numLot): self
    {
        $this->numLot = $numLot;

        return $this;
    }

    public function getNumPorte(): ?string
    {
        return $this->numPorte;
    }

    public function setNumPorte(?string $numPorte): self
    {
        $this->numPorte = $numPorte;

        return $this;
    }

    public function getEtage(): ?string
    {
        return $this->etage;
    }

    public function setEtage(?string $etage): self
    {
        $this->etage = $etage;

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
            $fundsPayment->setFundsApeal($this);
        }

        return $this;
    }

    public function removeFundsPayment(FundsPayment $fundsPayment): self
    {
        if ($this->fundsPayments->removeElement($fundsPayment)) {
            // set the owning side to null (unless already changed)
            if ($fundsPayment->getFundsApeal() === $this) {
                $fundsPayment->setFundsApeal(null);
            }
        }

        return $this;
    }

    public function getBudget(): ?Budget
    {
        return $this->budget;
    }

    public function setBudget(?Budget $budget): self
    {
        $this->budget = $budget;

        return $this;
    }

    public function getDateD(): ?\DateTimeInterface
    {
        return $this->dateD;
    }

    public function setDateD(\DateTimeInterface $dateD): self
    {
        $this->dateD = $dateD;

        return $this;
    }

    public function getDelai(): ?\DateTimeInterface
    {
        return $this->delai;
    }

    public function setDelai(\DateTimeInterface $delai): self
    {
        $this->delai = $delai;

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

    public function getQuotePart(): ?float
    {
        return $this->quotePart;
    }

    public function setQuotePart(float $quotePart): self
    {
        $this->quotePart = $quotePart;

        return $this;
    }

    public function getNotifDate(): ?\DateTimeInterface
    {
        return $this->notifDate;
    }

    public function setNotifDate(\DateTimeInterface $notifDate): self
    {
        $this->notifDate = $notifDate;

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getTrustee()->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getTrustee()->getNom()) . '/trustee' . '/' . $this->getTrustee()->getUuid() . '/' . 'FundsApeal/';
    }

    /**
     * @Groups({"funds-apeal", "owner"})
     */
    public function getMandatePeriodicity()
    {
        
    }

    public function getNumReserve(): ?int
    {
        return $this->numReserve;
    }

    public function setNumReserve(?int $numReserve): self
    {
        $this->numReserve = $numReserve;

        return $this;
    }

    public function getHouse(): ?House
    {
        return $this->house;
    }

    public function setHouse(?House $house): self
    {
        $this->house = $house;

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

    public function getOwnerCo(): ?OwnerCo
    {
        return $this->ownerCo;
    }

    public function setOwnerCo(?OwnerCo $ownerCo): self
    {
        $this->ownerCo = $ownerCo;

        return $this;
    }

    public function getHomeCo(): ?HomeCo
    {
        return $this->homeCo;
    }

    public function setHomeCo(?HomeCo $homeCo): self
    {
        $this->homeCo = $homeCo;

        return $this;
    }

   
}
