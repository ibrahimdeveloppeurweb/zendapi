<?php

namespace App\Entity\Admin;

use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use App\Repository\Admin\OptionBillRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionBillRepository::class)
 */
class OptionBill
{
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    const STATUT = [
        'AUTRE' => 'AUTRE',
        'OPTIONS' => 'OPTIONS',
        'PACKAGE' => 'PACKAGE'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"bill","subscription","payment"})
     */
    private $id;

    /**
     * @ORM\Column(type="string")
     * @Groups({"bill","subscription","payment"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string")
     * @Groups({"bill","subscription","payment"})
     */
    private $statut;

    /**
     * @ORM\Column(type="float")
     * @Groups({"bill","subscription","payment"})
     */
    private $prix = 0;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"bill","subscription","payment"})
     */
    private $qte = 0;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"bill","subscription","payment"})
     */
    private $tva = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"bill","subscription","payment"})
     */
    private $total = 0;

    /**
     * @ORM\ManyToOne(targetEntity=Bill::class, inversedBy="options")
     */
    private $bill;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(string $libelle): self
    {
        $this->libelle = $libelle;

        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): self
    {
        $this->statut = $statut;

        return $this;
    }

    public function getPrix(): ?float
    {
        return $this->prix;
    }

    public function setPrix(float $prix): self
    {
        $this->prix = $prix;

        return $this;
    }

    public function getQte(): ?int
    {
        return $this->qte;
    }

    public function setQte(int $qte): self
    {
        $this->qte = $qte;

        return $this;
    }

    public function getTva(): ?int
    {
        return $this->tva;
    }

    public function setTva(int $tva): self
    {
        $this->tva = $tva;

        return $this;
    }

    public function getTotal(): ?float
    {
        return $this->total;
    }

    public function setTotal(float $total): self
    {
        $this->total = $total;

        return $this;
    }
    
    public function getBill(): ?Bill
    {
        return $this->bill;
    }

    public function setBill(?Bill $bill): self
    {
        $this->bill = $bill;

        return $this;
    }
}
