<?php

namespace App\Entity\Admin;

use App\Entity\Client\Abonnement;
use App\Entity\Client\Activity;
use App\Entity\Client\Gestionnaire;
use App\Entity\Client\House;
use App\Entity\Client\OptionTicket;
use App\Entity\Client\OwnerCo;
use App\Entity\Client\Promotion;
use App\Entity\Client\Rdv;
use App\Entity\Client\Subdivision;
use App\Utils\Constants;
use App\Traits\PhotoTrait;
use App\Entity\Extra\Role;
use App\Entity\Client\Chat;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Utils\TypeVariable;
use App\Entity\Client\Owner;
use App\Entity\Client\Tenant;
use App\Entity\Client\Ticket;
use App\Annotation\Searchable;
use App\Entity\Client\Agent;
use App\Entity\Client\Attribuate;
use App\Entity\Extra\Signature;
use App\Entity\Client\Treasury;
use App\Entity\Client\Customer;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Extra\RefreshToken;
use App\Entity\Client\FundRequest;
use App\Entity\Client\Prospect;
use App\Entity\Client\Recouvreur;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * @ORM\Entity(repositoryClass=UserRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\Table(name="`user`")
 */
class User implements UserInterface
{
    use PhotoTrait;
    use FolderTrait;
    use EntityTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    const TYPE = [
        'ADMIN' => 'ADMIN',
        'USER' => 'USER',
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"user", "list","owner","customer","ticket","contract", "treasury","service","construction"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"user","owner","customer","house","contract","service"})
     */
    private $email;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"user","owner","customer","contract", "treasury","prospect","house"})
     */
    private $type = User::TYPE['USER'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"user","owner","customer","contract","prospect","gestionnaire"})
     * @Searchable()
     */
    private $username;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private $password;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"user","service","ticket", "treasury", "chat","house","construction"})
     */
    private $civilite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"user","service","ticket", "treasury", "chat" , "folderC","house", "prospect","construction","gestionnaire"})
     * @Searchable
     */
    private $nom;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"user","service","ticket", "treasury", "chat","house","construction","gestionnaire"})
     */
    private $prenom;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"user","owner","customer","contract","house","gestionnaire"})
     */
    private $telephone;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"user"})
     */
    private $isFirst = false;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $confirmationToken;

    /**
     * @ORM\Column(type="boolean")
     */
    private $isEnabled = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     */
    private $isRate;

    /**
     * @ORM\Column(type="integer", nullable=true)
     */
    private $note;

    /**
     * @ORM\Column(type="boolean")
     */
    private $isLocked = false;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"user"})
     */
    private $lastLogin;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"user"})
     */
    private $isOnline = false;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"user"})
     */
    private $lastAdresse;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"user"})
     */
    private $currentAdresse;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Admin\Admin", inversedBy="user")
     * @ORM\JoinColumn(name="admin", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"user"})
     */
    private $admin;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Client\Customer", mappedBy="user")
     * @ORM\JoinColumn(name="customer", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    private $customer;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Client\Prospect", mappedBy="user")
     * @ORM\JoinColumn(name="prospect", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    private $prospect;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Client\Agent", mappedBy="user")
     * @ORM\JoinColumn(name="agent", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    private $agent;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="users")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    private $agency;

    /**
     * @ORM\OneToOne(targetEntity=Tenant::class, inversedBy="user", cascade={"persist", "remove"})
     * @ORM\JoinColumn(name="tenant", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    private $tenant;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Client\Owner", mappedBy="user")
     * @ORM\JoinColumn(name="owner", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    private $owner;

    /**
     * @ORM\ManyToOne(targetEntity=Service::class, inversedBy="users")
     * @ORM\JoinColumn(name="service", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"user","house"})
     */
    private $service;

    /**
     * @ORM\ManyToMany(targetEntity=Treasury::class, mappedBy="validateurs")
     */
    private $treasuries;

    /**
     * @ORM\OneToMany(targetEntity=FundRequest::class, mappedBy="demandeur", cascade={"remove"})
     */
    private $fundRequests;

    /**
     * @ORM\ManyToMany(targetEntity=Role::class, inversedBy="users", cascade={"remove"})
     * @ORM\JoinColumn(name="role", referencedColumnName="id", onDelete="CASCADE")
     * @Groups({"user"})
     */
    private $droits;

    /**
     * @ORM\OneToMany(targetEntity=Ticket::class, mappedBy="user")
     * @Groups({"user"})
     */
    private $tickets;

    /**
     * @ORM\OneToMany(targetEntity=Chat::class, mappedBy="user", cascade={"remove"})
     * @Groups({"user"})
     */
    private $chats;

    /**
     * @ORM\OneToMany(targetEntity=Activity::class, mappedBy="user")
     */
    private $activities;

    /**
     * @ORM\OneToMany(targetEntity=Rdv::class, mappedBy="user")
     */
    private $rdvs;

    /**
     * @ORM\OneToMany(targetEntity=Attribuate::class, mappedBy="agent", cascade={"remove"})
     */
    private $attribuates;

    /**
     * @ORM\OneToMany(targetEntity=Abonnement::class, mappedBy="user")
     */
    private $abonnements;

    /**
     * @ORM\OneToOne(targetEntity=Site::class, mappedBy="chef", cascade={"persist", "remove"})
     */
    private $site;

    /**
     * @ORM\ManyToMany(targetEntity=House::class, mappedBy="validateurs")
     */
    private $houses;

    /**
     * @ORM\ManyToMany(targetEntity=Promotion::class, mappedBy="validateurs")
     */
    private $promotions;

    /**
     * @ORM\ManyToMany(targetEntity=Subdivision::class, mappedBy="validateurs")
     */
    private $subdivisions;

    /**
     * @ORM\OneToMany(targetEntity=Ticket::class, mappedBy="qualifieBy")
     */
    private $ticketsQualify;

    /**
     * @ORM\OneToMany(targetEntity=Agency::class, mappedBy="gestionnaireTicket")
     */
    private $agencies;

    /**
     * @ORM\OneToMany(targetEntity=OptionTicket::class, mappedBy="migrateBy")
     */
    private $optionTickets;

    /**
     * @ORM\OneToOne(targetEntity=Gestionnaire::class, mappedBy="user", cascade={"persist", "remove"})
     */
    private $gestionnaire;

    /**
     * @ORM\OneToOne(targetEntity=Signature::class, mappedBy="user", cascade={"persist", "remove"})
     */
    private $signature;

    /**
     * @ORM\OneToOne(targetEntity=OwnerCo::class, mappedBy="user", cascade={"persist", "remove"})
     */
    private $ownerCo;

    public function __construct()
    {
        $this->rdvs = new ArrayCollection();
        $this->chats = new ArrayCollection();
        $this->droits = new ArrayCollection();
        $this->tickets = new ArrayCollection();
        $this->treasuries = new ArrayCollection();
        $this->activities = new ArrayCollection();
        $this->attribuates = new ArrayCollection();
        $this->fundRequests = new ArrayCollection();
        $this->abonnements = new ArrayCollection();
        $this->houses = new ArrayCollection();
        $this->promotions = new ArrayCollection();
        $this->subdivisions = new ArrayCollection();
        $this->ticketsQualify = new ArrayCollection();
        $this->agencies = new ArrayCollection();
        $this->optionTickets = new ArrayCollection();
     
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCivilite(): ?string
    {
        return $this->civilite;
    }

    public function setCivilite(?string $civilite): self
    {
        $this->civilite = $civilite;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = $email;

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

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): self
    {
        $this->username = $username;

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;

        return $this;
    }

    public function getNom(): ?string
    {
        return TypeVariable::htmlDecode($this->nom);
    }

    public function setNom(?string $nom): self
    {
        $this->nom = $nom;

        return $this;
    }

    public function getPrenom(): ?string
    {
        return TypeVariable::htmlDecode($this->prenom);
    }

    public function setPrenom(?string $prenom): self
    {
        $this->prenom = $prenom;

        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): self
    {
        $this->telephone = $telephone;

        return $this;
    }

    public function getIsFirst(): ?bool
    {
        return $this->isFirst;
    }

    public function setIsFirst(bool $isFirst): self
    {
        $this->isFirst = $isFirst;

        return $this;
    }

    public function getConfirmationToken(): ?string
    {
        return $this->confirmationToken;
    }

    public function setConfirmationToken(?string $confirmationToken): self
    {
        $this->confirmationToken = $confirmationToken;

        return $this;
    }

    public function getNote(): ?int
    {
        return $this->note;
    }

    public function setNote(int $note): self
    {
        $this->note = $note;

        return $this;
    }

    public function isEnabled(): ?bool
    {
        return $this->isEnabled;
    }

    public function setIsEnabled(bool $isEnabled): self
    {
        $this->isEnabled = $isEnabled;

        return $this;
    }

    public function getIsRate(): ?bool
    {
        return $this->isRate;
    }

    public function setIsRate(bool $isRate): self
    {
        $this->isRate = $isRate;

        return $this;
    }

    public function isLocked(): ?bool
    {
        return $this->isLocked;
    }

    public function setIsLocked(bool $isLocked): self
    {
        $this->isLocked = $isLocked;

        return $this;
    }

    public function isAuthorized($path)
    {
        $routes = $this->getRoutes();
        $isMatched = false;
        foreach ($routes as $route) {
            if (preg_match("#^$route#", $path)) {
                $isMatched = true;
                break;
            }
        }
        return $isMatched;
    }

    public function getRoutes()
    {
        $droits = $this->getDroits() ?: [];
        $path = [];
        foreach ($droits as $droit) {
            $roles = $droit->getPaths();
            foreach ($roles as $role) {
                $path[] = $role->getNom();
            }
        }
        return $path;
    }

    /**
     * @return Collection<int, Attribuate>
     */
    public function getAttribuates(): Collection
    {
        return $this->attribuates;
    }

    public function addAttribuate(Attribuate $attribuate): self
    {
        if (!$this->attribuates->contains($attribuate)) {
            $this->attribuates[] = $attribuate;
            $attribuate->setUser($this);
        }

        return $this;
    }

    public function removeAttribuate(Attribuate $attribuate): self
    {
        if ($this->attribuates->removeElement($attribuate)) {
            // set the owning side to null (unless already changed)
            if ($attribuate->getUser() === $this) {
                $attribuate->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"user"})
     */
    public function getPermissions()
    {
        $droits = $this->getDroits() ?: [];
        $path = [];
        foreach ($droits as $droit) {
            $roles = $droit->getPaths();
            foreach ($roles as $role) {
                $path[] = $role->getPermission();
            }
        }
        return $path;
    }

    /**
     * @Groups({"user"})
     */
    public function getRoles()
    {
        $roles = [];
        if ($this->admin !== null) {
            $roles[] = Constants::USER_ROLES['ADMIN'];
        } elseif ($this->agency !== null) {
            $roles[] = Constants::USER_ROLES['AGENCY'];
        } elseif ($this->tenant !== null) {
            $roles[] = Constants::USER_ROLES['TENANT'];
        } elseif ($this->owner !== null) {
            $roles[] = Constants::USER_ROLES['OWNER'];
        } elseif ($this->customer !== null) {
            $roles[] = Constants::USER_ROLES['CUSTOMER'];
        } elseif ($this->prospect !== null) {
            $roles[] = Constants::USER_ROLES['PROSPECT'];
        } elseif ($this->agent !== null) {
            $roles[] = Constants::USER_ROLES['AGENT'];
        }
       
        return $roles;
    }

    public function getSalt()
    {
        return null;
    }

    public function eraseCredentials()
    {
    }

    public function getAgency(): ?Agency
    {
        $agency = null;
        if ($this->admin !== null) {
            $agency = null; //User admin
        } elseif ($this->agency !== null) {
            $agency = $this->agency; //User d'une agence
        } elseif ($this->tenant !== null) {
            $agency = $this->tenant->getAgency(); //User lié à un locataire
        } elseif ($this->owner !== null) {
            $agency = $this->owner->getAgency(); //User lié à un propriétaire
        } elseif ($this->customer !== null) {
            $agency = $this->customer->getAgency(); //User lié à un client
        }
        return $agency;
    }

    public function setAgency(?Agency $agency): self
    {
        $this->agency = $agency;

        return $this;
    }

    public function getAdmin(): ?Admin
    {
        return $this->admin;
    }

    public function setAdmin(?Admin $admin): self
    {
        $this->admin = $admin;
        $admin->setUser($this);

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

    public function getProspect(): ?Prospect
    {
        return $this->prospect;
    }

    public function setProspect(?Prospect $prospect): self
    {
        $this->prospect = $prospect;

        return $this;
    }

    public function getAgent(): ?Agent
    {
        return $this->agent;
    }

    public function setAgent(?Agent $agent): self
    {
        $this->agent = $agent;

        return $this;
    }

    /**
     * @Groups({"user","supply","folder","treasury","day","service","house"})
     */
    public function getLibelle(): ?string
    {
        $nom = "";
        if ($this->admin !== null) {
            $nom = $this->admin->getNom() . ' ' . $this->admin->getPrenom();
        } elseif ($this->agency !== null) {
            if ($this->agency->getType() === 'PARTICULIER') {
                $nom = $this->nom . ' ' . $this->prenom;
            } else if ($this->agency->getType() === 'ENTREPRISE') {
                $nom = $this->nom;
            }
        } elseif ($this->tenant !== null) {
            $nom = $this->tenant->getNom();
        } elseif ($this->owner !== null) {
            $nom = $this->owner->getNom();
        } elseif ($this->customer !== null) {
            $nom = $this->customer->getNom();
        }
        if (empty(trim($nom))) {
            $nom = $this->username;
        }

        $nb = strlen($nom);
        $nom = substr($nom, 0, 21) . ($nb > 20 ? '...' : '');
        return $nom;
    }

    /**
     * @Groups({"user"})
     */
    public function getPays(): ?string
    {
        $country = "";
        if ($this->admin !== null) {
            $country = "Côte d’Ivoire";
        } elseif ($this->agency !== null) {
            $country = $this->agency->getCountry() ? $this->agency->getCountry()->getNom() : null;
        } elseif ($this->tenant !== null) {
            $country = $this->tenant->getAgency()->getCountry() ? $this->tenant->getAgency()->getCountry()->getNom() : null;
        } elseif ($this->owner !== null) {
            $country = $this->owner->getAgency()->getCountry() ? $this->owner->getAgency()->getCountry()->getNom() : null;
        } elseif ($this->customer !== null) {
            $country = $this->customer->getAgency()->getCountry() ? $this->customer->getAgency()->getCountry()->getNom() : null;
        }

        return $country;
    }

    /**
     * @Groups({"user","house"})
     */
    public function getDevice(): ?string
    {
        $country = "";
        if ($this->admin !== null) {
            $country = "XOF";
        } elseif ($this->agency !== null) {
            $country = $this->agency->getCountry() ? $this->agency->getCountry()->getMonnaieCode() : null;
        } elseif ($this->tenant !== null) {
            $country = $this->tenant->getAgency()->getCountry() ? $this->tenant->getAgency()->getCountry()->getMonnaieCode() : null;
        } elseif ($this->owner !== null) {
            $country = $this->owner->getAgency()->getCountry() ? $this->owner->getAgency()->getCountry()->getMonnaieCode() : null;
        } elseif ($this->customer !== null) {
            $country = $this->customer->getAgency()->getCountry() ? $this->customer->getAgency()->getCountry()->getMonnaieCode() : null;
        }

        return $country;
    }

    /**
     * @Groups({"user","house"})
     */
    public function getContact(): ?string
    {
        $contact = "";
        if ($this->admin !== null) {
            $contact = $this->admin->getTelephone();
        } elseif ($this->agency !== null) {
            $contact = $this->telephone;
        } elseif ($this->tenant !== null) {
            $contact = $this->tenant->getTelephone();
        } elseif ($this->owner !== null) {
            $contact = $this->owner->getTelephone();
        } elseif ($this->customer !== null) {
            $contact = $this->customer->getTelephone();
        }
        return $contact;
    }

    /**
     * @Groups({"user","house"})
     */
    public function getSexe(): ?string
    {
        $sexe = "Masculin";
        if ($this->civilite && $this->admin !== null) {
            $sexe = $this->civilite === 'Mr' ? 'Masculin' : 'Féminin';
        } elseif ($this->civilite && $this->agency !== null) {
            $sexe = $this->civilite === 'Mr' ? 'Masculin' : 'Féminin';
        } elseif ($this->tenant !== null) {
            $sexe = $this->tenant->getSexe();
        } elseif ($this->owner !== null) {
            $sexe = $this->owner->getSexe();
        } elseif ($this->customer !== null) {
            $sexe = $this->customer->getSexe();
        }

        return $sexe;
    }

    public function generateRefreshToken()
    {
        $refreshToken = new RefreshToken();
        $now = new \DateTime();
        $expireAt = new \DateTime();
        $expireAt->modify('+3600 seconds');
        $refreshToken->setCreateBy($this);
        $refreshToken->setExpireAt($expireAt);
        $refreshToken->setCreatedAt($now);

        return $refreshToken;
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

    public function getOwner(): ?Owner
    {
        return $this->owner;
    }

    public function setOwner(?Owner $owner): self
    {
        $this->owner = $owner;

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

    /**
     * @return Collection|Treasury[]
     */
    public function getTreasuries(): Collection
    {
        return $this->treasuries;
    }

    public function addTreasury(Treasury $treasury): self
    {
        if (!$this->treasuries->contains($treasury)) {
            $this->treasuries[] = $treasury;
            $treasury->addValidateur($this);
        }

        return $this;
    }

    public function removeTreasury(Treasury $treasury): self
    {
        if ($this->treasuries->removeElement($treasury)) {
            $treasury->removeValidateur($this);
        }

        return $this;
    }

    /**
     * @return Collection|FundRequest[]
     */
    public function getFundRequests(): Collection
    {
        return $this->fundRequests;
    }

    public function addFundRequest(FundRequest $fundRequest): self
    {
        if (!$this->fundRequests->contains($fundRequest)) {
            $this->fundRequests[] = $fundRequest;
            $fundRequest->setDemandeur($this);
        }

        return $this;
    }

    public function removeFundRequest(FundRequest $fundRequest): self
    {
        if ($this->fundRequests->removeElement($fundRequest)) {
            // set the owning side to null (unless already changed)
            if ($fundRequest->getDemandeur() === $this) {
                $fundRequest->setDemandeur(null);
            }
        }

        return $this;
    }

    public function getLastLogin(): ?\DateTimeInterface
    {
        return $this->lastLogin;
    }

    public function setLastLogin(?\DateTimeInterface $lastLogin): self
    {
        $this->lastLogin = $lastLogin;

        return $this;
    }

    public function getIsOnline(): ?bool
    {
        return $this->isOnline;
    }

    public function setIsOnline(?bool $isOnline): self
    {
        $this->isOnline = $isOnline;

        return $this;
    }

    public function getFolderPath(): string
    {
        if ($this->agency && $this->agency !== null && $this->agency !== 'null') {
            $path = 'uploads/' . $this->agency->getUuid() . '_' . str_replace(' ', '', $this->agency->getNom()) . '/' . 'user/';
        }
        if ($this->owner && $this->owner !== null && $this->owner !== 'null') {
            $path = 'uploads/' . $this->owner->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->owner->getAgency()->getNom()) . '/' . 'user/';
        }
        if ($this->tenant && $this->tenant !== null && $this->tenant !== 'null') {
            $path = 'uploads/' . $this->tenant->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->tenant->getAgency()->getNom()) . '/' . 'user/';
        }
        if ($this->customer && $this->customer !== null && $this->customer !== 'null') {
            $path = 'uploads/' . $this->customer->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->customer->getAgency()->getNom()) . '/' . 'user/';
        }
        if ($this->prospect && $this->prospect !== null && $this->prospect !== 'null') {
            $path = 'uploads/' . $this->prospect->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->prospect->getAgency()->getNom()) . '/' . 'user/';
        }
        if ($this->agent && $this->agent !== null && $this->agent !== 'null') {
            $path = 'uploads/' . $this->agent->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->agent->getAgency()->getNom()) . '/' . 'user/';
        }
        if ($this->admin && $this->admin !== null && $this->admin !== 'null') {
            $path = 'uploads/admin/user/';
        }
        return $path;
    }

    public function getPath(): string
    {
        $path = "";
        if ($this->agency && $this->agency !== null && $this->agency !== 'null') {
            $path = 'uploads/' . $this->agency->getUuid() . '_' . str_replace(' ', '', $this->agency->getNom()) . '/';
        } elseif ($this->owner && $this->owner !== null && $this->owner !== 'null') {
            $path = 'uploads/' . $this->owner->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->owner->getAgency()->getNom()) . '/';
        } elseif ($this->tenant && $this->tenant !== null && $this->tenant !== 'null') {
            $path = 'uploads/' . $this->tenant->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->tenant->getAgency()->getNom()) . '/';
        } elseif ($this->customer && $this->customer !== null && $this->customer !== 'null') {
            $path = 'uploads/' . $this->customer->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->customer->getAgency()->getNom()) . '/';
        } elseif ($this->prospect && $this->prospect !== null && $this->prospect !== 'null') {
            $path = 'uploads/' . $this->prospect->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->prospect->getAgency()->getNom()) . '/';
        } elseif ($this->agent && $this->agent !== null && $this->agent !== 'null') {
            $path = 'uploads/' . $this->agent->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->agent->getAgency()->getNom()) . '/';
        } elseif ($this->admin && $this->admin !== null && $this->admin !== 'null') {
            $path = 'uploads/manger/';
        }
        return $path;
    }

    /**
     * @return Collection|Role[]
     */
    public function getDroits(): Collection
    {
        return $this->droits;
    }

    public function addDroit(Role $droit): self
    {
        if (!$this->droits->contains($droit)) {
            $this->droits[] = $droit;
        }

        return $this;
    }

    public function removeDroit(Role $droit): self
    {
        $this->droits->removeElement($droit);

        return $this;
    }

    public function getIsEnabled(): ?bool
    {
        return $this->isEnabled;
    }

    public function getIsLocked(): ?bool
    {
        return $this->isLocked;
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
            $ticket->setUser($this);
        }

        return $this;
    }

    public function removeTicket(Ticket $ticket): self
    {
        if ($this->tickets->removeElement($ticket)) {
            // set the owning side to null (unless already changed)
            if ($ticket->getUser() === $this) {
                $ticket->setUser(null);
            }
        }

        return $this;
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
            $chat->setUser($this);
        }

        return $this;
    }

    public function removeChat(Chat $chat): self
    {
        if ($this->chats->removeElement($chat)) {
            // set the owning side to null (unless already changed)
            if ($chat->getUser() === $this) {
                $chat->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"user", "treasury","activity","rdv","house"})
     */
    function getSearchableTitle(): string
    {
        return $this->getLibelle();
    }

    /**
     * @Groups({"user", "treasury"})
     */
    function getSearchableDetail(): string
    {
        return 'E-mail: ' . $this->username;
    }

    public function getLastAdresse(): ?string
    {
        return $this->lastAdresse;
    }

    public function setLastAdresse(string $lastAdresse): self
    {
        $this->lastAdresse = $lastAdresse;

        return $this;
    }

    public function getCurrentAdresse(): ?string
    {
        return $this->currentAdresse;
    }

    public function setCurrentAdresse(string $currentAdresse): self
    {
        $this->currentAdresse = $currentAdresse;

        return $this;
    }

    /**
     * @return Collection<int, Activity>
     */
    public function getActivities(): Collection
    {
        return $this->activities;
    }

    public function addActivity(Activity $activity): self
    {
        if (!$this->activities->contains($activity)) {
            $this->activities[] = $activity;
            $activity->setUser($this);
        }

        return $this;
    }

    public function removeActivity(Activity $activity): self
    {
        if ($this->activities->removeElement($activity)) {
            // set the owning side to null (unless already changed)
            if ($activity->getUser() === $this) {
                $activity->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Rdv>
     */
    public function getRdvs(): Collection
    {
        return $this->rdvs;
    }

    public function addRdv(Rdv $rdv): self
    {
        if (!$this->rdvs->contains($rdv)) {
            $this->rdvs[] = $rdv;
            $rdv->setUser($this);
        }

        return $this;
    }

    public function removeRdv(Rdv $rdv): self
    {
        if ($this->rdvs->removeElement($rdv)) {
            // set the owning side to null (unless already changed)
            if ($rdv->getUser() === $this) {
                $rdv->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"user"})
     */
    public function getIsRoot(): ?bool
    {
        $check = false;
        if($this->tenant || $this->owner || $this->customer || $this->prospect){ return true; }
        foreach ($this->droits as $key => $item) {
            if($item->getIsAdmin() == true) {
                $check = true;
            }
        }

        return $check;
    }

    /**
     * @return Collection<int, Abonnement>
     */
    public function getAbonnements(): Collection
    {
        return $this->abonnements;
    }

    public function addAbonnement(Abonnement $abonnement): self
    {
        if (!$this->abonnements->contains($abonnement)) {
            $this->abonnements[] = $abonnement;
            $abonnement->setUser($this);
        }

        return $this;
    }

    public function removeAbonnement(Abonnement $abonnement): self
    {
        if ($this->abonnements->removeElement($abonnement)) {
            // set the owning side to null (unless already changed)
            if ($abonnement->getUser() === $this) {
                $abonnement->setUser(null);
            }
        }

        return $this;
    }

    public function getSite(): ?Site
    {
        return $this->site;
    }

    public function setSite(?Site $site): self
    {
        // unset the owning side of the relation if necessary
        if ($site === null && $this->site !== null) {
            $this->site->setChef(null);
        }

        // set the owning side of the relation if necessary
        if ($site !== null && $site->getChef() !== $this) {
            $site->setChef($this);
        }

        $this->site = $site;

        return $this;
    }

    public function removePromotion(Promotion $promotion): self
    {
        if ($this->promotions->removeElement($promotion)) {
            $promotion->removeValidateur($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, Subdivision>
     */
    public function getSubdivisions(): Collection
    {
        return $this->subdivisions;
    }

    public function addSubdivision(Subdivision $subdivision): self
    {
        if (!$this->subdivisions->contains($subdivision)) {
            $this->subdivisions[] = $subdivision;
            $subdivision->addValidateur($this);
        }

        return $this;
    }

    public function removeSubdivision(Subdivision $subdivision): self
    {
        if ($this->subdivisions->removeElement($subdivision)) {
            $subdivision->removeValidateur($this);
        }

        return $this;
    }

    /**
     * @Groups({"filter"})
     */
    function getList()
    { 
        $array = [];
        $array['uuid'] = $this->uuid;      
        $array['libelle'] = $this->getLibelle(); 
        return $array;
    }

    /**
     * @return Collection<int, Ticket>
     */
    public function getTicketsQualify(): Collection
    {
        return $this->ticketsQualify;
    }

    public function addTicketsQualify(Ticket $ticketsQualify): self
    {
        if (!$this->ticketsQualify->contains($ticketsQualify)) {
            $this->ticketsQualify[] = $ticketsQualify;
            $ticketsQualify->setQualifieBy($this);
        }

        return $this;
    }

    public function removeTicketsQualify(Ticket $ticketsQualify): self
    {
        if ($this->ticketsQualify->removeElement($ticketsQualify)) {
            // set the owning side to null (unless already changed)
            if ($ticketsQualify->getQualifieBy() === $this) {
                $ticketsQualify->setQualifieBy(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Agency>
     */
    public function getAgencies(): Collection
    {
        return $this->agencies;
    }

    public function addAgency(Agency $agency): self
    {
        if (!$this->agencies->contains($agency)) {
            $this->agencies[] = $agency;
            $agency->setGestionnaireTicket($this);
        }

        return $this;
    }

    public function removeAgency(Agency $agency): self
    {
        if ($this->agencies->removeElement($agency)) {
            // set the owning side to null (unless already changed)
            if ($agency->getGestionnaireTicket() === $this) {
                $agency->setGestionnaireTicket(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionTicket>
     */
    public function getOptionTickets(): Collection
    {
        return $this->optionTickets;
    }

    public function addOptionTicket(OptionTicket $optionTicket): self
    {
        if (!$this->optionTickets->contains($optionTicket)) {
            $this->optionTickets[] = $optionTicket;
            $optionTicket->setMigrateBy($this);
        }

        return $this;
    }

    public function removeOptionTicket(OptionTicket $optionTicket): self
    {
        if ($this->optionTickets->removeElement($optionTicket)) {
            // set the owning side to null (unless already changed)
            if ($optionTicket->getMigrateBy() === $this) {
                $optionTicket->setMigrateBy(null);
            }
        }

        return $this;
    }

    public function getGestionnaire(): ?Gestionnaire
    {
        return $this->gestionnaire;
    }

    public function setGestionnaire(?Gestionnaire $gestionnaire): self
    {
        // unset the owning side of the relation if necessary
        if ($gestionnaire === null && $this->gestionnaire !== null) {
            $this->gestionnaire->setUser(null);
        }

        // set the owning side of the relation if necessary
        if ($gestionnaire !== null && $gestionnaire->getUser() !== $this) {
            $gestionnaire->setUser($this);
        }

        $this->gestionnaire = $gestionnaire;

        return $this;
    }

    public function getSignature(): ?Signature
    {
        return $this->signature;
    }

    public function setSignature(?Signature $signature): self
    {
        // unset the owning side of the relation if necessary
        if ($signature === null && $this->signature !== null) {
            $this->signature->setUser(null);
        }

        // set the owning side of the relation if necessary
        if ($signature !== null && $signature->getUser() !== $this) {
            $signature->setUser($this);
        }

        $this->signature = $signature;

        return $this;
    }

    public function getOwnerCo(): ?OwnerCo
    {
        return $this->ownerCo;
    }

    public function setOwnerCo(?OwnerCo $ownerCo): self
    {
        // unset the owning side of the relation if necessary
        if ($ownerCo === null && $this->ownerCo !== null) {
            $this->ownerCo->setUser(null);
        }

        // set the owning side of the relation if necessary
        if ($ownerCo !== null && $ownerCo->getUser() !== $this) {
            $ownerCo->setUser($this);
        }

        $this->ownerCo = $ownerCo;

        return $this;
    }
}
