<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\FolderTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\TerminateRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=TerminateRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Terminate
{
    use PhotoTrait;
    use QrCodeTrait;
    use FolderTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'INVALIDE' => 'INVALIDE',
        'VALIDE' => 'VALIDE',
        'REJETE' => 'REJETE',
    ];
    const SIGNE = [
        'NEGATIF' => 'NEGATIF',
        'POSITIF' => 'POSITIF',
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"terminate"})
     */
    private $id;

    /**
     * @ORM\Column(type="date")
     * @Groups({"terminate"})
     */
    private $date;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"terminate"})
     */
    private $montant = 0;

    /**
     * MONTANT TOTAL A RENDRE AU LOCATAIRE SANS AVOIR DEDUIT CE QU'IL DOIT
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"terminate"})
     */
    private $montantRetour = 0;

    /**
     * MONTANT TOTAL Dû du locataire
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"terminate"})
     */
    private $montantDeduire = 0;

    /**
     * @ORM\Column(type="string")
     * @Groups({"terminate"})
     */
    private $etat = Terminate::ETAT['INVALIDE'];

    /**
     * POSITIF => lorsque le locataire doit etre rembourse par la difference
     * NEGATIF => lorsque le locataire doit rembourser la difference
     * @ORM\Column(type="string")
     * @Groups({"terminate"})
     */
    private $signe = Terminate::SIGNE['POSITIF'];

    /**
     * @ORM\OneToMany(targetEntity=OptionReturn::class, mappedBy="terminate", cascade={"remove"})
     * @Groups({"terminate"})
     */
    private $returns;

    /**
     * @ORM\OneToMany(targetEntity=OptionDeduct::class, mappedBy="terminate", cascade={"remove"})
     * @Groups({"terminate"})
     */
    private $deducts;

    /**
     * @ORM\OneToOne(targetEntity=Invoice::class, inversedBy="terminate", cascade={"persist", "remove"})
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"terminate"})
     */
    private $invoice;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="terminates")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Contract::class, inversedBy="terminates")
     * @ORM\JoinColumn(onDelete="CASCADE", nullable=false)
     * @Groups({"terminate"})
     */
    private $contract;

    /**
     * @ORM\ManyToOne(targetEntity=GroupedContract::class, inversedBy="terminates")
     */
    private $groupedContract;

    public function __construct()
    {
        $this->returns = new ArrayCollection();
        $this->deducts = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getInvoice(): ?Invoice
    {
        return $this->invoice;
    }

    public function setInvoice(Invoice $invoice): self
    {
        $this->invoice = $invoice;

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

    public function getMontantRetour(): ?float
    {
        return $this->montantRetour;
    }

    public function setMontantRetour(?float $montantRetour): self
    {
        $this->montantRetour = $montantRetour;

        return $this;
    }

    public function getMontantDeduire(): ?float
    {
        return $this->montantDeduire;
    }

    public function setMontantDeduire(?float $montantDeduire): self
    {
        $this->montantDeduire = $montantDeduire;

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

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

        return $this;
    }

    public function getSigne(): ?string
    {
        return $this->signe;
    }

    public function setSigne(string $signe): self
    {
        $this->signe = $signe;

        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
    }

    /**
     * @return Collection|OptionDeduct[]
     */
    public function getDeducts(): Collection
    {
        return $this->deducts;
    }

    public function addDeduct(OptionDeduct $deduct): self
    {
        if (!$this->deducts->contains($deduct)) {
            $this->deducts[] = $deduct;
            $deduct->setTerminate($this);
        }

        return $this;
    }

    public function removeDeduct(OptionDeduct $deduct): self
    {
        if ($this->deducts->removeElement($deduct)) {
            // set the owning side to null (unless already changed)
            if ($deduct->getTerminate() === $this) {
                $deduct->setTerminate(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|OptionReturn[]
     */
    public function getReturns(): Collection
    {
        return $this->returns;
    }

    public function addReturn(OptionReturn $return): self
    {
        if (!$this->returns->contains($return)) {
            $this->returns[] = $return;
            $return->setTerminate($this);
        }

        return $this;
    }

    public function removeReturn(OptionReturn $return): self
    {
        if ($this->returns->removeElement($return)) {
            // set the owning side to null (unless already changed)
            if ($return->getTerminate() === $this) {
                $return->setTerminate(null);
            }
        }

        return $this;
    }

    public function getContract(): ?Contract
    {
        return $this->contract;
    }

    public function setContract(Contract $contract): self
    {
        $this->contract = $contract;

        return $this;
    }
    public function getFolderPath(): string
    {
        return '';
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
