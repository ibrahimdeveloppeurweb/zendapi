<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Entity\Admin\Agency;
use App\Entity\Trustee\HomeCo;
use App\Entity\Trustee\HouseCo;
use App\Entity\Trustee\Trustee;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Budget\OptionBudget;
use App\Entity\Trustee\Infrastructure;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=QuoteRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Quote
{
    use PhotoTrait;
    use QrCodeTrait;
    use EntityTrait;
    use FolderTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'VALIDE' => 'VALIDE',
        'INVALIDE' => 'INVALIDE'
    ];
    const EVOLUTION = [
        'EN COURS' => false,
        'TERMINER' => true
    ];
    const TYPE = [
        'PRESTATION' => 'PRESTATION',
        'FOURNITURE' => 'FOURNITURE',
        'FOURNITURE_PRESTATION' => 'FOURNITURE_PRESTATION'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"quote"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"quote","production", "invoiceCo"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"quote"})
     */
    private $etat = Quote::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="boolean", length=255)
     * @Groups({"quote","production"})
     */
    private $evolution = false;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"quote"})
     */
    private $type;

    /**
     * @ORM\Column(type="date")
     * @Groups({"quote"})
     */
    private $date;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"quote"})
     */
    private $dateValid;

    /**
     * @ORM\Column(type="date")
     * @Groups({"quote"})
     */
    private $echeance;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"quote"})
     */
    private $prestation = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"quote","production"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"quote"})
     */
    private $montantHt = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"quote"})
     */
    private $montantTva = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"quote"})
     */
    private $montantRemise = 0;


    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"quote"})
     */
    private $isBon;

    /**
     * @ORM\ManyToOne(targetEntity=Construction::class, inversedBy="quotes")
     * @ORM\JoinColumn(name="construction", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"quote"})
     */
    private $construction;

    /**
     * @ORM\ManyToOne(targetEntity=Provider::class, inversedBy="quotes")
     * @ORM\JoinColumn(name="provider", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"quote","production"})
     */
    private $provider;

    /**
     * @ORM\OneToMany(targetEntity=OptionQuote::class, mappedBy="quote", cascade={"remove"})
     * @Groups({"quote"})
     */
    private $options;

    /**
     * @ORM\ManyToOne(targetEntity=Production::class, inversedBy="quotes")
     * @ORM\JoinColumn(name="production", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    private $production;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="quotes")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="quotes")
     * @Groups({"quote"})
     */
    private $trustee;

    /**
     * @ORM\ManyToOne(targetEntity=HouseCo::class, inversedBy="quotes")
     * @Groups({"quote"})
     */
    private $houseCo;

    /**
     * @ORM\ManyToOne(targetEntity=HomeCo::class, inversedBy="quotes")
     * @Groups({"quote"})
     */
    private $homeCo;

    /**
     * @ORM\ManyToOne(targetEntity=Infrastructure::class, inversedBy="quotes")
     * @Groups({"quote"})
     */
    private $infrastructure;

    /**
     * @ORM\ManyToOne(targetEntity=OptionBudget::class, inversedBy="quotes")
     */
    private $ligneBudgetaire;

    /**
     * @ORM\OneToMany(targetEntity=OptionProduction::class, mappedBy="quote")
     * @Groups({"quote", "production"})
     */
    private $optionProductions;

 

    public function __construct()
    {
        $this->options = new ArrayCollection();
        $this->optionProductions = new ArrayCollection();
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

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

        return $this;
    }

    public function getEvolution(): ?bool
    {
        return $this->evolution;
    }

    public function setEvolution(bool $evolution): self
    {
        $this->evolution = $evolution;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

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

    public function getDateValid(): ?\DateTimeInterface
    {
        return $this->dateValid;
    }

    public function setDateValid(?\DateTimeInterface $dateValid): self
    {
        $this->dateValid = $dateValid;

        return $this;
    }

    public function getEcheance(): ?\DateTimeInterface
    {
        return $this->echeance;
    }

    public function setEcheance(\DateTimeInterface $echeance): self
    {
        $this->echeance = $echeance;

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

    public function getPrestation(): ?float
    {
        return $this->prestation;
    }

    public function setPrestation(float $prestation): self
    {
        $this->prestation = $prestation;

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

    public function getMontantTva(): ?float
    {
        return $this->montantTva;
    }

    public function setMontantTva(float $montantTva): self
    {
        $this->montantTva = $montantTva;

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

    public function getIsBon(): ?bool
    {
        return $this->isBon ?? false;
    }

    public function setIsBon(?bool $isBon): self
    {
        $this->isBon = $isBon;

        return $this;
    }

    public function getConstruction(): ?Construction
    {
        return $this->construction;
    }

    public function setConstruction(?Construction $construction): self
    {
        $this->construction = $construction;

        return $this;
    }

    public function getProvider(): ?Provider
    {
        return $this->provider;
    }

    public function setProvider(?Provider $provider): self
    {
        $this->provider = $provider;

        return $this;
    }

    /**
     * @return Collection|OptionQuote[]
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionQuote $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setQuote($this);
        }

        return $this;
    }

    public function removeOption(OptionQuote $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getQuote() === $this) {
                $option->setQuote(null);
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

    public function getProduction(): ?Production
    {
        return $this->production;
    }

    public function setProduction(?Production $production): self
    {
        $this->production = $production;

        return $this;
    }

    public function getTrustee(): ?Trustee
    {
        return $this->trustee;
    }

    public function setTrustee(?Trustee $trustee): self
    {
        $this->trustee = $trustee;

        return $this;
    }

    public function getHouseCo(): ?HouseCo
    {
        return $this->houseCo;
    }

    public function setHouseCo(?HouseCo $houseCo): self
    {
        $this->houseCo = $houseCo;

        return $this;
    }

    public function getHomeCo(): ?HomeCo
    {
        return $this->homeCo;
    }

    public function setHomeCo(?HomeCo $homeCo): self
    {
        $this->homeCo = $homeCo;

        return $this;
    }

    public function getInfrastructure(): ?Infrastructure
    {
        return $this->infrastructure;
    }

    public function setInfrastructure(?Infrastructure $infrastructure): self
    {
        $this->infrastructure = $infrastructure;

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'quote/';
    }

    public function getLigneBudgetaire(): ?OptionBudget
    {
        return $this->ligneBudgetaire;
    }

    public function setLigneBudgetaire(?OptionBudget $ligneBudgetaire): self
    {
        $this->ligneBudgetaire = $ligneBudgetaire;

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
            $optionProduction->setQuote($this);
        }

        return $this;
    }

    public function removeOptionProduction(OptionProduction $optionProduction): self
    {
        if ($this->optionProductions->removeElement($optionProduction)) {
            // set the owning side to null (unless already changed)
            if ($optionProduction->getQuote() === $this) {
                $optionProduction->setQuote(null);
            }
        }

        return $this;
    }


}
