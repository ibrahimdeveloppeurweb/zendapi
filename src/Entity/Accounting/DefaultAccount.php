<?php

namespace App\Entity\Accounting;

use App\Entity\Accounting\Account;
use App\Entity\Admin\Agency;
use App\Repository\DefaultAccountRepository;
use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\Mapping\Annotation as Gedmo;

/**
 * @ORM\Entity(repositoryClass=DefaultAccountRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class DefaultAccount
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"defaultAccount"})
     */
    private $id;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"defaultAccount"})
     */
    private $libelle;

    /**
     * @ORM\OneToOne(targetEntity=Account::class, inversedBy="defaultAccount", cascade={"persist", "remove"})
     * @Groups({"defaultAccount"})
     */
    private $account;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"defaultAccount"})
     */
    private $accountValue;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="defaultAccounts")
     */
    private $agency;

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

    public function getAccount(): ?Account
    {
        return $this->account;
    }

    public function setAccount(?Account $account): self
    {
        $this->account = $account;

        return $this;
    }

    /**
     * @Groups({"default"})
     */
    public function getIsDeletable(): bool {
        $trueOrFalse = false;
        return $trueOrFalse;
    }

    public function getAccountValue(): ?string
    {
        return $this->accountValue;
    }

    public function setAccountValue(?string $accountValue): self
    {
        $this->accountValue = $accountValue;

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
}
