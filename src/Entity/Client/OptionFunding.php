<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\Funding;
use App\Entity\Client\Repayment;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\OptionFundingRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionFundingRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionFunding
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    const REVERSE = [
        'OUI' => 'OUI',
        'NON' => 'NON'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"optionF","funding","paymentF","repayment"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"optionF","funding","paymentF","repayment"})
     */
    private $periode;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"optionF","funding","paymentF","repayment"})
     */
    private $reverse = OptionFunding::REVERSE['NON'];

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"optionF","funding","paymentF","repayment"})
     */
    private $capital = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"optionF","funding","paymentF","repayment"})
     */
    private $interet = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"optionF","funding","paymentF","repayment"})
     */
    private $amortissement = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"optionF","funding","paymentF","repayment"})
     */
    private $mensualite = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"optionF","funding","paymentF","repayment"})
     */
    private $capitalF;

    /**
     * @ORM\ManyToOne(targetEntity=Funding::class, inversedBy="options")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     * @Groups({"optionF"})
     */
    private $funding;

    /**
     * @ORM\ManyToOne(targetEntity=Repayment::class, inversedBy="optionFundings")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     * @Groups({"optionF"})
     */
    private $repayment;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionFundings")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     */
    private $agency;


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPeriode(): ?string
    {
        return $this->periode;
    }

    public function setPeriode(string $periode): self
    {
        $this->periode = $periode;

        return $this;
    }

    public function getReverse(): ?string
    {
        return $this->reverse;
    }

    public function setReverse(string $reverse): self
    {
        $this->reverse = $reverse;

        return $this;
    }

    public function getInteret(): ?float
    {
        return $this->interet;
    }

    public function setInteret(?float $interet): self
    {
        $this->interet = $interet;

        return $this;
    }

    public function getAmortissement(): ?float
    {
        return $this->amortissement;
    }

    public function setAmortissement(float $amortissement): self
    {
        $this->amortissement = $amortissement;

        return $this;
    }

    public function getMensualite(): ?float
    {
        return $this->mensualite;
    }

    public function setMensualite(float $mensualite): self
    {
        $this->mensualite = $mensualite;

        return $this;
    }

    public function getCapital(): ?float
    {
        return $this->capital;
    }

    public function setCapital(float $capital): self
    {
        $this->capital = $capital;

        return $this;
    }

    public function getCapitalF(): ?float
    {
        return $this->capitalF;
    }

    public function setCapitalF(float $capitalF): self
    {
        $this->capitalF = $capitalF;

        return $this;
    }

    public function getFunding(): ?Funding
    {
        return $this->funding;
    }

    public function setFunding(?Funding $funding): self
    {
        $this->funding = $funding;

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
     * @Groups({"optionF","funding","paymentF","repayment"})
     */
    public function getLibelle()
    {
        $libelle = 'Financement du chantier N° ' . $this->getFunding()->getConstruction()->getCode();
        return $libelle;
    }
}
