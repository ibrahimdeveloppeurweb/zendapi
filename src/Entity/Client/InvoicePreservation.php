<?php

namespace App\Entity\Client;

use App\Entity\Billing\Transaction;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\InvoiceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=InvoicePreservationRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class InvoicePreservation
{


    use QrCodeTrait;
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
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"invoiceP", "reservation", "folderR"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"invoiceP", "reservation", "folderR"})
     */
    private $etat = InvoicePreservation::ETAT['ATTENTE'];


    /**
     * @ORM\Column(type="date")
     * @Groups({"invoiceP", "reservation", "folderR"})
     */
    private $date;


    /**
     * @ORM\Column(type="float")
     * @Groups({"invoiceP", "reservation", "folderR"})
     */
    private $montant = 0;

     /**
     * @ORM\Column(type="float")
     * @Groups({"invoiceP", "reservation"})
     */
    private $prixUnit = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"invoiceP", "reservation"})
     */
    private $qte = 0;


    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="invoices")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"invoiceP"})
     */ 
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Reservation::class, inversedBy="invoicePreservation")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"invoiceP"})
     */
    private $reservation;

    /**
     * @ORM\OneToMany(targetEntity=PaymentPreservation::class, mappedBy="invoicePreservation", orphanRemoval=true)
     * @Groups({"invoiceP", "reservation", "folderR"})
     */
    private $payements;

    /**
     * @ORM\OneToMany(targetEntity=Transaction::class, mappedBy="invoicePreservation")
     * @Groups({"invoiceP", "reservation", "folderR"})
     */
    private $transactions;


    public function __construct()
    {
        // $this->transactions = new ArrayCollection();
        $this->payements = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): ?string
    {
        return TypeVariable::htmlDecode($this->libelle);
    }

    public function setLibelle(string $libelle): self
    {
        $this->libelle = $libelle;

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

    public function getPrixUnit(): ?float
    {
        return $this->prixUnit;
    }

    public function setPrixUnit(float $prixUnit): self
    {
        $this->prixUnit = $prixUnit;

        return $this;
    }

    public function getQte(): ?float
    {
        return $this->qte;
    }

    public function setQte(float $qte): self
    {
        $this->qte = $qte;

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


    public function getReservation(): ?Reservation
    {
        return $this->reservation;
    }

    public function setReservation(?Reservation $reservation): self
    {
        $this->reservation = $reservation;

        return $this;
    }

    /**
     * @return Collection<int, PaymentPreservation>
     */
    public function getPayements(): Collection
    {
        return $this->payements;
    }

    public function addPayement(PaymentPreservation $payement): self
    {
        if (!$this->payements->contains($payement)) {
            $this->payements[] = $payement;
            $payement->setInvoicePreservation($this);
        }

        return $this;
    }

    public function removePayement(PaymentPreservation $payement): self
    {
        if ($this->payements->removeElement($payement)) {
            // set the owning side to null (unless already changed)
            if ($payement->getInvoicePreservation() === $this) {
                $payement->setInvoicePreservation(null);
            }
        }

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

    /**
     * @return Collection<int, Transaction>
     */
    public function getTransactions(): Collection
    {
        return $this->transactions;
    }

    public function addTransaction(Transaction $transaction): self
    {
        if (!$this->transactions->contains($transaction)) {
            $this->transactions[] = $transaction;
            $transaction->setInvoicePreservation($this);
        }

        return $this;
    }

    public function removeTransaction(Transaction $transaction): self
    {
        if ($this->transactions->removeElement($transaction)) {
            // set the owning side to null (unless already changed)
            if ($transaction->getInvoicePreservation() === $this) {
                $transaction->setInvoicePreservation(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"invoicePre"})
     */
    public function getPaye(): float
    {
        $paye = 0;
        /** @var PaymentPreservation[] $payments */
        foreach ($this->payements as $payment) {
            if ($payment->getEtat() === PaymentPreservation::ETAT['VALIDE']) {
                $paye = $paye + $payment->getMontant();
            }
        }
        return $paye;
    }

     /**
     * @Groups({"invoicePre"})
     */
    public function getImpaye(): float
    {
        $impaye = $this->montant - $this->getPaye();
        return $impaye;
    }

}
