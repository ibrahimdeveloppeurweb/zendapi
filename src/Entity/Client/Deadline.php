<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Traits\EntityTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\DeadlineRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=DeadlineRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Deadline
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    const ETAT = [
        'IMPAYE' => 'IMPAYE',
        'ATTENTE' => 'ATTENTE',
        'SOLDE' => 'SOLDE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"contract","invoice"})
     */
    private $id;

    /**
     * @ORM\Column(type="date")
     * @Groups({"contract","invoice"})
     */
    private $date;

    /**
     * @ORM\Column(type="float")
     * @Groups({"contract","invoice"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="string", length=500, nullable=true)
     * @Groups({"contract","invoice"})
     */
    private $description;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"contract","invoice"})
     */
    private $etat = Deadline::ETAT['IMPAYE'];

    /**
     * @ORM\ManyToOne(targetEntity=Invoice::class, inversedBy="deadlines")
     * @ORM\JoinColumn(name="invoice", referencedColumnName="id", nullable=false)
     */
    private $invoice;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="deadlines")
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(?\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(?float $montant): self
    {
        $this->montant = $montant;

        return $this;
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }
    
    public function getInvoice(): Invoice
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
}
