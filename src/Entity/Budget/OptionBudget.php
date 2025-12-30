<?php

namespace App\Entity\Budget;


use App\Entity\Admin\Agency;
use App\Entity\Client\Construction;
use App\Entity\Client\Quote;
use App\Entity\Client\Spent;
use App\Entity\Provider\InvoiceCo;
use App\Entity\Provider\InvoiceCoOwner;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionBudgetRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class OptionBudget
{

    use UserObjectTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * montant prévu
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"loadT","budget", "option"})
     */
    private $montantP;

     /**
     * montant validé
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"loadT","budget", "option"})
     */
    private $montantV;

    /**
     * @ORM\ManyToOne(targetEntity=Budget::class, inversedBy="optionBudgets", cascade={"persist"})
     */
    private $budget;

    /**
     * @ORM\ManyToOne(targetEntity=TypeLoad::class, inversedBy="optionBudgets", cascade={"persist"})
     * @Groups({"budget", "option", "spent", "construction", "quote", "invoiceCo", "providerC"})
     */
    private $typeLoad;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionBudgets")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=Spent::class, mappedBy="ligne", cascade={"remove"})
     * @Groups({"loadT","budget"})
     */
    private $spents;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCo::class, mappedBy="ligneBudgetaire", cascade={"remove"})
     * @Groups({"loadT","budget"})
     */
    private $invoiceCos;

    /**
     * @ORM\OneToMany(targetEntity=Construction::class, mappedBy="nature", cascade={"remove"})
     */
    private $constructions;

    /**
     * @ORM\OneToMany(targetEntity=Quote::class, mappedBy="ligneBudgetaire", cascade={"remove"})
     * @Groups({"loadT","budget"})     
     */
    private $quotes;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCoOwner::class, mappedBy="ligneBudgetaire")
     */
    private $invoiceCoOwners;


    public function __construct()
    {
        $this->spents = new ArrayCollection();
        $this->invoiceCos = new ArrayCollection();
        $this->constructions = new ArrayCollection();
        $this->quotes = new ArrayCollection();
        $this->invoiceCoOwners = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMontantP(): ?float
    {
        return $this->montantP;
    }

    public function setMontantP(?float $montantP): self
    {
        $this->montantP = $montantP;

        return $this;
    }

    public function getMontantV(): ?float
    {
        return $this->montantV;
    }

    public function setMontantV(?float $montantV): self
    {
        $this->montantV = $montantV;

        return $this;
    }

    public function getBudget(): ?Budget
    {
        return $this->budget;
    }

    public function setBudget(?Budget $budget): self
    {
        $this->budget = $budget;

        return $this;
    }

    public function getTypeLoad(): ?TypeLoad
    {
        return $this->typeLoad;
    }

    public function setTypeLoad(?TypeLoad $typeLoad): self
    {
        $this->typeLoad = $typeLoad;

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
     * @return Collection<int, Spent>
     */
    public function getSpents(): Collection
    {
        return $this->spents;
    }

    public function addSpent(Spent $spent): self
    {
        if (!$this->spents->contains($spent)) {
            $this->spents[] = $spent;
            $spent->setLigne($this);
        }

        return $this;
    }

    public function removeSpent(Spent $spent): self
    {
        if ($this->spents->removeElement($spent)) {
            // set the owning side to null (unless already changed)
            if ($spent->getLigne() === $this) {
                $spent->setLigne(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"default"})                    
     */
    function getCharges(): float
    {
        $totalS= 0;
        $totalIv= 0;
        $mandat = $this->budget->getTrustee()->getCurrentMandate();
        if ($mandat && $this->budget->getAnneeEx() === $mandat->getAnneeEx()) {            
            $dateD = $mandat->getDateD();
            $dateF = $mandat->getDateF();
            foreach ($this->spents as $option) {           
                $spentDate = $option->getDate();                
                if ($spentDate >= $dateD && $spentDate <= $dateF) {
                    $totalS += $option->getMontant();            
                }
            }
            foreach ($this->invoiceCos as $option) {
                $spentDate = $option->getDate();                
                if ($spentDate >= $dateD && $spentDate <= $dateF) {
                    $totalIv += $option->getMontant();
                }
            }
        }
        return $totalIv + $totalS;
    }

    /**
     * @return Collection<int, InvoiceCo>
     */
    public function getInvoiceCos(): Collection
    {
        return $this->invoiceCos;
    }

    public function addInvoiceCos(InvoiceCo $invoiceCo): self
    {
        if (!$this->invoiceCos->contains($invoiceCo)) {
            $this->invoiceCos[] = $invoiceCo;
            $invoiceCo->setLigneBudgetaire($this);
        }

        return $this;
    }

    public function removeInvoiceCos(InvoiceCo $invoiceCo): self
    {
        if ($this->invoiceCos->removeElement($invoiceCo)) {
            // set the owning side to null (unless already changed)
            if ($invoiceCo->getLigneBudgetaire() === $this) {
                $invoiceCo->setLigneBudgetaire(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Construction>
     */
    public function getConstructions(): Collection
    {
        return $this->constructions;
    }

    public function addConstruction(Construction $construction): self
    {
        if (!$this->constructions->contains($construction)) {
            $this->constructions[] = $construction;
            $construction->setNature($this);
        }

        return $this;
    }

    public function removeConstruction(Construction $construction): self
    {
        if ($this->constructions->removeElement($construction)) {
            // set the owning side to null (unless already changed)
            if ($construction->getNature() === $this) {
                $construction->setNature(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Quote>
     */
    public function getQuotes(): Collection
    {
        return $this->quotes;
    }

    public function addQuote(Quote $quote): self
    {
        if (!$this->quotes->contains($quote)) {
            $this->quotes[] = $quote;
            $quote->setLigneBudgetaire($this);
        }

        return $this;
    }

    public function removeQuote(Quote $quote): self
    {
        if ($this->quotes->removeElement($quote)) {
            // set the owning side to null (unless already changed)
            if ($quote->getLigneBudgetaire() === $this) {
                $quote->setLigneBudgetaire(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, InvoiceCoOwner>
     */
    public function getInvoiceCoOwners(): Collection
    {
        return $this->invoiceCoOwners;
    }

    public function addInvoiceCoOwner(InvoiceCoOwner $invoiceCoOwner): self
    {
        if (!$this->invoiceCoOwners->contains($invoiceCoOwner)) {
            $this->invoiceCoOwners[] = $invoiceCoOwner;
            $invoiceCoOwner->setLigneBudgetaire($this);
        }

        return $this;
    }

    public function removeInvoiceCoOwner(InvoiceCoOwner $invoiceCoOwner): self
    {
        if ($this->invoiceCoOwners->removeElement($invoiceCoOwner)) {
            // set the owning side to null (unless already changed)
            if ($invoiceCoOwner->getLigneBudgetaire() === $this) {
                $invoiceCoOwner->setLigneBudgetaire(null);
            }
        }

        return $this;
    }
}
