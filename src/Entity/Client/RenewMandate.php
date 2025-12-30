<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\House;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use App\Repository\Client\RenewMandateRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=RenewMandateRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class RenewMandate
{
    use PhotoTrait;
    use QrCodeTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'INACTIF' => 'INACTIF',
        'ACTIF' => 'ACTIF',
        'EXPIRER' => 'EXPIRER'
    ];
    const FACTURATION = [
        'PRC' => 'PRC', //facturation par pourcentage
        'MTN' => 'MTN', //facturation par montant fixe
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"renewMandate"})
     */
    private $code;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"renewMandate"})
     */
    private $taxe;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"renewMandate"})
     */
    private $pTaxe;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"renewMandate"})
     */
    private $etat = RenewMandate::ETAT['INACTIF'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mandate", "house", "terminateM"})
     */
    private $facturation = Mandate::FACTURATION['PRC'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"renewMandate"})
     */
    private $taxeCommission;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"renewMandate"})
     */
    private $pTaxeCommission;

    /**
     * @ORM\Column(type="date", length=255, nullable=true)
     * @Groups({"renewMandate"})
     */
    private $date;

    /**
     * @ORM\Column(type="date", length=255, nullable=true)
     * @Groups({"renewMandate"})
     */
    private $dateD;

    /**
     * @ORM\Column(type="date", length=255, nullable=true)
     * @Groups({"renewMandate"})
     */
    private $pDateD;

    /**
     * @ORM\Column(type="date", length=255, nullable=true)
     * @Groups({"renewMandate"})
     */
    private $dateF;

    /**
     * @ORM\Column(type="date", length=255, nullable=true)
     * @Groups({"renewMandate"})
     */
    private $pDateF;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"renewMandate"})
     */
    private $valeur = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"renewMandate"})
     */
    private $pValeur = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"renewMandate"})
     */
    private $commission = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"renewMandate"})
     */
    private $pCommission;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"renewMandate"})
     */
    private $montantCom = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"renewMandate"})
     */
    private $pMontantCom = 0;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="renewMandates")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"renewMandate"})
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Mandate", inversedBy="renew")
     * @ORM\JoinColumn(name="mandate", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"renewMandate"})
     */
    private $mandate;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTaxe(): ?string
    {
        return $this->taxe;
    }

    public function setTaxe(?string $taxe): self
    {
        $this->taxe = $taxe;

        return $this;
    }

    public function getFacturation(): ?string
    {
        return $this->facturation;
    }

    public function setFacturation(?string $facturation): self
    {
        $this->facturation = $facturation;

        return $this;
    }

    public function getPTaxe(): ?string
    {
        return $this->pTaxe;
    }

    public function setPTaxe(?string $pTaxe): self
    {
        $this->pTaxe = $pTaxe;

        return $this;
    }

    public function getTaxeCommission(): ?string
    {
        return $this->taxeCommission;
    }

    public function setTaxeCommission(?string $taxeCommission): self
    {
        $this->taxeCommission = $taxeCommission;

        return $this;
    }

    public function getPTaxeCommission(): ?string
    {
        return $this->pTaxeCommission;
    }

    public function setPTaxeCommission(?string $pTaxeCommission): self
    {
        $this->pTaxeCommission = $pTaxeCommission;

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

    public function getDateD(): ?\DateTimeInterface
    {
        return $this->dateD;
    }

    public function setDateD(?\DateTimeInterface $dateD): self
    {
        $this->dateD = $dateD;

        return $this;
    }

    public function getPDateD(): ?\DateTimeInterface
    {
        return $this->pDateD;
    }

    public function setPDateD(?\DateTimeInterface $pDateD): self
    {
        $this->pDateD = $pDateD;

        return $this;
    }

    public function getDateF(): ?\DateTimeInterface
    {
        return $this->dateF;
    }

    public function setDateF(?\DateTimeInterface $dateF): self
    {
        $this->dateF = $dateF;

        return $this;
    }

    public function getPDateF(): ?\DateTimeInterface
    {
        return $this->pDateF;
    }

    public function setPDateF(?\DateTimeInterface $pDateF): self
    {
        $this->pDateF = $pDateF;

        return $this;
    }

    public function getValeur(): ?float
    {
        return $this->valeur;
    }

    public function setValeur(?float $valeur): self
    {
        $this->valeur = $valeur;

        return $this;
    }

    public function getPValeur(): ?float
    {
        return $this->pValeur;
    }

    public function setPValeur(?float $pValeur): self
    {
        $this->pValeur = $pValeur;

        return $this;
    }

    public function getCommission(): ?float
    {
        return $this->commission;
    }

    public function setCommission(float $commission): self
    {
        $this->commission = $commission;

        return $this;
    }

    public function getPCommission(): ?float
    {
        return $this->pCommission;
    }

    public function setPCommission(float $pCommission): self
    {
        $this->pCommission = $pCommission;

        return $this;
    }

    public function getMontantCom(): ?float
    {
        return $this->montantCom;
    }

    public function setMontantCom(?float $montantCom): self
    {
        $this->montantCom = $montantCom;

        return $this;
    }

    public function getPMontantCom(): ?float
    {
        return $this->pMontantCom;
    }

    public function setPMontantCom(?float $pMontantCom): self
    {
        $this->pMontantCom = $pMontantCom;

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
     * @return mixed
     */
    public function getEtat()
    {
        return $this->etat;
    }

    public function setEtat($etat)
    {
        $this->etat = $etat;
        return $this;
    }

    public function getFolderPath(): string
    {
        return '';
    }
}
