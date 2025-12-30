<?php

namespace App\Entity\Extra;

use App\Entity\Client\Prospect;
use App\Entity\Client\Reservation;
use App\Traits\EntityTrait;
use App\Annotation\Searchable;
use App\Traits\SearchableTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\Recommandation;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use App\Repository\Extra\CountryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=CountryRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Country
{
    use EntityTrait;
    use SearchableTrait;
    use UserObjectNoCodeTrait;
    use SoftDeleteableEntity;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"agency","bill"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"country","agency","bill", "recommandation","city","prospect","common", "neighborhood"})
     * @Searchable()
     */
    private $nom;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"country","agency","bill","reservation"})
     */
    private $etat = false;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"country","bill", "recommandation"})
     * @Searchable()
     */
    private $indicatif;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"country","agency","bill"})
     */
    private $capital;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"country"})
     */
    private $monnaieCode;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"country"})
     */
    private $monnaieNom;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"country"})
     */
    private $isoCode2;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"country", "agency"})
     */
    private $isoCode3;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $isoNumber;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $ltd;
    
    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"country"})
     */
    private $mask;
    
    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Extra\Setting", mappedBy="country", cascade={"remove"})
     */
    private $settings;

    /**
     * @ORM\OneToMany(targetEntity=Recommandation::class, mappedBy="country")
     */
    private $recommandations;

    /**
     * @ORM\OneToMany(targetEntity=City::class, mappedBy="country")
     * 
     */
    private $cities;

    /**
     * @ORM\OneToMany(targetEntity=Reservation::class, mappedBy="country")
     */
    private $reservations;
    
    /**
     * @ORM\OneToMany(targetEntity=Prospect::class, mappedBy="country")
     */
    private $prospect;


    public function __construct()
    {
        $this->settings = new ArrayCollection();
        $this->recommandations = new ArrayCollection();
        $this->cities = new ArrayCollection();
        $this->reservations = new ArrayCollection();
        $this->prospect = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom()
    {
        return $this->nom;
    }

    public function setNom(string $nom): self
    {
        $this->nom = $nom;

        return $this;
    }

    public function getEtat()
    {
        return $this->etat;
    }

    public function setEtat(bool $etat): self
    {
        $this->etat = $etat;

        return $this;
    }

    public function getIndicatif()
    {
        return $this->indicatif;
    }

    public function setIndicatif(?string $indicatif): self
    {
        $this->indicatif = $indicatif;

        return $this;
    }

    public function getCapital()
    {
        return $this->capital;
    }

    public function setCapital(?string $capital): self
    {
        $this->capital = $capital;

        return $this;
    }

    public function getMonnaieCode()
    {
        return $this->monnaieCode;
    }

    public function setMonnaieCode(?string $monnaieCode): self
    {
        $this->monnaieCode = $monnaieCode;

        return $this;
    }

    public function getMonnaieNom()
    {
        return $this->monnaieNom;
    }

    public function setMonnaieNom(?string $monnaieNom): self
    {
        $this->monnaieNom = $monnaieNom;

        return $this;
    }

    public function getIsoCode2()
    {
        return strtolower($this->isoCode2);
    }

    public function setisoCode2(?string $isoCode2): self
    {
        $this->isoCode2 = $isoCode2;

        return $this;
    }

    public function getIsoCode3()
    {
        return $this->isoCode3;
    }

    public function setisoCode3(?string $isoCode3): self
    {
        $this->isoCode3 = $isoCode3;

        return $this;
    }

    public function getIsoNumber()
    {
        return $this->isoNumber;
    }

    public function setIsoNumber(?string $isoNumber): self
    {
        $this->isoNumber = $isoNumber;

        return $this;
    }
    

    public function getLtd()
    {
        return $this->ltd;
    }
    
    public function setLtd(?string $ltd): self
    {
        $this->ltd = $ltd;

        return $this;
    }

    public function getMask(): ?string
    {
        return $this->mask;
    }

    public function setMask(?string $mask): self
    {
        $this->mask = $mask;
        return $this;
    }

    /**
     * @return Collection|Setting[]
     */
    public function getSettings()
    {
        return $this->settings;
    }

    public function addSetting(Setting $setting): self
    {
        if (!$this->settings->contains($setting)) {
            $this->settings[] = $setting;
            $setting->setCountry($this);
        }

        return $this;
    }

    public function removeSetting(Setting $setting): self
    {
        if ($this->settings->contains($setting)) {
            $this->settings->removeElement($setting);
            // set the owning side to null (unless already changed)
            if ($setting->getCountry() === $this) {
                $setting->setCountry($this);
            }
        }

        return $this;
    }

    /**
     * @Groups({"country", "agency", "setting"})
     */
    function getSearchableTitle(): string
    {
        return $this->nom;
    }

    /**
     * @Groups({"country", "agency", "setting"})
     */
    function getSearchableDetail(): string
    {
        return $this->monnaieCode . ' ' . $this->capital;
    }

    /**
     * @return Collection<int, Recommandation>
     */
    public function getRecommandations(): Collection
    {
        return $this->recommandations;
    }

    public function addRecommandation(Recommandation $recommandation): self
    {
        if (!$this->recommandations->contains($recommandation)) {
            $this->recommandations[] = $recommandation;
            $recommandation->setCountry($this);
        }

        return $this;
    }

    public function removeRecommandation(Recommandation $recommandation): self
    {
        if ($this->recommandations->removeElement($recommandation)) {
            // set the owning side to null (unless already changed)
            if ($recommandation->getCountry() === $this) {
                $recommandation->setCountry(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, City>
     */
    public function getCities(): Collection
    {
        return $this->cities;
    }

    public function addCity(City $city): self
    {
        if (!$this->cities->contains($city)) {
            $this->cities[] = $city;
            $city->setCountry($this);
        }

        return $this;
    }

    public function removeCity(City $city): self
    {
        if ($this->cities->removeElement($city)) {
            // set the owning side to null (unless already changed)
            if ($city->getCountry() === $this) {
                $city->setCountry(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Reservation>
     */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(Reservation $reservation): self
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations[] = $reservation;
            $reservation->setCountry($this);
        }

        return $this;
    }

    public function removeReservation(Reservation $reservation): self
    {
        if ($this->reservations->removeElement($reservation)) {
            // set the owning side to null (unless already changed)
            if ($reservation->getCountry() === $this) {
                $reservation->setCountry(null);
            }
        }

        return $this;
    }


    /**
     * @return Collection<int, Prospect>
     */
    public function getProspect(): Collection
    {
        return $this->prospect;
    }

    public function addProspect(Prospect $prospect): self
    {
        if (!$this->prospect->contains($prospect)) {
            $this->prospect[] = $prospect;
            $prospect->setCountry($this);
        }

        return $this;
    }

    public function removeProspect(Prospect $prospect): self
    {
        if ($this->prospect->removeElement($prospect)) {
            // set the owning side to null (unless already changed)
            if ($prospect->getCountry() === $this) {
                $prospect->setCountry(null);
            }
        }

        return $this;
    }
}
