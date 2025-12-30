<?php

namespace App\Entity\Trustee;

use App\Entity\Admin\User;
use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use App\Repository\Trustee\OptionFundsApealRepository;

/**
 * @ORM\Entity(repositoryClass=OptionFundsApealRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class OptionFundsApeal
{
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
     * @ORM\Column(type="string", length=255)
     * @Groups({"funds-apeal"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="float")
     * @Groups({"funds-apeal"})
     */
    private $montant = 0;

    /**
     * @ORM\ManyToOne(targetEntity=FundsApeal::class, inversedBy="optionFundsApeals")
     */
    private $fundsApeal;

    public function __construct()
    {
        //$this->trustees = new ArrayCollection();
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

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(float $montant): self
    {
        $this->montant = $montant;

        return $this;
    }

    public function getFundsApeal(): ?FundsApeal
    {
        return $this->fundsApeal;
    }

    public function setFundsApeal(?FundsApeal $fundsApeal): self
    {
        $this->fundsApeal = $fundsApeal;

        return $this;
    }

}
