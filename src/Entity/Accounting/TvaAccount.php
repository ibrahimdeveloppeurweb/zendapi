<?php

namespace App\Entity\Accounting;

use App\Entity\Admin\Agency;
use App\Entity\Extra\Country;
use App\Helpers\EntityHelper;
use App\Repository\Accounting\TvaAccountRepository;
use App\Traits\EntityStateTrait;
use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @ORM\Entity(repositoryClass=TvaAccountRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class TvaAccount
{
    use EntityTrait;
    use EntityStateTrait;
    use SoftDeleteableEntity;
    use UserObjectTrait;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"tva"})
     */
    private $id;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"tva"})
     */
    private $taux;

    /**
     * @ORM\ManyToOne(targetEntity=Country::class, inversedBy="tvas")
     * @Groups({"tva"})
     */
    private $pays;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="tvas")
     */
    private $agency;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tva"})
     */
    private $libelle;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTaux(): ?float
    {
        return $this->taux;
    }

    public function setTaux(?float $taux): self
    {
        $this->taux = $taux;

        return $this;
    }

    public function getPays(): ?Country
    {
        return $this->pays;
    }

    public function setPays(?Country $pays): self
    {
        $this->pays = $pays;

        return $this;
    }

    /**
     * @Groups({"default"})
     */
    public function getIsDeletable(): bool {
        $trueOrFalse = false;
        $trueOrFalse =  $this->etat === EntityHelper::ETAT['ACTIF'] ? false : true ;
        return $trueOrFalse;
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

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(?string $libelle): self
    {
        $this->libelle = $libelle;

        return $this;
    }
}
