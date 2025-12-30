<?php

namespace App\Entity\Client;

use App\Traits\QrCodeTrait;
use App\Traits\PhotoTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\FolderTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=PaymentPreservationRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class PaymentPreservation
{
    use QrCodeTrait;
    use UserObjectTrait;
    use PhotoTrait;
    use FolderTrait;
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
    const CREE = [
        'WEB' => 'WEB',
        'USSD' => 'USSD',
        'EN LIGNE' => 'EN LIGNE',
        'MOBILE' => 'MOBILE'
    ];
    const EFFECTUE = [
        'AUTRE' => 'AUTRE',
        'LUI MEME' => 'LUI MEME'
    ];
    const MODE = [
        'ESPECE' => 'ESPECE',
        'CHEQUE' => 'CHEQUE',
        'VIREMENT' => 'VIREMENT',
        'VERSEMENT' => 'VERSEMENT',
        'MOBILE MONEY' => 'MOBILE MONEY',
        'WAVE' => 'WAVE',
        'CARTE' => 'CARTE',
        'ORANGE' => 'ORANGE',
        'MTN' => 'MTN',
        'MOOV' => 'MOOV'
    ];
    const REVERSE = [
        'OUI' => 'OUI',
        'NON' => 'NON'
    ];


    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paymentP", "invoiceP"})
     */
    private $etat = PaymentPreservation::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paymentP", "invoiceP"})
     */
    private $status = PaymentPreservation::STATUS['ATTENTE'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentP", "invoiceP"})
     */
    private $cree = PaymentPreservation::CREE['WEB'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"payment"})
     */
    private $reverse = Payment::REVERSE['NON'];


    /**
     * @ORM\Column(type="float")
     * @Groups({"paymentP", "invoiceP"})
     */
    private $montant = 0;


    /**
     * @ORM\Column(type="float")
     * @Groups({"paymentP", "invoiceP"})
     */
    private $charge = 0;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"paymentP", "invoiceP"})
     */
    private $date;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"paymentP", "invoiceP"})
     */
    private $mode = PaymentPreservation::MODE['ESPECE'];

    /**
     * Reference de la transaction du paiement VIA le paiement en ligne
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentP", "invoiceP"})
     */
    private $transaction;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentP", "invoiceP"})
     */
    private $tiers;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentP", "invoiceP"})
     */
    private $source;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentP", "invoiceP"})
     */
    private $numero;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="invoices")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", nullable=false)
     * @Groups({"paymentP", "invoiceP"})
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=InvoicePreservation::class, inversedBy="payements")
     * @ORM\JoinColumn(nullable=false)
     */
    private $invoicePreservation;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentP","invoiceP"})
     */
    private $effectue = PaymentFunding::EFFECTUE['LUI MEME'];
 
    /**
     * @ORM\ManyToOne(targetEntity=Treasury::class, inversedBy="paymentCustomers")
     * @ORM\JoinColumn(name="treasury", referencedColumnName="id", nullable=true)
     */
    private $treasury;

     /**
     * @ORM\ManyToOne(targetEntity=Day::class, inversedBy="payments")
     * @ORM\JoinColumn(name="day", referencedColumnName="id", nullable=true)
     */
    private $day;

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

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(float $montant): self
    {
        $this->montant = $montant;

        return $this;
    }

    public function getCharge(): ?float
    {
        return $this->charge;
    }

    public function setCharge(float $charge): self
    {
        $this->charge = $charge;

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


    public function getTiers(): ?string
    {
        return $this->tiers;
    }

    public function setTiers(?string $tiers): self
    {
        $this->tiers = $tiers;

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

    public function getTransaction(): ?string
    {
        return $this->transaction;
    }

    public function setTransaction(string $transaction): self
    {
        $this->transaction = $transaction;

        return $this;
    }

    public function getInvoicePreservation(): ?InvoicePreservation
    {
        return $this->invoicePreservation;
    }

    public function setInvoicePreservation(?InvoicePreservation $invoicePreservation): self
    {
        $this->invoicePreservation = $invoicePreservation;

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

     public function getReverse(): ?string
    {
        return $this->reverse;
    }

    public function setReverse(string $reverse): self
    {
        $this->reverse = $reverse;

        return $this;
    }
    /**
     * @Groups("default" ,"paymentP","invoiceP")
     */
    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'paiement_reservation/';
    }

    /**
     * @Groups("default" ,"paymentP","invoiceP")
     */
    public function getInfo()
    {
        $array = [];
        $array['prospect'] = $this->invoicePreservation->getReservation()->getProspect()->getNom() ?? null;
        $array['searchableTitle'] = $this->invoicePreservation->getReservation()->getProspect()->getSearchableTitle() ?? null;
        $array['searchableDetail'] = $this->invoicePreservation->getReservation()->getProspect()->getSearchableDetail() ?? null;
        $array['photoSrc'] = $this->invoicePreservation->getReservation()->getProspect()->getPhotoSrc() ?? null;
        $array['prospectUuid'] = $this->invoicePreservation->getReservation()->getProspect()->getUuid() ?? null;
        $array['facture'] = $this->invoicePreservation->getLibelle() ?? null;
        $array['codeFacture'] = $this->invoicePreservation->getCode() ?? null;
        $array['telephone'] = $this->invoicePreservation->getReservation()->getProspect()->getTelephone() ?? null;
        // liste des offres
        $offres = $this->invoicePreservation->getReservation()->getOffres();
        foreach ($offres as $offre) {
            $array['offres'][] = $offre->getList(); 
        }
       return $array;
    }

    public function getTreasury(): ?Treasury
    {
        return $this->treasury;
    }

    public function setTreasury(?Treasury $treasury): self
    {
        $this->treasury = $treasury;

        return $this;
    }

     /**
     * @Groups("default" ,"paymentP","invoiceP")
     */
    public function getInvoice()
    {
        $array = [];
        $array['libelle'] = $this->invoicePreservation ? $this->invoicePreservation->getLibelle() : null;
        $array['montant'] = $this->invoicePreservation ? $this->invoicePreservation->getMontant() : null;
        $array['impaye'] = $this->invoicePreservation ? $this->invoicePreservation->getImpaye() : null;
        $array['paye'] = $this->invoicePreservation ? $this->invoicePreservation->getPaye() : null;        

       return $array;
    }

    public function getDay(): ?Day
    {
        return $this->day;
    }

    public function setDay(?Day $day): self
    {
        $this->day = $day;

        return $this;
    }
}
