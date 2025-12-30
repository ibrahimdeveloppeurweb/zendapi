<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\Client\ExtendContractRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=ExtendContractRepository::class)
 */
class ExtendContract
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    const ETAT = [
        'INACTIF' => 'INACTIF',
        'ACTIF' => 'ACTIF',
        'EXPIRER' => 'EXPIRER'
    ];
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string")
     * @Groups({"extend-contract"})
     */
    private $etat = ExtendContract::ETAT['INACTIF'];

    /**
     * @ORM\Column(type="float")
     * @Groups({"extend-contract"})
     */
    private $montantContrat;

    /**
     * @ORM\Column(type="float")
     * @Groups({"extend-contract"})
     */
    private $montant;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"extend-contract"})
     */
    private $nbrJour = 0;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"extend-contract"})
     */
    private $nbrHeure;

    /**
     * @ORM\Column(type="date")
     * @Groups({"extend-contract"})
     */
    private $date;

    /**
     * @ORM\Column(type="date")
     * @Groups({"extend-contract"})
     */
    private $echeance;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"extend-contract"})
     */
    private $dateFinP;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"extend-contract"})
     */
    private $dateFinN;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"extend-contract"})
     */
    private $montantN;

    /**
     * @ORM\ManyToOne(targetEntity=ShortContract::class, inversedBy="extends")
     * @Groups({"extend-contract"})
     */
    private $contract;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="extends")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"extend-contract"})
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getEcheance(): ?\DateTimeInterface
    {
        return $this->echeance;
    }

    public function setEcheance(\DateTimeInterface $echeance): self
    {
        $this->echeance = $echeance;

        return $this;
    }

    public function getDateFinP(): ?\DateTimeInterface
    {
        return $this->dateFinP;
    }

    public function setDateFinP(\DateTimeInterface $dateFinP): self
    {
        $this->dateFinP = $dateFinP;

        return $this;
    }

    public function getMontantContrat(): ?float
    {
        return $this->montantContrat;
    }

    public function setMontantContrat(float $montantContrat): self
    {
        $this->montantContrat = $montantContrat;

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

    public function getNbrJour(): ?int
    {
        return $this->nbrJour;
    }

    public function setNbrJour(?int $nbrJour): self
    {
        $this->nbrJour = $nbrJour;

        return $this;
    }

    public function getNbrHeure(): ?int
    {
        return $this->nbrHeure;
    }

    public function setNbrHeure(?int $nbrHeure): self
    {
        $this->nbrHeure = $nbrHeure;

        return $this;
    }

    public function getDateFinN(): ?\DateTimeInterface
    {
        return $this->dateFinN;
    }

    public function setDateFinN(\DateTimeInterface $dateFinN): self
    {
        $this->dateFinN = $dateFinN;

        return $this;
    }

    public function getMontantN(): ?float
    {
        return $this->montantN;
    }

    public function setMontantN(?float $montantN): self
    {
        $this->montantN = $montantN;

        return $this;
    }

    public function getContract(): ?ShortContract
    {
        return $this->contract;
    }

    public function setContract(?ShortContract $contract): self
    {
        $this->contract = $contract;

        return $this;
    }

    /**
     * @Groups({"extend-contract"})
     */
    public function getLibelle() {
        return "Prolongement du contrat ".$this->getContract()->getLibelle();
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

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

        return $this;
    }
}
