<?php

namespace App\Entity\Accounting;

use App\Entity\Admin\Agency;
use App\Entity\Trustee\Trustee;
use App\Repository\Accounting\LogNatureRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @ORM\Entity(repositoryClass=LogNatureRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class LogNature
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"logNature"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"logNature", "log"})
     */
    private $libelle;

    /**
     * @ORM\OneToMany(targetEntity=Log::class, mappedBy="nature")
     * @Groups({"logNature"})
     */
    private $logs;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="logNatures")
     */
    private $agency;

    public function __construct()
    {
        $this->logs = new ArrayCollection();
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

    /**
     * @return Collection<int, Log>
     */
    public function getLogs(): Collection
    {
        return $this->logs;
    }

    public function addLog(Log $log): self
    {
        if (!$this->logs->contains($log)) {
            $this->logs[] = $log;
            $log->setNature($this);
        }

        return $this;
    }

    public function removeLog(Log $log): self
    {
        if ($this->logs->removeElement($log)) {
            // set the owning side to null (unless already changed)
            if ($log->getNature() === $this) {
                $log->setNature(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"default"})
     */
    public function getIsDeletable(): bool {
        $trueOrFalse = false;
        return $trueOrFalse;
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
}
