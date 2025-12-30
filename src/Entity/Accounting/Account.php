<?php

namespace App\Entity\Accounting;

use App\Entity\Accounting\DefaultAccount;
use App\Entity\Admin\Agency;
use App\Entity\Client\OptionSpent;
use App\Entity\Client\Owner;
use App\Entity\Client\OwnerCo;
use App\Entity\Client\Product;
use App\Entity\Client\Provider;
use App\Entity\Client\Treasury;
use App\Entity\Trustee\Trustee;
use App\Helpers\EntityHelper;
use App\Repository\Accounting\AccountRepository;
use App\Traits\EntityStateTrait;
use App\Traits\EntityTrait;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Annotation\Searchable;

/**
 * @ORM\Entity(repositoryClass=AccountRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Account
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
     * @Groups({"account"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"account", "product", "provider", "operation"})
     * @Searchable() 
     */
    private $baseNumero;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"account", "product", "treasury", "optionS", "spent", "operation", "provider"})
     * @Searchable()   
     */
    private $numero;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"account", "product", "treasury", "optionS", "spent", "provider", "operation"})
     * @Searchable()   
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"account", "product", "treasury", "optionS", "spent", "provider", "operation"})
     * @Searchable()   
     */
    private $libelleCourt;

    /**
     * @ORM\ManyToOne(targetEntity=Account::class, inversedBy="sousClasses")
     */
    private $classeParent;

    /**
     * @ORM\OneToMany(targetEntity=Account::class, mappedBy="classeParent")
     */
    private $sousClasses;

    /**
     * @ORM\OneToOne(targetEntity=DefaultAccount::class, mappedBy="account", cascade={"persist", "remove"})
     */
    private $defaultAccount;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="accounts")
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=PlanModel::class, inversedBy="accounts")
     * @Groups({"account", "product"})
     */
    private $model;

    /**
     * @ORM\OneToMany(targetEntity=Treasury::class, mappedBy="account")
     */
    private $treasuries;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"account", "product", "provider"})
     */
    private $isAuxiliary;

    /**
     * @ORM\OneToMany(targetEntity=Product::class, mappedBy="account")
     */
    private $products;

    /**
     * @ORM\OneToOne(targetEntity=Product::class, mappedBy="auxiliairy", cascade={"persist", "remove"})
     */
    private $product;

    /**
     * @ORM\OneToOne(targetEntity=Treasury::class, mappedBy="auxiliary", cascade={"persist", "remove"})
     */
    private $treasury;

    /**
     * @ORM\OneToMany(targetEntity=OptionSpent::class, mappedBy="account")
     */
    private $optionSpents;

    /**
     * @ORM\OneToMany(targetEntity=Operation::class, mappedBy="creditedAccount")
     */
    private $creditedOperations;

    /**
     * @ORM\OneToMany(targetEntity=Operation::class, mappedBy="debitedAccount")
     */
    private $debitedOperations;

    /**
     * @ORM\OneToMany(targetEntity=Operation::class, mappedBy="auiliaryC")
     */
    private $auxiliaryCO;

    /**
     * @ORM\OneToMany(targetEntity=Operation::class, mappedBy="auxiliaryD")
     */
    private $auxiliaryDO;

    /**
     * @ORM\OneToMany(targetEntity=Provider::class, mappedBy="account")
     */
    private $providers;

    /**
     * @ORM\OneToOne(targetEntity=Provider::class, mappedBy="auxiliary", cascade={"persist", "remove"})
     */
    private $provider;

    /**
     * @ORM\OneToMany(targetEntity=Trustee::class, mappedBy="account")
     */
    private $trustees;

    /**
     * @ORM\OneToOne(targetEntity=Trustee::class, mappedBy="auxiliairy", cascade={"persist", "remove"})
     */
    private $trustee;

    /**
     * @ORM\OneToMany(targetEntity=Owner::class, mappedBy="account")
     */
    private $owners;

    /**
     * @ORM\OneToOne(targetEntity=Owner::class, mappedBy="auxiliary", cascade={"persist", "remove"})
     */
    private $owner;

    /**
     * @ORM\OneToOne(targetEntity=OwnerCo::class, mappedBy="auxiliary", cascade={"persist", "remove"})
     */
    private $ownerCo;

    /**
     * @ORM\OneToMany(targetEntity=OwnerCo::class, mappedBy="account")
     */
    private $ownerCos;

    public function __construct()
    {
        $this->sousClasses = new ArrayCollection();
        $this->treasuries = new ArrayCollection();
        $this->products = new ArrayCollection();
        $this->optionSpents = new ArrayCollection();
        $this->creditedOperations = new ArrayCollection();
        $this->debitedOperations = new ArrayCollection();
        $this->auxiliaryCO = new ArrayCollection();
        $this->auxiliaryDO = new ArrayCollection();
        $this->providers = new ArrayCollection();
        $this->trustees = new ArrayCollection();
        $this->owners = new ArrayCollection();
        $this->ownerCos = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumero(): ?string
    {
        return $this->numero;
    }

    public function setNumero(?string $numero): self
    {
        $this->numero = $numero;

        return $this;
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

    public function getLibelleCourt(): ?string
    {
        return $this->libelleCourt;
    }

    public function setLibelleCourt(?string $libelleCourt): self
    {
        $this->libelleCourt = $libelleCourt;

        return $this;
    }

    public function getClasseParent(): ?self
    {
        return $this->classeParent;
    }

    public function setClasseParent(?self $classeParent): self
    {
        $this->classeParent = $classeParent;

        return $this;
    }

    /**
     * @return Collection<int, self>
     */
    public function getSousClasses(): Collection
    {
        return $this->sousClasses;
    }

    public function addSousClasse(self $sousClasse): self
    {
        if (!$this->sousClasses->contains($sousClasse)) {
            $this->sousClasses[] = $sousClasse;
            $sousClasse->setClasseParent($this);
        }

        return $this;
    }

    public function removeSousClasse(self $sousClasse): self
    {
        if ($this->sousClasses->removeElement($sousClasse)) {
            // set the owning side to null (unless already changed)
            if ($sousClasse->getClasseParent() === $this) {
                $sousClasse->setClasseParent(null);
            }
        }

        return $this;
    }

    public function getDefaultAccount(): ?DefaultAccount
    {
        return $this->defaultAccount;
    }

    public function setDefaultAccount(?DefaultAccount $defaultAccount): self
    {
        // unset the owning side of the relation if necessary
        if ($defaultAccount === null && $this->defaultAccount !== null) {
            $this->defaultAccount->setAccount(null);
        }

        // set the owning side of the relation if necessary
        if ($defaultAccount !== null && $defaultAccount->getAccount() !== $this) {
            $defaultAccount->setAccount($this);
        }

        $this->defaultAccount = $defaultAccount;

        return $this;
    }

    /**
     * @Groups({"account"})
     */
    public function getIsDefinedAsDefaultAccount(): bool {
        $trueOrFalse = false;

        if ($this->getDefaultAccount()) {
            $trueOrFalse = true;
        }

        return $trueOrFalse;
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
    * @Groups({"default", "product", "optionS", "spent", "defaultAccount", "provider"})               
    */
   function getSearchableTitle(): string
   {
       return 'Numéro de compte: ' . $this->numero;
   }

   /**
    * @Groups({"default", "product", "optionS", "spent", "defaultAccount", "provider"})                    
    */
   function getSearchableDetail(): string
   {
       return 'Libéllé du compte : ' . $this->libelle;
   }

   public function getModel(): ?PlanModel
   {
       return $this->model;
   }

   public function setModel(?PlanModel $model): self
   {
       $this->model = $model;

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
           $treasury->setAccount($this);
       }

       return $this;
   }

   public function removeTreasury(Treasury $treasury): self
   {
       if ($this->treasuries->removeElement($treasury)) {
           // set the owning side to null (unless already changed)
           if ($treasury->getAccount() === $this) {
               $treasury->setAccount(null);
           }
       }

       return $this;
   }

   /**
    * @Groups({"account"})
    */
   public function getNumeroParent() {
       $numero = null;
       if ($this->classeParent) {
        $numero = $this->getClasseParent()->getNumero();
       }
       return $numero;
   }

   /**
    * @Groups({"account"})
    */
   public function getParentUuid() {
       $uuid = null;
       if ($this->classeParent) {
        $uuid = $this->getClasseParent()->getUuid();
       }
       return $uuid;
   }

   public function getBaseNumero(): ?string
   {
       return $this->baseNumero;
   }

   public function setBaseNumero(?string $baseNumero): self
   {
       $this->baseNumero = $baseNumero;

       return $this;
   }

   public function getIsAuxiliary(): ?bool
   {
       return $this->isAuxiliary;
   }

   public function setIsAuxiliary(?bool $isAuxiliary): self
   {
       $this->isAuxiliary = $isAuxiliary;

       return $this;
   }

   /**
    * @return Collection<int, Product>
    */
   public function getProducts(): Collection
   {
       return $this->products;
   }

   public function addProduct(Product $product): self
   {
       if (!$this->products->contains($product)) {
           $this->products[] = $product;
           $product->setAccount($this);
       }

       return $this;
   }

   public function removeProduct(Product $product): self
   {
       if ($this->products->removeElement($product)) {
           // set the owning side to null (unless already changed)
           if ($product->getAccount() === $this) {
               $product->setAccount(null);
           }
       }

       return $this;
   }

   public function getProduct(): ?Product
   {
       return $this->product;
   }

   public function setProduct(?Product $product): self
   {
       // unset the owning side of the relation if necessary
       if ($product === null && $this->product !== null) {
           $this->product->setAuxiliairy(null);
       }

       // set the owning side of the relation if necessary
       if ($product !== null && $product->getAuxiliairy() !== $this) {
           $product->setAuxiliairy($this);
       }

       $this->product = $product;

       return $this;
   }

   public function getTreasury(): ?Treasury
   {
       return $this->treasury;
   }

   public function setTreasury(?Treasury $treasury): self
   {
       // unset the owning side of the relation if necessary
       if ($treasury === null && $this->treasury !== null) {
           $this->treasury->setAuxiliary(null);
       }

       // set the owning side of the relation if necessary
       if ($treasury !== null && $treasury->getAuxiliary() !== $this) {
           $treasury->setAuxiliary($this);
       }

       $this->treasury = $treasury;

       return $this;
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
           $optionSpent->setAccount($this);
       }

       return $this;
   }

   public function removeOptionSpent(OptionSpent $optionSpent): self
   {
       if ($this->optionSpents->removeElement($optionSpent)) {
           // set the owning side to null (unless already changed)
           if ($optionSpent->getAccount() === $this) {
               $optionSpent->setAccount(null);
           }
       }

       return $this;
   }

   /**
    * @return Collection<int, Operation>
    */
   public function getCreditedOperations(): Collection
   {
       return $this->creditedOperations;
   }

   public function addCreditedOperation(Operation $operation): self
   {
       if (!$this->creditedOperations->contains($operation)) {
           $this->creditedOperations[] = $operation;
           $operation->setCreditedAccount($this);
       }

       return $this;
   }

   public function removeCreditedOperation(Operation $operation): self
   {
       if ($this->creditedOperations->removeElement($operation)) {
           // set the owning side to null (unless already changed)
           if ($operation->getCreditedAccount() === $this) {
               $operation->setCreditedAccount(null);
           }
       }

       return $this;
   }

   /**
    * @return Collection<int, Operation>
    */
   public function getDebitedOperations(): Collection
   {
       return $this->debitedOperations;
   }

   public function addDebitedOperation(Operation $operation): self
   {
       if (!$this->debitedOperations->contains($operation)) {
           $this->debitedOperations[] = $operation;
           $operation->setCreditedAccount($this);
       }

       return $this;
   }

   public function removeDebitedOperation(Operation $operation): self
   {
       if ($this->debitedOperations->removeElement($operation)) {
           // set the owning side to null (unless already changed)
           if ($operation->getCreditedAccount() === $this) {
               $operation->setCreditedAccount(null);
           }
       }

       return $this;
   }

   /**
    * @return Collection<int, Operation>
    */
   public function getAuxiliaryCO(): Collection
   {
       return $this->auxiliaryCO;
   }

   public function addAuxiliaryCO(Operation $auxiliaryCO): self
   {
       if (!$this->auxiliaryCO->contains($auxiliaryCO)) {
           $this->auxiliaryCO[] = $auxiliaryCO;
           $auxiliaryCO->setAuxiliaryC($this);
       }

       return $this;
   }

   public function removeAuxiliaryCO(Operation $auxiliaryCO): self
   {
       if ($this->auxiliaryCO->removeElement($auxiliaryCO)) {
           // set the owning side to null (unless already changed)
           if ($auxiliaryCO->getAuxiliaryC() === $this) {
               $auxiliaryCO->setAuxiliaryC(null);
           }
       }

       return $this;
   }

   /**
    * @return Collection<int, Operation>
    */
   public function getAuxiliaryDO(): Collection
   {
       return $this->auxiliaryDO;
   }

   public function addAuxiliaryDO(Operation $auxiliaryDO): self
   {
       if (!$this->auxiliaryDO->contains($auxiliaryDO)) {
           $this->auxiliaryDO[] = $auxiliaryDO;
           $auxiliaryDO->setAuxiliaryD($this);
       }

       return $this;
   }

   public function removeAuxiliaryDO(Operation $auxiliaryDO): self
   {
       if ($this->auxiliaryDO->removeElement($auxiliaryDO)) {
           // set the owning side to null (unless already changed)
           if ($auxiliaryDO->getAuxiliaryD() === $this) {
               $auxiliaryDO->setAuxiliaryD(null);
           }
       }

       return $this;
   }

   /**
    * @return Collection<int, Provider>
    */
   public function getProviders(): Collection
   {
       return $this->providers;
   }

   public function addProvider(Provider $provider): self
   {
       if (!$this->providers->contains($provider)) {
           $this->providers[] = $provider;
           $provider->setAccount($this);
       }

       return $this;
   }

   public function removeProvider(Provider $provider): self
   {
       if ($this->providers->removeElement($provider)) {
           // set the owning side to null (unless already changed)
           if ($provider->getAccount() === $this) {
               $provider->setAccount(null);
           }
       }

       return $this;
   }

   public function getProvider(): ?Provider
   {
       return $this->provider;
   }

   public function setProvider(?Provider $provider): self
   {
       // unset the owning side of the relation if necessary
       if ($provider === null && $this->provider !== null) {
           $this->provider->setAuxiliary(null);
       }

       // set the owning side of the relation if necessary
       if ($provider !== null && $provider->getAuxiliary() !== $this) {
           $provider->setAuxiliary($this);
       }

       $this->provider = $provider;

       return $this;
   }

   /**
    * @return Collection<int, Trustee>
    */
   public function getTrustees(): Collection
   {
       return $this->trustees;
   }

   public function addTrustee(Trustee $trustee): self
   {
       if (!$this->trustees->contains($trustee)) {
           $this->trustees[] = $trustee;
           $trustee->setAccount($this);
       }

       return $this;
   }

   public function removeTrustee(Trustee $trustee): self
   {
       if ($this->trustees->removeElement($trustee)) {
           // set the owning side to null (unless already changed)
           if ($trustee->getAccount() === $this) {
               $trustee->setAccount(null);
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
       // unset the owning side of the relation if necessary
       if ($trustee === null && $this->trustee !== null) {
           $this->trustee->setAuxiliairy(null);
       }

       // set the owning side of the relation if necessary
       if ($trustee !== null && $trustee->getAuxiliairy() !== $this) {
           $trustee->setAuxiliairy($this);
       }

       $this->trustee = $trustee;

       return $this;
   }

   /**
    * @return Collection<int, Owner>
    */
   public function getOwners(): Collection
   {
       return $this->owners;
   }

   public function addOwner(Owner $owner): self
   {
       if (!$this->owners->contains($owner)) {
           $this->owners[] = $owner;
           $owner->setAccount($this);
       }

       return $this;
   }

   public function removeOwner(Owner $owner): self
   {
       if ($this->owners->removeElement($owner)) {
           // set the owning side to null (unless already changed)
           if ($owner->getAccount() === $this) {
               $owner->setAccount(null);
           }
       }

       return $this;
   }

   public function getOwner(): ?Owner
   {
       return $this->owner;
   }

   public function setOwner(?Owner $owner): self
   {
       // unset the owning side of the relation if necessary
       if ($owner === null && $this->owner !== null) {
           $this->owner->setAuxiliary(null);
       }

       // set the owning side of the relation if necessary
       if ($owner !== null && $owner->getAuxiliary() !== $this) {
           $owner->setAuxiliary($this);
       }

       $this->owner = $owner;

       return $this;
   }

   public function getOwnerCo(): ?OwnerCo
   {
       return $this->ownerCo;
   }

   public function setOwnerCo(?OwnerCo $ownerCo): self
   {
       // unset the owning side of the relation if necessary
       if ($ownerCo === null && $this->ownerCo !== null) {
           $this->ownerCo->setAuxiliary(null);
       }

       // set the owning side of the relation if necessary
       if ($ownerCo !== null && $ownerCo->getAuxiliary() !== $this) {
           $ownerCo->setAuxiliary($this);
       }

       $this->ownerCo = $ownerCo;

       return $this;
   }

   /**
    * @return Collection<int, OwnerCo>
    */
   public function getOwnerCos(): Collection
   {
       return $this->ownerCos;
   }

   public function addOwnerCo(OwnerCo $ownerCo): self
   {
       if (!$this->ownerCos->contains($ownerCo)) {
           $this->ownerCos[] = $ownerCo;
           $ownerCo->setAccount($this);
       }

       return $this;
   }

   public function removeOwnerCo(OwnerCo $ownerCo): self
   {
       if ($this->ownerCos->removeElement($ownerCo)) {
           // set the owning side to null (unless already changed)
           if ($ownerCo->getAccount() === $this) {
               $ownerCo->setAccount(null);
           }
       }

       return $this;
   }
}
