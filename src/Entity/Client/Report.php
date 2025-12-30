<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\FolderTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=ReportRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Report
{
    use EntityTrait;
    use FolderTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;

    const TYPE = [
        'QUOTIDIEN' => 'QUOTIDIEN',
        'PERIODIQUE' => 'PERIODIQUE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")     
     * @Groups({"report", "home"})          
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"report", "home", "option"})          
     */
    private $libelle;

    /**
     * @ORM\Column(type="date")     
     * @Groups({"report", "home"})          
     */
    private $dateD;

    /**
     * @ORM\Column(type="date")     
     * @Groups({"report", "home"})          
     */
    private $dateF;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"report", "home"})          
     */
    private $type = Report::TYPE['QUOTIDIEN'];

    /**
     * @ORM\OneToMany(targetEntity=OptionReport::class, mappedBy="report", orphanRemoval=true)
     * @Groups({"report", "home","promotion"})          
     */
    private $options;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="reports")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Home::class, inversedBy="reports")     
     * @ORM\JoinColumn(nullable=false)
     */
    private $home;

    public function __construct()
    {
        $this->options = new ArrayCollection();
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

    public function getDateD(): ?\DateTimeInterface
    {
        return $this->dateD;
    }

    public function setDateD(\DateTimeInterface $dateD): self
    {
        $this->dateD = $dateD;

        return $this;
    }

    public function getDateF(): ?\DateTimeInterface
    {
        return $this->dateF;
    }

    public function setDateF(\DateTimeInterface $dateF): self
    {
        $this->dateF = $dateF;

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
            $option->setReport($this);
        }

        return $this;
    }

    public function removeOption(OptionReport $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getReport() === $this) {
                $option->setReport(null);
            }
        }

        return $this;
    }


    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'locataire/';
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

    public function getHome(): ?Home
    {
        return $this->home;
    }

    public function setHome(?Home $home): self
    {
        $this->home = $home;

        return $this;
    }

    /**
     * @Groups({"report"})          
     */
    public function getPromotion()
    {
        return $this->home && $this->home->getPromotion() ? $this->home->getPromotion()->getLibelle() : null;
    }

    /**
     * @Groups({"report"})          
     */
    public function getLibelleHome()
    {
        return $this->home  ? $this->home->getSearchableTitle() : null;
    }
}
