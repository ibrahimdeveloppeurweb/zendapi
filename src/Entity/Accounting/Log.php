<?php

namespace App\Entity\Accounting;

use App\Entity\Admin\Agency;
use App\Entity\Client\FundRequest;
use App\Entity\Client\Spent;
use App\Entity\Client\Supply;
use App\Entity\Client\Treasury;
use App\Entity\Provider\InvoicePayment;
use App\Entity\Trustee\FundsPayment;
use App\Entity\Trustee\Trustee;
use App\Helpers\EntityHelper;
use App\Repository\Accounting\LogRepository;
use App\Traits\EntityStateTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use App\Traits\EntityTrait;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Annotation\Searchable;

/**
 * @ORM\Entity(repositoryClass=LogRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Log
{
    use EntityTrait;
    use EntityStateTrait;
    use SoftDeleteableEntity;
    use UserObjectTrait;
    use SearchableTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"log"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"log", "treasury"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\ManyToOne(targetEntity=LogNature::class, inversedBy="logs")
     * @Groups({"log"})
     */
    private $nature;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="logs")
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=Treasury::class, mappedBy="log")
     */
    private $treasuries;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="logs")
     * @Groups({"log"})
     */
    private $trustee;

    /**
     * @ORM\OneToMany(targetEntity=Spent::class, mappedBy="log")
     */
    private $spents;

    /**
     * @ORM\OneToMany(targetEntity=FundRequest::class, mappedBy="log")
     */
    private $fundRequests;

    /**
     * @ORM\OneToMany(targetEntity=Supply::class, mappedBy="log")
     */
    private $supplies;

    /**
     * @ORM\OneToMany(targetEntity=Operation::class, mappedBy="log")
     */
    private $operations;

    /**
     * @ORM\OneToMany(targetEntity=InvoicePayment::class, mappedBy="log")
     */
    private $invoicePayments;

    /**
     * @ORM\OneToMany(targetEntity=FundsPayment::class, mappedBy="log")
     */
    private $fundsPayments;

    public function __construct()
    {
        $this->treasuries = new ArrayCollection();
        $this->spents = new ArrayCollection();
        $this->fundRequests = new ArrayCollection();
        $this->supplies = new ArrayCollection();
        $this->operations = new ArrayCollection();
        $this->invoicePayments = new ArrayCollection();
        $this->fundsPayments = new ArrayCollection();
    }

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

    public function getNature(): ?LogNature
    {
        return $this->nature;
    }

    public function setNature(?LogNature $nature): self
    {
        $this->nature = $nature;

        return $this;
    }

    /**
     * @Groups({"default"})
     */
    public function getIsDeletable(): bool {
        $trueOrFalse = false;
        $trueOrFalse =  $this->etat === EntityHelper::ETAT['ACTIF'] ? false : true ;
        return $trueOrFalse;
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
     * @return Collection<int, Treasury>
     */
    public function getTreasuries(): Collection
    {
        return $this->treasuries;
    }

    public function addTreasury(Treasury $treasury): self
    {
        if (!$this->treasuries->contains($treasury)) {
            $this->treasuries[] = $treasury;
            $treasury->setLog($this);
        }

        return $this;
    }

    public function removeTreasury(Treasury $treasury): self
    {
        if ($this->treasuries->removeElement($treasury)) {
            // set the owning side to null (unless already changed)
            if ($treasury->getLog() === $this) {
                $treasury->setLog(null);
            }
        }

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
            $spent->setLog($this);
        }

        return $this;
    }

    public function removeSpent(Spent $spent): self
    {
        if ($this->spents->removeElement($spent)) {
            // set the owning side to null (unless already changed)
            if ($spent->getLog() === $this) {
                $spent->setLog(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, FundRequest>
     */
    public function getFundRequests(): Collection
    {
        return $this->fundRequests;
    }

    public function addFundRequest(FundRequest $fundRequest): self
    {
        if (!$this->fundRequests->contains($fundRequest)) {
            $this->fundRequests[] = $fundRequest;
            $fundRequest->setLog($this);
        }

        return $this;
    }

    public function removeFundRequest(FundRequest $fundRequest): self
    {
        if ($this->fundRequests->removeElement($fundRequest)) {
            // set the owning side to null (unless already changed)
            if ($fundRequest->getLog() === $this) {
                $fundRequest->setLog(null);
            }
        }

        return $this;
    }

    /**
    * @Groups({"default", "spent"})               
    */
   function getSearchableTitle(): string
   {
       return $this->libelle;
   }

   /**
    * @Groups({"default", "spent"})                    
    */
   function getSearchableDetail(): string
   {
       return $this->nature ? $this->nature->getLibelle() : '';
   }

   /**
    * @return Collection<int, Supply>
    */
   public function getSupplies(): Collection
   {
       return $this->supplies;
   }

   public function addSupply(Supply $supply): self
   {
       /* if (!$this->supplies->contains($supply)) {
           $this->supplies[] = $supply;
           $supply->setLog($this);
       } */

       return $this;
   }

   public function removeSupply(Supply $supply): self
   {
       /* if ($this->supplies->removeElement($supply)) {
           // set the owning side to null (unless already changed)
           if ($supply->getLog() === $this) {
               $supply->setLog(null);
           }
       } */

       return $this;
   }

   /**
    * @return Collection<int, Operation>
    */
   public function getOperations(): Collection
   {
       return $this->operations;
   }

   public function addOperation(Operation $operation): self
   {
       if (!$this->operations->contains($operation)) {
           $this->operations[] = $operation;
           $operation->setLog($this);
       }

       return $this;
   }

   public function removeOperation(Operation $operation): self
   {
       if ($this->operations->removeElement($operation)) {
           // set the owning side to null (unless already changed)
           if ($operation->getLog() === $this) {
               $operation->setLog(null);
           }
       }

       return $this;
   }

   /**
    * @return Collection<int, InvoicePayment>
    */
   public function getInvoicePayments(): Collection
   {
       return $this->invoicePayments;
   }

   public function addInvoicePayment(InvoicePayment $invoicePayment): self
   {
       if (!$this->invoicePayments->contains($invoicePayment)) {
           $this->invoicePayments[] = $invoicePayment;
           $invoicePayment->setLog($this);
       }

       return $this;
   }

   public function removeInvoicePayment(InvoicePayment $invoicePayment): self
   {
       if ($this->invoicePayments->removeElement($invoicePayment)) {
           // set the owning side to null (unless already changed)
           if ($invoicePayment->getLog() === $this) {
               $invoicePayment->setLog(null);
           }
       }

       return $this;
   }

   /**
    * @return Collection<int, FundsPayment>
    */
   public function getFundsPayments(): Collection
   {
       return $this->fundsPayments;
   }

   public function addFundsPayment(FundsPayment $fundsPayment): self
   {
       if (!$this->fundsPayments->contains($fundsPayment)) {
           $this->fundsPayments[] = $fundsPayment;
           $fundsPayment->setLog($this);
       }

       return $this;
   }

   public function removeFundsPayment(FundsPayment $fundsPayment): self
   {
       if ($this->fundsPayments->removeElement($fundsPayment)) {
           // set the owning side to null (unless already changed)
           if ($fundsPayment->getLog() === $this) {
               $fundsPayment->setLog(null);
           }
       }

       return $this;
   }
}
