<?php

namespace App\Entity\Accounting;

use App\Entity\Admin\Agency;
use App\Entity\Trustee\Trustee;
use App\Repository\Accounting\OperationRepository;
use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\Mapping\Annotation as Gedmo;

/**
 * @ORM\Entity(repositoryClass=OperationRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Operation
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectTrait;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity=Account::class, inversedBy="creditedOperations")
     * @Groups({"operation"})
     */
    private $creditedAccount;

    /**
     * @ORM\ManyToOne(targetEntity=Account::class, inversedBy="debitedOperations")
     * @Groups({"operation"})
     */
    private $debitedAccount;

    /**
     * @ORM\Column(type="bigint", nullable=true)
     * @Groups({"operation"})
     */
    private $creditedAmount;

    /**
     * @ORM\Column(type="bigint", nullable=true)
     * @Groups({"operation"})
     */
    private $debitedAmount;

    /**
     * @ORM\ManyToOne(targetEntity=Log::class, inversedBy="operations")
     * @Groups({"operation"})
     */
    private $log;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"operation"})
     */
    private $dateOp;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"operation"})
     */
    private $libelle;

    /**
     * @ORM\ManyToOne(targetEntity=Account::class, inversedBy="auxiliaryCO")
     * @Groups({"operation"})
     */
    private $auxiliaryC;

    /**
     * @ORM\ManyToOne(targetEntity=Account::class, inversedBy="auxiliaryDO")
     * @Groups({"operation"})
     */
    private $auxiliaryD;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"operation"})
     */
    private $mode;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="operations")
     */
    private $agency;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"operation"})
     */
    private $isVentilated;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="operations")
     * @Groups({"operation"})
     */
    private $trustee;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCreditedAccount(): ?Account
    {
        return $this->creditedAccount;
    }

    public function setCreditedAccount(?Account $creditedAccount): self
    {
        $this->creditedAccount = $creditedAccount;

        return $this;
    }

    public function getDebitedAccount(): ?Account
    {
        return $this->debitedAccount;
    }

    public function setDebitedAccount(?Account $debitedAccount): self
    {
        $this->debitedAccount = $debitedAccount;

        return $this;
    }

    public function getCreditedAmount(): ?string
    {
        return $this->creditedAmount;
    }

    public function setCreditedAmount(?string $creditedAmount): self
    {
        $this->creditedAmount = $creditedAmount;

        return $this;
    }

    public function getDebitedAmount(): ?string
    {
        return $this->debitedAmount;
    }

    public function setDebitedAmount(?string $debitedAmount): self
    {
        $this->debitedAmount = $debitedAmount;

        return $this;
    }

    public function getLog(): ?Log
    {
        return $this->log;
    }

    public function setLog(?Log $log): self
    {
        $this->log = $log;

        return $this;
    }

    public function getDateOp(): ?\DateTimeInterface
    {
        return $this->dateOp;
    }

    public function setDateOp(?\DateTimeInterface $dateOp): self
    {
        $this->dateOp = $dateOp;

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

    public function getAuxiliaryC(): ?Account
    {
        return $this->auxiliaryC;
    }

    public function setAuxiliaryC(?Account $auiliaryC): self
    {
        $this->auxiliaryC = $auiliaryC;

        return $this;
    }

    public function getAuxiliaryD(): ?Account
    {
        return $this->auxiliaryD;
    }

    public function setAuxiliaryD(?Account $auxiliaryD): self
    {
        $this->auxiliaryD = $auxiliaryD;

        return $this;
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

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(?Agency $agency): self
    {
        $this->agency = $agency;

        return $this;
    }

    public function getIsVentilated(): ?bool
    {
        return $this->isVentilated;
    }

    public function setIsVentilated(?bool $isVentilated): self
    {
        $this->isVentilated = $isVentilated;

        return $this;
    }

    /**
     * @Groups({"operation"})
     */
    public function getIsCredited(): ?bool
    {
        $trueOrfalse = false;
        if ($this->creditedAmount && !$this->debitedAmount) {
            $trueOrfalse = true;
        }

        return $trueOrfalse;
    }

    /**
     * @Groups({"operation"})
     */
    public function getIsDebited(): ?bool
    {
        $trueOrfalse = false;
        if ($this->debitedAmount && !$this->creditedAmount) {
            $trueOrfalse = true;
        }

        return $trueOrfalse;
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
}
