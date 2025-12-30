<?php

namespace App\Entity\Client;

use App\Entity\Extra\City;
use App\Entity\Extra\Common;
use App\Entity\Extra\Country;
use App\Entity\Extra\Neighborhood;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use App\Repository\Client\ReservationRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=ReservationRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Reservation
{
    use QrCodeTrait;
    use EntityTrait;
    use FolderTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'VALIDE' => 'VALIDE',
        'INVALIDE' => 'INVALIDE'
    ];
    const TYPE = [
        'LOTISSEMENT' => 'LOTISSEMENT',
        'PROMOTION' => 'PROMOTION',
        'HOUSE' => 'HOUSE'
    ];
    const STATUS = [
        "ACHAT" => "ACHAT",
        "LOCATION" => "LOCATION",
        "LOCATION_ACHAT" => "LOCATION_ACHAT"
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"reservation", "folderR", "prospect", "dashboard"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"reservation", "folderR", "prospect", "dashboard"})
     * @Searchable()
     */
    private $numero;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"reservation", "folderR", "prospect", "dashboard"})
     */
    private $etat = Reservation::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"reservation", "folderR", "prospect", "dashboard"})
     */
    private $status;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"reservation", "folderR", "prospect", "dashboard"})
     */
    private $type;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"reservation", "folderR", "prospect", "dashboard"})
     */
    private $mode;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"reservation", "folderR", "prospect", "dashboard"})
     */
    private $date;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"reservation", "folderR", "prospect", "dashboard"})
     */
    private $dateL;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"reservation", "folderR", "prospect", "dashboard"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"reservation", "folderR", "prospect", "dashboard"})
     */
    private $min = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"reservation", "folderR", "prospect", "dashboard"})
     */
    private $max = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"reservation", "folderR", "prospect", "dashboard"})
     */
    private $apport = 0;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"reservation", "folderR", "prospect", "dashboard"})
     */
    private $commentaire;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="reservations")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)     
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Prospect::class, inversedBy="reservations")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"reservation"})
     */
    private $prospect;

    /**
     * @ORM\OneToOne(targetEntity=InvoicePreservation::class, inversedBy="reservation", cascade={"persist", "remove"})
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"reservation"})
     */
    private $invoice;

    /**
     * @ORM\OneToMany(targetEntity=OptionReservation::class, mappedBy="reservation")
     * @Groups({"reservation"})
     */
    private $options;

    /**
     * @ORM\ManyToOne(targetEntity=City::class, inversedBy="reservations")
     * @Groups({"reservation", "city"})
     * 
     */
    private $city;

    /**
     * @ORM\ManyToOne(targetEntity=Common::class, inversedBy="reservations")
     * @Groups({"reservation", "common"})
     * 
     */
    private $common;

    /**
     * @ORM\ManyToOne(targetEntity=Neighborhood::class, inversedBy="reservations")
     * @Groups({"reservation", "neighborhood"})
     * 
     */
    private $neighborhood;

    /**
     * @ORM\ManyToOne(targetEntity=Country::class, inversedBy="reservations")
     * @Groups({"reservation", "country"})
     * 
     */
    private $country;
    /**
     * @ORM\OneToMany(targetEntity=Response::class, mappedBy="besoin")
     * 
     */
    private $responses;


    public function __construct()
    {
        $this->options = new ArrayCollection();
        $this->responses = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumero(): ?string
    {
        return $this->numero;
    }

    public function setNumero(string $numero): self
    {
        $this->numero = $numero;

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

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }
    
    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): self
    {
        $this->status = $status;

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

    public function getDateL(): ?\DateTimeInterface
    {
        return $this->dateL;
    }

    public function setDateL(\DateTimeInterface $dateL): self
    {
        $this->dateL = $dateL;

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

    public function getMin(): ?float
    {
        return $this->min;
    }

    public function setMin(float $min): self
    {
        $this->min = $min;

        return $this;
    }

    public function getMax(): ?float
    {
        return $this->max;
    }

    public function setMax(float $max): self
    {
        $this->max = $max;

        return $this;
    }

    public function getApport(): ?float
    {
        return $this->apport;
    }

    public function setApport(float $apport): self
    {
        $this->apport = $apport;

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

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(?Agency $agency): self
    {
        $this->agency = $agency;

        return $this;
    }

    public function getProspect(): ?Prospect
    {
        return $this->prospect;
    }

    public function setProspect(?Prospect $prospect): self
    {
        $this->prospect = $prospect;

        return $this;
    }

    /**
     * @Groups({"reservation", "folderR"})
     */
    function getSearchableTitle(): string
    {
        return $this->numero;
    }

    /**
     * @Groups({"reservation", "folderR"})
     */
    function getSearchableDetail(): string
    {
        return $this->prospect->getNom();
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'reservation/';
    }

    /**
     * @Groups({"prospect","reservation","invoicePre"}) 
     */
    function getOffres()
    {
        $array = [];
        // foreach ($this->home as $key => $item) {
        //     $row = [];
        //     $row["type"] = "HOME";
        //     $row["code"] = $item->getCode();
        //     $row["id"] = $item->getId();
        //     $row["uuid"] = $item->getUuid();
        //     $row["titre"] = $item->getSearchableTitle();
        //     $row["etat"] = $item->getEtat();
        //     $row["montant"] = $item->getMontant();
        //     $row["superficie"] = $item->getSuperficie();
        //     $row["localisation"] = $item->getPromotion()->getLocalisation();
        //     $row["promotion"] = $item->getPromotion()->getLibelle();
        //     $row["equipements"] = null;

        //     array_push($array, $row);
        // }

        // foreach ($this->rental as $key => $item) {
        //     $row["type"] = "LOCATION";
        //     $row["id"] = $item->getId();
        //     $row["code"] = $item->getCode();
        //     $row["uuid"] = $item->getUuid();
        //     $row["libelle"] = $item->getLibelle();
        //     $row["porte"] = $item->getPorte();
        //     $row["typeB"] = $item->getType();
        //     $row["etat"] = $item->getEtat();
        //     $row["loyer"] = $item->getMontant();
        //     $row["charge"] = $item->getCharge();
        //     $row["superficie"] = $item->getSuperficie();
        //     $row["localisation"] = $item->getHouse()->getVille();
        //     $row["promotion"] = $item->getPromotion()->getLibelle();
        //     $row["piece"] = $item->getPiece();
        //     $row["photoSrc"] = $item->getPhotoSrc();

        //     array_push($array, $row);

        // }


        // foreach ($this->lot as $key => $item) {
        //     $row = [];
        //     $row["type"] = "LOT";
        //     $row["code"] = $item->getCode();
        //     $row["id"] = $item->getId();
        //     $row["uuid"] = $item->getUuid();
        //     $row["titre"] = $item->getSearchableTitle();
        //     $row["etat"] = $item->getEtat();
        //     $row["montant"] = $item->getMontant();
        //     $row["superficie"] = $item->getSuperficie();
        //     $row["localisation"] = $item->getIslet()->getSubdivision()->getLocalisation();
        //     $row["promotion"] = $item->getIslet()->getSubdivision()->getOffreParent() ? $item->getIslet()->getSubdivision()->getOffreParent()->getPromotion()->getLibelle() :"N/A";
        //     $row["equipements"] = null;  

        //     array_push($array, $row);

        // }

        return $array;
    }

    public function getInvoice(): ?InvoicePreservation
    {
        return $this->invoice;
    }

    public function setInvoice(?InvoicePreservation $invoice): self
    {
        $this->invoice = $invoice;

        return $this;
    }

    /**
     * @return Collection<int, OptionReservation>
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionReservation $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setReservation($this);
        }

        return $this;
    }

    public function removeOption(OptionReservation $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getReservation() === $this) {
                $option->setReservation(null);
            }
        }

        return $this;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function setCommentaire(?string $commentaire): self
    {
        $this->commentaire = $commentaire;

        return $this;
    }

    public function getCity(): ?City
    {
        return $this->city;
    }

    public function setCity(?City $city): self
    {
        $this->city = $city;
        return $this;
    }

    public function getCommon(): ?Common
    {
        return $this->common;
    }

    public function setCommon(?Common $common): self
    {
        $this->common = $common;

        return $this;
    }

    public function getNeighborhood(): ?Neighborhood
    {
        return $this->neighborhood;
    }

    public function setNeighborhood(?Neighborhood $neighborhood): self
    {
        $this->neighborhood = $neighborhood;

        return $this;
    }

    public function getCountry(): ?Country
    {
        return $this->country;
    }

    public function setCountry(?Country $country): self
    {
        $this->country = $country;

        return $this;
    }

    /**
     * @return Collection<int, Response>
     */
    public function getResponses(): Collection
    {
        return $this->responses;
    }

    public function addResponse(Response $response): self
    {
        if (!$this->responses->contains($response)) {
            $this->responses[] = $response;
            $response->setBesoin($this);
        }
        return $this;
    }
    
    public function removeResponse(Response $response): self
    {
        if ($this->responses->removeElement($response)) {
            // set the owning side to null (unless already changed)
            if ($response->getBesoin() === $this) {
                $response->setBesoin(null);
            }
        }

        return $this;
    }
}
