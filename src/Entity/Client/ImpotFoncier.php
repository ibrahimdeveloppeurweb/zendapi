<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\Mandate;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\ImpotFoncierRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=ImpotFoncierRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class ImpotFoncier
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;

    const ETAT = [
        'SOLDE' => 'SOLDE',
        'EN COURS' => 'EN COURS',
        'IMPAYE' => 'IMPAYE'
    ];
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"impot-foncier", "mandate", "year-impot"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"impot-foncier", "mandate", "year-impot"})
     */
    private $periode;

    /**
     * @ORM\Column(type="date")
     * @Groups({"impot-foncier", "mandate", "year-impot"})
     */
    private $dateD;

    /**
     * @ORM\Column(type="date")
     * @Groups({"impot-foncier", "mandate", "year-impot"})
     */
    private $dateF;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"impot-foncier", "mandate", "year-impot"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"impot-foncier", "mandate", "year-impot"})
     */
    private $paye = 0;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"impot-foncier", "mandate", "year-impot"})
     */
    private $etat = ImpotFoncier::ETAT["EN COURS"];

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="impotFonciers")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"impot-foncier"})
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=YearImpotFoncier::class, inversedBy="impots")
     */
    private $year;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(?float $montant): self
    {
        $this->montant = $montant;

        return $this;
    }

    public function getPaye(): ?float
    {
        return $this->paye;
    }

    public function setPaye(?float $paye): self
    {
        $this->paye = $paye;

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
     * @Groups({"impot-foncier", "mandate"})
     */
    public function getImpaye(): float
    {
        return $this->montant > 0 ? $this->montant -  $this->paye : 0;
    }

    public function getYear(): ?YearImpotFoncier
    {
        return $this->year;
    }

    public function setYear(?YearImpotFoncier $year): self
    {
        $this->year = $year;

        return $this;
    }
}
