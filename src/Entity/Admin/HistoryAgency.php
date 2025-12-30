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
 * @ORM\Entity(repositoryClass=HistoryAgencyRepository::class)
 */
class HistoryAgency
{


    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"HistoryAgency"})
     */
    private $id;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"HistoryAgency"})
     */
    private $dateU;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"HistoryAgency","agency"})
     */
    private $isUpdate = false;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="historyUpdates")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"HistoryAgency"})
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=History::class, inversedBy="historyAgencies")
     * @ORM\JoinColumn(nullable=false)
     */
    private $history;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateU(): ?\DateTimeInterface
    {
        return $this->dateU;
    }

    public function setDateU(?\DateTimeInterface $dateU): self
    {
        $this->dateU = $dateU;

        return $this;
    }

    public function getIsUpdate(): ?bool
    {
        return $this->isUpdate;
    }

    public function setIsUpdate(bool $isUpdate): self
    {
        $this->isUpdate = $isUpdate;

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

    public function getHistory(): ?History
    {
        return $this->history;
    }

    public function setHistory(?History $history): self
    {
        $this->history = $history;

        return $this;
    }
}
