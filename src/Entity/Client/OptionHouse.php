<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\House;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionHouseRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionHouse
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"folder", "folderC"})
     */
    private $id;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"folder", "terminateF","repayment", "folderC"})
     */
    private $prix;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"folder", "terminateF","repayment", "folderC"})
     */
    private $qte;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"folder", "terminateF", "folderC"})
     */
    private $tva;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"folder", "terminateF","repayment", "folderC"})
     */
    private $remise;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"folder", "terminateF","repayment", "folderC"})
     */
    private $total;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\FolderCustomer", inversedBy="houses")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     */
    private $folder;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\House", inversedBy="optionHouses")
     * @ORM\JoinColumn(name="house", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"folder","repayment", "folderC"})
     */
    private $house;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Lot", inversedBy="optionHouses")
     * @ORM\JoinColumn(name="lot", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"folder","repayment", "folderC"})
     */
    private $lot;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Home", inversedBy="optionHouses")
     * @ORM\JoinColumn(name="home", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"folder","repayment", "folderC"})
     */
    private $home;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionHouses")
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getHouse(): ?House
    {
        return $this->house;
    }

    public function setHouse(?House $house): self
    {
        $this->house = $house;

        return $this;
    }

    public function getLot(): ?Lot
    {
        return $this->lot;
    }

    public function setLot(?Lot $lot): self
    {
        $this->lot = $lot;

        return $this;
    }

    public function getHome(): ?Home
    {
        return $this->home;
    }

    public function setHome(?Home $home): self
    {
        $this->home = $home;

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

    /**
     * @Groups({"folder", "terminateF","repayment"})
     */
    public function getBien()
    {
        $house = null;
        if ($this->folder->getMotif() === FolderCustomer::MOTIF['PROPRIETAIRE']) {
            $house = $this->house;
        } elseif ($this->folder->getMotif() === FolderCustomer::MOTIF['LOT']) {
            $house = $this->lot;
        } elseif ($this->folder->getMotif() === FolderCustomer::MOTIF['MAISON']) {
            $house = $this->home;
        }

        return $house;
    }

    /**
     * @Groups({"folderC", "terminateF","repayment"})
     */
    public function getLibelle()
    {
        $house = null;
        if ($this->folder->getMotif() === FolderCustomer::MOTIF['PROPRIETAIRE']) {
            $house = $this->house ? $this->house->getNom() : null;
        } elseif ($this->folder->getMotif() === FolderCustomer::MOTIF['LOT']) {
            $house = $this->lot ? $this->lot->getSearchableDetail() : null;
        } elseif ($this->folder->getMotif() === FolderCustomer::MOTIF['MAISON']) {
            $house = $this->home ? $this->home->getSearchableDetail() : null;
        }

        return $house;
    }
}
