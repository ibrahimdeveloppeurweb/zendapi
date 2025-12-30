<?php

namespace App\Entity\Trustee;

use App\Entity\Admin\User;
use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Entity\Client\House;
use App\Entity\Client\Rental;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use App\Repository\Trustee\TantiemeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=TantiemeRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Tantieme
{
    use PhotoTrait;
    use QrCodeTrait;
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * Tantième Particulier
     * @ORM\Column(type="integer")
     * @Groups({"funds-apeal","tantieme", "house_co", "home_co", "owner", "tantieme-type", "house", "rental"})
     */
    private $valeur = 0;

    /**
     * @ORM\ManyToOne(targetEntity="TypeTantieme", inversedBy="tantiemes")
     * @Groups({"funds-apeal","tantieme", "home_co"})
     */
    private $typeTantieme;

    /**
     * @ORM\ManyToOne(targetEntity="HomeCo", inversedBy="tantiemes")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"tantieme", "tantieme-type"})
     */
    private $homeCo;

    /**
     * @ORM\ManyToOne(targetEntity=Rental::Class, inversedBy="tantiemes")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"funds-apeal", "tantieme", "tantieme-type"})
     */
    private $rental;

    /**
     * @ORM\ManyToOne(targetEntity=House::Class, inversedBy="tantiemes")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"funds-apeal", "tantieme", "tantieme-type"})
     */
    private $house;

    /**
     * @ORM\ManyToOne(targetEntity="Trustee", inversedBy="tantiemes")
     * @ORM\JoinColumn(name="trustee", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     * @Groups({"tantieme"})
     */
    private $trustee;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="tantiemes")
     * @ORM\JoinColumn(name="agency", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    private $agency;

    public function __construct()
    {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTrustee(): ?Trustee
    {
        return $this->trustee;
    }

    public function setTrustee(?Trustee $trustee): self
    {
        $this->trustee = $trustee;

        return $this;
    }
    

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getTrustee()->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getTrustee()->getAgency()->getNom()) . '/trustee' . '/' . $this->getTrustee()->getUuid() . '/' . 'tantieme/';
    }

    public function getValeur(): ?int
    {
        return $this->valeur;
    }

    public function setValeur(int $valeur): self
    {
        $this->valeur = $valeur;

        return $this;
    }

    public function getHomeCo(): ?HomeCo
    {
        return $this->homeCo;
    }

    public function setHomeCo(?HomeCo $homeCo): self
    {
        $this->homeCo = $homeCo;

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
     * @Groups({"tantieme", "house_co", "home_co"})               
     */
    public function getType(): ?string
    {
        return $this->typeTantieme->getLibelle();
    }

    public function getTypeTantieme(): ?TypeTantieme
    {
        return $this->typeTantieme;
    }

    public function setTypeTantieme(?TypeTantieme $typeTantieme): self
    {
        $this->typeTantieme = $typeTantieme;

        return $this;
    }

    /**
     * @Groups({"tantieme"})               
     */
    public function getCotation(): ?string
    {
        return $this->getValeur() / $this->getTypeTantieme()->getTotalTantiemes();
    }

    /**
     * Somme des valeurs des tantième du même type que le tantième courant
     * @Groups({"tantieme"})               
     */
    public function getTotal(): ?string
    {
        return $this->getTypeTantieme()->getTotalTantiemes();
    }

    /**
     * Somme des valeurs des tantième du même type que le tantième courant
     * @Groups({"tantieme"})               
     */
    public function getTotalReserve(): ?string
    {
        return $this->getTypeTantieme()->getTotalTantiemesReserve();
    }

    public function getRental(): ?Rental
    {
        return $this->rental;
    }

    public function setRental(?Rental $rental): self
    {
        $this->rental = $rental;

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
}
