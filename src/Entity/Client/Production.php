<?php

namespace App\Entity\Client;
use App\Entity\Admin\Agency;
use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\ProductionRepository;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=ProductionRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Production
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'VALIDE' => 'VALIDE',
        'INVALIDE' => 'INVALIDE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"production"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"production"})
     */
    private $etat = Production::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"production"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="float")
     * @Groups({"production"})
     */
    private $prix = 0;

    /**
     * @ORM\OneToMany(targetEntity=Quote::class, mappedBy="production", cascade={"remove"})
     * @Groups({"production"})
     */
    private $quotes;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="productions")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToOne(targetEntity=Construction::class, inversedBy="production", cascade={"persist", "remove"})
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"production"})
     */
    private $construction;

    /**
     * @ORM\OneToMany(targetEntity=QuoteProvider::class, mappedBy="production")
     */
    private $quoteProviders;

    /**
     * @ORM\OneToMany(targetEntity=OptionProduction::class, mappedBy="production")
     * @Groups({"production"})
     */
    private $optionProductions;

    public function __construct()
    {
        $this->quotes = new ArrayCollection();
        $this->quoteProviders = new ArrayCollection();
        $this->optionProductions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    /**
     * @return Collection|Quote[]
     */
    public function getQuotes(): Collection
    {
        return $this->quotes;
    }

    public function addQuote(Quote $quote): self
    {
        if (!$this->quotes->contains($quote)) {
            $this->quotes[] = $quote;
            $quote->setProduction($this);
        }

        return $this;
    }

    public function removeQuote(Quote $quote): self
    {
        if ($this->quotes->removeElement($quote)) {
            // set the owning side to null (unless already changed)
            if ($quote->getProduction() === $this) {
                $quote->setProduction(null);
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

    public function getConstruction(): ?Construction
    {
        return $this->construction;
    }

    public function setConstruction(Construction $construction): self
    {
        $this->construction = $construction;

        return $this;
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

    public function getPrix(): ?float
    {
        return $this->prix;
    }

    public function setPrix(float $prix): self
    {
        $this->prix = $prix;

        return $this;
    }

    /**
     * @return Collection<int, QuoteProvider>
     */
    public function getQuoteProviders(): Collection
    {
        return $this->quoteProviders;
    }

    public function addQuoteProvider(QuoteProvider $quoteProvider): self
    {
        if (!$this->quoteProviders->contains($quoteProvider)) {
            $this->quoteProviders[] = $quoteProvider;
            $quoteProvider->setProduction($this);
        }

        return $this;
    }

    public function removeQuoteProvider(QuoteProvider $quoteProvider): self
    {
        if ($this->quoteProviders->removeElement($quoteProvider)) {
            // set the owning side to null (unless already changed)
            if ($quoteProvider->getProduction() === $this) {
                $quoteProvider->setProduction(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionProduction>
     */
    public function getOptionProductions(): Collection
    {
        return $this->optionProductions;
    }

    public function addOptionProduction(OptionProduction $optionProduction): self
    {
        if (!$this->optionProductions->contains($optionProduction)) {
            $this->optionProductions[] = $optionProduction;
            $optionProduction->setProduction($this);
        }

        return $this;
    }

    public function removeOptionProduction(OptionProduction $optionProduction): self
    {
        if ($this->optionProductions->removeElement($optionProduction)) {
            // set the owning side to null (unless already changed)
            if ($optionProduction->getProduction() === $this) {
                $optionProduction->setProduction(null);
            }
        }

        return $this;
    }
}
