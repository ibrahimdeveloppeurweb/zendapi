<?php

namespace App\Entity\Admin;

use App\Entity\Billing\Transaction;
use App\Traits\PhotoTrait;
use App\Traits\FolderTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use App\Repository\Admin\PaymentBillRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=PaymentBillRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class PaymentBill
{
    use PhotoTrait;
    use FolderTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'VALIDE' => 'VALIDE',
        'INVALIDE' => 'INVALIDE'
    ];
    const STATUS = [
        'CONFIRMER' => 'CONFIRMER',
        'ATTENTE' => 'ATTENTE'
    ];
    const EFFECTUE = [
        'AUTRE' => 'AUTRE',
        'LUI MEME' => 'LUI MEME'
    ];
    const COMPTE = [
        'DEBIT' => 'DEBIT',
        'CREDIT' => 'CREDIT'
    ];
    const CREE = [
        'WEB' => 'WEB',
        'USSD' => 'USSD',
        'EN LIGNE' => 'EN LIGNE'
    ];
    const MODE = [
        'ESPECE' => 'ESPECE',
        'CHEQUE' => 'CHEQUE',
        'VIREMENT' => 'VIREMENT',
        'MOBILE MONEY' => 'MOBILE MONEY',
        'WAVE' => 'WAVE',
        'CARTE' => 'CARTE',
        'ORANGE' => 'ORANGE',
        'MTN' => 'MTN',
        'MOOV' => 'MOOV'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"payment"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"payment","bill"})
     */
    private $etat = PaymentBill::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"payment","bill"})
     */
    private $status = PaymentBill::STATUS['ATTENTE'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"payment","bill"})
     */
    private $cree = PaymentBill::CREE['WEB'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"payment","bill"})
     */
    private $compte = PaymentBill::COMPTE['CREDIT'];

    /**
     * @ORM\Column(type="float")
     * @Groups({"payment","bill"})
     */
    private $montant;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"payment","bill"})
     */
    private $date;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"payment","bill"})
     */
    private $mode = PaymentBill::MODE['ESPECE'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"payment","bill"})
     */
    private $effectue = PaymentBill::EFFECTUE['LUI MEME'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"payment","bill"})
     */
    private $tiers;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"payment","invoice"})
     */
    private $source;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"payment","invoice"})
     */
    private $numero;

    /**
     * @ORM\ManyToOne(targetEntity=Bill::class, inversedBy="payments")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"payment"})
     */
    private $bill;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getCree()
    {
        return $this->cree;
    }

    public function setCree(?string $cree): self
    {
        $this->cree = $cree;

        return $this;
    }

    public function getCompte(): ?string
    {
        return $this->compte;
    }

    public function setCompte(string $compte): self
    {
        $this->compte = $compte;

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

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getMode(): ?string
    {
        return $this->mode;
    }

    public function setMode(string $mode): self
    {
        $this->mode = $mode;

        return $this;
    }

    public function getEffectue(): ?string
    {
        return $this->effectue;
    }

    public function setEffectue(string $effectue): self
    {
        $this->effectue = $effectue;

        return $this;
    }

    public function getTiers(): ?string
    {
        return $this->tiers;
    }

    public function setTiers(?string $tiers): self
    {
        $this->tiers = $tiers;

        return $this;
    }

    public function getBill(): ?Bill
    {
        return $this->bill;
    }

    public function setBill(?Bill $bill): self
    {
        $this->bill = $bill;
        if (!$this->bill->getPayments()->contains($this)) {
            $this->bill->addPayment($this);
        }
        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getBill()->getAgency()->getUuid() . '/' . $this->getCreateBy()->getUuid() . '/';
    }

    public function getSource(): ?string
    {
        return $this->source;
    }

    public function setSource(?string $source): self
    {
        $this->source = $source;

        return $this;
    }

    public function getNumero(): ?string
    {
        return $this->numero;
    }

    public function setNumero(?string $numero): self
    {
        $this->numero = $numero;

        return $this;
    }

    /**
     * @Groups({"payment"})
     */
    public function getAgency(): ?Agency
    {
        return $this->bill ? $this->bill->getAgency() : null;
    }
}