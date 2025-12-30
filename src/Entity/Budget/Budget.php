<?php

namespace App\Entity\Budget;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Entity\Trustee\Trustee;
use App\Traits\UserObjectTrait;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Trustee\FundsApeal;
use App\Entity\Provider\InvoiceCo;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=BudgetRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Budget
{
    const ETAT = [
        'BROUILLON' => 'BROUILLON',
        'ATTENTE' => 'ATTENTE', //  lorsque le budget est enregisté
        'EN COURS' => 'EN COURS', // lorsque le budget est envoyé en valida
        'CLOTURE' => 'CLOTURE', // lorsque le budget est envoyé en valida
        'VALIDE' => 'VALIDE', // lorsque le budget est valider
        'REJETER' => 'REJETER', // lorsque le budget est rejeter
    ];

    const STATUT = [
        'ACTIF' => 'ACTIF',
        'TERMINE' => 'TERMINE', // lorsque le budget est cloturer en fin dannée
    ];

    const GENERER = [
        'OUI' => 'OUI', // lorsque les appelles de fond sont générer
        'NON' => 'NON',
    ];

    use PhotoTrait;
    use QrCodeTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"load","budget", "load-category", "trustee"})
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="typeLoad")
     * @Groups({"budget"})
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="budget")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"budget"})
     */
    private $trustee;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"budget", "funds-apeal", "trustee", "home_co", "house_co", "trustee"})
     */
    private $etat = Budget::ETAT['BROUILLON'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"budget", "funds-apeal", "trustee", "home_co", "house_co", "trustee"})
     */
    private $statut = Budget::STATUT['ACTIF'];

    /**
     * @ORM\Column(type="string", length=3, nullable=true)
     * @Groups({"budget", "trustee"})
     */
    private $genererGeneral = Budget::GENERER['NON'];

    /**
     * @ORM\Column(type="string", length=3, nullable=true)
     * @Groups({"budget", "trustee"})
     */
    private $genererReserve = Budget::GENERER['NON'];

    /**
     * @ORM\OneToMany(targetEntity=OptionBudget::class, mappedBy="budget", cascade={"remove"})
     * @Groups({"budget"})
     */
    private $optionBudgets;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Trustee\FundsApeal", mappedBy="budget", cascade={"remove"})
     * @Groups({"budget"})
     */
    private $fundsApeals;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"budget", "funds-apeal", "trustee"})
     */
    private $anneeEx;

    public function __construct()
    {
        $this->optionBudgets = new ArrayCollection();
        $this->fundsApeals = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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
     * @Groups({"default"})               
     */
    function getSearchableTitle(): string
    {
        return  "BUDGET SYNDIC " . $this->trustee->getNom();
    }

    /**
     * @Groups({"default" ,"budget"})                    
     */
    function getSearchableDetail(): string
    {
        return $this->anneeEx;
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
     * @Groups({"default"})                    
     */
    function getCharges(): float
    {
        $total1 = 0;
        $total2 = 0;        
        $mandats = $this->trustee->getMandates();
        $mandatAnneeEx = null;
        foreach ($mandats as $mandat) {
            if ($mandat->getAnneeEx() === $this->anneeEx) {
                $mandatAnneeEx = $mandat;
                break; 
            }
        }
        //on reupere toutes les depenses et facture comprise dans la durée du mandat
        if ($mandatAnneeEx) {
            $dateD = $mandatAnneeEx->getDateD();
            $dateF = $mandatAnneeEx->getDateF();
            foreach ($this->optionBudgets as $option) {
                foreach ($option->getSpents() as $spent) {             
                    $spentDate = $spent->getDate();                
                    if ($spentDate >= $dateD && $spentDate <= $dateF) {
                        $total1 += $spent->getMontant();
                    }
                }
            }
            foreach ($this->optionBudgets as $option) {
                foreach ($option->getInvoiceCos() as $op) {              
                    $spentDate = $op->getDate();                
                    if ($spentDate >= $dateD && $spentDate <= $dateF) {
                        $total2 += $op->getMontant();
                    }
                }
            }
        }
        return $total1 + $total2;
    }

    /**
     * @Groups({"default"})                    
     */
    function getRestant(): float
    {
        $total = 0;
        if($this->etat === BUDGET::ETAT['CLOTURE']) {
            $total = $this->getValide() - $this->getCharges();
        }
        return $total;
    }


    /**
     * @Groups({"default", "budget", "funds-apeal"})                    
     */
    function getPrevu(): float
    {
        $total = 0;
        foreach ($this->optionBudgets as $option) {
            $total += $option->getMontantP();
        }
        return $total;
    }

    /**
     * @Groups({"default", "budget"})                    
     */
    function getValide(): float
    {
        $total = 0;
        foreach ($this->optionBudgets as $option) {
            $total += $option->getMontantV();
        }
        return $total;
    }


    /**
     * @Groups({"default", "budget"})                    
     */
    function getEcart(): float
    {
        $total = $this->getCharges() - $this->getValide();
        return $total;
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
    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(?string $statut): self
    {
        $this->statut = $statut;
        return $this;
    }

    /**
     * @return Collection<int, OptionBudget>
     */
    public function getOptionBudgets(): Collection
    {
        return $this->optionBudgets;
    }

    public function getAnneeEx(): ?int
    {
        return $this->anneeEx;
    }

    public function setAnneeEx(int $anneeEx): self
    {
        $this->anneeEx = $anneeEx;

        return $this;
    }

    /**
     * @Groups({"default"})                    
     */
    function getLibelle(): string
    {        
        return "BUDGET DU SYNDIC " . $this->trustee->getNom() . ' ANNÉE ' . $this->anneeEx;
    }

    /**
     * @Groups({"default", "budget"})                    
     */
    public function getIsDelete(): bool
    {
        $total = 0;
        foreach ($this->optionBudgets as $option) {
            $total += $option->getCharges();
        }

        return $total > 0 ? false : true;
    }

    public function addOptionBudget(OptionBudget $optionBudget): self
    {
        if (!$this->optionBudgets->contains($optionBudget)) {
            $this->optionBudgets[] = $optionBudget;
            $optionBudget->setBudget($this);
        }

        return $this;
    }

    public function removeOptionBudget(OptionBudget $optionBudget): self
    {
        if ($this->optionBudgets->removeElement($optionBudget)) {
            // set the owning side to null (unless already changed)
            if ($optionBudget->getBudget() === $this) {
                $optionBudget->setBudget(null);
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
            $fundsApeal->setBudget($this);
        }

        return $this;
    }

    public function removeFundsApeal(FundsApeal $fundsApeal): self
    {
        if ($this->fundsApeals->removeElement($fundsApeal)) {
            // set the owning side to null (unless already changed)
            if ($fundsApeal->getBudget() === $this) {
                $fundsApeal->setBudget(null);
            }
        }

        return $this;
    }

    public function getGenererGeneral(): ?string
    {
        return $this->genererGeneral;
    }

    public function setGenererGeneral(?string $genererGeneral): self
    {
        $this->genererGeneral = $genererGeneral;

        return $this;
    }

    /**
     * @Groups({"default", "budget"})                    
     */
    public function getGenerer(): ?string
    {
        return ($this->genererReserve && $this->genererGeneral) ? false : true;
    }

    public function getGenererReserve(): ?string
    {
        return $this->genererReserve;
    }

    public function setGenererReserve(?string $genererReserve): self
    {
        $this->genererReserve = $genererReserve;

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/trustee' . '/' . $this->getTrustee()->getUuid() . '/' . 'Budget/';
    }
}
