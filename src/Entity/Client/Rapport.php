<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\Client\RapportRepository;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @ORM\Entity(repositoryClass=RapportRepository::class)
 */
class Rapport
{
    use QrCodeTrait;
    use PhotoTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="float")
     */
    private $evolution;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEvolution(): ?float
    {
        return $this->evolution;
    }

    public function setEvolution(float $evolution): self
    {
        $this->evolution = $evolution;

        return $this;
    }
    public function getFolderPath(): string
    {
        return '';
    }
}
