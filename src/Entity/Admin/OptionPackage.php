<?php

namespace App\Entity\Admin;

use App\Traits\EntityTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Admin\OptionPackageRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionPackageRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionPackage
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    const TABS =  [
        'USER' => "Utilisateur(s)",
        'CONTRAT' => "Contrat(s)",
        'STOCKAGE' => "Sockage",
        'DOSSIER' => "Dossier(s)",
        'SYNDIC' => "Syndic(s)",
        'ZEN360' => "Zen360(s)"
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"package","agency"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"package","agency"})
     */
    private $nbr = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"package","agency"})
     */
    private $montant = 0;

    /**
     * @ORM\ManyToOne(targetEntity=Package::class, inversedBy="options")
     * @ORM\JoinColumn(name="package", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $package;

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

    public function getNbr(): ?int
    {
        return $this->nbr;
    }

    public function setNbr(int $nbr): self
    {
        $this->nbr = $nbr;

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

    public function getPackage(): ?Package
    {
        return $this->package;
    }

    public function setPackage(?Package $package): self
    {
        $this->package = $package;

        return $this;
    }
    
    /**
     * @Groups({"package","agency"})
     */
    public function getValue(): ?string
    {
        $value = $this->libelle;
        if($this->package->getType() === Package::TYPE['AUTRE'] && array_key_exists($this->libelle, OptionPackage::TABS)){
            $value = OptionPackage::TABS[$this->libelle];
        }
        return $value;
    }
}
