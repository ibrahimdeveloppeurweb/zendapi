<?php

namespace App\Entity\Extra;

use App\Entity\Admin\User;
use App\Traits\EntityTrait;
use App\Traits\PhotoTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Extra\SignatureRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=SignatureRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Signature
{
    use PhotoTrait;
    use EntityTrait;
    use UserObjectNoCodeTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"user", "file","signature"})
     */
    private $id;

    /**
     * @ORM\OneToOne(targetEntity=Setting::class, inversedBy="signature", cascade={"persist", "remove"})
     */
    private $setting;

    /**
     * @ORM\OneToOne(targetEntity=User::class, inversedBy="signature", cascade={"persist", "remove"})
     */
    private $user;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFolderPath(): string
    {
        return 'uploads/signature/';
    }

    public function getSetting(): ?Setting
    {
        return $this->setting;
    }

    public function setSetting(?Setting $setting): self
    {
        $this->setting = $setting;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;

        return $this;
    }
}
