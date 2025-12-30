<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use App\Repository\Client\ShortContractRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=ShortContractRepository::class)
 */
class ShortContract
{
    use PhotoTrait;
    use QrCodeTrait;
    use EntityTrait;
    use QrCodeTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'INACTIF' => 'INACTIF',
        'ACTIF' => 'ACTIF',
        'RESILIE' => 'RESILIE',
        'EXPIRE' => 'EXPIRE'
    ];
    const TYPE = [
        'HORAIRE' => 'HORAIRE',
        'JOURNALIER' => 'JOURNALIER'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"short-contract", "extend-contract", "payment"})
     */
    private $type = ShortContract::TYPE['HORAIRE'];

    /**
     * @ORM\Column(type="string")
     * @Groups({"short-contract", "extend-contract", "invoice", "payment"})
     */
    private $etat = Contract::ETAT['INACTIF'];

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"short-contract", "extend-contract"})
     */
    private $dateSign;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"short-contract", "extend-contract"})
     */
    private $dateEntr;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"short-contract", "extend-contract"})
     */
    private $dateFin;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"short-contract", "extend-contract"})
     */
    private $echeance;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"short-contract", "extend-contract"})
     */
    private $nbr = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"short-contract", "extend-contract"})
     */
    private $montant;

    /**
     * @ORM\Column(type="float")
     * @Groups({"short-contract", "extend-contract"})
     */
    private $loyer = 0;

    /**
     * @ORM\ManyToOne(targetEntity=Tenant::class, inversedBy="shorts")
     * @Groups({"short-contract", "extend-contract", "invoice", "payment"})
     */
    private $tenant;

    /**
     * @ORM\ManyToOne(targetEntity=Rental::class, inversedBy="shorts")
     * @Groups({"short-contract", "extend-contract", "invoice", "payment"})
     */
    private $rental;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="shorts")
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=ExtendContract::class, mappedBy="contract")
     */
    private $extends;

    /**
     * @ORM\OneToOne(targetEntity=Invoice::class, inversedBy="short", cascade={"persist", "remove"})
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"short-contract", "extend-contract"})
     */
    private $invoice;

    public function __construct()
    {
        $this->extends = new ArrayCollection();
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

    public function getEcheance(): ?\DateTimeInterface
    {
        return $this->echeance;
    }

    public function setEcheance(?\DateTimeInterface $echeance): self
    {
        $this->echeance = $echeance;

        return $this;
    }

    public function getNbr(): ?int
    {
        return $this->nbr;
    }

    public function setNbr(?int $nbr): self
    {
        $this->nbr = $nbr;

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

    public function getLoyer(): ?float
    {
        return $this->loyer;
    }

    public function setLoyer(float $loyer): self
    {
        $this->loyer = $loyer;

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
     * @Groups({"short-contract", "payment"})
     */
    public function getPeriode(): string
    {
        $periode = ($this->etat === ShortContract::ETAT['ACTIF']) ? "Fin d'écheance dans " . $this->getDateFin()->diff($this->getDateEntr())->format("%a") . " jours" : "Période non déterminé.";
        return $periode;
    }

    /**
     * @Groups({"short-contract", "extend-contract", "payment"})
     */
    public function getLibelle(): ?string
    {
        $libelle = "Contrat à court terme de la locative du bien " . $this->getRental()->getHouse()->getNom() . ' Porte N°' . $this->getRental()->getPorte();
        return $libelle;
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

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'short-contract/';
    }

    /**
     * @return Collection<int, ExtendContract>
     */
    public function getExtends(): Collection
    {
        return $this->extends;
    }

    public function addExtend(ExtendContract $extend): self
    {
        if (!$this->extends->contains($extend)) {
            $this->extends[] = $extend;
            $extend->setContract($this);
        }

        return $this;
    }

    public function removeExtend(ExtendContract $extend): self
    {
        if ($this->extends->removeElement($extend)) {
            // set the owning side to null (unless already changed)
            if ($extend->getContract() === $this) {
                $extend->setContract(null);
            }
        }

        return $this;
    }

    public function getInvoice(): ?Invoice
    {
        return $this->invoice;
    }

    public function setInvoice(Invoice $invoice): self
    {
        $this->invoice = $invoice;

        return $this;
    }

    public function getCharge(): float
    {
        return 0;
    }
}
