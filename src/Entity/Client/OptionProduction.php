<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Repository\Client\OptionProductionRepository;
use App\Traits\FolderTrait;
use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @ORM\Entity(repositoryClass=OptionProductionRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionProduction
{

    use QrCodeTrait;
    use PhotoTrait;
    use FolderTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"optionProduction","quote","production", "construction"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"optionProduction","quote","production", "construction"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"optionProduction","quote","production", "construction"})
     */
    private $evolution;

    /**
     * @ORM\ManyToOne(targetEntity=Construction::class, inversedBy="optionProductions")
     */
    private $construction;

    /**
     * @ORM\ManyToOne(targetEntity=Production::class, inversedBy="optionProductions")
     */
    private $production;

    /**
     * @ORM\ManyToOne(targetEntity=Quote::class, inversedBy="optionProductions")
     */
    private $quote;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"optionProduction","quote","production"})
     */
    private $fileName;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"optionProduction","quote","production"})
     */
    private $fileSrc;

    /**
     * @ORM\Column(type="string", length=500, nullable=true)
     * @Groups({"optionProduction","quote","production"})
     */
    private $filePath;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionProductions")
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

    public function setLibelle(?string $libelle): self
    {
        $this->libelle = $libelle;

        return $this;
    }

    public function getEvolution(): ?bool
    {
        return $this->evolution;
    }

    public function setEvolution(?bool $evolution): self
    {
        $this->evolution = $evolution;

        return $this;
    }

    public function getConstruction(): ?Construction
    {
        return $this->construction;
    }

    public function setConstruction(?Construction $construction): self
    {
        $this->construction = $construction;

        return $this;
    }

    public function getProduction(): ?Production
    {
        return $this->production;
    }

    public function setProduction(?Production $production): self
    {
        $this->production = $production;

        return $this;
    }

    public function getQuote(): ?Quote
    {
        return $this->quote;
    }

    public function setQuote(?Quote $quote): self
    {
        $this->quote = $quote;

        return $this;
    }

    public function getFileName(): ?string
    {
        return $this->fileName;
    }

    public function setFileName(?string $fileName): self
    {
        $this->fileName = $fileName;

        return $this;
    }

    public function getFileSrc(): ?string
    {
        return $this->fileSrc;
    }

    public function setFileSrc(?string $fileSrc): self
    {
        $this->fileSrc = $fileSrc;

        return $this;
    }

    public function getFilePath(): ?string
    {
        return $this->filePath;
    }

    public function setFilePath(?string $filePath): self
    {
        $this->filePath = $filePath;

        return $this;
    }

        public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'production/';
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
