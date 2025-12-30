<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass="App\Repository\Client\ImpotFoncierRepaymentRepository")
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class ImpotFoncierRepayment
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;

    const ETAT = [
        'ATTENTE' => 'ATTENTE',
        'PAYE' => 'PAYE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\House", inversedBy="impotsFonciers")
     * @ORM\JoinColumn(name="house", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"repayment"})
     */
    private $house;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Repayment", inversedBy="impotsFonciers")
     * @ORM\JoinColumn(name="repayment", referencedColumnName="id", onDelete="SET NULL", nullable=true)
     */
    private $repayment;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"repayment"})
     */
    private $periode;

    /**
     * @ORM\Column(type="string", length=50)
     * @Groups({"repayment"})
     */
    private $periodicite;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $montant;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $prcImpot;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment"})
     */
    private $loyerAnnuelTotal;

    /**
     * @ORM\Column(type="string", length=50)
     * @Groups({"repayment"})
     */
    private $etat = self::ETAT['ATTENTE'];

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"repayment"})
     */
    private $libelle;

    // Getters et Setters

    public function getId(): ?int
    {
        return $this->id;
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

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(?Agency $agency): self
    {
        $this->agency = $agency;
        return $this;
    }

    public function getRepayment(): ?Repayment
    {
        return $this->repayment;
    }

    public function setRepayment(?Repayment $repayment): self
    {
        $this->repayment = $repayment;
        return $this;
    }

    public function getPeriode(): ?\DateTimeInterface
    {
        return $this->periode;
    }

    public function setPeriode(\DateTimeInterface $periode): self
    {
        $this->periode = $periode;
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

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(float $montant): self
    {
        $this->montant = $montant;
        return $this;
    }

    public function getPrcImpot(): ?float
    {
        return $this->prcImpot;
    }

    public function setPrcImpot(float $prcImpot): self
    {
        $this->prcImpot = $prcImpot;
        return $this;
    }

    public function getLoyerAnnuelTotal(): ?float
    {
        return $this->loyerAnnuelTotal;
    }

    public function setLoyerAnnuelTotal(float $loyerAnnuelTotal): self
    {
        $this->loyerAnnuelTotal = $loyerAnnuelTotal;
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

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(?string $libelle): self
    {
        $this->libelle = $libelle;
        return $this;
    }
}