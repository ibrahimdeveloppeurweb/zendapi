<?php

namespace App\Entity\Accounting;

use App\Entity\Admin\Agency;
use App\Entity\Extra\Country;
use App\Helpers\EntityHelper;
use App\Repository\Accounting\PlanModelRepository;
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
 * @ORM\Entity(repositoryClass=PlanModelRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class PlanModel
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
     * @Groups({"planModel"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"planModel", "account"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"planModel"})
     */
    private $modelP;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="planModels")
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=Account::class, mappedBy="model")
     * @Groups({"planModel"})
     */
    private $accounts;

    /**
     * @ORM\ManyToOne(targetEntity=Country::class, inversedBy="planModels")
     * @Groups({"planModel"})
     */
    private $pays;

    public function __construct()
    {
        $this->accounts = new ArrayCollection();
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

    public function getModelP(): ?string
    {
        return $this->modelP;
    }

    public function setModelP(?string $modelP): self
    {
        $this->modelP = $modelP;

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

    /**
     * @Groups({"planModel", "account"})
     */
    function getSearchableTitle(): string
    {
        return $this->modelP;
    }

    /**
     * @Groups({"planModel", "account"})
     */
    function getSearchableDetail(): string
    {
        return $this->libelle;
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
     * @return Collection<int, Account>
     */
    public function getAccounts(): Collection
    {
        return $this->accounts;
    }

    public function addAccount(Account $account): self
    {
        if (!$this->accounts->contains($account)) {
            $this->accounts[] = $account;
            $account->setModel($this);
        }

        return $this;
    }

    public function removeAccount(Account $account): self
    {
        if ($this->accounts->removeElement($account)) {
            // set the owning side to null (unless already changed)
            if ($account->getModel() === $this) {
                $account->setModel(null);
            }
        }

        return $this;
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
}
