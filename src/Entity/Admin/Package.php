<?php

namespace App\Entity\Admin;

use App\Traits\EntityTrait;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use App\Repository\Admin\PackageRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=PackageRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Package
{
    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;
    const ETAT = [
        'INACTIF' => 'INACTIF',
        'ACTIF' => 'ACTIF'
    ];
    const TYPE = [
        'LICENCE' => 'LICENCE',
        'AUTRE' => 'AUTRE'
    ];
    const PACK = [
        'ABONNEMENT' => 'ABONNEMENT',
        'FACTURATION' => 'FACTURATION'
    ];
    const PUBLIER = [
        'NON' => 'NON',
        'OUI' => 'OUI'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"package"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"package", "agency", "subscription", "facture", "bill"})
     * @Searchable()
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"package","agency","subscription","facture"})
     */
    private $type = Package::TYPE['LICENCE'];

    /**
     * OUI pour publier le package sur le site
     * @ORM\Column(type="string", length=255)
     * @Groups({"package","agency","subscription","facture"})
     */
    private $publier = Package::PUBLIER['NON'];

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"package","agency","subscription","facture"})
     */
    private $pack;

    /**
     * @ORM\Column(type="text", length=255, nullable=true)
     * @Groups({"package","agency","subscription","facture"})
     */
    private $description;

    /**
     * @ORM\Column(type="string")
     * @Groups({"package","agency"})
     */
    private $etat = Package::ETAT['INACTIF'];

    /**
     * @ORM\Column(type="float")
     * @Groups({"package","agency","subscription"})
     */
    private $montantHt = 0;

    /**
     * @ORM\Column(type="float")
     * @Groups({"package","agency","subscription"})
     */
    private $montantTva = 0;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"package","agency","subscription"})
     */
    private $mois;

    /**
     * @ORM\Column(type="float")
     * @Groups({"package", "agency", "subscription", "facture", "bill"})
     */
    private $montant = 0;

    /**
     * @ORM\OneToMany(targetEntity=OptionPackage::class, mappedBy="package", cascade={"remove"})
     * @Groups({"package","agency"})
     */
    private $options;

    /**
     * @ORM\OneToMany(targetEntity=Subscription::class, mappedBy="package", cascade={"remove"})
     */
    private $subscriptions;

    public function __construct()
    {
        $this->options = new ArrayCollection();
        $this->subscriptions = new ArrayCollection();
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

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getPublier(): ?string
    {
        return $this->publier;
    }

    public function setPublier(string $publier): self
    {
        $this->publier = $publier;

        return $this;
    }

    public function getPack(): ?string
    {
        return $this->pack;
    }

    public function setPack(string $pack): self
    {
        $this->pack = $pack;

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

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

        return $this;
    }

    public function getMontantHt(): ?float
    {
        return $this->montantHt;
    }

    public function setMontantHt(float $montantHt): self
    {
        $this->montantHt = $montantHt;

        return $this;
    }

    public function getMontantTva(): ?float
    {
        return $this->montantTva;
    }

    public function setMontantTva(float $montantTva): self
    {
        $this->montantTva = $montantTva;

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

    public function getMois(): ?int
    {
        return $this->mois;
    }

    public function setMois(?int $mois): self
    {
        $this->mois = $mois;

        return $this;
    }

    /**
     * @return Collection|OptionPackage[]
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionPackage $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setPackage($this);
        }

        return $this;
    }

    public function removeOption(OptionPackage $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getPackage() === $this) {
                $option->setPackage(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Subscription[]
     */
    public function getSubscriptions(): Collection
    {
        return $this->subscriptions;
    }

    public function addSubscription(Subscription $subscription): self
    {
        if (!$this->subscriptions->contains($subscription)) {
            $this->subscriptions[] = $subscription;
            $subscription->setPackage($this);
        }

        return $this;
    }

    public function removeSubscription(Subscription $subscription): self
    {
        if ($this->subscriptions->removeElement($subscription)) {
            // set the owning side to null (unless already changed)
            if ($subscription->getPackage() === $this) {
                $subscription->setPackage(null);
            }
        }

        return $this;
    }

    /**
     * @Groups({"package","agency","subscription"})
     */
    function getSearchableTitle(): string
    {
        return $this->libelle;
    }

    /**
     * @Groups({"package","agency","subscription"})
     */
    function getSearchableDetail(): string
    {
        return $this->montant . ' - Chaque ' . $this->mois .' Mois';
    }

    /**
     * @Groups({"package","agency","subscription"})
     */
    function getDollars(): float
    {
        return $this->montant * 0.0018;
    }

    /**
     * @Groups({"package","agency","subscription"})
     */
    function getEuro(): float
    {
        return $this->montant * 0.0015;
    }

    /**
     * @Groups({"package","agency","subscription"})
     */
    function getIsDelete(): bool
    {
        return count($this->subscriptions) > 0 ? false : true;
    }
}

