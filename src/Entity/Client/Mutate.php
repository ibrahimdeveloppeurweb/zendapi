<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\FolderCustomer;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\MutateRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=MutateRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Mutate
{
    use QrCodeTrait;
    use PhotoTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'INVALIDE' => 'INVALIDE',
        'VALIDE' => 'VALIDE',
        'REJETE' => 'REJETE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"mutate"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", nullable=true)
     * @Groups({"mutate"})
     */
    private $etat = MUTATE::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="float")
     * @Groups({"mutate"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"mutate"})
     */
    private $montantBien = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"mutate"})
     */
    private $montantHt = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"mutate"})
     */
    private $montantTva = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"mutate"})
     */
    private $montantRemise = 0;

    /**
     * @ORM\OneToOne(targetEntity=FolderCustomer::class, inversedBy="mutate", cascade={"persist", "remove"})
     * @ORM\JoinColumn(name="folder", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"mutate"})
     */
    private $folder;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\OptionMutate", mappedBy="mutate", cascade={"remove"})
     * @Groups({"mutate"})
     */
    private $options;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="mutates")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    public function __construct()
    {
        $this->options = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(?string $etat): self
    {
        $this->etat = $etat;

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

    public function getMontantBien(): ?float
    {
        return $this->montantBien;
    }

    public function setMontantBien(float $montantBien): self
    {
        $this->montantBien = $montantBien;

        return $this;
    }

    public function getMontantRemise(): ?float
    {
        return $this->montantRemise;
    }

    public function setMontantRemise(float $montantRemise): self
    {
        $this->montantRemise = $montantRemise;

        return $this;
    }

    public function getMontantTva(): ?float
    {
        return $this->montantTva;
    }

    public function setMontantTva(float $montantTva): self
    {
        $this->montantTva = $montantTva;

        return $this;
    }

    public function getMontantHt(): ?float
    {
        return $this->montantHt;
    }

    public function setMontantHt(float $montantHt): self
    {
        $this->montantHt = $montantHt;

        return $this;
    }

    public function getFolder(): ?FolderCustomer
    {
        return $this->folder;
    }

    public function setFolder(?FolderCustomer $folder): self
    {
        $this->folder = $folder;

        return $this;
    }

    /**
     * @return Collection|OptionMutate[]
     */
    public function getOptions()
    {
        return $this->options;
    }

    public function addOption(OptionMutate $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setMutate($this);
        }

        return $this;
    }

    public function removeOption(OptionMutate $option): self
    {
        if ($this->options->contains($option)) {
            $this->options->removeElement($option);
            // set the owning side to null (unless already changed)
            if ($option->getMutate() === $this) {
                $option->setMutate(null);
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
    public function getFolderPath(): string
    {
        return '';
    }
}
