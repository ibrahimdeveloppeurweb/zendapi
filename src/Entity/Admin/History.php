<?php

namespace App\Entity\Admin;


use App\Traits\EntityTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Admin\HistoryRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=HistoryRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class History
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"history"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"history"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"history"})
     */
    private $description;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"history"})
     */
    private $module;

    /**
     * Date de Mise a jour
     * @ORM\Column(type="date")
     * @Groups({"history"})
     */
    private $dateM;

    /**
     * @ORM\OneToMany(targetEntity=HistoryAgency::class, mappedBy="history")
     */
    private $historyAgencies;

    public function __construct()
    {
        $this->historyAgencies = new ArrayCollection();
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getModule(): ?string
    {
        return $this->module;
    }

    public function setModule(?string $module): self
    {
        $this->module = $module;

        return $this;
    }

    public function getDateM(): ?\DateTimeInterface
    {
        return $this->dateM;
    }

    public function setDateM(\DateTimeInterface $dateM): self
    {
        $this->dateM = $dateM;

        return $this;
    }

    /**
     * @return Collection<int, HistoryAgency>
     */
    public function getHistoryAgencies(): Collection
    {
        return $this->historyAgencies;
    }

    public function addHistoryAgency(HistoryAgency $historyAgency): self
    {
        if (!$this->historyAgencies->contains($historyAgency)) {
            $this->historyAgencies[] = $historyAgency;
            $historyAgency->setHistory($this);
        }

        return $this;
    }

    public function removeHistoryAgency(HistoryAgency $historyAgency): self
    {
        if ($this->historyAgencies->removeElement($historyAgency)) {
            // set the owning side to null (unless already changed)
            if ($historyAgency->getHistory() === $this) {
                $historyAgency->setHistory(null);
            }
        }

        return $this;
    }
}
