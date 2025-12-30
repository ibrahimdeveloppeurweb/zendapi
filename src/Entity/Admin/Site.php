<?php

namespace App\Entity\Admin;

use App\Traits\EntityTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Admin\SiteRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=SiteRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Site
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"site","agency"})
     */
    private $firstColor;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"site","agency"})
     */
    private $secondColor;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Admin\Agency", inversedBy="site")
     * @ORM\JoinColumn(nullable=true)    
     */
    private $agency;

    /**
     * @ORM\OneToMany(targetEntity=Partenaire::class, mappedBy="site")
     * @Groups({"site","agency"})
     */
    private $partenaires;

    /**
     * @ORM\OneToOne(targetEntity=ServiceClient::class, mappedBy="site", cascade={"persist", "remove"})
     * @Groups({"site","agency"})
     */
    private $serviceClient;

    /**
     * @ORM\OneToOne(targetEntity=PiedPage::class, mappedBy="site", cascade={"persist", "remove"})
     * @Groups({"site","agency"})
     */
    private $piedPage;

    /**
     * @ORM\OneToOne(targetEntity=logo::class, mappedBy="site", cascade={"persist", "remove"})
     * @Groups({"site","agency"})
     */
    private $logo;

    /**
     * @ORM\OneToOne(targetEntity=Background::class, mappedBy="site", cascade={"persist", "remove"})
     */
    private $background;

    /**
     * @ORM\OneToMany(targetEntity=Mission::class, mappedBy="site")
     */
    private $missions;

    /**
     * @ORM\OneToOne(targetEntity=User::class, inversedBy="site", cascade={"persist", "remove"})
     */
    private $chef;

    public function __construct()
    {
        $this->partenaires = new ArrayCollection();
        $this->missions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFirstColor(): ?string
    {
        return $this->firstColor;
    }

    public function setFirstColor(?string $firstColor): self
    {
        $this->firstColor = $firstColor;

        return $this;
    }

    public function getSecondColor(): ?string
    {
        return $this->secondColor;
    }

    public function setSecondColor(?string $secondColor): self
    {
        $this->secondColor = $secondColor;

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
     * @return Collection<int, Partenaire>
     */
    public function getPartenaires(): Collection
    {
        return $this->partenaires;
    }

    public function addPartenaire(Partenaire $partenaire): self
    {
        if (!$this->partenaires->contains($partenaire)) {
            $this->partenaires[] = $partenaire;
            $partenaire->setSite($this);
        }

        return $this;
    }

    public function removePartenaire(Partenaire $partenaire): self
    {
        if ($this->partenaires->removeElement($partenaire)) {
            // set the owning side to null (unless already changed)
            if ($partenaire->getSite() === $this) {
                $partenaire->setSite(null);
            }
        }

        return $this;
    }

    public function getServiceClient(): ?ServiceClient
    {
        return $this->serviceClient;
    }

    public function setServiceClient(?ServiceClient $serviceClient): self
    {
        // unset the owning side of the relation if necessary
        if ($serviceClient === null && $this->serviceClient !== null) {
            $this->serviceClient->setSite(null);
        }

        // set the owning side of the relation if necessary
        if ($serviceClient !== null && $serviceClient->getSite() !== $this) {
            $serviceClient->setSite($this);
        }

        $this->serviceClient = $serviceClient;

        return $this;
    }

    public function getPiedPage(): ?PiedPage
    {
        return $this->piedPage;
    }

    public function setPiedPage(PiedPage $piedPage): self
    {
        // set the owning side of the relation if necessary
        if ($piedPage->getSite() !== $this) {
            $piedPage->setSite($this);
        }

        $this->piedPage = $piedPage;

        return $this;
    }

    public function getLogo(): ?logo
    {
        return $this->logo;
    }

    public function setLogo(logo $logo): self
    {
        // set the owning side of the relation if necessary
        if ($logo->getSite() !== $this) {
            $logo->setSite($this);
        }

        $this->logo = $logo;

        return $this;
    }

    public function getBackground(): ?Background
    {
        return $this->background;
    }

    public function setBackground(Background $background): self
    {
        // set the owning side of the relation if necessary
        if ($background->getSite() !== $this) {
            $background->setSite($this);
        }

        $this->background = $background;

        return $this;
    }

    /**
     * @return Collection<int, Mission>
     */
    public function getMissions(): Collection
    {
        return $this->missions;
    }

    public function addMission(Mission $mission): self
    {
        if (!$this->missions->contains($mission)) {
            $this->missions[] = $mission;
            $mission->setSite($this);
        }

        return $this;
    }

    public function removeMission(Mission $mission): self
    {
        if ($this->missions->removeElement($mission)) {
            // set the owning side to null (unless already changed)
            if ($mission->getSite() === $this) {
                $mission->setSite(null);
            }
        }

        return $this;
    }

    public function getChef(): ?User
    {
        return $this->chef;
    }

    public function setChef(?User $chef): self
    {
        $this->chef = $chef;

        return $this;
    }
}
