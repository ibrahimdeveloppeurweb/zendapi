<?php

namespace App\Entity\Client;


use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\ElectriciteRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=ElectriciteRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Electricite
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"electricite"})
     */
    private $id;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"electricite"})
     */
    private $fin;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"electricite"})
     */
    private $debut;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"electricite"})
     */
    private $conso;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"electricite"})
     */
    private $prix;

    /**
     * @ORM\Column(type="float")
     * @Groups({"electricite"})
     */
    private $montant = 0;

    /**
     * @ORM\OneToOne(targetEntity=Rent::class, inversedBy="electricite", cascade={"persist", "remove"})
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"electricite"})
     */
    private $rent;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"electricite"})
     */
    private $dateP;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="electricites")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFin(): ?float
    {
        return $this->fin;
    }

    public function setFin(?float $fin): self
    {
        $this->fin = $fin;

        return $this;
    }

    public function getDebut(): ?float
    {
        return $this->debut;
    }

    public function setDebut(?float $debut): self
    {
        $this->debut = $debut;

        return $this;
    }

    public function getConso(): ?float
    {
        return $this->conso;
    }

    public function setConso(?float $conso): self
    {
        $this->conso = $conso;

        return $this;
    }

    public function getPrix(): ?float
    {
        return $this->prix;
    }

    public function setPrix(?float $prix): self
    {
        $this->prix = $prix;

        return $this;
    }

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(float $montant): self
    {
        $this->montant = $montant;

        return $this;
    }

    public function getDateP(): ?\DateTimeInterface
    {
        return $this->dateP;
    }

    public function setDateP(?\DateTimeInterface $dateP): self
    {
        $this->dateP = $dateP;

        return $this;
    }

    public function getRent(): ?Rent
    {
        return $this->rent;
    }

    public function setRent(Rent $rent): self
    {
        $this->rent = $rent;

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
     * @Groups({"electricite"})
     */
    public function getPeriode()
    {
        return $this->rent->getDate();
    }

    /**
     * @Groups({"electricite"})
     */
    public function getContract()
    {
        return $this->rent->getContract();
    }
}
