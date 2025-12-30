<?php

namespace App\Entity\Admin;

use App\Traits\EntityTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Admin\FicheRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=FicheRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Fiche
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="array")
     * @Groups({"agency"})
     */
    private $module = [];

    /**
     * @ORM\Column(type="string", nullable=true)
     * @Groups({"agency"})
     */
    private $taille;

    /**
     * @ORM\Column(type="string", nullable=true)
     * @Groups({"agency"})
     */
    private $nbrLoc;

    /**
     * @ORM\Column(type="string", nullable=true)
     * @Groups({"agency"})
     */
    private $nbrClient;

    /**
     * @ORM\OneToOne(targetEntity=Agency::class, mappedBy="fiche", cascade={"persist", "remove"})
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getModule(): ?array
    {
        return $this->module;
    }

    public function setModule(array $module): self
    {
        $this->module = $module;

        return $this;
    }

    public function getTaille(): ?string
    {
        return $this->taille;
    }

    public function setTaille(?string $taille): self
    {
        $this->taille = $taille;

        return $this;
    }

    public function getNbrLoc(): ?string
    {
        return $this->nbrLoc;
    }

    public function setNbrLoc(?string $nbrLoc): self
    {
        $this->nbrLoc = $nbrLoc;

        return $this;
    }

    public function getNbrClient(): ?string
    {
        return $this->nbrClient;
    }

    public function setNbrClient(?string $nbrClient): self
    {
        $this->nbrClient = $nbrClient;

        return $this;
    }

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(?Agency $agency): self
    {
        // unset the owning side of the relation if necessary
        if ($agency === null && $this->agency !== null) {
            $this->agency->setFiche(null);
        }

        // set the owning side of the relation if necessary
        if ($agency !== null && $agency->getFiche() !== $this) {
            $agency->setFiche($this);
        }

        $this->agency = $agency;

        return $this;
    }
}
