<?php

namespace App\Entity\Client;

use App\Repository\Client\OptionProcessRepository;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionProcessRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionProcess
{
    use UserObjectTrait;
    use SoftDeleteableEntity;
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity=EtapeTraitement::class, inversedBy="optionProcesses")
     * @Groups({"procedure", "OprocessT", "category"})
     */
    private $etape;

    /**
     * @ORM\ManyToOne(targetEntity=Procedure::class, inversedBy="optionProcesses")
     * @Groups({"OprocessT", "category"})
     */
    private $process;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEtape(): ?EtapeTraitement
    {
        return $this->etape;
    }

    public function setEtape(?EtapeTraitement $etape): self
    {
        $this->etape = $etape;

        return $this;
    }

    public function getProcess(): ?Procedure
    {
        return $this->process;
    }

    public function setProcess(?Procedure $process): self
    {
        $this->process = $process;

        return $this;
    }
}
