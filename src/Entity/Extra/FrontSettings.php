<?php

namespace App\Entity\Extra;

use App\Entity\Admin\Agency;
use App\Repository\Extra\FrontSettingsRepository;
use App\Traits\EntityTrait;
use App\Traits\UserObjectNoCodeTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=FrontSettingsRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class FrontSettings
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
     * @ORM\Column(type="json")
     */
    private $activeMenus = [];

    /**
     * @ORM\OneToOne(targetEntity=Agency::class, inversedBy="frontSettings", cascade={"persist", "remove"})
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\Column(type="json", nullable=true)
     */
    private $inactiveMenus = [];

    /**
     * @ORM\Column(type="json", nullable=true)
     */
    private $activeBlocks = [];

    /**
     * @ORM\Column(type="json", nullable=true)
     */
    private $inactiveBlocks = [];

    /**
     * @ORM\Column(type="json", nullable=true)
     */
    private $sliderSettings = [];

    public function getActiveMenus(): ?array
    {
        return $this->activeMenus;
    }

    public function setActiveMenus(?array $activeMenus): self
    {
        $this->activeMenus = $activeMenus;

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

    public function getInactiveMenus(): ?array
    {
        return $this->inactiveMenus;
    }

    public function setInactiveMenus(?array $inactiveMenus): self
    {
        $this->inactiveMenus = $inactiveMenus;

        return $this;
    }

    public function getActiveBlocks(): ?array
    {
        return $this->activeBlocks;
    }

    public function setActiveBlocks(?array $activeBlocks): self
    {
        $this->activeBlocks = $activeBlocks;

        return $this;
    }

    public function getInactiveBlocks(): ?array
    {
        return $this->inactiveBlocks;
    }

    public function setInactiveBlocks(?array $inactiveBlocks): self
    {
        $this->inactiveBlocks = $inactiveBlocks;

        return $this;
    }

    public function getSliderSettings(): ?array
    {
        return $this->sliderSettings;
    }

    public function setSliderSettings(?array $sliderSettings): self
    {
        $this->sliderSettings = $sliderSettings;

        return $this;
    }
    
}
