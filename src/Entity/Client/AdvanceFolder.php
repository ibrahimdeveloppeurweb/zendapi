<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\FolderCustomer;
use App\Repository\Client\AdvanceFolderRepository;
use App\Traits\UserObjectTrait;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=AdvanceFolderRepository::class)
 */
class AdvanceFolder
{
    use QrCodeTrait;
    use PhotoTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    const ETAT = [
        'IMPAYE' => 'IMPAYE',
        'PAYE' => 'PAYE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"folderC","advance"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"folderC","advance","home", "lot"})
     */
    private $etat = AdvanceFolder::ETAT['IMPAYE'];

    /**
     * @ORM\Column(type="float")
     * @Groups({"folderC","advance","home", "lot"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"folderC","advance","home", "lot"})
     */
    private $prc = 0;

    /**
     * @ORM\Column(type="string")
     * @Groups({"folderC","advance","home", "lot"})
     */
    private $libelle;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\FolderCustomer", inversedBy="advances")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     * @Groups({"advance"})
     */
    private $folder;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="advances")
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

        return $this;
    }

    public function getPrc(): ?int
    {
        return $this->prc;
    }

    public function setPrc(?int $prc): self
    {
        $this->prc = $prc;

        return $this;
    }

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(?float $montant): self
    {
        $this->montant = $montant;

        return $this;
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

    public function getFolder(): ?FolderCustomer
    {
        return $this->folder;
    }

    public function setFolder(?FolderCustomer $folder): self
    {
        $this->folder = $folder;

        return $this;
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
    public function getFolderPath(): string
    {
        return '';
    }
}
