<?php

namespace App\Entity\Admin;

use App\Repository\Admin\PaystackAccountRepository;
use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Gedmo\Mapping\Annotation as Gedmo;

/**
 * @ORM\Entity(repositoryClass=PaystackAccountRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class PaystackAccount
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;

    const CHARGED = [
        "AGENCY" => "AGENCY",
        "TENANT" => "TENANT"
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"paystack", "agency"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paystack", "agency"})
     */
    private $accountNumber;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paystack", "agency"})
     */
    private $bankCode;

    /**
     * @ORM\Column(type="float")
     * @Groups({"paystack", "agency"})
     */
    private $percentageCharge = 0;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"paystack", "agency"})
     */
    private $active = false;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"paystack", "agency"})
     */
    private $description;

    /**
     * @ORM\OneToOne(targetEntity=Agency::class, inversedBy="paystackAccount", cascade={"persist", "remove"})
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paystack", "agency"})
     */
    private $businessName;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paystack", "agency"})
     */
    private $charged = self::CHARGED['AGENCY'];

    /**
     * @ORM\Column(type="integer")
     * @Groups({"paystack", "agency"})
     */
    private $paystackId;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paystack", "agency"})
     */
    private $paystackCode;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"paystack", "agency"})
     */
    private $isVerified = false;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paystack", "agency"})
     */
    private $settlementBank;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paystack", "agency"})
     */
    private $currency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAccountNumber(): ?string
    {
        return $this->accountNumber;
    }

    public function setAccountNumber(string $accountNumber): self
    {
        $this->accountNumber = $accountNumber;

        return $this;
    }

    public function getBankCode(): ?string
    {
        return $this->bankCode;
    }

    public function setBankCode(?string $bankCode): self
    {
        $this->bankCode = $bankCode;

        return $this;
    }

    public function getPercentageCharge(): ?float
    {
        return $this->percentageCharge;
    }

    public function setPercentageCharge(float $percentageCharge): self
    {
        $this->percentageCharge = $percentageCharge;

        return $this;
    }

    public function getActive(): ?bool
    {
        return $this->active;
    }

    public function setActive(bool $active): self
    {
        $this->active = $active;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(Agency $agency): self
    {
        $this->agency = $agency;

        return $this;
    }

    public function getBusinessName(): ?string
    {
        return $this->businessName;
    }

    public function setBusinessName(?string $businessName): self
    {
        $this->businessName = $businessName;

        return $this;
    }

    public function getCharged(): ?string
    {
        return $this->charged;
    }

    public function setCharged(string $charged): self
    {
        $this->charged = $charged;

        return $this;
    }

    public function getPaystackId(): ?int
    {
        return $this->paystackId;
    }

    public function setPaystackId(int $paystackId): self
    {
        $this->paystackId = $paystackId;

        return $this;
    }

    public function getPaystackCode(): ?string
    {
        return $this->paystackCode;
    }

    public function setPaystackCode(string $paystackCode): self
    {
        $this->paystackCode = $paystackCode;

        return $this;
    }

    public function getIsVerified(): ?bool
    {
        return $this->isVerified;
    }

    public function setIsVerified(bool $isVerified): self
    {
        $this->isVerified = $isVerified;

        return $this;
    }

    public function getSettlementBank(): ?string
    {
        return $this->settlementBank;
    }

    public function setSettlementBank(string $settlementBank): self
    {
        $this->settlementBank = $settlementBank;

        return $this;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function setCurrency(?string $currency): self
    {
        $this->currency = $currency;

        return $this;
    }
}
