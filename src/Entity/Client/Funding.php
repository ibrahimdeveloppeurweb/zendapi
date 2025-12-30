<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\InvoiceFunding;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\FundingRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=FundingRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Funding
{
    use QrCodeTrait;
    use PhotoTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const FINANCEUR = [
        'AGENCE' => 'AGENCE',
        'PROPRIETAIRE' => 'PROPRIETAIRE'
    ];
    const ETAT = [
        'VALIDE' => 'VALIDE',
        'INVALIDE' => 'INVALIDE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"construction","funding"})
     */
    private $id;

    /**
     * @ORM\Column(type="date")
     * @Groups({"funding"})
     */
    private $date;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"funding","paymentF"})
     */
    private $etat = Funding::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"funding","production"})
     */
    private $financeur = Funding::FINANCEUR['PROPRIETAIRE'];

    /**
     * Montant financé par l'agence
     * @ORM\Column(type="float")
     * @Groups({"funding","production","paymentF"})
     */
    private $montantA = 0;

    /**
     * Montant financé par le propriétaire
     * @ORM\Column(type="float")
     * @Groups({"funding","production","paymentF"})
     */
    private $montantP = 0;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"funding"})
     */
    private $mois = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"funding"})
     */
    private $interet = 0;

    /**
     * @ORM\OneToOne(targetEntity=Construction::class, inversedBy="funding", cascade={"remove"})
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     * @Groups({"funding","paymentF"})
     */
    private $construction;

    /**
     * @ORM\OneToMany(targetEntity=OptionFunding::class, mappedBy="funding", cascade={"remove"})
     * @Groups({"funding","paymentF"})
     */
    private $options;

    /**
     * @ORM\OneToOne(targetEntity=InvoiceFunding::class, inversedBy="funding", cascade={"persist", "remove"})
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     * @Groups({"funding"})
     */
    private $invoice;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="fundings")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    public function __construct()
    {
        $this->options = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): self
    {
        $this->date = $date;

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

    public function getFinanceur(): ?string
    {
        return $this->financeur;
    }

    public function setFinanceur(string $financeur): self
    {
        $this->financeur = $financeur;

        return $this;
    }

    public function getMontantA(): ?float
    {
        return $this->montantA;
    }

    public function setMontantA(float $montantA): self
    {
        $this->montantA = $montantA;

        return $this;
    }

    public function getMontantP(): ?float
    {
        return $this->montantP;
    }

    public function setMontantP(float $montantP): self
    {
        $this->montantP = $montantP;

        return $this;
    }

    public function getMois(): ?int
    {
        return $this->mois;
    }

    public function setMois(int $mois): self
    {
        $this->mois = $mois;

        return $this;
    }

    public function getInteret(): ?float
    {
        return $this->interet;
    }

    public function setInteret(float $interet): self
    {
        $this->interet = $interet;

        return $this;
    }

    public function getConstruction(): ?Construction
    {
        return $this->construction;
    }

    public function setConstruction(?Construction $construction): self
    {
        $this->construction = $construction;

        return $this;
    }

    /**
     * @return Collection|OptionFunding[]
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionFunding $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setFunding($this);
        }

        return $this;
    }

    public function removeOption(OptionFunding $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getFunding() === $this) {
                $option->setFunding(null);
            }
        }

        return $this;
    }

    public function getInvoice(): ?InvoiceFunding
    {
        return $this->invoice;
    }

    public function setInvoice(?InvoiceFunding $invoice): self
    {
        $this->invoice = $invoice;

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
        return '';
    }
}
