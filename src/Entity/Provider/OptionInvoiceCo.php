<?php

namespace App\Entity\Provider;

use App\Entity\Admin\Agency;
use App\Entity\Client\Product;
use App\Traits\EntityTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionInvoiceCoRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionInvoiceCo
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"optionInvoiceCo","invoiceCo", "load", "budget"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", nullable=true)
     * @Groups({"optionInvoiceCo","invoiceCo", "invoiceP", "load", "budget"}) 
     */
    private $libelle;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"optionInvoiceCo","invoiceCo", "invoiceP", "load", "budget"})
     */
    private $qte = 0;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"optionInvoiceCo","invoiceCo", "invoiceP", "load", "budget"})
     */
    private $tva = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"optionInvoiceCo","invoiceCo", "invoiceP", "load", "budget"})
     */
    private $prix = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"optionInvoiceCo","invoiceCo", "invoiceP", "load", "budget"})
     */
    private $remise = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"optionInvoiceCo","invoiceCo", "invoiceP", "load", "budget"}) 
     */
    private $total;

    /**
     * @ORM\ManyToOne(targetEntity=Product::class, inversedBy="optionInvoiceCos")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"optionInvoiceCo","invoiceCo", "invoiceP", "load", "budget"})
     */
    private $product;

    /**
     * @ORM\ManyToOne(targetEntity=InvoiceCo::class, inversedBy="options")
     * @ORM\JoinColumn(nullable=false)
     */
    private $invoice;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionInvoiceCos")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): ?string
    {
        return $this->libelle?? $this->product->getLibelle();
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

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function setProduct(?Product $product): self
    {
        $this->product = $product;

        return $this;
    }

    public function getInvoice(): ?InvoiceCo
    {
        return $this->invoice;
    }

    public function setInvoice(?InvoiceCo $invoice): self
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
