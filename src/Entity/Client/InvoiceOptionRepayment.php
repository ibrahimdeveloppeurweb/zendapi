<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use App\Repository\Client\InvoiceOptionRepaymentRepository;

/**
 * @ORM\Entity(repositoryClass=InvoiceOptionRepaymentRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class InvoiceOptionRepayment
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"optionR", "invoiceR","paymentR"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"optionR", "invoiceR","paymentR"})
     */
    private $qte = 0;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"optionR", "invoiceR","paymentR"})
     */
    private $tva = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"optionR", "invoiceR","paymentR"})
     */
    private $prix = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"optionR", "invoiceR","paymentR"})
     */
    private $remise = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"optionR", "invoiceR","paymentR"})
     */
    private $total = 0;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="invoiceOptionRepayments")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"optionR", "invoiceR","paymentR"})
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=InvoiceRepayment::class, inversedBy="options")
     * @ORM\JoinColumn(name="invoice", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $invoice;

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

    public function getQte(): ?int
    {
        return $this->qte;
    }

    public function setQte(?int $qte): self
    {
        $this->qte = $qte;

        return $this;
    }

    public function getTva(): ?int
    {
        return $this->tva;
    }

    public function setTva(int $tva): self
    {
        $this->tva = $tva;

        return $this;
    }

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function getPrix(): ?float
    {
        return $this->prix;
    }

    public function setPrix(float $prix): self
    {
        $this->prix = $prix;

        return $this;
    }

    public function getRemise(): ?float
    {
        return $this->remise;
    }

    public function setRemise(float $remise): self
    {
        $this->remise = $remise;

        return $this;
    }

    public function getTotal(): ?float
    {
        return $this->total;
    }

    public function setTotal(float $total): self
    {
        $this->total = $total;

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

    public function getInvoice(): ?InvoiceRepayment
    {
        return $this->invoice;
    }

    public function setInvoice(?InvoiceRepayment $invoice): self
    {
        $this->invoice = $invoice;

        return $this;
    }
}
