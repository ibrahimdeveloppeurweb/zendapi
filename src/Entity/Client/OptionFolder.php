<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;


/**
 * @ORM\Entity(repositoryClass=OptionFolderRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionFolder
{
    use EntityTrait;
    use UserObjectNoCodeTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"folderC","mutate"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"folderC","mutate","repayment"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"folderC","mutate","repayment"})
     */
    private $prix;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"folderC","mutate","repayment"})
     */
    private $tva;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"folder","mutate","repayment"})
     */
    private $qte;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"folderC","mutate","repayment"})
     */
    private $remise;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"folderC","mutate","repayment"})
     */
    private $total;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\FolderCustomer", inversedBy="options")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     */
    private $folder;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionFolders")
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

    public function getPrix(): ?float
    {
        return $this->prix;
    }

    public function setPrix(?float $prix): self
    {
        $this->prix = $prix;

        return $this;
    }

    public function getTva(): ?int
    {
        return $this->tva;
    }

    public function setTva(?int $tva): self
    {
        $this->tva = $tva;

        return $this;
    }

    public function getQte(): ?int
    {
        return $this->qte;
    }

    public function setQte(?int $qte): self
    {
        $this->qte = $qte;

        return $this;
    }

    public function getRemise(): ?float
    {
        return $this->remise;
    }

    public function setRemise(?float $remise): self
    {
        $this->remise = $remise;

        return $this;
    }

    public function getTotal(): ?float
    {
        return $this->total;
    }

    public function setTotal(?float $total): self
    {
        $this->total = $total;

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
