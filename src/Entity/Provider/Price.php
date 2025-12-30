<?php

namespace App\Entity\Provider;

use App\Entity\Admin\Agency;
use App\Entity\Client\Product;
use App\Entity\Client\Provider;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @ORM\Entity(repositoryClass=PriceRepository::class)
 */
class Price
{
    use UserObjectTrait;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"default", "price"})
     */
    private $id;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"default", "price"})
     */
    private $qteMin;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"default", "price"})
     */
    private $prixUnitaire;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"default", "price"})
     */
    private $tva;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"default", "price"})
     */
    private $remise;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"default", "price"})
     */
    private $delai;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"default", "price"})
     */
    private $ancien;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"default", "price"})
     */
    private $unite;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"default", "price"})
     */
    private $date;

    /**
     * @ORM\ManyToOne(targetEntity=Product::class, inversedBy="prices")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"default", "price"})
     */
    private $product;

    /**
     * @ORM\ManyToOne(targetEntity=Provider::class, inversedBy="prices")
     * @Groups({"default", "price"})
     */
    private $provider;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"default", "price"})
     */
    private $montantht;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"default", "price"})
     */
    private $montanttva;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"default", "price"})
     */
    private $montantttc;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"default", "price"})
     */
    private $variation;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="prices")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;
    
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQteMin(): ?int
    {
        return $this->qteMin;
    }

    public function setQteMin(int $qteMin): self
    {
        $this->qteMin = $qteMin;

        return $this;
    }

    public function getPrixUnitaire(): ?int
    {
        return $this->prixUnitaire;
    }

    public function setPrixUnitaire(int $prixUnitaire): self
    {
        $this->prixUnitaire = $prixUnitaire;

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

    public function getRemise(): ?int
    {
        return $this->remise;
    }

    public function setRemise(?int $remise): self
    {
        $this->remise = $remise;

        return $this;
    }

    public function getDelai(): ?int
    {
        return $this->delai;
    }

    public function setDelai(?int $delai): self
    {
        $this->delai = $delai;

        return $this;
    }

    public function getAncien(): ?int
    {
        return $this->ancien;
    }

    public function setAncien(?int $ancien): self
    {
        $this->ancien = $ancien;

        return $this;
    }

    public function getUnite(): ?string
    {
        return $this->unite;
    }

    public function setUnite(?string $unite): self
    {
        $this->unite = $unite;

        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(?\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function setProduct(?Product $product): self
    {
        $this->product = $product;

        return $this;
    }


    /**
     * @return string
     * @Groups({"default"})
     */
    public function getDetail(): string
    {
        return $this->product->getLibelle() . ' - ' . $this->qteMin;
    }

    /**
     * @Groups({"default"})
     */
    function getTitle(): string
    {
        return $this->product->getLibelle() . ' - ' . $this->qteMin;
    }

    public function getProvider(): ?Provider
    {
        return $this->provider;
    }

    public function setProvider(?Provider $provider): self
    {
        $this->provider = $provider;

        return $this;
    }

    public function getMontantht(): ?int
    {
        return $this->montantht;
    }

    public function setMontantht(?int $montantht): self
    {
        $this->montantht = $montantht;

        return $this;
    }

    public function getMontanttva(): ?int
    {
        return $this->montanttva;
    }

    public function setMontanttva(?int $montanttva): self
    {
        $this->montanttva = $montanttva;

        return $this;
    }

    public function getMontantttc(): ?int
    {
        return $this->montantttc;
    }

    public function setMontantttc(?int $montantttc): self
    {
        $this->montantttc = $montantttc;

        return $this;
    }

    public function getVariation(): ?int
    {
        return $this->variation;
    }

    public function setVariation(?int $variation): self
    {
        $this->variation = $variation;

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
