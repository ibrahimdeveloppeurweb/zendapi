<?php

namespace App\Entity\Accounting;

use App\Entity\Admin\Agency;
use App\Repository\Accounting\AccountingSettingRepository;
use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @ORM\Entity(repositoryClass=AccountingSettingRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class AccountingSetting
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectTrait;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"accountingSetting"})
     */
    private $id;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"accountingSetting"})
     */
    private $generalAccountLength;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"accountingSetting"})
     */
    private $thirdPartyAccountLength;

    /**
     * @ORM\OneToOne(targetEntity=Agency::class, inversedBy="accountingSettings", cascade={"persist", "remove"})
     * @Groups({"accountingSetting"})
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGeneralAccountLength(): ?int
    {
        return $this->generalAccountLength;
    }

    public function setGeneralAccountLength(?int $generalAccountLength): self
    {
        $this->generalAccountLength = $generalAccountLength;

        return $this;
    }

    public function getThirdPartyAccountLength(): ?int
    {
        return $this->thirdPartyAccountLength;
    }

    public function setThirdPartyAccountLength(?int $thirdPartyAccountLength): self
    {
        $this->thirdPartyAccountLength = $thirdPartyAccountLength;

        return $this;
    }

    /**
     * @Groups({"default"})
     */
    public function getIsDeletable(): bool {
        $trueOrFalse = false;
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
}
