<?php

namespace App\Entity\Admin;

use App\Traits\PhotoTrait;
use App\Traits\EntityTrait;
use App\Entity\Client\Prospect;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Admin\DomicileRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=DomicileRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Domicile
{
    use EntityTrait;
    use PhotoTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="domiciles")
     * @ORM\JoinColumn(nullable=true)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Prospect::class, inversedBy="domiciles")
     */
    private $prospect;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getProspect(): ?Prospect
    {
        return $this->prospect;
    }

    public function setProspect(?Prospect $prospect): self
    {
        $this->prospect = $prospect;

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'prospect/domicile/';
    }
}
