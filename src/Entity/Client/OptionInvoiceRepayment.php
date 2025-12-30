<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\OptionInvoiceRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionInvoiceRepaymentRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionInvoiceRepayment
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"repayment", "invoice", "optionInRep"})
     */
    private $id;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment", "invoice", "optionInRep"})
     */
    private $loyer = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment", "invoice", "optionInRep"})
     */
    private $impot = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment", "invoice", "optionInRep"})
     */
    private $tva = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment", "invoice", "optionInRep"})
     */
    private $verse = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment", "invoice", "optionInRep"})
     */
    private $caution = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment", "invoice", "optionInRep"})
     */
    private $cautionDejaRverser = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment", "invoice", "optionInRep"})
     */
    private $commission = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment", "invoice", "optionInRep"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment", "invoice", "optionInRep"})
     */
    private $paye = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"repayment", "invoice", "optionInRep"})
     */
    private $impaye = 0;

    /**
     * @ORM\ManyToOne(targetEntity=Repayment::class, inversedBy="optionInvoiceRepayments")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     */
    private $repayment;

    /**
     * @ORM\ManyToOne(targetEntity=Invoice::class, inversedBy="optionInvoiceRepayments")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     * @Groups({"repayment", "optionInRep"})
     */
    private $invoice;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionInvoiceRepayments")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getImpot(): ?float
    {
        return $this->impot;
    }

    public function setImpot(float $impot): self
    {
        $this->impot = $impot;

        return $this;
    }

    public function getTva(): ?float
    {
        return $this->tva;
    }

    public function setTva(float $tva): self
    {
        $this->tva = $tva;

        return $this;
    }

    public function getVerse(): ?float
    {
        return $this->verse;
    }

    public function setVerse(float $verse): self
    {
        $this->verse = $verse;

        return $this;
    }

    public function getCaution(): ?float
    {
        return $this->caution;
    }

    public function setCaution(float $caution): self
    {
        $this->caution = $caution;

        return $this;
    }

    public function getCautionDejaRverser(): ?float
    {
        return $this->cautionDejaRverser;
    }

    public function setCautionDejaRverser(float $cautionDejaRverser): self
    {
        $this->cautionDejaRverser = $cautionDejaRverser;

        return $this;
    }

    public function getCommission(): ?float
    {
        return $this->commission;
    }

    public function setCommission(float $commission): self
    {
        $this->commission = $commission;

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

    public function getPaye(): ?float
    {
        return $this->paye;
    }

    public function setPaye(float $paye): self
    {
        $this->paye = $paye;

        return $this;
    }

    public function getImpaye(): ?float
    {
        return $this->impaye;
    }

    public function setImpaye(float $impaye): self
    {
        $this->impaye = $impaye;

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

    public function getInvoice(): ?Invoice
    {
        return $this->invoice;
    }

    public function setInvoice(?Invoice $invoice): self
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
}
