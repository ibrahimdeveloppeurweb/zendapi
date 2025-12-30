<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Entity\Admin\User;
use App\Traits\EntityTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\AgentRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=AgentRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Agent
{
    use QrCodeTrait;
    use PhotoTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"agent"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=false)
     * @Groups({"agent", "folder", "construction"})
     * @Searchable()
     */
    private $nom;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"agent","prospect"})
     */
    private $civilite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"agent"})
     */
    private $sexe;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"agent"})
     */
    private $domicile;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"agent"})
     */
    private $naturePiece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"agent"})
     */
    private $numPiece;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"agent"})
     */
    private $codePostal;

    /**
     * @ORM\Column(type="string", length=255, nullable=false)
     * @Groups({"agent", "construction","quote","prospect"})
     */
    private $telephone;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"agent","quote","prospect"})
     */
    private $email;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="agents")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"agent"})
     */
    private $agency;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Admin\User", inversedBy="agent", cascade={"persist","remove"})
     * @Groups({"agent"})
     * @ORM\JoinColumn(name="user", referencedColumnName="id", onDelete="CASCADE")
     */
    private $user;

    /**
     * @ORM\OneToMany(targetEntity=Attribuate::class, mappedBy="agent")
     */
    private $attribuates;

    public function __construct()
    {
        $this->attribuates = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): self
    {
        $this->nom = $nom;

        return $this;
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

    public function getSexe(): ?string
    {
        return $this->sexe;
    }

    public function setSexe(?string $sexe): self
    {
        $this->sexe = $sexe;

        return $this;
    }

    public function getDomicile(): ?string
    {
        return $this->domicile;
    }

    public function setDomicile(?string $domicile): self
    {
        $this->domicile = $domicile;

        return $this;
    }

    public function getNaturePiece(): ?string
    {
        return $this->naturePiece;
    }

    public function setNaturePiece(?string $naturePiece): self
    {
        $this->naturePiece = $naturePiece;

        return $this;
    }


    public function getNumPiece(): ?string
    {
        return $this->numPiece;
    }

    public function setNumPiece(?string $numPiece): self
    {
        $this->numPiece = $numPiece;

        return $this;
    }

    public function getCodePostal(): ?string
    {
        return $this->codePostal;
    }

    public function setCodePostal(?string $codePostal): self
    {
        $this->codePostal = $codePostal;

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

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = $email;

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
        // unset the owning side of the relation if necessary
        if ($user === null && $this->user !== null) {
            $this->user->setAgent(null);
        }

        // set the owning side of the relation if necessary
        if ($user !== null && $user->getAgent() !== $this) {
            $user->setAgent($this);
        }

        $this->user = $user;

        return $this;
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
            $attribuate->setAgent($this);
        }

        return $this;
    }

    public function removeAttribuate(Attribuate $attribuate): self
    {
        if ($this->attribuates->removeElement($attribuate)) {
            // set the owning side to null (unless already changed)
            if ($attribuate->getAgent() === $this) {
                $attribuate->setAgent(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"agent"})
     */
    function getSearchableTitle(): string
    {
        return $this->nom;
    }

    /**
     * @Groups({"agent"})
     */
    function getSearchableDetail(): string
    {
        return $this->email . ' ' . $this->telephone;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'agent/';
    }
}
