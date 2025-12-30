<?php

namespace App\Entity\Admin;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\JoinColumn;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Repository\Admin\OptionAdditionalRepository;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Gedmo\Mapping\Annotation as Gedmo;

/**
 * @ORM\Entity(repositoryClass=OptionDisbursRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionAdditional
{
    use SoftDeleteableEntity;
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"disburs"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"disburs"})
     */
    private $qte;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"disburs"})
     */
    private $tva;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"disburs"})
     */
    private $prix;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"disburs"})
     */
    private $remise;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"disburs"})
     */
    private $total;

    /**
     * @ORM\ManyToOne(targetEntity=Disburs::class, inversedBy="options")
     * @JoinColumn(name="disburs", referencedColumnName="id", onDelete="CASCADE")
     */
    private $disburs;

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

    public function getQte(): ?float
    {
        return $this->qte;
    }

    public function setQte(?float $qte): self
    {
        $this->qte = $qte;

        return $this;
    }

    public function getTva(): ?float
    {
        return $this->tva;
    }

    public function setTva(?float $tva): self
    {
        $this->tva = $tva;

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

    public function getDisburs(): ?Disburs
    {
        return $this->disburs;
    }

    public function setDisburs(?Disburs $disburs): self
    {
        $this->disburs = $disburs;

        return $this;
    }
}
