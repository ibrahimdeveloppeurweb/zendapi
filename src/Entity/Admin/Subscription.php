<?php

namespace App\Entity\Admin;

use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Admin\SubscriptionRepository;
use App\Traits\UserObjectValidateTrait;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=SubscriptionRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Subscription
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        "INVALIDE" => "INVALIDE",
        "VALIDE" => "VALIDE",
        "EXPIRE" => "EXPIRE"
    ];
    const TYPE = [
        "ABONNEMENT" => "ABONNEMENT",
        "REABONNEMENT" => "REABONNEMENT"
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"agency"})
     */
    private $id;

    /**
     * ABONNEMENT / REABONNEMENT
     * @ORM\Column(type="string", length=255)
     * @Groups({"subscription","agency", "agency:list"})
     */
    private $type = Subscription::TYPE['ABONNEMENT'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"subscription","agency","bill", "agency:list"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"subscription","bill","agency", "agency:list"})
     */
    private $etat = Subscription::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="date")
     * @Groups({"subscription","agency","bill", "agency:list"})
     */
    private $date;

    /**
     * @ORM\Column(type="date")
     * @Groups({"subscription","agency","bill", "agency:list"})
     */
    private $echeance;

    /**
     * @ORM\Column(type="float")
     * @Groups({"subscription","agency", "agency:list"})
     */
    private $montant = 0;

    /**
     * NOMBRE DE CONTRAT GRATUIT
     * @ORM\Column(type="integer")
     * @Groups({"subscription","agency"})
     */
    private $contrat = 0;

    /**
     * NOMBRE DE DOSSIER GRATUIT
     * @ORM\Column(type="integer")
     * @Groups({"subscription","agency"})
     */
    private $folder = 0;

    /**
     * @ORM\ManyToOne(targetEntity=Package::class, inversedBy="subscriptions")
     * @ORM\JoinColumn(name="package", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"subscription","agency", "bill"})
     */
    private $package;

    /**
     * @ORM\ManyToOne(targetEntity=Package::class)
     * @ORM\JoinColumn(name="autre", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"subscription","agency","bill"})
     */
    private $autre;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="subscriptions")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"subscription:c"})
     */
    private $agency;

    /**
     * @ORM\OneToOne(targetEntity=Bill::class, inversedBy="subscription", cascade={"persist", "remove"})
     * @Groups({"subscription","agency"})
     */
    private $bill;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getEcheance(): ?\DateTimeInterface
    {
        return $this->echeance;
    }

    public function setEcheance(\DateTimeInterface $echeance): self
    {
        $this->echeance = $echeance;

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

    public function getContrat(): ?int
    {
        return $this->contrat;
    }

    public function setContrat(int $contrat): self
    {
        $this->contrat = $contrat;

        return $this;
    }

    public function getFolder(): ?int
    {
        return $this->folder;
    }

    public function setFolder(int $folder): self
    {
        $this->folder = $folder;

        return $this;
    }

    public function getPackage(): ?Package
    {
        return $this->package;
    }

    public function setPackage(?Package $package): self
    {
        $this->package = $package;

        return $this;
    }

    public function getAutre(): ?Package
    {
        return $this->autre;
    }

    public function setAutre(?Package $autre): self
    {
        $this->autre = $autre;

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

    public function getBill(): ?Bill
    {
        return $this->bill;
    }

    public function setBill(?Bill $bill): self
    {
        $this->bill = $bill;

        return $this;
    }

    /**
     * @Groups({"agency"})
     */
    public function getCurrentAgency()
    {
        return $this->getAgency()->getSearchableTitle();
    }
}
