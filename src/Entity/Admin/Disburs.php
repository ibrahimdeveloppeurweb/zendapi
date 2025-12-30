<?php

namespace App\Entity\Admin;

use App\Entity\Billing\Transaction;
use App\Repository\Admin\DisbursRepository;
use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\Mapping\Annotation as Gedmo;

/**
 * @ORM\Entity(repositoryClass=DisbursRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Disburs
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    const ETAT = [
        'VALIDE' => 'VALIDE',
        'EN ATTENTE' => 'EN ATTENTE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"disburs"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"disburs"})
     */
    private $date;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"disburs"})
     */
    private $mode;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"disburs"})
     */
    private $etat = Disburs::ETAT['EN ATTENTE'];

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"disburs"})
     */
    private $dateD;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"disburs"})
     */
    private $dateF;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"disburs"})
     */
    private $filtre;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"disburs"})
     */
    private $numero;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"disburs"})
     */
    private $source;

    /**
     * @ORM\Column(type="float")
     * @Groups({"disburs"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"disburs"})
     */
    private $montantHt = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"disburs"})
     */
    private $montantRemise = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"disburs"})
     */
    private $montantTva = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"disburs"})
     */
    private $aDecaisser = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"disburs"})
     */
    private $decaisse = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"disburs"})
     */
    private $impot = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"disburs"})
     */
    private $prcImpot = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"disburs"})
     */
    private $prcTva;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="disburs")
     * @Groups({"disburs"})
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=OptionAdditional::class, mappedBy="disburs", cascade={"remove"})
     * @Groups({"disburs"})
     */
    private $options;

    /**
     * @ORM\OneToMany(targetEntity=OptionDisburs::class, mappedBy="disburs", cascade={"remove"})
     * @Groups({"disburs"})
     */
    private $optionsDisburs;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"disburs"})
     */
    private $frais;

    public function __construct()
    {
        $this->options = new ArrayCollection();
        $this->optionsDisburs = new ArrayCollection();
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

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getMode(): ?string
    {
        return $this->mode;
    }

    public function setMode(string $mode): self
    {
        $this->mode = $mode;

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

    public function getDateD(): ?\DateTimeInterface
    {
        return $this->dateD;
    }

    public function setDateD(\DateTimeInterface $dateD): self
    {
        $this->dateD = $dateD;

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

    public function getFiltre(): ?string
    {
        return $this->filtre;
    }

    public function setFiltre(?string $filtre): self
    {
        $this->filtre = $filtre;

        return $this;
    }

    public function getNumero(): ?string
    {
        return $this->numero;
    }

    public function setNumero(?string $numero): self
    {
        $this->numero = $numero;

        return $this;
    }

    public function getSource(): ?string
    {
        return $this->source;
    }

    public function setSource(?string $source): self
    {
        $this->source = $source;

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

    public function getMontantHt(): ?float
    {
        return $this->montantHt;
    }

    public function setMontantHt(float $montantHt): self
    {
        $this->montantHt = $montantHt;

        return $this;
    }

    public function getMontantRemise(): ?float
    {
        return $this->montantRemise;
    }

    public function setMontantRemise(float $montantRemise): self
    {
        $this->montantRemise = $montantRemise;

        return $this;
    }

    public function getMontantTva(): ?float
    {
        return $this->montantTva;
    }

    public function setMontantTva(float $montantTva): self
    {
        $this->montantTva = $montantTva;

        return $this;
    }

    public function getADecaisser(): ?float
    {
        return $this->aDecaisser;
    }

    public function setADecaisser(?float $aDecaisser): self
    {
        $this->aDecaisser = $aDecaisser;

        return $this;
    }

    public function getDecaisse(): ?float
    {
        return $this->decaisse;
    }

    public function setDecaisse(?float $decaisse): self
    {
        $this->decaisse = $decaisse;

        return $this;
    }

    public function getImpot(): ?float
    {
        return $this->impot;
    }

    public function setImpot(?float $impot): self
    {
        $this->impot = $impot;

        return $this;
    }

    public function getPrcImpot(): ?float
    {
        return $this->prcImpot;
    }

    public function setPrcImpot(?float $prcImpot): self
    {
        $this->prcImpot = $prcImpot;

        return $this;
    }

    public function getPrcTva(): ?float
    {
        return $this->prcTva;
    }

    public function setPrcTva(?float $prcTva): self
    {
        $this->prcTva = $prcTva;

        return $this;
    }

    /**
     * @return Collection<int, OptionAdditional>
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionAdditional $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setDisburs($this);
        }

        return $this;
    }

    public function removeOption(OptionAdditional $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getDisburs() === $this) {
                $option->setDisburs(null);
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
     * @return Collection<int, OptionDisburs>
     */
    public function getOptionsDisburs(): Collection
    {
        return $this->optionsDisburs;
    }

    public function addOptionsDisbur(OptionDisburs $optionsDisbur): self
    {
        if (!$this->optionsDisburs->contains($optionsDisbur)) {
            $this->optionsDisburs[] = $optionsDisbur;
            $optionsDisbur->setDisburs($this);
        }

        return $this;
    }

    public function removeOptionsDisbur(OptionDisburs $optionsDisbur): self
    {
        if ($this->optionsDisburs->removeElement($optionsDisbur)) {
            // set the owning side to null (unless already changed)
            if ($optionsDisbur->getDisburs() === $this) {
                $optionsDisbur->setDisburs(null);
            }
        }

        return $this;
    }

    public function getFrais(): ?float
    {
        return $this->frais;
    }

    public function setFrais(?float $frais): self
    {
        $this->frais = $frais;

        return $this;
    }
}
