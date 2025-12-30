<?php

namespace App\Entity\Client;


use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Entity\Accounting\Account;
use App\Traits\UserObjectTrait;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\OptionQuote;
use App\Entity\Provider\OptionInvoiceCo;
use App\Entity\Provider\Price;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\ProductRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=ProductRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Product
{
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;

    const TYPE =[
        "PRODUIT" => "PRODUIT",
        "SERVICE" => "SERVICE"
    ];
    const ETAT =[
        "EN ACHAT" => "EN ACHAT",
        "EN VENTE" => "EN VENTE",
        "ACHAT VENTE" => "ACHAT VENTE",
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"product"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"product","quote","invoiceCo", "optionS", "spent", "invoiceP","quote_owner","invoiceCo_owner"})
     * @Searchable()
     */
    private $libelle;
     
    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"product", "invoiceCo", "invoiceP"})
     */
    private $unite;

    /**
     * prix d'achat HORS TAXE
     * @ORM\Column(type="float")
     * @Groups({"product","quote","invoiceCo", "invoiceP"})
     */
    private $prix;

    /**
     * @ORM\OneToMany(targetEntity=OptionQuote::class, mappedBy="agency", cascade={"remove"})
     */
    private $optionQuotes;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="products")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=Price::class, mappedBy="product")
     */
    private $prices;

    /**
     * @ORM\OneToMany(targetEntity=OptionInvoiceCo::class, mappedBy="product")
     */
    private $optionInvoiceCos;

    /**
     * @ORM\ManyToOne(targetEntity=SubFamily::class, inversedBy="product")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"product"})
     */
    private $subFamily;

    /**
     *  prix de vente HORS TAXE
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"product"})
     */
    private $prixVHT;

    /**
     * stock 
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"product"})
     */
    private $stock;

    /**
     *  stock d'alerte
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"product"})
     */
    private $stockAlerte;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"product"})
     */
    private $type = Product::TYPE['PRODUIT'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"product"})
     */
    private $etat = Product::ETAT['EN ACHAT'];

    /**
     * @ORM\ManyToOne(targetEntity=Account::class, inversedBy="products")
     * @Groups({"product"})
     */
    private $account;

    /**
     * @ORM\OneToOne(targetEntity=Account::class, inversedBy="product", cascade={"persist", "remove"})
     * @Groups({"product", "optionS", "spent"})
     */
    private $auxiliairy;

    /**
     * @ORM\OneToMany(targetEntity=OptionSpent::class, mappedBy="product")
     */
    private $optionSpents;

    /**
     * @ORM\OneToMany(targetEntity=OptionQuoteOwner::class, mappedBy="product")
     */
    private $optionQuoteOwners;

    public function __construct()
    {
        $this->optionQuotes = new ArrayCollection();
        $this->prices = new ArrayCollection();
        $this->optionInvoiceCos = new ArrayCollection();
        $this->optionSpents = new ArrayCollection();
        $this->optionQuoteOwners = new ArrayCollection();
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

    public function getUnite(): ?string
    {
        return $this->unite;
    }

    public function setUnite(string $unite): self
    {
        $this->unite = $unite;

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
     * @return Collection|OptionQuote[]
     */
    public function getOptionQuote(): Collection
    {
        return $this->optionQuotes;
    }

    public function addOption(OptionQuote $optionQuote): self
    {
        if (!$this->optionQuotes->contains($optionQuote)) {
            $this->optionQuotes[] = $optionQuote;
            $optionQuote->setProduct($this);
        }

        return $this;
    }

    public function removeOption(OptionQuote $optionQuote): self
    {
        if ($this->optionQuotes->removeElement($optionQuote)) {
            // set the owning side to null (unless already changed)
            if ($optionQuote->getProduct() === $this) {
                $optionQuote->setProduct(null);
            }
        }
        return $this;
    }

    /**
     * @Groups({"product", "optionQ","quote", "optionS", "spent"})
     */
    function getSearchableTitle(): string
    {
        return $this->libelle;
    }

    /**
     * @Groups({"product","optionQ","quote", "optionS", "spent"})
     */
    function getSearchableDetail(): string
    {
        return $this->prix;
    }

    /**
     * @return Collection|OptionQuote[]
     */
    public function getOptionQuotes(): Collection
    {
        return $this->optionQuotes;
    }

    public function addOptionQuote(OptionQuote $optionQuote): self
    {
        if (!$this->optionQuotes->contains($optionQuote)) {
            $this->optionQuotes[] = $optionQuote;
            $optionQuote->setProduct($this);
        }

        return $this;
    }

    public function removeOptionQuote(OptionQuote $optionQuote): self
    {
        if ($this->optionQuotes->removeElement($optionQuote)) {
            // set the owning side to null (unless already changed)
            if ($optionQuote->getProduct() === $this) {
                $optionQuote->setProduct(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Price>
     */
    public function getPricees(): Collection
    {
        return $this->prices;
    }

    public function addPrice(Price $price): self
    {
        if (!$this->prices->contains($price)) {
            $this->prices[] = $price;
            $price->setProduct($this);
        }

        return $this;
    }

    public function removePrice(Price $price): self
    {
        if ($this->prices->removeElement($price)) {
            // set the owning side to null (unless already changed)
            if ($price->getProduct() === $this) {
                $price->setProduct(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionInvoiceCo>
     */
    public function getOptionInvoiceCos(): Collection
    {
        return $this->optionInvoiceCos;
    }

    public function addOptionInvoiceCo(OptionInvoiceCo $optionInvoiceCo): self
    {
        if (!$this->optionInvoiceCos->contains($optionInvoiceCo)) {
            $this->optionInvoiceCos[] = $optionInvoiceCo;
            $optionInvoiceCo->setProduct($this);
        }

        return $this;
    }

    public function removeOptionInvoiceCo(OptionInvoiceCo $optionInvoiceCo): self
    {
        if ($this->optionInvoiceCos->removeElement($optionInvoiceCo)) {
            // set the owning side to null (unless already changed)
            if ($optionInvoiceCo->getProduct() === $this) {
                $optionInvoiceCo->setProduct(null);
            }
        }

        return $this;
    }

    public function getSubFamily(): ?SubFamily
    {
        return $this->subFamily;
    }

    public function setSubFamily(?SubFamily $subFamily): self
    {
        $this->subFamily = $subFamily;

        return $this;
    }

    public function getPrixVHT(): ?float
    {
        return $this->prixVHT;
    }

    public function setPrixVHT(?float $prixVHT): self
    {
        $this->prixVHT = $prixVHT;

        return $this;
    }

    public function getStock(): ?float
    {
        return $this->stock;
    }

    public function setStock(?float $stock): self
    {
        $this->stock = $stock;

        return $this;
    }

    public function getStockAlerte(): ?float
    {
        return $this->stockAlerte;
    }

    public function setStockAlerte(?float $stockAlerte): self
    {
        $this->stockAlerte = $stockAlerte;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): self
    {
        $this->type = $type;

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

    public function getAccount(): ?Account
    {
        return $this->account;
    }

    public function setAccount(?Account $account): self
    {
        $this->account = $account;

        return $this;
    }

    public function getAuxiliairy(): ?Account
    {
        return $this->auxiliairy;
    }

    public function setAuxiliairy(?Account $auxiliairy): self
    {
        $this->auxiliairy = $auxiliairy;

        return $this;     
    }

    /**
     * @Groups({"default", "product"})
     */
    function getIsDelete(): bool
    {
        return count($this->optionInvoiceCos) > 0 ? true : false;
    }

    /**
     * @return Collection<int, OptionSpent>
     */
    public function getOptionSpents(): Collection
    {
        return $this->optionSpents;
    }

    public function addOptionSpent(OptionSpent $optionSpent): self
    {
        if (!$this->optionSpents->contains($optionSpent)) {
            $this->optionSpents[] = $optionSpent;
            $optionSpent->setProduct($this);
        }

        return $this;
    }

    public function removeOptionSpent(OptionSpent $optionSpent): self
    {
        if ($this->optionSpents->removeElement($optionSpent)) {
            // set the owning side to null (unless already changed)
            if ($optionSpent->getProduct() === $this) {
                $optionSpent->setProduct(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionQuoteOwner>
     */
    public function getOptionQuoteOwners(): Collection
    {
        return $this->optionQuoteOwners;
    }

    public function addOptionQuoteOwner(OptionQuoteOwner $optionQuoteOwner): self
    {
        if (!$this->optionQuoteOwners->contains($optionQuoteOwner)) {
            $this->optionQuoteOwners[] = $optionQuoteOwner;
            $optionQuoteOwner->setProduct($this);
        }

        return $this;
    }

    public function removeOptionQuoteOwner(OptionQuoteOwner $optionQuoteOwner): self
    {
        if ($this->optionQuoteOwners->removeElement($optionQuoteOwner)) {
            // set the owning side to null (unless already changed)
            if ($optionQuoteOwner->getProduct() === $this) {
                $optionQuoteOwner->setProduct(null);
            }
        }

        return $this;
    }
}
