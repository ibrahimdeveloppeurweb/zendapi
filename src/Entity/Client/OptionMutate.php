<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\OptionMutateRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionMutateRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionMutate
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"optionM","mutate"})
     */
    private $qte = 0;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"optionM","mutate"})
     */
    private $tva = 0;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"optionM","mutate"})
     */
    private $oldTva = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"optionM","mutate"})
     */
    private $prix = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"optionM","mutate"})
     */
    private $oldPrix = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"optionM","mutate"})
     */
    private $remise = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"optionM","mutate"})
     */
    private $oldRemise = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"optionM","mutate"})
     */
    private $total = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"optionM","mutate"})
     */
    private $oldTotal = 0;

    /**
     * @ORM\ManyToOne(targetEntity=House::class)
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     */
    private $oldHouse;

    /**
     * @ORM\ManyToOne(targetEntity=Home::class)
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     */
    private $oldHome;

    /**
     * @ORM\ManyToOne(targetEntity=Lot::class)
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     */
    private $oldLot;

    /**
     * @ORM\ManyToOne(targetEntity=House::class, inversedBy="optionMutates")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     */
    private $newHouse;

    /**
     * @ORM\ManyToOne(targetEntity=Home::class, inversedBy="optionMutates")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     */
    private $newHome;

    /**
     * @ORM\ManyToOne(targetEntity=Lot::class, inversedBy="optionMutates")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     */
    private $newLot;

    /**
     * @ORM\ManyToOne(targetEntity=Mutate::class, inversedBy="options")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     */
    private $mutate;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionMutates")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQte(): ?string
    {
        return $this->qte;
    }

    public function setQte(string $qte): self
    {
        $this->qte = $qte;

        return $this;
    }

    public function getTva(): ?int
    {
        return $this->tva;
    }

    public function setTva(int $tva): self
    {
        $this->tva = $tva;

        return $this;
    }

    public function getOldTva(): ?int
    {
        return $this->oldTva;
    }

    public function setOldTva(int $oldTva): self
    {
        $this->oldTva = $oldTva;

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

    public function getOldPrix(): ?float
    {
        return $this->oldPrix;
    }

    public function setOldPrix(float $oldPrix): self
    {
        $this->oldPrix = $oldPrix;

        return $this;
    }

    public function getRemise(): ?float
    {
        return $this->remise;
    }

    public function setRemise(float $remise): self
    {
        $this->remise = $remise;

        return $this;
    }

    public function getOldRemise(): ?float
    {
        return $this->oldRemise;
    }

    public function setOldRemise(float $oldRemise): self
    {
        $this->oldRemise = $oldRemise;

        return $this;
    }

    public function getTotal(): ?float
    {
        return $this->total;
    }

    public function setTotal(float $total): self
    {
        $this->total = $total;

        return $this;
    }

    public function getOldTotal(): ?float
    {
        return $this->oldTotal;
    }

    public function setOldTotal(float $oldTotal): self
    {
        $this->oldTotal = $oldTotal;

        return $this;
    }

    public function getOldHouse(): ?House
    {
        return $this->oldHouse;
    }

    public function setOldHouse(?House $oldHouse): self
    {
        $this->oldHouse = $oldHouse;

        return $this;
    }

    public function getOldHome(): ?Home
    {
        return $this->oldHome;
    }

    public function setOldHome(?Home $oldHome): self
    {
        $this->oldHome = $oldHome;

        return $this;
    }

    public function getOldLot(): ?Lot
    {
        return $this->oldLot;
    }

    public function setOldLot(?Lot $oldLot): self
    {
        $this->oldLot = $oldLot;

        return $this;
    }

    public function getNewHouse(): ?House
    {
        return $this->newHouse;
    }

    public function setNewHouse(?House $newHouse): self
    {
        $this->newHouse = $newHouse;

        return $this;
    }

    public function getNewHome(): ?Home
    {
        return $this->newHome;
    }

    public function setNewHome(?Home $newHome): self
    {
        $this->newHome = $newHome;

        return $this;
    }

    public function getNewLot(): ?Lot
    {
        return $this->newLot;
    }

    public function setNewLot(?Lot $newLot): self
    {
        $this->newLot = $newLot;

        return $this;
    }

    public function getMutate(): ?Mutate
    {
        return $this->mutate;
    }

    public function setMutate(?Mutate $mutate): self
    {
        $this->mutate = $mutate;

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
     * @Groups({"optionM","mutate"})
     */
    public function getOld()
    {
        $old = null;
        if ($this->getOldHouse() !== null) {
            $old = $this->getOldHouse();
        } else if($this->getOldHome() !== null) {
            $old = $this->getOldHome();
        }else{            
            $old = $this->getOldLot();
        }
        return $old;
    }

    /**
     * @Groups({"optionM","mutate"})
     */
    public function getNew()
    {
        $new = null;
        if ($this->getNewHouse() !== null) {
            $new = $this->getNewHouse();
        } else if($this->getNewHome() !== null) {
            $new = $this->getNewHome();
        }else{            
            $new = $this->getNewLot();
        }
        return $new;
    }
}
