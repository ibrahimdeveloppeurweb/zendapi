<?php

namespace App\Entity\Client;

use App\Entity\Accounting\Account;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\OptionSpentRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionSpentRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionSpent
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"optionS","spent"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"optionS", "spent"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"optionS", "spent"})
     */
    private $qte = 0;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"optionS", "spent"})
     */
    private $tva = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"optionS", "spent"})
     */
    private $prix = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"optionS", "spent"})
     */
    private $remise = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"optionS", "spent"})
     */
    private $total;

    /**
     * @ORM\ManyToOne(targetEntity=Spent::class, inversedBy="options")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     */
    private $spent;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionSpents")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Product::class, inversedBy="optionSpents")
     * @Groups({"optionS", "spent"})
     */
    private $product;

    /**
     * @ORM\ManyToOne(targetEntity=Account::class, inversedBy="optionSpents")
     * @Groups({"optionS", "spent"})
     */
    private $account;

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

    public function getQte(): ?int
    {
        return $this->qte;
    }

    public function setQte(?int $qte): self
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

    public function getPrix(): ?float
    {
        return $this->prix;
    }

    public function setPrix(float $prix): self
    {
        $this->prix = $prix;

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

    public function getTotal(): ?float
    {
        return $this->total;
    }

    public function setTotal(float $total): self
    {
        $this->total = $total;

        return $this;
    }

    public function getSpent(): ?Spent
    {
        return $this->spent;
    }

    public function setSpent(?Spent $spent): self
    {
        $this->spent = $spent;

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

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function setProduct(?Product $product): self
    {
        $this->product = $product;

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
}
