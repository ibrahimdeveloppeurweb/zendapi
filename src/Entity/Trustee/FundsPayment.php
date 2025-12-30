<?php

namespace App\Entity\Trustee;

use App\Entity\Accounting\Log;
use App\Entity\Admin\User;
use App\Entity\Client\Owner;
use App\Entity\Client\OwnerCo;
use App\Entity\Client\Treasury;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use App\Traits\FolderTrait;
use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use App\Repository\Trustee\FundsPaymentRepository;

/**
 * @ORM\Entity(repositoryClass=FundsPaymentRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class FundsPayment
{
    use FolderTrait;
    use PhotoTrait;
    use QrCodeTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;

    const ETAT = [
        'BROUILLON' => 'BROUILLON',
        'VALIDE' => 'VALIDE',
        'REJETER' => 'REJETER'
    ];

    const MOYEN = [
        'ESPECES' => 'ESPECES',
        'ESPECE' => 'ESPECE',
        'VIREMENT' => 'VIREMENT',
        'CHEQUE' => 'CHEQUE',
        'AUTRE' => 'AUTRE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"funds-payment", "funds-apeal", "owner"})
     */
    private $numOperation;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"funds-payment", "funds-apeal", "owner"})
     */
    private $numLot;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"funds-payment", "funds-apeal", "owner"})
     */
    private $numPorte;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"funds-payment", "owner"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="float")
     * @Groups({"funds-payment", "funds-apeal", "owner"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="date", length=255, nullable=true)
     * @Groups({"funds-payment", "funds-apeal", "owner"})
     */
    private $date;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"funds-payment", "owner"})
     */
    private $etat = FundsPayment::ETAT['BROUILLON'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"funds-payment", "funds-apeal", "owner"})
     */
    private $moyen = FundsPayment::MOYEN['CHEQUE'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"funds-payment", "funds-apeal", "owner"})
     */
    private $moyenAutre;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"funds-payment", "funds-apeal", "owner"})
     */
    private $banque;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"funds-payment", "funds-apeal", "owner"})
     */
    private $numero;

    /**
     * @ORM\ManyToOne(targetEntity=FundsApeal::class, inversedBy="fundsPayments")
     * @ORM\JoinColumn(name="funds_apeal", referencedColumnName="id", nullable=false)
     * @Groups({"funds-payment"})
     */
    private $fundsApeal;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Owner", inversedBy="fundsPayments")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"funds-payment"})
     */
    private $owner;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Treasury", inversedBy="fundsPayments")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"funds-payment"})
     */
    private $treasury;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="fundsPayments")
     * @Groups({"funds-payment"})
     */
    private $trustee;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="fundsPayments")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Log::class, inversedBy="fundsPayments")
     */
    private $log;

    /**
     * @ORM\ManyToOne(targetEntity=OwnerCo::class, inversedBy="fundsPayments")
     * @Groups({"funds-payment"})
     */
    private $ownerCo;

    public function __construct()
    {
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

    public function setDate(?\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getMoyen(): ?string
    {
        return $this->moyen;
    }

    public function setMoyen(string $moyen): self
    {
        $this->moyen = $moyen;

        return $this;
    }

    public function getMoyenAutre(): ?string
    {
        return $this->moyenAutre;
    }

    public function setMoyenAutre(?string $moyenAutre): self
    {
        $this->moyenAutre = $moyenAutre;

        return $this;
    }


    public function getTrustee(): ?Trustee
    {
        return $this->trustee;
    }

    public function setTrustee(?Trustee $trustee): self
    {
        $this->trustee = $trustee;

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

    public function getOwner(): ?Owner
    {
        return $this->owner;
    }

    public function setOwner(?Owner $owner): self
    {
        $this->owner = $owner;

        return $this;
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

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

        return $this;
    }

    public function setNumOperation(?string $numOperation): self
    {
        $this->numOperation = $numOperation;

        return $this;
    }

    public function getNumOperation(): ?string
    {
        return $this->code;
    }

    public function getNumLot(): ?string
    {
        return $this->numLot;
    }

    public function setNumLot(?string $numLot): self
    {
        $this->numLot = $numLot;

        return $this;
    }

    public function getNumPorte(): ?string
    {
        return $this->numPorte;
    }

    public function setNumPorte(?string $numPorte): self
    {
        $this->numPorte = $numPorte;

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/trustee' . '/' . $this->getTrustee()->getUuid() . '/' . 'funds_payment/';
    }

    public function getBanque(): ?string
    {
        return $this->banque;
    }

    public function setBanque(?string $banque): self
    {
        $this->banque = $banque;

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
     * @Groups({"funds-payment"})
     */
    public function getType()
    {
        return $this->fundsApeal->getType();
    }

    public function getFundsApeal(): ?FundsApeal
    {
        return $this->fundsApeal;
    }

    public function setFundsApeal(?FundsApeal $fundsApeal): self
    {
        $this->fundsApeal = $fundsApeal;

        return $this;
    }

    public function getLog(): ?Log
    {
        return $this->log;
    }

    public function setLog(?Log $log): self
    {
        $this->log = $log;

        return $this;
    }

    /**
     * @Groups({"funds-payment"})
     */
    public function getAnnee()
    {
        return $this->getFundsApeal()->getAnnee();
    }
    public function getIsDelete(): bool
    {
        return ($this->etat == FundsPayment::ETAT['VALIDE']) ? false : true;
    }

    public function getOwnerCo(): ?OwnerCo
    {
        return $this->ownerCo;
    }

    public function setOwnerCo(?OwnerCo $ownerCo): self
    {
        $this->ownerCo = $ownerCo;

        return $this;
    }
}
