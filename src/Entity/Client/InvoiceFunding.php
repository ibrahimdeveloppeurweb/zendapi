<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\Funding;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\PaymentFunding;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use App\Repository\Client\InvoiceFundingRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=InvoiceFundingRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class InvoiceFunding
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;    
    const ETAT = [
        'IMPAYE' => 'IMPAYE',
        'ATTENTE' => 'ATTENTE',
        'EN COURS' => 'EN COURS',
        'SOLDE' => 'SOLDE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"invoiceFu","terminate"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"invoiceFu","funding","paymentF","day"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"invoiceFu","funding","paymentF"})
     */
    private $etat = InvoiceFunding::ETAT['ATTENTE'];

    /**
     * @ORM\Column(type="date")
     * @Groups({"invoiceFu","funding"})
     */
    private $date;

    /**
     * @ORM\Column(type="float")
     * @Groups({"invoiceFu","funding","paymentF"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoiceFu","funding","paymentF"})
     */
    private $montantHt = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoiceFu","funding","paymentF"})
     */
    private $montantTva = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"invoiceFu","funding","paymentF"})
     */
    private $montantRemise = 0;

    /**
     * @ORM\OneToOne(targetEntity=Funding::class, mappedBy="invoice", cascade={"remove"})
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=true)
     * @Groups({"invoiceFu","paymentF"})
     */
    private $funding;

    /**
     * @ORM\OneToMany(targetEntity=PaymentFunding::class, mappedBy="invoice", cascade={"remove"})
     * @Groups({"invoiceFu"})
     */
    private $payments;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="invoiceFundings")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    private $agency;

    public function __construct()
    {
        $this->payments = new ArrayCollection();
    }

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

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

        return $this;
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

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(float $montant): self
    {
        $this->montant = $montant;

        return $this;
    }

    public function getMontantHt(): ?float
    {
        return $this->montantHt;
    }

    public function setMontantHt(float $montantHt): self
    {
        $this->montantHt = $montantHt;

        return $this;
    }

    public function getMontantTva(): ?float
    {
        return $this->montantTva;
    }

    public function setMontantTva(float $montantTva): self
    {
        $this->montantTva = $montantTva;

        return $this;
    }

    public function getMontantRemise(): ?float
    {
        return $this->montantRemise;
    }

    public function setMontantRemise(float $montantRemise): self
    {
        $this->montantRemise = $montantRemise;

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

    public function getFunding(): ?Funding
    {
        return $this->funding;
    }

    public function setFunding(?Funding $funding): self
    {
        // unset the owning side of the relation if necessary
        if ($funding === null && $this->funding !== null) {
            $this->funding->setInvoice(null);
        }

        // set the owning side of the relation if necessary
        if ($funding !== null && $funding->getInvoice() !== $this) {
            $funding->setInvoice($this);
        }

        $this->funding = $funding;

        return $this;
    }

    /**
     * @return Collection|PaymentFunding[]
     */
    public function getPayments(): Collection
    {
        return $this->payments;
    }

    public function addPayment(PaymentFunding $payment): self
    {
        if (!$this->payments->contains($payment)) {
            $this->payments[] = $payment;
            $payment->setInvoice($this);
        }      
        return $this;
    }

    public function removePayment(PaymentFunding $payment): self
    {
        if ($this->payments->removeElement($payment)) {
            // set the owning side to null (unless already changed)
            if ($payment->getInvoice() === $this) {
                $payment->setInvoice(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"invoiceFu","funding","paymentF"})
     */
    public function getPaye(): float
    {
        $paye = 0;
        /** @var PaymentFunding $payment */
        foreach ($this->payments as $payment) {
            if ($payment->getEtat() === PaymentFunding::ETAT['VALIDE']) {
                $paye = $paye + $payment->getMontant();
            }
        }
        return $paye;
    }

    /**
     * @Groups({"invoiceFu","funding","paymentF"})
     */
    public function getImpaye(): float
    {
        $impaye = $this->montant - $this->getPaye();
        return $impaye;
    }
}
