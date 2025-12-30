<?php

namespace App\Entity\Trustee;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\SignedTrait;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\House;
use App\Traits\UserObjectTrait;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use App\Repository\Trustee\MandateSyndicRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=MandateSyndicRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class MandateSyndic
{
    use EntityTrait;
    use SignedTrait;
    use PhotoTrait;
    use QrCodeTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;

    const TYPE = [
        'SYNDIC' => 'SYNDIC'
    ];

    const TYPE_HONORAIRE = [
        'MONTANT' => 'MONTANT',
        'BUDGET' => 'BUDGET' //Pourcentage du budget
    ];

    const TYPE_TANTIEME = [
        'TANTIEME' => 'TANTIEME',
        'MILLIEME' => 'MILLIEME'
    ];

    const ETAT = [
        'BROUILLON' => 'BROUILLON',
        'VALIDE' => 'VALIDE',
        'RESILIE' => 'RESILIE'
    ];

    //PERIODICITE HONORAIRE SYNDIC
    const PERIODICITE_HONORAIRE = [
        'MENSUEL' => 'MENSUEL',
        'TRIMESTRIEL' => 'TRIMESTRIEL',
        'ANNUEL' => 'ANNUEL'
    ];


    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"mandate-trustee", "house", "renewMandate", "dashboard", "repayment", "terminateM", "default"})
     */
    private $type = MandateSyndic::TYPE['SYNDIC'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mandate-trustee", "house", "terminateM", "default"})
     */
    private $etat = MandateSyndic::ETAT['BROUILLON'];

    /**
     * @ORM\Column(type="date", length=255, nullable=true)
     * @Groups({"mandate-trustee", "terminateM", "default"})
     */
    private $date;

    /**
     * @ORM\Column(type="date", length=255, nullable=true)
     * @Groups({"mandate-trustee", "terminateM", "default"})
     */
    private $dateD;

    /**
     * @ORM\Column(type="date", length=255, nullable=true)
     * @Groups({"mandate-trustee", "terminateM", "default"})
     */
    private $dateF;

    /**
     * Année d'exercice
     * @ORM\Column(type="integer")
     * @Groups({"mandate-trustee", "default"})
     */
    private $anneeEx = 0;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mandate-trustee", "default"})
     */
    private $typeHonoraire = MandateSyndic::TYPE_HONORAIRE['BUDGET'];

    /**
     * Honoraires du syndic
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"mandate-trustee", "default"})
     */
    private $honoraires = 0;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mandate-trustee", "default"})
     */
    private $periodicite = MandateSyndic::PERIODICITE_HONORAIRE['MENSUEL'];

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"mandate-trustee", "dashboard", "house","repayment", "terminateM"})
     */
    private $isSigned = false;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Trustee\Trustee", inversedBy="mandates")
     * @ORM\JoinColumn(name="trustee", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"mandate-trustee"})
     */
    private $trustee;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="mandates")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    public function __construct()
    {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFolderPath(): string
    {
        return '';
    }

    /**
     * @Groups({"contract"})
     */
    public function getSignedPath(): string
    {
        return '';
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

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

    public function getDateF(): ?\DateTimeInterface
    {
        return $this->dateF;
    }

    public function setDateF(?\DateTimeInterface $dateF): self
    {
        $this->dateF = $dateF;

        return $this;
    }

    public function getPeriodicite(): ?string
    {
        return $this->periodicite;
    }

    public function setPeriodicite(?string $periodicite): self
    {
        $this->periodicite = $periodicite;

        return $this;
    }

    public function getIsSigned(): ?bool
    {
        return $this->isSigned;
    }

    public function setIsSigned(bool $isSigned): self
    {
        $this->isSigned = $isSigned;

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

    public function getAnneeEx(): ?int
    {
        return $this->anneeEx;
    }

    public function setAnneeEx(int $anneeEx): self
    {
        $this->anneeEx = $anneeEx;

        return $this;
    }

    public function getTypeHonoraire(): ?string
    {
        return $this->typeHonoraire;
    }

    public function setTypeHonoraire(?string $typeHonoraire): self
    {
        $this->typeHonoraire = $typeHonoraire;

        return $this;
    }

    public function getHonoraires(): ?float
    {
        return $this->honoraires;
    }

    public function setHonoraires(?float $honoraires): self
    {
        $this->honoraires = $honoraires;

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
