<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\NoticeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=NoticeRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Notice
{
    use QrCodeTrait;
    use PhotoTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;

    const TYPE = [
        'MENSUEL' => 'MENSUEL',
        'TRIMESTRIEL' => 'TRIMESTRIEL',
        'SEMESTRIEL' => 'SEMESTRIEL',
        'ANNUEL' => 'ANNUEL'
    ];


    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"notice"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"notice"})
     */
    private $codeNotice;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"notice"})
     */
    private $type = Notice::TYPE['MENSUEL'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"notice"})
     */
    private $periode;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"notice"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="float")
     * @Groups({"notice"})
     */
    private $paye = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"notice"})
     */
    private $impaye = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"notice"})
     */
    private $montant = 0;

    /**
     * @ORM\ManyToOne(targetEntity=Rent::class,cascade={"persist"} )
     * @ORM\JoinColumn(name="rent", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"notice"})
     */
    private $rent;

    /**
     * @ORM\ManyToOne(targetEntity=Contract::class, inversedBy="notices")
     * @ORM\JoinColumn(name="contract", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     * @Groups({"notice"})
     */
    private $contract;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Client\OptionNotice", mappedBy="notice", cascade={"persist"})
     * @Groups({"notice"})
     */
    private $options;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class,cascade={"persist"} )
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=GroupedContract::class, inversedBy="notices")
     */
    private $groupedContract;

    public function __construct()
    {
        $this->options = new ArrayCollection();
    }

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

    public function getCodeNotice(): ?string
    {
        return $this->codeNotice;
    }

    public function setCodeNotice(string $codeNotice): self
    {
        $this->codeNotice = $codeNotice;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getPeriode(): ?string
    {
        return $this->periode;
    }

    public function setPeriode(string $periode): self
    {
        $this->periode = $periode;

        return $this;
    }

    public function getInvoice()
    {
        return ($this->getRent() !== null)?$this->getRent()->getInvoice():null;
    }

    /**
     * @Groups({"notice"})
     */
    public function getPaye(): ?float
    {
        $paye = 0;
        if($this->getInvoice() !== null){
            $payments = $this->getInvoice()->getPayments();
            /** @var Payment[] $payments */
            foreach ($payments as $payment) {
                if ($payment->getEtat() === Payment::ETAT['VALIDE']) {
                    $paye = $paye + $payment->getMontant();
                }
            }
            if ($this->getInvoice()->getType() === Invoice::TYPE['LOYER']) {
                if ($this->rent && $this->rent->getType() === Rent::TYPE['AVANCE'] && $this->getInvoice()->getEtat() === Invoice::ETAT['SOLDE']) {
                    $paye = $this->montant;
                }
            }
        }
        return $paye;
    }

    public function setPaye(float $paye): self
    {
        $this->paye = $paye;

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
    /**
     * @Groups({"notice"})
     */
    public function getImpaye()
    {
        if($this->getType() === Notice::TYPE['TRIMESTRIEL']){
            return ($this->getContract()->getLoyerCharge())*3 - $this->getPaye();
        }
        else {
            return $this->getInvoice()->getMontant() - $this->getInvoice()->getPaye();
        }
    }

    public function setImpaye(float $impaye): self
    {
        $this->impaye = $impaye;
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

    public function getRent(): ?Rent
    {
        return $this->rent;
    }

    public function setRent(?Rent $rent): self
    {
        $this->rent = $rent;
        return $this;
    }

    /**
     * @return ArrayCollection
     */
    public function getOptions()
    {
        return $this->options;
    }

    public function addOption(?OptionNotice $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setNotice($this);
        }
        return $this;
    }

    public function removeOption(OptionNotice $option): self
    {
        if ($this->options->contains($option)) {
            $this->options->removeElement($option);
            // set the owning side to null (unless already changed)
            if ($option->getNotice() === $this) {
                $option->setNotice(null);
            }
        }
        return $this;
    }

    public function getContract(): ?Contract
    {
        return $this->contract;
    }

    /**
     * @Groups({"notice"})
     */
    public function getPeriod()
    {
        return \explode(' de ', $this->libelle)[1];
    }

    public function setContract(?Contract $contract): self
    {
        $this->contract = $contract;

        return $this;
    }
    public function getFolderPath(): string
    {
        return '';
    }

    /**
     * @Groups({"notice"})
     */
    public function getEcheanceT()
    {
        $echeance = null;
        if($this->getType() === Notice::TYPE['TRIMESTRIEL']){
            $l = $this->getContract()->getlimite();
            $dateL = new \DateTime($l."-01-2024");
            return $dateL;
        }
        return $echeance;
    }

    public function getGroupedContract(): ?GroupedContract
    {
        return $this->groupedContract;
    }

    public function setGroupedContract(?GroupedContract $groupedContract): self
    {
        $this->groupedContract = $groupedContract;

        return $this;
    }
}
