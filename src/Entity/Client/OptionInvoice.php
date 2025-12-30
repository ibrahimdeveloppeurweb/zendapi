<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\OptionInvoiceRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionInvoiceRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class OptionInvoice
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"house", "optionI","invoice", "contract","renew","dashboard", "terminate", "payment","renewPayment", "gcontract"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"house", "optionI", "contract", "invoice", "renew","dashboard", "terminate", "payment", "short-contract", "extend-contract","renewPayment", "gcontract"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"optionI", "contract" ,"invoice", "renew","dashboard", "terminate", "payment", "short-contract", "extend-contract","renewPayment", "gcontract"})
     */
    private $qte = 0;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"optionI", "contract" ,"invoice", "renew","dashboard", "terminate", "payment", "short-contract", "extend-contract","renewPayment", "gcontract"})
     */
    private $tva = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"optionI", "contract", "invoice", "renew","dashboard", "terminate", "payment", "short-contract", "extend-contract","renewPayment", "gcontract"})
     */
    private $prix = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"optionI", "contract", "invoice", "renew","dashboard", "terminate", "payment", "short-contract", "extend-contract","renewPayment", "gcontract"})
     */
    private $remise = 0;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"optionI", "contract", "invoice", "renew","dashboard", "terminate", "payment", "short-contract", "extend-contract","renewPayment", "gcontract"})
     */
    private $total;

    /**
     * @ORM\ManyToOne(targetEntity=Invoice::class, inversedBy="options")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     */
    private $invoice;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="optionInvoices")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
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

    public function setLibelle(string $libelle): self
    {
        $this->libelle = $libelle;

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

    public function getTva(): ?int
    {
        return $this->tva;
    }

    public function setTva(int $tva): self
    {
        $this->tva = $tva;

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

    public function getRemise(): ?float
    {
        return $this->remise;
    }

    public function setRemise(float $remise): self
    {
        $this->remise = $remise;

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

    public function getInvoice(): ?Invoice
    {
        return $this->invoice;
    }

    public function setInvoice(?Invoice $invoice): self
    {
        $this->invoice = $invoice;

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
