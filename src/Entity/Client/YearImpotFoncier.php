<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\Mandate;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Repository\Client\YearImpotFoncierRepository;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;


/**
 * @ORM\Entity(repositoryClass=YearImpotFoncierRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class YearImpotFoncier
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"year-impot", "mandate"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"year-impot", "mandate"})
     */
    private $annee;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"year-impot", "mandate"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"year-impot", "mandate"})
     */
    private $date;

    /**
     * @ORM\ManyToOne(targetEntity=Mandate::class, inversedBy="yearImpotfonciers")
     * @Groups({"year-impot"})
     */
    private $mandat;

    /**
     * @ORM\OneToMany(targetEntity=ImpotFoncier::class, mappedBy="year")
     * @Groups({"year-impot", "mandate"})
     */
    private $impots;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="yearImpotFonciers")
     */
    private $agency;

    public function __construct()
    {
        $this->impots = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAnnee(): ?string
    {
        return $this->annee;
    }

    public function setAnnee(?string $annee): self
    {
        $this->annee = $annee;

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

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(?\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getMandat(): ?Mandate
    {
        return $this->mandat;
    }

    public function setMandat(?Mandate $mandat): self
    {
        $this->mandat = $mandat;

        return $this;
    }

    /**
     * @return Collection<int, ImpotFoncier>
     */
    public function getImpots(): Collection
    {
        return $this->impots;
    }

    public function addImpot(ImpotFoncier $impot): self
    {
        if (!$this->impots->contains($impot)) {
            $this->impots[] = $impot;
            $impot->setYear($this);
        }

        return $this;
    }

    public function removeImpot(ImpotFoncier $impot): self
    {
        if ($this->impots->removeElement($impot)) {
            // set the owning side to null (unless already changed)
            if ($impot->getYear() === $this) {
                $impot->setYear(null);
            }
        }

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
}
