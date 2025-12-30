<?php

namespace App\Entity\Client;

use App\Entity\Admin\User;
use App\Entity\Client\OptionTicket;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\House;
use App\Entity\Admin\Service;
use App\Entity\Client\Rental;
use App\Entity\Client\Ressource;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\TicketRepository;
use App\Traits\QrCodeTrait;
use App\Traits\SearchableTrait;
use App\Annotation\Searchable;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=TicketRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Ticket
{
    use FolderTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use SearchableTrait;
        
    const TOPIC_URI = "https://api.zenapi.com/api/private/agency/ticket/";

    const URGENCE = [
        'URGENT' => 'URGENT',
        'IMPORTANT' => 'IMPORTANT',
        'INTERMEDIAIRE' => 'INTERMEDIAIRE'
    ];
    const TYPE = [
        'CLIENT' => 'CLIENT',
        'PROPRIETAIRE' => 'PROPRIETAIRE',
        'LOCATAIRE' => 'LOCATAIRE',
        'AUTRES' => 'AUTRES'
    ];
    const ETAT = [
        'OUVERT' => 'OUVERT',
        'EN COURS' => 'EN COURS',
        'FERME' => 'FERME'
    ];
    const STATUS = [
        'ATTENTE' => 'ATTENTE',
        'TRANSMIS' => 'TRANSMIS'
    ];
    const QUALIFIER = [
        'OUI' => 'OUI',
        'NON' => 'NON'
    ];
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"ticket","construction"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"ticket","construction"})
     */
    private $type;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"ticket","construction"})
     */
    private $bien;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"ticket","construction"})
     */
    private $plaignant;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"ticket","category","user","construction"})
     */
    private $etat = Ticket::ETAT['OUVERT'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"ticket","construction"})
     */
    private $status = Ticket::STATUS['ATTENTE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"ticket","construction"})
     */
    private $qualifier = Ticket::QUALIFIER['NON'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"ticket","construction"})
     */
    private $urgence = Ticket::URGENCE['IMPORTANT'];

    /**
     * @ORM\Column(type="date")
     * @Groups({"ticket","construction"})
     * @Searchable()
     */
    private $date;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"ticket","construction"})
     * 
     */
    private $objet;

    /**
     * @ORM\Column(type="text")
     * @Groups({"ticket","construction"})
     */
    private $description;

    /**
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="tickets")
     * @Groups({"ticket"})
     */
    private $user;

    /**
     * @ORM\ManyToOne(targetEntity=Tenant::class, inversedBy="tickets")
     * @ORM\JoinColumn(name="tenant", referencedColumnName="id", onDelete="CASCADE")
     * @Groups({"ticket"})
     */
    private $tenant;

    /**
     * @ORM\ManyToOne(targetEntity=Owner::class, inversedBy="tickets")
     * @ORM\JoinColumn(name="owner", referencedColumnName="id", onDelete="CASCADE")
     * @Groups({"ticket","construction"})
     */
    private $owner;

    /**
     * @ORM\ManyToOne(targetEntity=Customer::class, inversedBy="tickets")
     * @ORM\JoinColumn(name="customer", referencedColumnName="id", onDelete="CASCADE")
     * @Groups({"ticket","construction"})
     */
    private $customer;

    /**
     * @ORM\ManyToOne(targetEntity=House::class, inversedBy="tickets")
     * @ORM\JoinColumn(name="house", referencedColumnName="id", onDelete="CASCADE")
     * @Groups({"ticket"})
     */
    private $house;

    /**
     * @ORM\ManyToOne(targetEntity=Rental::class, inversedBy="tickets")
     * @ORM\JoinColumn(name="rental", referencedColumnName="id", onDelete="CASCADE")
     * @Groups({"ticket"})
     */
    private $rental;

    /**
     * @ORM\ManyToOne(targetEntity=Ressource::class, inversedBy="tickets")
     * @ORM\JoinColumn(name="ressource", referencedColumnName="id", onDelete="CASCADE")
     * @Groups({"ticket"})
     */
    private $ressource;

    /**
     * @ORM\OneToMany(targetEntity=Chat::class, mappedBy="ticket", cascade={"remove"})
     * @Groups({"ticket"})
     */
    private $chats;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="tickets")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"ticket","construction"})
     */
    private $agency;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $topic_uri;

    /**
     * @ORM\ManyToOne(targetEntity=Service::class, inversedBy="tickets")
     * @ORM\JoinColumn(name="service", referencedColumnName="id", onDelete="CASCADE")
     * @Groups({"ticket","construction"})
     */
    private $service;

    /**
     * @ORM\ManyToOne(targetEntity=Category::class, inversedBy="tickets")
     * @ORM\JoinColumn(name="category", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"ticket","construction"})
     */
    private $category;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"ticket","construction"})
     */
    private $qualifiedAt;

    /**
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="ticketsQualify")
     * @Groups({"ticket","construction"})
     */
    private $qualifieBy;


    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"ticket","construction"})
     */
    private $concerne;

    /**
     * @ORM\OneToMany(targetEntity=Historique::class, mappedBy="ticket")
     */
    private $historiques;

    /**
     * @ORM\OneToMany(targetEntity=Construction::class, mappedBy="ticket")
     */
    private $intervention;

    /**
     * @ORM\OneToMany(targetEntity=NoteTraitement::class, mappedBy="ticket")
     * @Groups({"ticket","construction"})
     */
    private $noteTraitements;

    /**
     * @ORM\OneToMany(targetEntity=OptionTicket::class, mappedBy="ticket")
     * @Groups({"ticket","construction"})
     */
    private $optionTicket;

    /**
     * @ORM\OneToOne(targetEntity=OptionTicket::class, cascade={"persist", "remove"})
     * @Groups({"ticket","construction"})
     */
    private $etape;

  

   

    public function __construct()
    {
        $this->chats = new ArrayCollection();
        $this->historiques = new ArrayCollection();
        $this->intervention = new ArrayCollection();
        $this->noteTraitements = new ArrayCollection();
        $this->optionTicket = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUrgence(): ?string
    {
        return $this->urgence;
    }

    public function setUrgence(string $urgence): self
    {
        $this->urgence = $urgence;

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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getTenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function setTenant(?Tenant $tenant): self
    {
        $this->tenant = $tenant;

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

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'ticket/';
    }

    /**
     * @return Collection|Chat[]
     */
    public function getChats(): Collection
    {
        return $this->chats;
    }

    public function addChat(Chat $chat): self
    {
        if (!$this->chats->contains($chat)) {
            $this->chats[] = $chat;
            $chat->setTicket($this);
        }

        return $this;
    }

    public function removeChat(Chat $chat): self
    {
        if ($this->chats->removeElement($chat)) {
            // set the owning side to null (unless already changed)
            if ($chat->getTicket() === $this) {
                $chat->setTicket(null);
            }
        }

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

    public function getCustomer(): ?Customer
    {
        return $this->customer;
    }

    public function setCustomer(?Customer $customer): self
    {
        $this->customer = $customer;

        return $this;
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

    public function getRental(): ?Rental
    {
        return $this->rental;
    }

    public function setRental(?Rental $rental): self
    {
        $this->rental = $rental;

        return $this;
    }

    public function getRessource(): ?Ressource
    {
        return $this->ressource;
    }

    public function setRessource(?Ressource $ressource): self
    {
        $this->ressource = $ressource;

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

    public function getBien(): ?string
    {
        return $this->bien;
    }

    public function setBien(?string $bien): self
    {
        $this->bien = $bien;

        return $this;
    }

    public function getPlaignant(): ?string
    {
        return $this->plaignant;
    }

    public function setPlaignant(?string $plaignant): self
    {
        $this->plaignant = $plaignant;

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

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getQualifier(): ?string
    {
        return $this->qualifier;
    }

    public function setQualifier(string $qualifier): self
    {
        $this->qualifier = $qualifier;

        return $this;
    }

    public function getObjet(): ?string
    {
        return $this->objet;
    }

    public function setObjet(string $objet): self
    {
        $this->objet = $objet;

        return $this;
    }

    public function getTopicUri(): ?string
    {
        return $this->topic_uri;
    }

    public function setTopicUri(?string $topic_uri): self
    {
        $this->topic_uri = $topic_uri;

        return $this;
    }

    public function getService(): ?Service
    {
        return $this->service;
    }

    public function setService(?Service $service): self
    {
        $this->service = $service;

        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): self
    {
        $this->category = $category;

        return $this;
    }

    /**
     * @Groups({"ticket"})
     */
    public function getLibelle(): string
    {
        $title = "";
        if ($this->type === "PROPRIETAIRE") {
            $title = $this->owner->getSearchableTitle();
        } elseif ($this->type === "LOCATAIRE") {
            $title = $this->tenant->getSearchableTitle();
        } elseif ($this->type === "CLIENT") {
            $title = $this->customer->getSearchableTitle();
        }else {
            $title = $this->plaignant;
        }
        
        return $title;
    }

    public function getQualifiedAt(): ?\DateTimeInterface
    {
        return $this->qualifiedAt;
    }

    public function setQualifiedAt(?\DateTimeInterface $qualifiedAt): self
    {
        $this->qualifiedAt = $qualifiedAt;

        return $this;
    }

    public function getQualifieBy(): ?User
    {
        return $this->qualifieBy;
    }

    public function setQualifieBy(?User $qualifieBy): self
    {
        $this->qualifieBy = $qualifieBy;

        return $this;
    }



    public function getConcerne(): ?string
    {
        return $this->concerne;
    }

    public function setConcerne(?string $concerne): self
    {
        $this->concerne = $concerne;

        return $this;
    }

    function getSearchableTitle(): string
    {
        $title = $this->objet;
        return $title;
    }

   
    function getSearchableDetail(): string
    {
        return $this->objet ;
    }

    /**
     * @return Collection<int, Historique>
     */
    public function getHistoriques(): Collection
    {
        return $this->historiques;
    }

    public function addHistorique(Historique $historique): self
    {
        if (!$this->historiques->contains($historique)) {
            $this->historiques[] = $historique;
            $historique->setTicket($this);
        }

        return $this;
    }

    public function removeHistorique(Historique $historique): self
    {
        if ($this->historiques->removeElement($historique)) {
            // set the owning side to null (unless already changed)
            if ($historique->getTicket() === $this) {
                $historique->setTicket(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Construction>
     */
    public function getIntervention(): Collection
    {
        return $this->intervention;
    }

    public function addIntervention(Construction $intervention): self
    {
        if (!$this->intervention->contains($intervention)) {
            $this->intervention[] = $intervention;
            $intervention->setTicket($this);
        }

        return $this;
    }

    public function removeIntervention(Construction $intervention): self
    {
        if ($this->intervention->removeElement($intervention)) {
            // set the owning side to null (unless already changed)
            if ($intervention->getTicket() === $this) {
                $intervention->setTicket(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, NoteTraitement>
     */
    public function getNoteTraitements(): Collection
    {
        return $this->noteTraitements;
    }

    public function addNoteTraitement(NoteTraitement $noteTraitement): self
    {
        if (!$this->noteTraitements->contains($noteTraitement)) {
            $this->noteTraitements[] = $noteTraitement;
            $noteTraitement->setTicket($this);
        }

        return $this;
    }

    public function removeNoteTraitement(NoteTraitement $noteTraitement): self
    {
        if ($this->noteTraitements->removeElement($noteTraitement)) {
            // set the owning side to null (unless already changed)
            if ($noteTraitement->getTicket() === $this) {
                $noteTraitement->setTicket(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionTicket>
     */
    public function getOptionTicket(): Collection
    {
        return $this->optionTicket;
    }

    public function addOptionTicket(OptionTicket $optionTicket): self
    {
        if (!$this->optionTicket->contains($optionTicket)) {
            $this->optionTicket[] = $optionTicket;
            $optionTicket->setTicket($this);
        }

        return $this;
    }

    public function removeOptionTicket(OptionTicket $optionTicket): self
    {
        if ($this->optionTicket->removeElement($optionTicket)) {
            // set the owning side to null (unless already changed)
            if ($optionTicket->getTicket() === $this) {
                $optionTicket->setTicket(null);
            }
        }

        return $this;
    }

    public function getEtape(): ?OptionTicket
    {
        return $this->etape;
    }

    public function setEtape(?OptionTicket $etape): self
    {
        $this->etape = $etape;

        return $this;
    }

    /**
     * @Groups({"ticket","construction"})
     */
    public function getFermes()
    {
        $tab = null;
        foreach ($this->historiques as $item) {
            $tab = $item->getFerme() === "FERME" ? $item : null;
        }
        return $tab ;
    }








}
