<?php

namespace App\Entity\Admin;

use Doctrine\ORM\Mapping as ORM;
use App\Entity\Billing\Transaction;
use Doctrine\ORM\Mapping\JoinColumn;
use App\Repository\Admin\OptionDisbursRepository;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\Mapping\Annotation as Gedmo;

/**
 * @ORM\Entity(repositoryClass=OptionDisbursRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionDisburs
{
    use SoftDeleteableEntity;
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="boolean")
     */
    private $checked;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"disburs"})
     */
    private $reference;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"disburs"})
     */
    private $operateur;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"disburs"})
     */
    private $concerne;

    /**
     * @ORM\Column(type="float")
     * @Groups({"disburs"})
     */
    private $montant;

    /**
     * @ORM\Column(type="float")
     * @Groups({"disburs"})
     */
    private $frais;

    /**
     * @ORM\Column(type="float")
     * @Groups({"disburs"})
     */
    private $reversement;

    /**
     * @ORM\ManyToOne(targetEntity=Transaction::class, inversedBy="optionDisburs")
     * @Groups({"disburs"})
     */
    private $transaction;

    /**
     * @ORM\ManyToOne(targetEntity=Disburs::class, inversedBy="optionsDisburs")
     * @JoinColumn(name="disburs", referencedColumnName="id", onDelete="CASCADE")
     */
    private $disburs;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getChecked(): ?bool
    {
        return $this->checked;
    }

    public function setChecked(bool $checked): self
    {
        $this->checked = $checked;

        return $this;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(string $reference): self
    {
        $this->reference = $reference;

        return $this;
    }

    public function getOperateur(): ?string
    {
        return $this->operateur;
    }

    public function setOperateur(string $operateur): self
    {
        $this->operateur = $operateur;

        return $this;
    }

    public function getConcerne(): ?string
    {
        return $this->concerne;
    }

    public function setConcerne(string $concerne): self
    {
        $this->concerne = $concerne;

        return $this;
    }

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(float $montant): self
    {
        $this->montant = $montant;

        return $this;
    }

    public function getFrais(): ?float
    {
        return $this->frais;
    }

    public function setFrais(float $frais): self
    {
        $this->frais = $frais;

        return $this;
    }

    public function getTransaction(): ?Transaction
    {
        return $this->transaction;
    }

    public function setTransaction(?Transaction $transaction): self
    {
        $this->transaction = $transaction;

        return $this;
    }

    public function getReversement(): ?float
    {
        return $this->reversement;
    }

    public function setReversement(float $reversement): self
    {
        $this->reversement = $reversement;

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
