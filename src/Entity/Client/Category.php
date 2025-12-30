<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\CategoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=CategoryRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Category
{
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"category","ticket","construction","ticket"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"category","ticket","procedure","construction","ticket"})
     * @Searchable
     */
    private $libelle;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="categories")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"category"})
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=Ticket::class, mappedBy="category", cascade={"remove"})
     * @Groups({"category"})
     */
    private $tickets;

    /**
     * @ORM\OneToOne(targetEntity=Procedure::class, mappedBy="category", cascade={"persist", "remove"})
     */
    private $procedures;



    public function __construct()
    {
        $this->tickets = new ArrayCollection();
       
    }

    public function getId(): ?int
    {
        return $this->id;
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
            $ticket->setCategory($this);
        }

        return $this;
    }

    public function removeTicket(Ticket $ticket): self
    {
        if ($this->tickets->removeElement($ticket)) {
            // set the owning side to null (unless already changed)
            if ($ticket->getCategory() === $this) {
                $ticket->setCategory(null);
            }
        }

        return $this;
    }
    /**
     * @Groups({"cateogry"})
     */
    function getSearchableTitle(): string
    {
        return $this->getLibelle();
    }

    /**
     * @Groups({"category"})
     */
    function getSearchableDetail(): string
    {
        return '';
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
        return $array;
    }

    public function getProcedures(): ?Procedure
    {
        return $this->procedures;
    }

    public function setProcedures(?Procedure $procedures): self
    {
        // unset the owning side of the relation if necessary
        if ($procedures === null && $this->procedures !== null) {
            $this->procedures->setCategory(null);
        }

        // set the owning side of the relation if necessary
        if ($procedures !== null && $procedures->getCategory() !== $this) {
            $procedures->setCategory($this);
        }

        $this->procedures = $procedures;

        return $this;
    }



}
