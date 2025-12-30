<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Entity\Provider\InvoiceCoOwner;
use App\Repository\Client\OptionQuoteOwnerRepository;
use App\Traits\EntityTrait;
use App\Traits\UserObjectNoCodeTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionQuoteOwnerRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class OptionQuoteOwner
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"quote_option", "quote_provider", "quote_owner", "invoiceCo_owner"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"quote_option", "quote_provider", "quote_owner", "invoiceCo_owner"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"quote_option", "quote_provider", "quote_owner", "invoiceCo_owner"})
     */
    private $qte;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"quote_option", "quote_provider", "quote_owner", "invoiceCo_owner"})
     */
    private $tva;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"quote_option", "quote_provider", "quote_owner", "invoiceCo_owner"})
     */
    private $prix;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"quote_option", "quote_provider", "quote_owner", "invoiceCo_owner"})
     */
    private $remise;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"quote_option", "quote_provider", "quote_owner", "invoiceCo_owner"})
     */
    private $total;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"quote_option", "quote_provider", "quote_owner", "invoiceCo_owner"})
     */
    private $evolution;

    /**
     * @ORM\ManyToOne(targetEntity=Product::class, inversedBy="optionQuoteOwners")
     * @ORM\JoinColumn(name="product", referencedColumnName="id", onDelete="SET NULL", nullable=true)
     * @Groups({"quote_option", "quote_provider", "quote_owner", "invoiceCo_owner"})
     */
    private $product;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionQuoteOwners")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=QuoteProvider::class, inversedBy="options")
     * @ORM\JoinColumn(name="quote_provider", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $quoteProvider;

    /**
     * @ORM\ManyToOne(targetEntity=QuoteOwner::class, inversedBy="optionQuoteOwner")
     */
    private $quoteOwner;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"quote_option", "quote_provider", "quote_owner", "invoiceCo_owner"})
     */
    private $prixMajore;

    /**
     * @ORM\ManyToOne(targetEntity=InvoiceCoOwner::class, inversedBy="optionQuoteOwner")
     */
    private $invoiceCoOwner;

    public function getId(): ?int
    {
        return $this->id;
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

    public function setTva(?int $tva): self
    {
        $this->tva = $tva;
        return $this;
    }

    public function getPrix(): ?float
    {
        return $this->prix;
    }

    public function setPrix(?float $prix): self
    {
        $this->prix = $prix;
        return $this;
    }

    public function getRemise(): ?float
    {
        return $this->remise;
    }

    public function setRemise(?float $remise): self
    {
        $this->remise = $remise;
        return $this;
    }

    public function getTotal(): ?float
    {
        return $this->total;
    }

    public function setTotal(?float $total): self
    {
        $this->total = $total;
        return $this;
    }

    public function getEvolution(): ?bool
    {
        return $this->evolution;
    }

    public function setEvolution(?bool $evolution): self
    {
        $this->evolution = $evolution;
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

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(?Agency $agency): self
    {
        $this->agency = $agency;
        return $this;
    }

    public function getQuoteProvider(): ?QuoteProvider
    {
        return $this->quoteProvider;
    }

    public function setQuoteProvider(?QuoteProvider $quoteProvider): self
    {
        $this->quoteProvider = $quoteProvider;
        return $this;
    }

    public function getQuoteOwner(): ?QuoteOwner
    {
        return $this->quoteOwner;
    }

    public function setQuoteOwner(?QuoteOwner $quoteOwner): self
    {
        $this->quoteOwner = $quoteOwner;

        return $this;
    }

    public function getPrixMajore(): ?float
    {
        return $this->prixMajore;
    }

    public function setPrixMajore(?float $prixMajore): self
    {
        $this->prixMajore = $prixMajore;

        return $this;
    }

    public function getInvoiceCoOwner(): ?InvoiceCoOwner
    {
        return $this->invoiceCoOwner;
    }

    public function setInvoiceCoOwner(?InvoiceCoOwner $invoiceCoOwner): self
    {
        $this->invoiceCoOwner = $invoiceCoOwner;

        return $this;
    }
}