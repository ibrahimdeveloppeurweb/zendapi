<?php

namespace App\Entity\Admin;

use App\Traits\EntityTrait;
use App\Traits\PhotoTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Admin\logoRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=logoRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class logo
{
    use EntityTrait;
    use PhotoTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"site"})
     */
    private $id;

    /**
     * @ORM\OneToOne(targetEntity=Agency::class, inversedBy="logo", cascade={"persist", "remove"})
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"site"})
     */
    private $agency;

    /**
     * @ORM\OneToOne(targetEntity=Site::class, inversedBy="logo", cascade={"persist", "remove"})
     * @ORM\JoinColumn(nullable=false)
     */
    private $site;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(Agency $agency): self
    {
        $this->agency = $agency;

        return $this;
    }

    public function getSite(): ?Site
    {
        return $this->site;
    }

    public function setSite(Site $site): self
    {
        $this->site = $site;

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'site/logo/';
    }
}
