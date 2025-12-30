<?php

namespace App\Entity\Client;

use App\Repository\Client\OptionProcedureRepository;
use App\Traits\EntityTrait;
use App\Traits\UserObjectNoCodeTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @ORM\Entity(repositoryClass=OptionProcedureRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionProcedure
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
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"procedure"})
     */
    private $libelle;

    /**
     * @ORM\ManyToOne(targetEntity=Procedure::class, inversedBy="options")
     */
    private $procedures;

    /**
     * @ORM\ManyToOne(targetEntity=EtapeTraitement::class, inversedBy="optionProcedures")
     * @Groups({"procedure"})
     */
    private $etapeT;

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

    public function getProcedures(): ?Procedure
    {
        return $this->procedures;
    }

    public function setProcedures(?Procedure $procedures): self
    {
        $this->procedures = $procedures;

        return $this;
    }

    public function getEtapeT(): ?EtapeTraitement
    {
        return $this->etapeT;
    }

    public function setEtapeT(?EtapeTraitement $etapeT): self
    {
        $this->etapeT = $etapeT;

        return $this;
    }
}
