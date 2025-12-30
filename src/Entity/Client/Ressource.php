<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\Ticket;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\RessourceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=RessourceRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Ressource
{
    use PhotoTrait;
    use QrCodeTrait;
    use FolderTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use SearchableTrait;
    const ETAT = [
        'EN STOCK' => 'EN STOCK',
        'EN UTILISATION' => 'EN UTILISATION',
        'EN PANNE' => 'EN PANNE',
        'HORS SERVICE' => 'HORS SERVICE'
    ];

    const UTILISATION = [
        'ACTIF' => 'ACTIF',
        'INACTIF' => 'INACTIF'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Searchable()
     * @Groups({"default","ressource"})
     */
    private $codeGestion;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)     
     * @Searchable()
     * @Groups({"default","ressource"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"ressource"})
     */
    private $unite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"ressource"})
     */
    private $etat = Ressource::ETAT["EN STOCK"];


    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"ressource"})
     */
    private $prix = 0;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"ressource"})
     */
    private $methode;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"ressource"})
     */
    private $immobilisation;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"ressource","agency"})
     */
    private $type;

    /**
     * @ORM\Column(type="string", length=765, nullable=true)
     * @Groups({"ressource"})
     */
    private $description;

    /**
     * @ORM\ManyToOne(targetEntity=SousFamille::class, inversedBy="ressources")
     * @Groups({"ressource"})
     */
    private $sousFamille;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="ressources")
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=OptionPiece::class, mappedBy="ressource")
     */
    private $pieces;

    /**
     * @ORM\OneToMany(targetEntity=Historique::class, mappedBy="ressource", orphanRemoval=true)
     */
    private $historiques;

    /**
     * @ORM\OneToMany(targetEntity=Ticket::class, mappedBy="ressource")
     */
    private $tickets;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"ressource"})
     */
    private $utilisation = Ressource::UTILISATION["ACTIF"];

    public function __construct()
    {
        $this->pieces = new ArrayCollection();
        $this->tickets = new ArrayCollection();
        $this->historiques = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCodeGestion(): ?string
    {
        return $this->codeGestion;
    }

    public function setCodeGestion(?string $codeGestion): self
    {
        $this->codeGestion = $codeGestion;

        return $this;
    }

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(?string $libelle): self
    {
        $this->libelle = $libelle;

        return $this;
    }

    public function getUnite(): ?string
    {
        return $this->unite;
    }

    public function setUnite(?string $unite): self
    {
        $this->unite = $unite;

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

    public function getPrix(): ?float
    {
        return $this->prix;
    }

    public function setPrix(?float $prix): self
    {
        $this->prix = $prix;

        return $this;
    }

    public function getMethode(): ?string
    {
        return $this->methode;
    }

    public function setMethode(?string $methode): self
    {
        $this->methode = $methode;

        return $this;
    }

    public function getImmobilisation(): ?string
    {
        return $this->immobilisation;
    }

    public function setImmobilisation(?string $immobilisation): self
    {
        $this->immobilisation = $immobilisation;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getSousFamille(): ?SousFamille
    {
        return $this->sousFamille;
    }

    public function setSousFamille(?SousFamille $sousFamille): self
    {
        $this->sousFamille = $sousFamille;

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

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'ressource/';
    }

    /**
     * @Groups({"ressource"})
     */
    function getSearchableTitle(): string
    {
        return $this->codeGestion ? $this->codeGestion : "N/A";
    }

    /**
     * @Groups({"ressource"})
     */
    function getSearchableDetail(): string
    {
        return $this->libelle ? $this->libelle : "N/A";
    }

    /**
     * @Groups({"ressource"})
     */
    function getFamille(): string
    {
        return $this->sousFamille && $this->sousFamille->getFamille() ? $this->sousFamille->getFamille()->getLibelle() : "N/A";
    }

    /**
     * @return Collection<int, OptionPiece>
     */
    public function getPieces(): Collection
    {
        return $this->pieces;
    }

    public function addPiece(OptionPiece $piece): self
    {
        if (!$this->pieces->contains($piece)) {
            $this->pieces[] = $piece;
            $piece->setRessource($this);
        }

        return $this;
    }

    public function removePiece(OptionPiece $piece): self
    {
        if ($this->pieces->removeElement($piece)) {
            // set the owning side to null (unless already changed)
            if ($piece->getRessource() === $this) {
                $piece->setRessource(null);
            }
        }

        return $this;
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
            $historique->setRessource($this);
        }

        return $this;
    }

    public function removeHistorique(Historique $historique): self
    {
        if ($this->historiques->removeElement($historique)) {
            // set the owning side to null (unless already changed)
            if ($historique->getRessource() === $this) {
                $historique->setRessource(null);
            }
        }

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
            $ticket->setRessource($this);
        }

        return $this;
    }

    public function removeTicket(Ticket $ticket): self
    {
        if ($this->tickets->removeElement($ticket)) {
            // set the owning side to null (unless already changed)
            if ($ticket->getRessource() === $this) {
                $ticket->setRessource(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"ressource"})
     */
    function getHouse(): ?string
    {
        $piece = $this->pieces->last() ? $this->pieces->last() : null;
        $title = $piece && $piece->getPiece() && $piece->getPiece()->getRental() ? $piece->getPiece()->getRental()->getHouse()->getSearchableTitle() : null;
        return $title;
    }

    /**
     * @Groups({"ressource"})
     */
    function getRental(): ?string
    {
        $piece = $this->pieces->last() ? $this->pieces->last() : null;
        $title = $piece && $piece->getPiece() && $piece->getPiece()->getRental() ? $piece->getPiece()->getRental()->getLibelle() : null;
        return $title;
    }

    /**
     * @Groups({"ressource"})
     */
    function getPiece(): ?string
    {
        $piece = $this->pieces->last() ? $this->pieces->last() : null;
        $title = $piece && $piece->getPiece() && $piece->getPiece() ? $piece->getPiece()->getLibelle() : null;
        return $title;
    }

    /**
     * @Groups({"ressource"})
     */
    function getAssignBy(): ?string
    {
        $piece = $this->pieces->last() ? $this->pieces->last() : null;
        $title = $piece && $piece->getAssign()  ? $piece->getAssign() : null;
        return $title;
    }

    /**
     * @Groups({"ressource"})
     */
    public function getAssignAt(): ?\DateTimeInterface
    {
        $piece = $this->pieces->last() ? $this->pieces->last() : null;
        $date = $piece && $piece->getAssignAt()  ? $piece->getAssignAt() : null;
        return $date;
    }

    public function getUtilisation(): ?string
    {
        return $this->utilisation;
    }

    public function setUtilisation(?string $utilisation): self
    {
        $this->utilisation = $utilisation;

        return $this;
    }

}
