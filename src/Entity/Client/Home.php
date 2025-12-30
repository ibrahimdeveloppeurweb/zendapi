<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Entity\Admin\Agency;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\PublicationTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\HomeRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=HomeRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Home
{
    use PhotoTrait;
    use FolderTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use PublicationTrait;
    use SoftDeleteableEntity;
    const ETAT = [
        'DISPONIBLE' => 'DISPONIBLE',
        'RESERVE' => 'RESERVE',
        'VENDU' => 'VENDU'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"home", "folderC"})
     */
    private $id;

    /**
     * Ilot => Étage (Uniquement lorsqu'on est dans le cas d'un appartement)
     * @ORM\Column(type="string")
     * @Groups({"home", "promotion", "folderC", "building","offre"})
     * @Searchable()
     */
    private $ilot;

    /**
     * Lot => N˚Porte (Uniquement lorsqu'on est dans le cas d'un appartement)
     * @ORM\Column(type="string")
     * @Groups({"home", "promotion", "folderC", "building","offre"})
     * @Searchable()
     */
    private $lot;

    /**
     * @ORM\Column(type="float")
     * @Groups({"home", "promotion", "folderC", "building","offre"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"home", "promotion", "folderC", "building","offre"})
     */
    private $superficie;

    /**
     * DISPONIBLE ou VENDU
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"home", "promotion", "folderC", "building","offre"})
     */
    private $etat = Home::ETAT['DISPONIBLE'];

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="homes")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Promotion::class, inversedBy="homes")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     * @Groups({"home", "folderC","offre"})
     */
    private $promotion;

    /**
     * @ORM\ManyToOne(targetEntity=HomeType::class, inversedBy="homes")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"home", "promotion", "folderC","offre"})
     */
    private $type;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\OptionHouse", mappedBy="home", cascade={"remove"})
     */
    private $optionHouses;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\OptionMutate", mappedBy="newHome", cascade={"remove"})
     */
    private $optionMutates;

    /**
     * @ORM\ManyToOne(targetEntity=Building::class, inversedBy="homes")
     */
    private $building;

    /**
     * @ORM\OneToMany(targetEntity=Task::class, mappedBy="home", orphanRemoval=true)
     * @Groups({"home", "promotion"})
     */
    private $tasks;

    /**
     * @ORM\OneToMany(targetEntity=TaskLink::class, mappedBy="home")
     */
    private $taskLinks;

    /**
     * @ORM\OneToMany(targetEntity=Report::class, mappedBy="home", orphanRemoval=true)
     * @Groups({"home", "promotion"})     
     */
    private $reports;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"home", "promotion"})    
     */
    private $label;

    /**
     * @ORM\OneToOne(targetEntity=Offre::class, mappedBy="home", cascade={"persist", "remove"})
     * @Groups({"home"})    
     */
    private $offre;

    /**
     * @ORM\OneToMany(targetEntity=OptionReservation::class, mappedBy="home")
     */
    private $reservations;
    
    public function __construct()
    {
        $this->optionHouses = new ArrayCollection();
        $this->optionMutates = new ArrayCollection();
        $this->tasks = new ArrayCollection();
        $this->taskLinks = new ArrayCollection();
        $this->reports = new ArrayCollection();
        $this->reservations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIlot(): ?string
    {
        return $this->ilot;
    }

    public function setIlot(?string $ilot): self
    {
        $this->ilot = $ilot;

        return $this;
    }

    public function getLot(): ?string
    {
        return $this->lot;
    }

    public function setLot(?string $lot): self
    {
        $this->lot = $lot;

        return $this;
    }

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(?float $montant): self
    {
        $this->montant = $montant;

        return $this;
    }

    public function getSuperficie(): ?int
    {
        return $this->superficie;
    }

    public function setSuperficie(int $superficie): self
    {
        $this->superficie = $superficie;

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

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(?Agency $agency): self
    {
        $this->agency = $agency;

        return $this;
    }

    public function getPromotion(): ?Promotion
    {
        return $this->promotion;
    }

    public function setPromotion(?Promotion $promotion): self
    {
        $this->promotion = $promotion;

        return $this;
    }

    /**
     * @return Collection|OptionHouse[]
     */
    public function getOptionHouses()
    {
        return $this->optionHouses;
    }

    public function addOptionHouse(OptionHouse $optionHouse): self
    {
        if (!$this->optionHouses->contains($optionHouse)) {
            $this->optionHouses[] = $optionHouse;
            $optionHouse->setHome($this);
        }
        return $this;
    }

    public function removeOptionHouse(OptionHouse $optionHouse): self
    {
        if ($this->optionHouses->contains($optionHouse)) {
            $this->optionHouses->removeElement($optionHouse);
            // set the owning side to null (unless already changed)
            if ($optionHouse->getHome() === $this) {
                $optionHouse->setHome(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|OptionMutate[]
     */
    public function getOptionMutates()
    {
        return $this->optionMutates;
    }

    public function addOptionMutate(OptionMutate $optionMutate): self
    {
        if (!$this->optionMutates->contains($optionMutate)) {
            $this->optionMutates[] = $optionMutate;
            $optionMutate->setNewHome($this);
        }

        return $this;
    }

    public function removeOptionMutate(OptionMutate $optionMutate): self
    {
        if ($this->optionMutates->contains($optionMutate)) {
            $this->optionMutates->removeElement($optionMutate);
            // set the owning side to null (unless already changed)
            if ($optionMutate->getNewHome() === $this) {
                $optionMutate->setNewHome(null);
            }
        }

        return $this;
    }

    public function getType(): ?HomeType
    {
        return $this->type;
    }

    public function setType(?HomeType $type): self
    {
        $this->type = $type;

        return $this;
    }

    /**
     * @Groups({"home", "promotion"})
     */
    public function getFolderCustomer(): ?FolderCustomer
    {
        $option = $this->optionHouses ? $this->optionHouses->last() : null;
        if ($option && $option->getFolder()->getEtat() === FolderCustomer::ETAT['VALIDE']) {
            $folder = $option->getFolder();
        } else {
            $folder = null;
        }
        return $folder;
    }

    /**
     * @Groups({"home", "folder"})
     */
    function getSearchableTitle(): string
    {
        return 'Ilot N°: ' . $this->ilot . ' Lot N°:' . $this->lot;
    }

    /**
     * @Groups({"home", "folder"})
     */
    function getSearchableDetail(): string
    {
        return 'Promotion: ' . $this->promotion->getLibelle() . ' Lot N°:' . $this->lot;
    }

    /**
     * @Groups({"home", "promotion"})
     */
    function getAcquereur(): string
    {
        $acquereur = "AUCUN ACQUEREUR";
        if (
            $this->optionHouses->last() &&
            ($this->optionHouses->last()->getFolder()->getEtat() === FolderCustomer::ETAT['VALIDE'] || $this->etat === Home::ETAT['RESERVE'])
        ) {
            $acquereur = $this->optionHouses->last()->getFolder()->getCustomer()->getNom();
        }
        return $acquereur;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'home/';
    }

    public function getBuilding(): ?Building
    {
        return $this->building;
    }

    public function setBuilding(?Building $building): self
    {
        $this->building = $building;

        return $this;
    }

    /**
     * @return Collection<int, Task>
     */
    public function getTasks(): Collection
    {
        return $this->tasks;
    }

    public function addTask(Task $task): self
    {
        if (!$this->tasks->contains($task)) {
            $this->tasks[] = $task;
            $task->setHome($this);
        }

        return $this;
    }

    public function removeTask(Task $task): self
    {
        if ($this->tasks->removeElement($task)) {
            // set the owning side to null (unless already changed)
            if ($task->getHome() === $this) {
                $task->setHome(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"home", "promotion"})
     */
    public function getDateTravaux()
    {
        $datas['dateD'] = $this->getDateD();
        $datas['dateF'] = $this->getDateF();
        $datas['duree'] = $this->diffJour($datas['dateD'], $datas['dateF']);
        return $datas;
    }

    /**
     * @Groups({"home", "promotion"})
     */
    public function getEvolution()
    {
        $evolution = 0;
        $qteTotal = 0;
        $qteEffect = 0;
        foreach ($this->tasks as $task) {
            $qteTotal += $task->getQte();
            $qteEffect += $task->getQteEffectue();
        }

        if ($qteTotal > 0) {
            $evolution = ($qteEffect * 100) / $qteTotal;
        }
        return number_format($evolution, 2);
    }

    /**
     * etat des travaux 
     * @Groups({"home", "promotion"})
     */
    public function getStatut()
    {
        $qteTotal = 0;
        $qteEffect = 0;
        foreach ($this->tasks as $task) {
            $qteTotal += $task->getQte();
            $qteEffect += $task->getQteEffectue();
        }
        $statut = 'EN ATTENTE';
        if ($qteEffect > 0) {
            $statut = 'EN COURS';
        }
        if ($qteTotal == $qteEffect) {
            $statut = 'TERMINER';
        }
        return $statut;
    }


    public function getDateD()
    {
        $minDate = false;
        foreach ($this->tasks as $task) {
            if ($task->getDateD()) {
                $timestamp = strtotime($task->getDateD()->format("d-m-Y"));
                // Vérifier si la date est la première date ou la dernière date trouvée jusqu'à présent
                if ($minDate === false || $timestamp < strtotime($minDate)) {
                    $minDate = date('Y-m-d', $timestamp);
                }
            }
        }
        return $minDate;
    }
    public function getDateF()
    {
        $minDate = false;
        foreach ($this->tasks as $task) {
            if ($task->getDateD()) {
                $timestamp = strtotime($task->getDateF()->format("d-m-Y"));
                if ($minDate === false || $timestamp < strtotime($minDate)) {
                    $minDate = date('Y-m-d', $timestamp);
                }
            }
        }
        return $minDate;
    }
    public function diffJour($dateDebut, $dateFin)
    {
        $dtDeb = new \DateTime($dateDebut);
        $dtFin = new \DateTime($dateFin);
        $interval = $dtDeb->diff($dtFin);
        $jour = $interval->format('%a');
        return $jour;
    }

    /**
     * @return Collection<int, TaskLink>
     */
    public function getTaskLinks(): Collection
    {
        return $this->taskLinks;
    }

    public function addTaskLink(TaskLink $taskLink): self
    {
        if (!$this->taskLinks->contains($taskLink)) {
            $this->taskLinks[] = $taskLink;
            $taskLink->setHome($this);
        }

        return $this;
    }

    public function removeTaskLink(TaskLink $taskLink): self
    {
        if ($this->taskLinks->removeElement($taskLink)) {
            // set the owning side to null (unless already changed)
            if ($taskLink->getHome() === $this) {
                $taskLink->setHome(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Report>
     */
    public function getReports(): Collection
    {
        return $this->reports;
    }

    public function addReport(Report $report): self
    {
        if (!$this->reports->contains($report)) {
            $this->reports[] = $report;
            $report->setHome($this);
        }

        return $this;
    }

    public function removeReport(Report $report): self
    {
        if ($this->reports->removeElement($report)) {
            // set the owning side to null (unless already changed)
            if ($report->getHome() === $this) {
                $report->setHome(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"home"})
     */
    public function getRecap()
    {
        $onlyParentArray = [];
        $parentArray = [];

        $totalDqe = 0;
        $totalDqeE = 0;

        foreach ($this->getTasks() as $option) {
            if (!$option->getParent()) {
                $onlyParentArray[] = $option;
            }
        }

        foreach ($onlyParentArray as $parent) {
            $array = [
                'code' => $parent->getNumero(),
                'designation' => $parent->getLibelle(),
                'qte' => 0,
                'qteEffectue' => 0
            ];

            foreach ($this->getTasks() as $option) {
                if ($option->getParent() === $parent) {
                    $array['qte'] += $option->getQte() ? $option->getQte()  : 0  ;
                    $array['qteEffectue'] += $option->getQteEffectue() ? $option->getQteEffectue()  : 0  ;
                    // $array['total'] = 0;
                }
            }

            $children =  $parent->getFils();

            if ($children && count($children) === 0) {
                $array['qte'] = $parent->getQte() ? $parent->getQte() : 0;
                $array['qteEffectue'] = $parent->getQteEffectue() ? $parent->getQteEffectue() : 0;
            }

            $parentArray[] = $array;
        }

        foreach ($parentArray as $parent) {
            $totalDqe += $parent['qte'] ? $parent['qte'] : 0;
            $totalDqeE += $parent['qteEffectue'] ? $parent['qteEffectue'] : 0;
        }

        $data = [
            'recap' => $parentArray,
            'qte' => $totalDqe,
            'qteEffectue' => $totalDqeE
        ];

        return $data;
    }

    /**
     * @Groups({"home"})
     */
    public function getRecapOptions()
    {
        $options = null;
        foreach ($this->tasks as $option) {
            $withoutDuplicatedEntries = [
                'id' => $option->getId(),
                'uuid' => $option->getUuid(),
                'code' => $option->getNumero(),
                'parent' => $option->getParent(),
                'libelle' => $option->getLibelle(),
                'dateD' => $option->getDateD(),
                'dateF' => $option->getDateF(),
                'qte' => 0,
                'qteEffectue' => 0,
                'unite' => $option->getUnite(),
                'prix' => 0,
                'total' => 0
            ];
            $withoutDuplicatedEntries['qteEffectue'] += $option->getQteEffectue();
            $withoutDuplicatedEntries['qte'] += $option->getQte();
            $options[] = $withoutDuplicatedEntries;
        }

        return $options;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(?string $label): self
    {
        $this->label = $label;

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
            $this->offre->setHome(null);
        }

        // set the owning side of the relation if necessary
        if ($offre !== null && $offre->getHome() !== $this) {
            $offre->setHome($this);
        }

        $this->offre = $offre;

        return $this;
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
            $reservation->setHome($this);
        }

        return $this;
    }

    public function removeReservation(OptionReservation $reservation): self
    {
        if ($this->reservations->removeElement($reservation)) {
            // set the owning side to null (unless already changed)
            if ($reservation->getHome() === $this) {
                $reservation->setHome(null);
            }
        }

        return $this;
    }
}
