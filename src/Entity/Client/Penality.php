<?php

namespace App\Entity\Client;

use App\Helpers\DateHelper;
use App\Utils\TypeVariable;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=PenalityRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Penality
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"house", "penality"})
     */
    private $id;

    /**
     * @ORM\Column(type="date")
     * @Groups({"penality"})
     */
    private $mois;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"penality"})
     */
    private $montant;

    /**
     * @ORM\OneToOne(targetEntity=Rent::class, inversedBy="penality", cascade={"persist"})
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     * @Groups({"penality"})
     */
    private $rent;

    /**
     * @ORM\OneToOne(targetEntity=Invoice::class, inversedBy="penality", cascade={"persist", "remove"})
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     * @Groups({"rent", "penality"})
     */
    private $invoice;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="penalitys")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    public function getId(): ?float
    {
        return $this->id;
    }
    
    public function getMois(): ?\DateTimeInterface
    {
        return $this->mois;
    }

    public function setMois(\DateTimeInterface $mois): self
    {
        $this->mois = $mois;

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

    public function getRent(): ?Rent
    {
        return $this->rent;
    }

    public function setRent(?Rent $rent): self
    {
        $this->rent = $rent;

        return $this;
    }

    public function getInvoice(): ?Invoice
    {
        return $this->invoice;
    }

    public function setInvoice(?Invoice $invoice): self
    {
        $this->invoice = $invoice;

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
     * @Groups({"penality","rent","invoice"})
     */
    public function getLibelle(): string
    {
        $libelle = "Pénalite de " . DateHelper::MONTH_MED_FR[$this->getMois()->format('M')] ." ". $this->getMois()->format('Y');
        return TypeVariable::htmlDecode($libelle);
    }

}
