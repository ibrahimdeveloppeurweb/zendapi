<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\OptionDeductRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionDeductRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionDeduct
{
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"terminate"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"terminate"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="float")
     * @Groups({"terminate"})
     */
    private $prix = 0;

    /**
     * @ORM\ManyToOne(targetEntity=Terminate::class, inversedBy="deducts")
     * @ORM\JoinColumn(nullable=false)
     */
    private $terminate;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="deducts")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     */
    private $agency;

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

    public function getPrix(): ?float
    {
        return $this->prix;
    }

    public function setPrix(float $prix): self
    {
        $this->prix = $prix;

        return $this;
    }

    public function getTerminate(): ?Terminate
    {
        return $this->terminate;
    }

    public function setTerminate(?Terminate $terminate): self
    {
        $this->terminate = $terminate;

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
