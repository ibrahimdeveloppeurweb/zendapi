<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\Mandate;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\OptionWallet;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use App\Repository\Client\InvoiceCommissionRepository;

/**
 * @ORM\Entity(repositoryClass=InvoiceCommissionRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class InvoiceCommission
{
    use QrCodeTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"mandate", "invoiceC"})
     */
    private $id;

    /**
     * @ORM\Column(type="date")
     * @Groups({"mandate", "invoiceC"})
     */
    private $date;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"mandate", "invoiceC"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="float")
     * @Groups({"mandate", "invoiceC"})
     */
    private $montant = 0;

    /**
     * @ORM\ManyToOne(targetEntity=Mandate::class, inversedBy="invoice")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"invoiceC"})
     */
    private $mandate;

    /**
     * @ORM\OneToMany(targetEntity=OptionWallet::class, mappedBy="invoiceCommission")
     */
    private $wallet;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="invoiceCommissions")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    public function __construct()
    {
        $this->wallet = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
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

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(float $montant): self
    {
        $this->montant = $montant;

        return $this;
    }

    public function getMandate(): ?Mandate
    {
        return $this->mandate;
    }

    public function setMandate(?Mandate $mandate): self
    {
        $this->mandate = $mandate;

        return $this;
    }

    /**
     * @return Collection<int, OptionWallet>
     */
    public function getWallet(): Collection
    {
        return $this->wallet;
    }

    public function addWallet(OptionWallet $wallet): self
    {
        if (!$this->wallet->contains($wallet)) {
            $this->wallet[] = $wallet;
            $wallet->setInvoiceCommission($this);
        }

        return $this;
    }

    public function removeWallet(OptionWallet $wallet): self
    {
        if ($this->wallet->removeElement($wallet)) {
            // set the owning side to null (unless already changed)
            if ($wallet->getInvoiceCommission() === $this) {
                $wallet->setInvoiceCommission(null);
            }
        }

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
