<?php

namespace App\Entity\Admin;

use App\Traits\EntityTrait;
use App\Traits\PhotoTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Admin\BackgroundRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=BackgroundRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Background
{
    use EntityTrait;
    use PhotoTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"background"})
     */
    private $id;

    /**
     * @ORM\OneToOne(targetEntity=Site::class, inversedBy="background", cascade={"persist", "remove"})
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"background"})
     */
    private $site;

    /**
     * @ORM\OneToOne(targetEntity=Agency::class, inversedBy="background", cascade={"persist", "remove"})
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"background"})
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(Agency $agency): self
    {
        $this->agency = $agency;

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'site/background/';
    }
}
