<?php

namespace App\Entity\Client;


use App\Entity\Admin\Agency;
use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=TaskRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks() 
 */
class Task
{
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    const ETAT = [
        'EN ATTENTE' => 'EN ATTENTE',
        'EN COURS' => 'EN COURS',
        'TERMINER' => 'TERMINER'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"task", "home","option"})               
     */
    private $numero;
    
    /**
     * @ORM\Column(type="text", length=65535)
     * @Groups({"task", "home"})                    
     */
    private $etat = Task::ETAT['EN ATTENTE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"task", "home","option","promotion"})                    
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"task", "home","promotion"})                    
     */
    private $unite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"task", "home"})
     */
    private $priorite;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"task", "home"})
     */
    private $dateD;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"task", "home"})
     */
    private $dateF;

    /**
     * @ORM\ManyToOne(targetEntity=Task::class, inversedBy="fils")
     * @Groups({"task", "home"})
     */
    private $parent;

    /**
     * @ORM\OneToMany(targetEntity=Task::class, mappedBy="parent")     
     */
    private $fils;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="tasks")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Home::class, inversedBy="tasks")
     * @ORM\JoinColumn(nullable=false)
     */
    private $home;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"task", "home","promotion"})               
     */
    private $qte = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"task", "home","promotion"})               
     */
    private $qteEffectue = 0;

    /**
     * @ORM\OneToMany(targetEntity=OptionReport::class, mappedBy="task", orphanRemoval=true)
     */
    private $options;


    public function __construct()
    {
        $this->fils = new ArrayCollection();
        $this->options = new ArrayCollection();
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

    public function getUnite(): ?string
    {
        return $this->unite;
    }

    public function setUnite(?string $unite): self
    {
        $this->unite = $unite;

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

    public function getPriorite(): ?string
    {
        return $this->priorite;
    }

    public function setPriorite(?string $priorite): self
    {
        $this->priorite = $priorite;

        return $this;
    }

    public function getDateD(): ?\DateTimeInterface
    {
        return $this->dateD;
    }

    public function setDateD(?\DateTimeInterface $dateD): self
    {
        $this->dateD = $dateD;

        return $this;
    }

    public function getDateF(): ?\DateTimeInterface
    {
        return $this->dateF;
    }

    public function setDateF(?\DateTimeInterface $dateF): self
    {
        $this->dateF = $dateF;

        return $this;
    }

    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function setParent(?self $parent): self
    {
        $this->parent = $parent;

        return $this;
    }

    /**
     * @return Collection<int, self>
     */
    public function getFils(): Collection
    {
        return $this->fils;
    }

    public function addFils(self $fils): self
    {
        if (!$this->fils->contains($fils)) {
            $this->fils[] = $fils;
            $fils->setParent($this);
        }

        return $this;
    }

    public function removeFil(self $fils): self
    {
        if ($this->fils->removeElement($fils)) {
            // set the owning side to null (unless already changed)
            if ($fils->getParent() === $this) {
                $fils->setParent(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"task"})               
     */
    function getSearchableTitle(): string
    {
        return ' Tâche: ' . $this->libelle;
    }

    /**
     * @Groups({"task"})                    
     */
    function getSearchableDetail(): string
    {
        return '  N°: ' . $this->numero;
    }

    public function getHome(): ?Home
    {
        return $this->home;
    }

    public function setHome(?Home $home): self
    {
        $this->home = $home;

        return $this;
    }

    public function getQte(): ?float
    {
        return $this->qte;
    }

    public function setQte(?float $qte): self
    {
        $this->qte = $qte;

        return $this;
    }

    public function getQteEffectue(): ?float
    {
        $qteEffect = 0;
        foreach ($this->options as $opt) {
            $qteEffect += $opt->getQte();
        }

        return $qteEffect;
    }

    public function setQteEffectue(float $qteEffectue): self
    {
        $this->qteEffectue = $qteEffectue;

        return $this;
    }

    /**
     * @Groups({"task", "home"})                              
    */
    public function getEvolution() {   
        $evolution = 0;
        $qteTotal = 0;
        foreach ($this->options as $opt) {
            $qteTotal += $opt->getQte();
        }
        if($qteTotal > 0){
            $evolution = ($qteTotal * 100) / $this->getQte();
        }
        return number_format($evolution,2);     
    }

    /**
     * @return Collection<int, OptionReport>
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionReport $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setTask($this);
        }

        return $this;
    }

    public function removeOption(OptionReport $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getTask() === $this) {
                $option->setTask(null);
            }
        }

        return $this;
    }
}
