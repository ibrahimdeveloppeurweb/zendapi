<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use App\Repository\Client\OptionNoticeRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionNoticeRepository::class)
 */
class OptionNotice
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    const TYPE = [
        'OPTION' => 'OPTION',
        'LOYER' => 'LOYER'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"notice"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"notice"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"notice"})
     */
    private $type = self::TYPE['OPTION'];

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"notice"})
     */
    private $montant;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"notice"})
     */
    private $paye;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"notice"})
     */
    private $impaye;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"notice"})
     */
    private $mois;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"notice"})
     */
    private $qte = 0;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Client\Invoice", inversedBy="notices", cascade={"persist"})
     * @ORM\JoinColumn(name="invoice", referencedColumnName="id", nullable=false)
     */
    private $invoice;

    /**
     * @ORM\ManyToOne(targetEntity=Notice::class, inversedBy="options",cascade={"persist"} )
     * @ORM\JoinColumn(nullable=false)
     */
    private $notice;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class,cascade={"persist"} )
     * @ORM\JoinColumn(nullable=false)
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

    public function getType(): ?string
    {
        return $this->libelle;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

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

    public function getPaye(): ?float
    {
        return $this->paye;
    }

    public function setPaye(?float $paye): self
    {
        $this->paye = $paye;

        return $this;
    }

    public function getImpaye(): ?float
    {
        return $this->impaye;
    }

    public function setImpaye(?float $impaye): self
    {
        $this->impaye = $impaye;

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
    
    public function getMois(): ?string
    {
        return $this->mois;
    }

    public function setMois(string $mois): self
    {
        $this->mois = $mois;

        return $this;
    }

    public function getInvoice(): Invoice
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

    public function getNotice(): ?Notice
    {
        return $this->notice;
    }

    public function setNotice(?Notice $notice): self
    {
        $this->notice = $notice;
        return $this;
    }
}
