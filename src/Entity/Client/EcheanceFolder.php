<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\FolderCustomer;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Repository\Client\EcheanceFolderRepository;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=EcheanceFolderRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class EcheanceFolder
{
    use EntityTrait;
    use UserObjectNoCodeTrait;
    use SoftDeleteableEntity;    
    const ETAT = [
        'IMPAYE' => 'IMPAYE',
        'PAYE' => 'PAYE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"folderC","echeance"})
     */
    private $id;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"folderC","echeance"})
     */
    private $date;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"folderC","echeance","home", "lot"})
     */
    private $etat = EcheanceFolder::ETAT['IMPAYE'];

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"folderC","echeance","home", "lot"})
     */
    private $montant = 0;

    /**
     * @ORM\Column(type="string", nullable=true)
     * @Groups({"folderC","echeance","home", "lot"})
     */
    private $description;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\FolderCustomer", inversedBy="echeances")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     */
    private $folder;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="echeanceFolders")
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(?\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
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

    public function getMontant(): ?int
    {
        return $this->montant;
    }

    public function setMontant(?int $montant): self
    {
        $this->montant = $montant;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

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

}
