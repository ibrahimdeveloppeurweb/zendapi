<?php

namespace App\Entity\Client;

use App\Entity\Provider\InvoiceCoOwner;
use App\Traits\PhotoTrait;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\Ticket;
use App\Entity\Trustee\Trustee;
use App\Traits\UserObjectTrait;
use App\Entity\Trustee\Tantieme;
use App\Traits\PublicationTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Provider\InvoiceCo;
use App\Entity\Trustee\Infrastructure;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Entity\Provider\ProviderContract;
use App\Repository\Client\RentalRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=RentalRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Rental
{
    use PhotoTrait;
    use FolderTrait;
    use EntityTrait;
    use UserObjectTrait;
    use PublicationTrait;
    use SoftDeleteableEntity;
    const ETAT = [
        'INDISPONIBLE' => 'INDISPONIBLE', //Lorsque le mandat de gestion est resilie
        'DISPONIBLE' => 'DISPONIBLE',
        'OCCUPE' => 'OCCUPE',
        'RESERVE' => 'RESERVE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"house", "rental", "contract", "inventory", "folderC","offre","blockHouse", "gcontract", "invoice"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "rental", "contract", "inventory", "folderC","offre","blockHouse", "gcontract", "invoice"})
     */
    private $code;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "rental", "contract", "inventory", "rent", "construction" ,"penality", "folderC","offre","blockHouse", "gcontract", "invoice"})
     */
    private $type;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"house", "rental", "contract", "folderC","offre","blockHouse", "gcontract", "invoice"})
     */
    private $etage;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "rental", "contract", "inventory", "rent", "construction", "invoice", "penality", "renew", "construction", "notice", "folderC", "owner", "short-contract","offre","ticket","blockHouse", "gcontract", "invoice", "payment"})
     */
    private $porte;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"rental","inventory", "invoice", "rent", "contract", "penality", "payment", "construction", "terminate", "short-contract", "extend-contract","offre","renewPayment", "gcontract", "invoice"})
     */
    private $superficie;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"rental","inventory", "invoice", "rent", "contract", "penality", "payment", "construction", "terminate", "short-contract", "extend-contract","offre","renewPayment","blockHouse", "gcontract", "invoice", "payment"})
     */
    private $pasPorte = 0;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"house", "rental", "contract","invoice", "rent" ,"penality","payment", "folderC", "short-contract", "extend-contract","offre","renewPayment","blockHouse", "gcontract", "invoice"})
     */
    private $piece;

    /**
     * @ORM\Column(type="string")
     * @Groups({"house", "rental", "contract","payment","construction", "folderC", "owner", "short-contract","offre","renewPayment","blockHouse", "gcontract", "invoice"})
     */
    private $etat = Rental::ETAT['DISPONIBLE'];

    /**
     * @ORM\Column(type="float")
     * @Groups({"house", "rental", "contract", "rent","inventory" ,"penality","construction", "folderC", "owner", "short-contract","offre","blockHouse", "gcontract", "invoice"})
     */
    private $montant;

    /**
     * @ORM\Column(type="float")
     * @Groups({"house", "rental", "contract", "rent", "inventory", "penality", "construction", "folderC", "owner", "short-contract","offre","blockHouse", "gcontract", "invoice"})
     */
    private $charge;

    /**
     * @ORM\Column(type="float")
     * @Groups({"house", "rental", "contract", "folderC", "short-contract","offre","blockHouse", "gcontract", "invoice"})
     */
    private $total;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\House", inversedBy="rentals")
     * @ORM\JoinColumn(name="house", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"rental","inventory", "contract","invoice", "rent" ,"penality","payment","renew", "short-contract", "extend-contract", "tenant","offre","renewPayment", "gcontract"})
     */
    private $house;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Construction", mappedBy="rental", cascade={"remove"})
     * @Groups({"rental","inventory", "contract","blockHouse", "gcontract"})
     */
    private $constructions;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\Contract", mappedBy="rental", cascade={"remove"})
     * @Groups({"rental"})
     */
    private $contracts;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="rentals")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=ShortContract::class, mappedBy="rental")
     */
    private $shorts;

    /**
     * @ORM\OneToMany(targetEntity=PieceRental::class, mappedBy="rental")
     * @Groups({"rental"})
     */
    private $pieces;

    /**
     * @ORM\OneToOne(targetEntity=Offre::class, mappedBy="rental", cascade={"persist", "remove"})
     */
    private $offre;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCo::class, mappedBy="rental")
     */
    private $invoices;

    /**
     * @ORM\OneToMany(targetEntity=Tantieme::class, mappedBy="rental", cascade={"remove"})
     * @Groups({"home_co", "owner", "rental"})
     */
    private $tantiemes;

    /**
     * @ORM\OneToMany(targetEntity=Spent::class, mappedBy="rental")
     * @Groups({"home_co", "owner"})
     */
    private $spents;

    /**
     * @ORM\OneToMany(targetEntity=ProviderContract::class, mappedBy="rental")
     */
    private $providerContracts;

    /**
     * @ORM\OneToMany(targetEntity=Infrastructure::class, mappedBy="rental", cascade={"remove"})
     *
     */
    private $infrastructures;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="rentals")
     * @Groups({"home_co", "homeco-lot"})
     */
    private $trustee;

    /**
     * @ORM\ManyToOne(targetEntity=Owner::class, inversedBy="rentals")
     */
    private $cowner;

    /**
     * @ORM\OneToMany(targetEntity=Ticket::class, mappedBy="rental")
     */
    private $tickets;

    /**
     * @ORM\OneToMany(targetEntity=OptionReservation::class, mappedBy="rental")
     */
    private $reservations;

    /**
     * @ORM\ManyToOne(targetEntity=OwnerCo::class, inversedBy="rentals")
     */
    private $ownerCo;

    /**
     * @ORM\ManyToOne(targetEntity=BlockHouse::class, inversedBy="rentals")
     */
    private $blockHouse;

    /**
     * @ORM\ManyToOne(targetEntity=GroupedContract::class, inversedBy="rentals")
     */
    private $groupedContract;

    /**
     * @ORM\OneToMany(targetEntity=InvoiceCoOwner::class, mappedBy="rental")
     */
    private $invoiceCoOwners;

    public function __construct()
    {
        $this->tickets = new ArrayCollection();
        $this->contracts = new ArrayCollection();
        $this->constructions = new ArrayCollection();
        $this->shorts = new ArrayCollection();
        $this->pieces = new ArrayCollection();
        $this->invoices = new ArrayCollection();
        $this->infrastructures = new ArrayCollection();
        $this->tantiemes = new ArrayCollection();
        $this->spents = new ArrayCollection();
        $this->providerContracts = new ArrayCollection();
        $this->reservations = new ArrayCollection();
        $this->invoiceCoOwners = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): self
    {
        $this->code = $code;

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

    public function getEtage(): ?string
    {
        return $this->etage;
    }

    public function setEtage(?string $etage): self
    {
        $this->etage = $etage;

        return $this;
    }

    public function getPorte(): ?string
    {
        return $this->porte;
    }

    public function setPorte(string $porte): self
    {
        $this->porte = $porte;

        return $this;
    }

    public function getSuperficie(): ?string
    {
        return $this->superficie;
    }

    public function setSuperficie(?string $superficie): self
    {
        $this->superficie = $superficie;

        return $this;
    }

    public function getPasPorte(): ?string
    {
        return $this->pasPorte;
    }

    public function setPasPorte(?string $pasPorte): self
    {
        $this->pasPorte = $pasPorte;

        return $this;
    }

    public function getPiece(): ?int
    {
        return $this->piece;
    }

    public function setPiece(int $piece): self
    {
        $this->piece = $piece;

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

    public function getTotal(): ?float
    {
        return $this->total;
    }

    public function setTotal(float $total): self
    {
        $this->total = $total;

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'locative/';
    }

    public function getHouse(): ?House
    {
        return $this->house;
    }

    public function setHouse(?House $house): self
    {
        $this->house = $house;
        return $this;
    }

    /**
     * @return Collection|Construction[]
     */
    public function getConstructions()
    {
        return $this->constructions;
    }

    public function addConstruction(Construction $construction): self
    {
        if (!$this->constructions->contains($construction)) {
            $this->constructions[] = $construction;
            $construction->setRental($this);
        }

        return $this;
    }

    public function removeConstruction(Construction $construction): self
    {
        if ($this->constructions->contains($construction)) {
            $this->constructions->removeElement($construction);
            // set the owning side to null (unless already changed)
            if ($construction->getRental() === $this) {
                $construction->setRental(null);
            }
        }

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

    /**
     * @return ArrayCollection
     */
    public function getContracts()
    {
        return $this->contracts;
    }

    public function addContract(Contract $contract): self
    {
        if (!$this->contracts->contains($contract)) {
            $this->contracts[] = $contract;
            $contract->setRental($this);
        }
        return $this;
    }

    public function removeContract(Contract $contract): self
    {
        if ($this->contracts->contains($contract)) {
            $this->contracts->removeElement($contract);
            // set the owning side to null (unless already changed)
            if ($contract->getRental() === $this) {
                $contract->setRental(null);
            }
        }
        return $this;
    }

    public function __toString()
    {
        return $this->getHouse()->getNom() . ' - ' . $this->getType() . ' N°' . $this->getPorte();
    }

    /**
     * @return string
     * @Groups({"rental", "house", "inventory", "contract", "invoice", "rent", "penality", "payment", "renew", "construction",
     *  "quote", "funding", "terminate","production","paymentF", "repayment", "short-contract", "extend-contract", "tenant", "gcontract"})
     */
    public function getLibelle()
    {
        return $this->__toString();
    }

    /**
     * @return string
     * @Groups({"rental", "house"})
     */
    public function getOccupant()
    {
        $occupant = "AUCUN OCCUPANT";
        if ($this->contracts->last()) {
            $contract = $this->contracts->last();
            if ($contract->getEtat() === Contract::ETAT['ACTIF']) {
                $occupant = $contract->getTenant()->getSearchableTitle();
            }
        }
        if ($this->groupedContract) {
            $contract = $this->groupedContract;
            if ($contract->getEtat() === GroupedContract::ETAT['ACTIF']) {
                $occupant = $contract->getTenant()->getSearchableTitle();
            }
        }
        return $occupant;
    }

    /**
     * @return string
     * @Groups({"rental", "house"})
     */
    public function getOccupantUuid()
    {
        $occupant = "AUCUN OCCUPANT";
        if ($this->contracts->last()) {
            $contract = $this->contracts->last();
            if ($contract->getEtat() === Contract::ETAT['ACTIF']) {
                $occupant = $contract->getTenant()->getUuid();
            }
        }
        if ($this->groupedContract) {
            $contract = $this->groupedContract;
            if ($contract->getEtat() === GroupedContract::ETAT['ACTIF']) {
                $occupant = $contract->getTenant()->getUuid();
            }
        }
        return $occupant;
    }

    /**
     * @return Collection<int, ShortContract>
     */
    public function getShorts(): Collection
    {
        return $this->shorts;
    }

    public function addShort(ShortContract $short): self
    {
        if (!$this->shorts->contains($short)) {
            $this->shorts[] = $short;
            $short->setRental($this);
        }

        return $this;
    }

    public function removeShort(ShortContract $short): self
    {
        if ($this->shorts->removeElement($short)) {
            // set the owning side to null (unless already changed)
            if ($short->getRental() === $this) {
                $short->setRental(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, PieceRental>
     */
    public function getPieces(): Collection
    {
        return $this->pieces;
    }

    public function addPiece(PieceRental $piece): self
    {
        if (!$this->pieces->contains($piece)) {
            $this->pieces[] = $piece;
            $piece->setRental($this);
        }

        return $this;
    }

    public function removePiece(PieceRental $piece): self
    {
        if ($this->pieces->removeElement($piece)) {
            // set the owning side to null (unless already changed)
            if ($piece->getRental() === $this) {
                $piece->setRental(null);
            }
        }

        return $this;
    }

    public function getOffre(): ?Offre
    {
        return $this->offre;
    }

    public function setOffre(?Offre $offre): self
    {
        // unset the owning side of the relation if necessary
        if ($offre === null && $this->offre !== null) {
            $this->offre->setRental(null);
        }

        // set the owning side of the relation if necessary
        if ($offre !== null && $offre->getRental() !== $this) {
            $offre->setRental($this);
        }

        $this->offre = $offre;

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

    /**
     * @return Collection<int, InvoiceCo>
     */
    public function getInvoices(): Collection
    {
        return $this->invoices;
    }

    public function addInvoice(InvoiceCo $invoice): self
    {
        if (!$this->invoices->contains($invoice)) {
            $this->invoices[] = $invoice;
            $invoice->setRental($this);
        }

        return $this;
    }

    public function removeInvoice(InvoiceCo $invoice): self
    {
        if ($this->invoices->removeElement($invoice)) {
            // set the owning side to null (unless already changed)
            if ($invoice->getRental() === $this) {
                $invoice->setRental(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Infrastructure>
     */
    public function getInfrastructures(): Collection
    {
        return $this->infrastructures;
    }

    public function addInfrastructure(Infrastructure $infrastructure): self
    {
        if (!$this->infrastructures->contains($infrastructure)) {
            $this->infrastructures[] = $infrastructure;
            $infrastructure->setRental($this);
        }

        return $this;
    }

    public function removeInfrastructure(Infrastructure $infrastructure): self
    {
        if ($this->infrastructures->removeElement($infrastructure)) {
            // set the owning side to null (unless already changed)
            if ($infrastructure->getRental() === $this) {
                $infrastructure->setRental(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Tantieme>
     */
    public function getTantiemes(): Collection
    {
        return $this->tantiemes;
    }

    public function addTantieme(Tantieme $tantieme): self
    {
        if (!$this->tantiemes->contains($tantieme)) {
            $this->tantiemes[] = $tantieme;
            $tantieme->setRental($this);
        }

        return $this;
    }

    public function removeTantieme(Tantieme $tantieme): self
    {
        if ($this->tantiemes->removeElement($tantieme)) {
            // set the owning side to null (unless already changed)
            if ($tantieme->getRental() === $this) {
                $tantieme->setRental(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Spent>
     */
    public function getSpents(): Collection
    {
        return $this->spents;
    }

    public function addSpent(Spent $spent): self
    {
        if (!$this->spents->contains($spent)) {
            $this->spents[] = $spent;
            $spent->setRental($this);
        }

        return $this;
    }

    public function removeSpent(Spent $spent): self
    {
        if ($this->spents->removeElement($spent)) {
            // set the owning side to null (unless already changed)
            if ($spent->getRental() === $this) {
                $spent->setRental(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ProviderContract>
     */
    public function getProviderContracts(): Collection
    {
        return $this->providerContracts;
    }

    public function addProviderContract(ProviderContract $providerContract): self
    {
        if (!$this->providerContracts->contains($providerContract)) {
            $this->providerContracts[] = $providerContract;
            $providerContract->setRental($this);
        }

        return $this;
    }

    public function removeProviderContract(ProviderContract $providerContract): self
    {
        if ($this->providerContracts->removeElement($providerContract)) {
            // set the owning side to null (unless already changed)
            if ($providerContract->getRental() === $this) {
                $providerContract->setRental(null);
            }
        }

        return $this;
    }

    public function getCowner(): ?Owner
    {
        return $this->cowner;
    }

    public function setCowner(?Owner $cowner): self
    {
        $this->cowner = $cowner;

        return $this;
    }

    /**
     * @return Collection|Ticket[]
     */
    public function getTickets(): Collection
    {
        return $this->tickets;
    }

    public function addTicket(Ticket $ticket): self
    {
        if (!$this->tickets->contains($ticket)) {
            $this->tickets[] = $ticket;
            $ticket->setRental($this);
        }

        return $this;
    }

    public function removeTicket(Ticket $ticket): self
    {
        if ($this->tickets->removeElement($ticket)) {
            // set the owning side to null (unless already changed)
            if ($ticket->getRental() === $this) {
                $ticket->setRental(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"filter"})
     */
    function getList()
    {
        $array = [];
        $array['uuid'] = $this->id;
        $array['code'] = $this->code;
        $array['libelle'] = $this->getLibelle();
        $array['house'] = $this->house->getUuid();
        $array['owner'] = $this->house->getOwner()->getUuid();
        return $array;
    }

    /**
     * @return Collection<int, OptionReservation>
     */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(OptionReservation $reservation): self
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations[] = $reservation;
            $reservation->setRental($this);
        }

        return $this;
    }

    public function removeReservation(OptionReservation $reservation): self
    {
        if ($this->reservations->removeElement($reservation)) {
            // set the owning side to null (unless already changed)
            if ($reservation->getRental() === $this) {
                $reservation->setRental(null);
            }
        }

        return $this;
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

    public function getBlockHouse(): ?BlockHouse
    {
        return $this->blockHouse;
    }

    public function setBlockHouse(?BlockHouse $blockHouse): self
    {
        $this->blockHouse = $blockHouse;

        return $this;
    }

    public function getGroupedContract(): ?GroupedContract
    {
        return $this->groupedContract;
    }

    public function setGroupedContract(?GroupedContract $groupedContract): self
    {
        $this->groupedContract = $groupedContract;

        return $this;
    }

    /**
     * @return Collection<int, InvoiceCoOwner>
     */
    public function getInvoiceCoOwners(): Collection
    {
        return $this->invoiceCoOwners;
    }

    public function addInvoiceCoOwner(InvoiceCoOwner $invoiceCoOwner): self
    {
        if (!$this->invoiceCoOwners->contains($invoiceCoOwner)) {
            $this->invoiceCoOwners[] = $invoiceCoOwner;
            $invoiceCoOwner->setRental($this);
        }

        return $this;
    }

    public function removeInvoiceCoOwner(InvoiceCoOwner $invoiceCoOwner): self
    {
        if ($this->invoiceCoOwners->removeElement($invoiceCoOwner)) {
            // set the owning side to null (unless already changed)
            if ($invoiceCoOwner->getRental() === $this) {
                $invoiceCoOwner->setRental(null);
            }
        }

        return $this;
    }
}