<?php

namespace App\Entity\Trustee;

use App\Entity\Accounting\Operation;
use App\Entity\Admin\User;
use App\Entity\Client\OwnerCo;
use App\Entity\Client\QuoteOwner;
use App\Entity\Client\Spent;
use App\Entity\Client\Home;
use App\Entity\Client\Rental;
use App\Entity\Client\Quote;
use App\Entity\Extra\Folder;
use App\Entity\Client\Owner;
use App\Entity\Budget\Budget;
use App\Entity\Client\Tenant;
use App\Entity\Extra\Country;
use App\Entity\Accounting\Log;
use App\Entity\Client\Treasury;
use App\Entity\Accounting\Account;
use App\Entity\Provider\InvoiceCo;
use App\Entity\Provider\InvoiceCoOwner;
use App\Entity\Provider\ProviderContract;
use App\Repository\Trustee\TrusteeRepository;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\Mandate;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Entity\Budget\TypeLoad;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\Construction;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=TrusteeRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks() 
 */
class Trustee
{
    use PhotoTrait;
    use FolderTrait;
    use QrCodeTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;

    const MODE_COTISATION = [
        'TANTIEME' => 'TANTIEME',
        'MONTANT_FIXE' => 'MONTANT_FIXE' 
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"trustee"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=false)
     * @Searchable()     
     * @Groups({"trustee", "year", "infrastructure", "house_co", "home_co", "mandate-trustee", "budget", "construction", "quote", "tantieme",  "invoiceCo", "log", "treasury", "homeco-lot", "houseco-lot", "funds-apeal", "providerC", "funds-payment", "tantieme-type"})
     */
    private $nom;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"trustee", "mandate-trustee", "tantieme", "budget", "home_co", "funds-apeal"})
     */
    private $ville;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"trustee", "tantieme", "budget", "home_co", "funds-apeal"})
     */
    private $commune;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"trustee", "budget", "home_co", "funds-apeal"})
     */
    private $quartier;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"trustee", "budget", "home_co", "funds-apeal"})
     */
    private $cheque = 'SIMAU';

    /**
     * @ORM\Column(type="float", length=255, nullable=true)
     * @Groups({"trustee"})
     */
    private $lng;

    /**
     * @ORM\Column(type="float", length=255, nullable=true)
     * @Groups({"trustee"})
     */
    private $lat;


    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"trustee", "budget", "home_co", "funds-apeal"})
     */
    private $mode = Trustee::MODE_COTISATION['TANTIEME'];

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"trustee"})
     */
    private $montantCotisation = 0;

    /**
     * @ORM\ManyToOne(targetEntity=App\Entity\Admin\Agency::class, inversedBy="trustees")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=App\Entity\Extra\Country::class, inversedBy="trustees")
     * @Groups({"trustee", "tantieme"})
     * @ORM\JoinColumn(nullable=true)
     */
    private $pays;

    /**
     * @ORM\OneToMany(targetEntity=App\Entity\Trustee\HouseCo::class, mappedBy="trustee", cascade={"remove"})
     */
    private $housesCo;

    /**
     * @ORM\OneToMany(targetEntity=App\Entity\Trustee\HomeCo::class, mappedBy="trustee", cascade={"remove"})
     */
    private $homesCo;

    /**
     * @ORM\OneToMany(targetEntity=Rental::class, mappedBy="trustee", cascade={"remove"})
     */
    private $rentals;

    /**
     * @ORM\OneToMany(targetEntity=Infrastructure::class, mappedBy="trustee")
     */
    private $infrastructures;

    /**
     * Mois de debut de l'exercice comptable
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"trustee"})
     */
    private $debutExercice;

    /**
     * @ORM\OneToMany(targetEntity=Construction::class, mappedBy="agency", cascade={"remove"})
     */
    private $constructions;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCo::class, mappedBy="trustee")
     */
    private $invoices;

    /**
     * @ORM\OneToMany(targetEntity=MandateSyndic::class, mappedBy="trustee")
     */
    private $mandates;

    /**
     * @ORM\OneToMany(targetEntity=App\Entity\Client\Owner::class, mappedBy="trustee")
     */
    private $owners;

    /**
     * @ORM\OneToMany(targetEntity=App\Entity\Client\Tenant::class, mappedBy="trustee")
     */
    private $tenants;

    /**
     * @ORM\ManyToMany(targetEntity=TypeTantieme::class, mappedBy="trustees", cascade={"remove"})
     * @ORM\JoinColumn(name="typeTantieme", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    private $typeTantiemes;

    /**
     * @ORM\OneToMany(targetEntity=Tantieme::class, mappedBy="trustee")
     */
    private $tantiemes;

    /**
     * @ORM\OneToMany(targetEntity=Spent::class, mappedBy="trustee")
     */
    private $spents;

    /**
     * @ORM\OneToMany(targetEntity=ProviderContract::class, mappedBy="trustee")
     */
    private $providerContracts;

    /**
     * @ORM\OneToMany(targetEntity=FundsApeal::class, mappedBy="trustee")
     */
    private $fundsApeals;

    /**
     * @ORM\OneToMany(targetEntity=FundsPayment::class, mappedBy="trustee")
     */
    private $fundsPayments;

    /**
     * @ORM\OneToMany(targetEntity=Budget::class, mappedBy="trustee")
     * @Groups({"trustee"})
     */
    private $budget;

    /**
     * @ORM\ManyToOne(targetEntity=Account::class, inversedBy="trustees")
     * @Groups({"trustee"})
     */
    private $account;

    /**
     * @ORM\OneToOne(targetEntity=Account::class, inversedBy="trustee", cascade={"persist", "remove"})
     * @Groups({"trustee"})
     */
    private $auxiliairy;

    /**
     * @ORM\OneToMany(targetEntity=Operation::class, mappedBy="trustee")
     */
    private $operations;

    /**
     * @ORM\OneToMany(targetEntity=OwnerCo::class, mappedBy="trustee")
     */

    private $ownerCos;

    /**
     * @ORM\OneToMany(targetEntity=QuoteOwner::class, mappedBy="trustee")
     */
    private $quoteOwners;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCoOwner::class, mappedBy="trustee")
     */
    private $invoiceCoOwners;

   



    public function __construct()
    {
        $this->housesCo = new ArrayCollection();
        $this->homesCo = new ArrayCollection();
        $this->rentals = new ArrayCollection();
        $this->constructions = new ArrayCollection();
        $this->invoices = new ArrayCollection();
        $this->mandates = new ArrayCollection();
        $this->infrastructures = new ArrayCollection();
        $this->owners = new ArrayCollection();
        $this->tenants = new ArrayCollection();
        $this->tantiemes = new ArrayCollection();
        $this->typeTantiemes = new ArrayCollection();
        $this->spents = new ArrayCollection();
        $this->providerContracts = new ArrayCollection();
        $this->fundsApeals = new ArrayCollection();
        $this->fundsPayments = new ArrayCollection();
        $this->budget = new ArrayCollection();
        $this->operations = new ArrayCollection();
        $this->ownerCos = new ArrayCollection();
        $this->quoteOwners = new ArrayCollection();
        $this->invoiceCoOwners = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): self
    {
        $this->nom = $nom;

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(?string $ville): self
    {
        $this->ville = $ville;

        return $this;
    }

    public function getCommune(): ?string
    {
        return $this->commune;
    }

    public function setCommune(?string $commune): self
    {
        $this->commune = $commune;

        return $this;
    }

    public function getQuartier(): ?string
    {
        return $this->quartier;
    }

    public function setQuartier(?string $quartier): self
    {
        $this->quartier = $quartier;

        return $this;
    }

    public function getCheque(): ?string
    {
        return $this->cheque;
    }

    public function setCheque(?string $cheque): self
    {
        $this->cheque = $cheque;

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

    public function getDebutExercice(): ?int
    {
        return $this->debutExercice;
    }

    public function setDebutExercice(?int $debutExercice): self
    {
        $this->debutExercice = $debutExercice;

        return $this;
    }

    /**
     * @return Collection<int, HouseCo>
     */
    public function getHousesCo(): Collection
    {
        return $this->housesCo;
    }

    public function addHousesCo(HouseCo $housesCo): self
    {
        if (!$this->housesCo->contains($housesCo)) {
            $this->housesCo[] = $housesCo;
            $housesCo->setTrustee($this);
        }

        return $this;
    }

    public function removeHousesCo(HouseCo $housesCo): self
    {
        if ($this->housesCo->removeElement($housesCo)) {
            // set the owning side to null (unless already changed)
            if ($housesCo->getTrustee() === $this) {
                $housesCo->setTrustee(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, HomeCo>
     */
    public function getHomesCo(): Collection
    {
        return $this->homesCo;
    }

    public function addHomesCo(HomeCo $homesCo): self
    {
        if (!$this->homesCo->contains($homesCo)) {
            $this->homesCo[] = $homesCo;
            $homesCo->setTrustee($this);
        }

        return $this;
    }

    public function removeHomesCo(HomeCo $homesCo): self
    {
        if ($this->homesCo->removeElement($homesCo)) {
            // set the owning side to null (unless already changed)
            if ($homesCo->getTrustee() === $this) {
                $homesCo->setTrustee(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"default"})               
     */
    function getSearchableTitle(): string
    {
        return $this->nom;
    }

    /**
     * @Groups({"default"})                    
     */
    function getSearchableDetail(): string
    {
        return 'Lieu: ' . $this->ville . ', ' . $this->commune;
    }

    /**
     * @return Collection|Construction[]
     */
    public function getConstructions()
    {
        return $this->constructions;
    }

    public function addConstruction(Construction $construction): self
    {
        if (!$this->constructions->contains($construction)) {
            $this->constructions[] = $construction;
            $construction->setTrustee($this);
        }

        return $this;
    }

    public function removeConstruction(Construction $construction): self
    {
        if ($this->constructions->contains($construction)) {
            $this->constructions->removeElement($construction);
            if ($construction->getAgency() === $this) {
                $construction->setAgency(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, InvoiceCo>
     */
    public function getInvoices(): Collection
    {
        return $this->invoices;
    }

    public function addInvoice(InvoiceCo $invoice): self
    {
        if (!$this->invoices->contains($invoice)) {
            $this->invoices[] = $invoice;
            $invoice->setTrustee($this);
        }

        return $this;
    }

    public function removeInvoice(InvoiceCo $invoice): self
    {
        if ($this->invoices->removeElement($invoice)) {
            // set the owning side to null (unless already changed)
            if ($invoice->getTrustee() === $this) {
                $invoice->setTrustee(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Infrastructure>
     */
    public function getInfrastructures(): Collection
    {
        return $this->infrastructures;
    }

    public function addInfrastructure(Infrastructure $infrastructure): self
    {
        if (!$this->infrastructures->contains($infrastructure)) {
            $this->infrastructures[] = $infrastructure;
            $infrastructure->setTrustee($this);
        }

        return $this;
    }

    public function removeInfrastructure(Infrastructure $infrastructure): self
    {
        if ($this->infrastructures->removeElement($infrastructure)) {
            // set the owning side to null (unless already changed)
            if ($infrastructure->getTrustee() === $this) {
                $infrastructure->setTrustee(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, MandateSyndic>
     */
    public function getMandates(): Collection
    {
        return $this->mandates;
    }

    /**
     * Retourne le mandat actuel
     * @Groups({"trustee","budget"})  
     */
    public function getCurrentMandate()
    {
        $mandates = $this->mandates->toArray();
        usort($mandates, function ($a, $b) {
            return $a->getAnneeEx() - $b->getAnneeEx();
        });
        $mandat = end($mandates);
        
        if ($mandat && $mandat->getEtat() === 'VALIDE') {
            return $mandat;
        }
        return null;
    }

    public function compareByAnneeExDesc($a, $b) {
        return $b->getAnneeEx() - $a->getAnneeEx();
    }

    public function addMandate(MandateSyndic $mandate): self
    {
        if (!$this->mandates->contains($mandate)) {
            $this->mandates[] = $mandate;
            $mandate->setTrustee($this);
        }

        return $this;
    }

    public function removeMandate(MandateSyndic $mandate): self
    {
        if ($this->mandates->removeElement($mandate)) {
            // set the owning side to null (unless already changed)
            if ($mandate->getTrustee() === $this) {
                $mandate->setTrustee(null);
            }
        }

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
            $owner->setTrustee($this);
        }

        return $this;
    }

    public function removeOwner(Owner $owner): self
    {
        if ($this->owners->removeElement($owner)) {
            // set the owning side to null (unless already changed)
            if ($owner->getTrustee() === $this) {
                $owner->setTrustee(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Tenant>
     */
    public function getTenants(): Collection
    {
        return $this->tenants;
    }

    public function addTenant(Tenant $tenant): self
    {
        if (!$this->tenants->contains($tenant)) {
            $this->tenants[] = $tenant;
            $tenant->setTrustee($this);
        }

        return $this;
    }

    public function removeTenant(Tenant $tenant): self
    {
        if ($this->tenants->removeElement($tenant)) {
            // set the owning side to null (unless already changed)
            if ($tenant->getTrustee() === $this) {
                $tenant->setTrustee(null);
            }
        }

        return $this;
    }

    public function getLng(): ?float
    {
        return $this->lng;
    }

    public function setLng(?float $lng): self
    {
        $this->lng = $lng;

        return $this;
    }

    public function getLat(): ?float
    {
        return $this->lat;
    }

    public function setLat(?float $lat): self
    {
        $this->lat = $lat;

        return $this;
    }

    /**
     * @return Collection<int, Tantieme>
     */
    public function getTantiemes(): Collection
    {
        return $this->tantiemes;
    }

    public function addTantieme(Tantieme $tantieme): self
    {
        if (!$this->tantiemes->contains($tantieme)) {
            $this->tantiemes[] = $tantieme;
            $tantieme->setTrustee($this);
        }

        return $this;
    }

    public function removeTantieme(Tantieme $tantieme): self
    {
        if ($this->tantiemes->removeElement($tantieme)) {
            // set the owning side to null (unless already changed)
            if ($tantieme->getTrustee() === $this) {
                $tantieme->setTrustee(null);
            }
        }

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'trustee/';
    }

    public function getPays(): ?Country
    {
        return $this->pays;
    }

    public function setPays(?Country $pays): self
    {
        $this->pays = $pays;

        return $this;
    }

    public function getIsDelete(): bool
    {
        return (count($this->housesCo) > 0 ||
            count($this->homesCo) > 0 ||
            count($this->infrastructures) > 0 ||
            count($this->constructions) > 0 ||
            count($this->invoices) > 0 ||
            count($this->mandates) > 0 ||
            count($this->owners) > 0 ||
            count($this->tenants) > 0 ||
            count($this->tantiemes) > 0
        ) ? false : true;
    }

    /**
     * Retourne le l'année d'exercice actuel
     * @Groups({"default", "trustee"})               
     */
    public function getHasHomeCo()
    {
        return (count($this->homesCo) > 0);
    }


    /**
     * Retourne le l'année d'exercice actuel
     * @Groups({"default"})               
     */
    public function getCurrentYear()
    {
        if ($this->getCurrentMandate()) {
            return "Année d'exercice " . $this->getCurrentMandate()->getAnneeEx();
        }
    }

    /**
     * @return array
     * @Groups({"trustee"})  
     */
    public function getTantieme()
    {
        $types = $this->typeTantiemes;
        $typeTantiemes = [];

        foreach ($types as $k => $v) {
            $typeTantiemes[] = $types[$k]->getUuid();
        }
        return $typeTantiemes;
    }

    /**
     * @return Collection<int, TypeTantieme>
     */
    public function getTypeTantiemes(): Collection
    {
        return $this->typeTantiemes;
    }

    public function addTypeTantieme(TypeTantieme $typeTantieme): self
    {
        if (!$this->typeTantiemes->contains($typeTantieme)) {
            $this->typeTantiemes[] = $typeTantieme;
            $typeTantieme->addTrustee($this);
        }

        return $this;
    }

    public function removeTypeTantieme(TypeTantieme $typeTantieme): self
    {
        if ($this->typeTantiemes->removeElement($typeTantieme)) {
            $typeTantieme->removeTrustee($this);
        }

        return $this;
    }

    /**
     * Vérifie si le syndic est lié à un mandat
     * @Groups({"trustee"})  
     */
    public function hasMandate()
    {
        return (count($this->mandates->toArray()) > 0) ? true : false;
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
            $spent->setTrustee($this);
        }
        return $this;
    }

    /**
     * @return Collection<int, ProviderContract>
     */
    public function getProviderContracts(): Collection
    {
        return $this->providerContracts;
    }

    public function addProviderContract(ProviderContract $providerContract): self
    {
        if (!$this->providerContracts->contains($providerContract)) {
            $this->providerContracts[] = $providerContract;
            $providerContract->setTrustee($this);
        }

        return $this;
    }

    public function removeSpent(Spent $spent): self
    {
        if ($this->spents->removeElement($spent)) {
            // set the owning side to null (unless already changed)
            if ($spent->getTrustee() === $this) {
                $spent->setTrustee(null);
            }
        }
        return $this;
    }

    public function removeProviderContract(ProviderContract $providerContract): self
    {
        if ($this->providerContracts->removeElement($providerContract)) {
            // set the owning side to null (unless already changed)
            if ($providerContract->getTrustee() === $this) {
                $providerContract->setTrustee(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, FundsApeal>
     */
    public function getFundsApeals(): Collection
    {
        return $this->fundsApeals;
    }

    public function addFundsApeal(FundsApeal $fundsApeal): self
    {
        if (!$this->fundsApeals->contains($fundsApeal)) {
            $this->fundsApeals[] = $fundsApeal;
            $fundsApeal->setTrustee($this);
        }

        return $this;
    }

    public function removeFundsApeal(FundsApeal $fundsApeal): self
    {
        if ($this->fundsApeals->removeElement($fundsApeal)) {
            // set the owning side to null (unless already changed)
            if ($fundsApeal->getTrustee() === $this) {
                $fundsApeal->setTrustee(null);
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
            $fundsPayment->setTrustee($this);
        }

        return $this;
    }

    public function removeFundsPayment(FundsPayment $fundsPayment): self
    {
        if ($this->fundsPayments->removeElement($fundsPayment)) {
            // set the owning side to null (unless already changed)
            if ($fundsPayment->getTrustee() === $this) {
                $fundsPayment->setTrustee(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Budget>
     */
    public function getBudget(): Collection
    {
        return $this->budget;
    }

    public function addBudget(Budget $budget): self
    {
        if (!$this->budget->contains($budget)) {
            $this->budget[] = $budget;
            $budget->setTrustee($this);
        }

        return $this;
    }

    public function removeBudget(Budget $budget): self
    {
        if ($this->budget->removeElement($budget)) {
            // set the owning side to null (unless already changed)
            if ($budget->getTrustee() === $this) {
                $budget->setTrustee(null);
            }
        }

        return $this;
    }

    /**
     * Retourne le budget actuel
     * @Groups({"trustee", "home_co", "house_co"})  
     */
    public function getCurrentBudget()
    {
        $budgets = $this->budget->toArray();
        return end($budgets);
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
            $operation->setTrustee($this);
        }

        return $this;
    }

    public function removeOperation(Operation $operation): self
    {
        if ($this->operations->removeElement($operation)) {
            // set the owning side to null (unless already changed)
            if ($operation->getTrustee() === $this) {
                $operation->setTrustee(null);
            }
        }

        return $this;
    }

    /**
     * Montant total débité
     * @Groups({"trustee"})
     */
    public function getDebit()
    {
        $debit = 0;
        $payments = [];
        $etat = [];
        foreach ($this->invoices as $k => $v) {
            $payments[] = $this->invoices[$k]->getPayments();
            if($this->invoices[$k]->getEtat() == 'VALIDE'){
                foreach ($this->invoices[$k]->getPayments() as $k1 => $v1) {
                    if($this->invoices[$k]->getPayments()[$k1]->getEtat() == 'VALIDE') $debit += $this->invoices[$k]->getPayments()[$k1]->getMontant();
                 }
            }
         }
        return (float) $debit;
    }

    /**
     * Montant total crédité
     * @Groups({"trustee"})
     */
    public function getCredit()
    {
        $credit = 0;
        foreach ($this->fundsPayments as $k => $v) {
           if($this->fundsPayments[$k]->getEtat() == FundsPayment::ETAT['VALIDE']) $credit += $this->fundsPayments[$k]->getMontant();
        }
        return (float) $credit;
    }

    /**
     * Montant total crédité par année
     * @Groups({"dashboard"})
     */
    public function getCreditByBudget($annee)
    {
        $credit = 0;
        if($annee){
            foreach ($this->fundsPayments as $payment) {
                if($payment->getEtat() == FundsPayment::ETAT['VALIDE'] && $payment->getFundsApeal()->getAnnee() == $annee) $credit += $payment->getMontant();
            }
            return (float) $credit;
        }
    }

    public function getMode(): ?string
    {
        return $this->mode;
    }

    public function setMode(?string $mode): self
    {
        $this->mode = $mode;

        return $this;
    }

    public function getMontantCotisation(): ?float
    {
        return $this->montantCotisation;
    }

    public function setMontantCotisation(?float $montantCotisation): self
    {
        $this->montantCotisation = $montantCotisation;

        return $this;
    }

    /**
     * @return Collection<int, Rental>
     */
    public function getRentals(): Collection
    {
        return $this->rentals;
    }

    public function addRental(Rental $rental): self
    {
        if (!$this->rentals->contains($rental)) {
            $this->rentals[] = $rental;
            $rental->setTrustee($this);
        }

        return $this;
    }

    public function removeRental(Rental $rental): self
    {
        if ($this->rentals->removeElement($rental)) {
            // set the owning side to null (unless already changed)
            if ($rental->getTrustee() === $this) {
                $rental->setTrustee(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"trustee"})
     */
    public function getLots()
    {
        $datas = [];
            foreach ($this->tantiemes as $key => $item) {
                if($item->getHouse()) {
                    $datas[$key]["label"] = $item->getHouse()->getSearchableTitle();
                    $datas[$key]["value"] = $item->getHouse()->getUuid();
                }
                
                if($item->getRental()) {
                    $datas[$key]["label"] = $item->getRental()->getLibelle();
                    $datas[$key]["value"] = $item->getRental()->getUuid();
                }
            }
        return $datas;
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
            $ownerCo->setTrustee($this);
        }

        return $this;
    }


    public function removeOwnerCo(OwnerCo $ownerCo): self

    {
        if ($this->ownerCos->removeElement($ownerCo)) {
            // set the owning side to null (unless already changed)
            
            if ($ownerCo->getTrustee() === $this) {
                $ownerCo->setTrustee(null);

            }
        }

        return $this;
    }

    /**
     * @return Collection<int, QuoteOwner>
     */
    public function getQuoteOwners(): Collection
    {
        return $this->quoteOwners;
    }

    public function addQuoteOwner(QuoteOwner $quoteOwner): self
    {
        if (!$this->quoteOwners->contains($quoteOwner)) {
            $this->quoteOwners[] = $quoteOwner;
            $quoteOwner->setTrustee($this);
        }

        return $this;
    }

    public function removeQuoteOwner(QuoteOwner $quoteOwner): self
    {
        if ($this->quoteOwners->removeElement($quoteOwner)) {
            // set the owning side to null (unless already changed)
            if ($quoteOwner->getTrustee() === $this) {
                $quoteOwner->setTrustee(null);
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
            $invoiceCoOwner->setTrustee($this);
        }

        return $this;
    }

    public function removeInvoiceCoOwner(InvoiceCoOwner $invoiceCoOwner): self
    {
        if ($this->invoiceCoOwners->removeElement($invoiceCoOwner)) {
            // set the owning side to null (unless already changed)
            if ($invoiceCoOwner->getTrustee() === $this) {
                $invoiceCoOwner->setTrustee(null);
            }
        }

        return $this;
    }

   


  
}
