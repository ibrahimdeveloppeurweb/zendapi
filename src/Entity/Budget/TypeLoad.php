<?php

namespace App\Entity\Budget;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\Spent;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Accounting\Account;
use App\Entity\Client\FundRequest;
use App\Entity\Provider\InvoiceCo;
use App\Entity\Budget\LoadCategory;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;


/**
 * @ORM\Entity(repositoryClass=TypeLoadRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class TypeLoad
{

    use PhotoTrait;
    use QrCodeTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"load", "load-category"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"loadT","load-category", "budget", "fund", "invoiceCo", "construction", "quote", "providerC"})
     * @Searchable
     */
    private $libelle;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="typeLoad")
     */
    private $agency;

    /**
     * @ORM\OneToOne(targetEntity=Account::class, cascade={"persist", "remove"})
     * @ORM\JoinColumn(nullable=true)
     */
    private $account;

    /**
     * @ORM\ManyToOne(targetEntity=LoadCategory::class, inversedBy="typeLoad")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"loadT", "budget"})
     */
    private $loadCategory;

    /**
     * @ORM\OneToMany(targetEntity=OptionBudget::class, mappedBy="typeLoad", cascade={"remove"})
     * @Groups({"loadT"})
     */
    private $optionBudgets;

    /**
     * @ORM\OneToMany(targetEntity=FundRequest::class, mappedBy="ligne", cascade={"remove"})
     */
    private $fundRequests;


    public function __construct()
    {
        $this->optionBudgets = new ArrayCollection();
        $this->fundRequests = new ArrayCollection();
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

    /**
     * @Groups({"load","default", "spent"})               
     */
    function getSearchableTitle(): string
    {
        return " Code: " . $this->code . ' ' . $this->libelle;
    }

    /**
     * @Groups({"load", "default", "spent"})                    
     */
    function getSearchableDetail(): string
    {
        return "Catégorie de charge: " . $this->loadCategory->getLibelle();
    }

    /**
     * @Groups({"loadT", "default", "spent"})                    
     */
    function getCategoryUuid(): string
    {
        return $this->loadCategory->getUuid();
    }


    /**
     * @Groups({"loadT", "default", "spent"})                    
     */
    function getCategoryLibelle(): string
    {
        return $this->loadCategory->getLibelle();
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

    public function getAccount(): ?Account
    {
        return $this->account;
    }

    public function setAccount(?Account $account): self
    {
        $this->account = $account;

        return $this;
    }

    public function getLoadCategory(): ?LoadCategory
    {
        return $this->loadCategory;
    }

    public function setLoadCategory(?LoadCategory $loadCategory): self
    {
        $this->loadCategory = $loadCategory;

        return $this;
    }
    /**
     * @Groups({"load", "load-category", "loadT"})                    
     */
    public function getIsDelete(): bool
    {
        return count($this->optionBudgets) > 0 ? false : true;
    }

    /**
     * @return Collection<int, OptionBudget>
     */
    public function getOptionBudgets(): Collection
    {
        return $this->optionBudgets;
    }

    public function addOptionBudget(OptionBudget $optionBudget): self
    {
        if (!$this->optionBudgets->contains($optionBudget)) {
            $this->optionBudgets[] = $optionBudget;
            $optionBudget->setTypeLoad($this);
        }

        return $this;
    }

    public function removeOptionBudget(OptionBudget $optionBudget): self
    {
        if ($this->optionBudgets->removeElement($optionBudget)) {
            // set the owning side to null (unless already changed)
            if ($optionBudget->getTypeLoad() === $this) {
                $optionBudget->setTypeLoad(null);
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
            $fundRequest->setLigne($this);
        }

        return $this;
    }

    public function removeFundRequest(FundRequest $fundRequest): self
    {
        if ($this->fundRequests->removeElement($fundRequest)) {
            // set the owning side to null (unless already changed)
            if ($fundRequest->getLigne() === $this) {
                $fundRequest->setLigne(null);
            }
        }

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'TypeLoad/';
    }
}
