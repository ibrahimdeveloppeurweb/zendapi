<?php

namespace App\Entity\Client;


use App\Entity\Client\OptionTicket;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\EtapeTraitementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=EtapeTraitementRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class EtapeTraitement
{
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"etapeT"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"etapeT","procedure"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="etapeTraitements")
     * @Groups({"etapeT"})
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=OptionProcedure::class, mappedBy="etapeT")
     */
    private $optionProcedures;

    /**
     * @ORM\OneToMany(targetEntity=OptionTicket::class, mappedBy="etape")
     */
    private $optionTickets;

    /**
     * @ORM\OneToMany(targetEntity=OptionProcess::class, mappedBy="etape")
     */
    private $optionProcesses;


   

 

    public function __construct()
    {
        $this->optionProcedures = new ArrayCollection();
        $this->optionTickets = new ArrayCollection();
        $this->optionProcesses = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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
     * @return Collection<int, OptionProcedure>
     */
    public function getOptionProcedures(): Collection
    {
        return $this->optionProcedures;
    }

    public function addOptionProcedure(OptionProcedure $optionProcedure): self
    {
        if (!$this->optionProcedures->contains($optionProcedure)) {
            $this->optionProcedures[] = $optionProcedure;
            $optionProcedure->setEtapeT($this);
        }

        return $this;
    }

    public function removeOptionProcedure(OptionProcedure $optionProcedure): self
    {
        if ($this->optionProcedures->removeElement($optionProcedure)) {
            // set the owning side to null (unless already changed)
            if ($optionProcedure->getEtapeT() === $this) {
                $optionProcedure->setEtapeT(null);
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
            $optionTicket->setEtape($this);
        }

        return $this;
    }

    public function removeOptionTicket(OptionTicket $optionTicket): self
    {
        if ($this->optionTickets->removeElement($optionTicket)) {
            // set the owning side to null (unless already changed)
            if ($optionTicket->getEtape() === $this) {
                $optionTicket->setEtape(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionProcess>
     */
    public function getOptionProcesses(): Collection
    {
        return $this->optionProcesses;
    }

    public function addOptionProcess(OptionProcess $optionProcess): self
    {
        if (!$this->optionProcesses->contains($optionProcess)) {
            $this->optionProcesses[] = $optionProcess;
            $optionProcess->setEtape($this);
        }

        return $this;
    }

    public function removeOptionProcess(OptionProcess $optionProcess): self
    {
        if ($this->optionProcesses->removeElement($optionProcess)) {
            // set the owning side to null (unless already changed)
            if ($optionProcess->getEtape() === $this) {
                $optionProcess->setEtape(null);
            }
        }

        return $this;
    }

    /**
     * @return string
     * @Groups({"default","ticket"})
     */
    function getTitle(): string
    {
        return $this->libelle;
    }

    /**
     * @return string
     * @Groups({"default","ticket"})
     */
    function getDetail(): string
    {
        return $this->libelle;
    }
    
    /**
     * @Groups({"etapeT","ticket"})
     */
    public function getIsDelete(): bool
    {
        return false;
    }









 
}
