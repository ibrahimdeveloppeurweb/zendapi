<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Repository\Client\FolderTerminateRepository;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=FolderTerminateRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class FolderTerminate
{
    use QrCodeTrait;
    use PhotoTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'INVALIDE' => 'INVALIDE',
        'VALIDE' => 'VALIDE',
        'REJETE' => 'REJETE',
    ];
    const SIGNE = [
        'NEGATIF' => 'NEGATIF', // Dans ce cas c'est le client doit à l'agence
        'POSITIF' => 'POSITIF', // Dans ce cas c'est l'agence qui doit au client
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"terminateF"})
     */
    private $id;

    /**
     * @ORM\Column(type="string")
     * @Groups({"terminateF"})
     */
    private $etat = FolderTerminate::ETAT['INVALIDE'];

    /**
     * POSITIF => lorsque le client doit etre rembourse par la difference
     * NEGATIF => lorsque le client doit rembourser la difference
     * @ORM\Column(type="string")
     * @Groups({"terminateF"})
     */
    private $signe = FolderTerminate::SIGNE['POSITIF'];

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"terminateF"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"terminateF"})
     */
    private $montantAgence = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"terminateF"})
     */
    private $montantHt = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"terminateF"})
     */
    private $montantTtc = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"terminateF"})
     */
    private $montantTva = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"terminateF"})
     */
    private $montantRemise = 0;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"terminateF"})
     */
    private $penalite = 0;

    /**
     * @ORM\Column(type="date")
     * @Groups({"terminateF"})
     */
    private $date;

    /**
     * @ORM\OneToOne(targetEntity=InvoiceFolder::class, inversedBy="terminate", cascade={"persist", "remove"})
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"terminateF"})
     */
    private $invoice;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="folderTerminates")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToOne(targetEntity=FolderCustomer::class, inversedBy="terminate")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"terminateF", "invoiceF"})
     */
    private $folder;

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

    public function getSigne(): ?string
    {
        return $this->signe;
    }

    public function setSigne(string $signe): self
    {
        $this->signe = $signe;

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

    public function getMontantAgence(): ?float
    {
        return $this->montantAgence;
    }

    public function setMontantAgence(?float $montantAgence): self
    {
        $this->montantAgence = $montantAgence;

        return $this;
    }

    public function getMontantHt(): ?float
    {
        return $this->montantHt;
    }

    public function setMontantHt(?float $montantHt): self
    {
        $this->montantHt = $montantHt;

        return $this;
    }

    public function getMontantTtc(): ?float
    {
        return $this->montantTtc;
    }

    public function setMontantTtc(?float $montantTtc): self
    {
        $this->montantTtc = $montantTtc;

        return $this;
    }

    public function getMontantTva(): ?float
    {
        return $this->montantTva;
    }

    public function setMontantTva(?float $montantTva): self
    {
        $this->montantTva = $montantTva;

        return $this;
    }

    public function getMontantRemise(): ?float
    {
        return $this->montantRemise;
    }

    public function setMontantRemise(?float $montantRemise): self
    {
        $this->montantRemise = $montantRemise;

        return $this;
    }

    public function getPenalite(): ?int
    {
        return $this->penalite;
    }

    public function setPenalite(?int $penalite): self
    {
        $this->penalite = $penalite;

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

    public function getInvoice(): ?InvoiceFolder
    {
        return $this->invoice;
    }

    public function setInvoice(InvoiceFolder $invoice): self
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

    public function getFolder(): ?FolderCustomer
    {
        return $this->folder;
    }

    public function setFolder(FolderCustomer $folder): self
    {
        $this->folder = $folder;

        return $this;
    }
    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'dossier/';
    }
}
