<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Doctrine\Common\Collections\Collection;
use App\Repository\Client\BuildingRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=BuildingRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Building
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"building"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"building"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="integer")
     * @Groups({"building"})
     */
    private $niveau;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"building"})
     */
    private $superficie;

    /**
     * @ORM\OneToMany(targetEntity=Home::class, mappedBy="building")
     * @Groups({"building"})
     */
    private $homes;

    /**
     * @ORM\ManyToOne(targetEntity=Promotion::class, inversedBy="buildings")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"building"})
     */
    private $promotion;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="buildings")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    public function __construct()
    {
        $this->homes = new ArrayCollection();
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

    public function getNiveau(): ?int
    {
        return $this->niveau;
    }

    public function setNiveau(int $niveau): self
    {
        $this->niveau = $niveau;

        return $this;
    }

    public function getSuperficie(): ?int
    {
        return $this->superficie;
    }

    public function setSuperficie(int $superficie): self
    {
        $this->superficie = $superficie;

        return $this;
    }

    /**
     * @return Collection<int, Home>
     */
    public function getHomes(): Collection
    {
        return $this->homes;
    }

    public function addHome(Home $home): self
    {
        if (!$this->homes->contains($home)) {
            $this->homes[] = $home;
            $home->setBuilding($this);
        }

        return $this;
    }

    public function removeHome(Home $home): self
    {
        if ($this->homes->removeElement($home)) {
            // set the owning side to null (unless already changed)
            if ($home->getBuilding() === $this) {
                $home->setBuilding(null);
            }
        }

        return $this;
    }

    public function getPromotion(): ?Promotion
    {
        return $this->promotion;
    }

    public function setPromotion(?Promotion $promotion): self
    {
        $this->promotion = $promotion;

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
     * Nombre de maison
     * @Groups({"building"})
     */
    public function getNbrMaison(): int
    {
        return $this->etatMaison(null, 'COUNT');
    }

    /**
     * Valeur des maisons
     * @Groups({"building"})
     */
    public function getValeurMaison(): float
    {
        return $this->etatMaison(null, 'AMOUNT');
    }

    /**
     * Nombre de maisons disponibles
     * @Groups({"building"})
     */
    public function getNbrMaisonD(): int
    {
        return $this->etatMaison('DISPONIBLE', 'COUNT');
    }

    /**
     * Valeur des maisons disponibles
     * @Groups({"building"})
     */
    public function getValeurMaisonD(): float
    {
        return $this->etatMaison('DISPONIBLE', 'AMOUNT');
    }

    /**
     * Nombre de maison reservés
     * @Groups({"building"})
     */
    public function getNbrMaisonR(): int
    {
        return $this->etatMaison('RESERVE', 'COUNT');
    }

    /**
     * Valeur des homes reservés
     * @Groups({"building"})
     */
    public function getValeurMaisonR(): float
    {
        return $this->etatMaison('RESERVE', 'AMOUNT');
    }

    /**
     * Nombre de maison vendus
     * @Groups({"building"})
     */
    public function getNbrMaisonV(): int
    {
        return $this->etatMaison('VENDU', 'COUNT');
    }

    /**
     * Valeur des maisons vendus
     * @Groups({"building"})
     */
    public function getValeurMaisonV(): float
    {
        return $this->etatMaison('VENDU', 'AMOUNT');
    }

    /**
     * Pourcentage de l'état d'avancement
     * @Groups({"promotion"})
     */
    public function getPrcEtatA()
    {
        $nbr = 0;
        $total = 0;
        foreach ($this->homes as $home) {
            if ($home->getFolderCustomer()) {
                if ($home->getFolderCustomer()->getModalite() === FolderCustomer::MODALITE['AVANCEMENT'] && count($home->getFolderCustomer()->getAdvances()) > 0) {
                    $total += $home->getFolderCustomer()->getPrcEtatA();
                    $nbr++;
                }
            }
        }
        $prc = round($total / ($nbr === 0 ? 1 : $nbr));
        return $prc;
    }

    /**
     * Pourcentage de l'état d'avancement
     * @Groups({"promotion"})
     */
    public function getPrcEcheancier()
    {
        $nbr = 0;
        $total = 0;
        foreach ($this->homes as $home) {
            if ($home->getFolderCustomer()) {
                if ($home->getFolderCustomer()->getModalite() === FolderCustomer::MODALITE['ECHEANCE'] && count($home->getFolderCustomer()->getEcheances()) > 0) {
                    $total += $home->getFolderCustomer()->getPrcEcheancier();
                    $nbr++;
                }
            }
        }
        $prc = round($total / ($nbr === 0 ? 1 : $nbr));
        return $prc;
    }

    /**
     * Recupere le montant ou le nombre de maison en fonction des donnees
     * @param string|null $etat
     * @param string $type
     * @return float|integer
     */
    public function etatMaison(?string $etat, string $type)
    {
        $total = 0;
        foreach ($this->homes as $home) {
            if ($type === 'COUNT') {
                if ($etat !== null && $home->getEtat() === Home::ETAT[$etat]) {
                    $total += 1;
                } else if ($etat === null) {
                    $total += 1;
                }
            } elseif ($type === 'AMOUNT') {
                if ($etat !== null && $home->getEtat() === Home::ETAT[$etat]) {
                    $total += $home->getMontant();
                } else if ($etat === null) {
                    $total += $home->getMontant();
                }
            }
        }
        return $total;
    }
}
