<?php

namespace App\Entity\Client;

use App\Entity\Admin\User;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\OptionProspectRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionProspectRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionProspect
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"prospect", "opt", "etape"})
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity=EtapeProspection::class, inversedBy="optionProspects")
     */
    private $etape;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionProspects")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"prospect", "opt", "etape"})
     */
    private $debut;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"prospect", "opt", "etape"})
     */
    private $dateT;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"prospect", "opt", "etape"})
     */
    private $echeance;

    /**
     * @ORM\ManyToOne(targetEntity=Prospect::class)
     * @ORM\JoinColumn(nullable=false)
     */
    private $prospect;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\User")
     * @Groups({"prospect"})
     */
    private $migrateBy;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEtape(): ?EtapeProspection
    {
        return $this->etape;
    }

    public function setEtape(?EtapeProspection $etape): self
    {
        $this->etape = $etape;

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

    public function getDebut(): ?\DateTimeInterface
    {
        return $this->debut;
    }

    public function setDebut(?\DateTimeInterface $debut): self
    {
        $this->debut = $debut;

        return $this;
    }

    public function getDateT(): ?\DateTimeInterface
    {
        return $this->dateT;
    }

    public function setDateT(?\DateTimeInterface $dateT): self
    {
        $this->dateT = $dateT;

        return $this;
    }

    public function getEcheance(): ?\DateTimeInterface
    {
        return $this->echeance;
    }

    public function setEcheance(?\DateTimeInterface $echeance): self
    {
        $this->echeance = $echeance;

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

    public function getMigrateBy(): ?User
    {
        return $this->migrateBy;
    }

    /**
     * @Groups({"prospect"})
     */
    public function getMigrate(): ?string
    {
        return $this->migrateBy ? $this->getMigrateBy()->getLibelle() : null;
    }

    public function setMigrateBy(?User $migrateBy): self
    {
        $this->migrateBy = $migrateBy;

        return $this;
    }
}
