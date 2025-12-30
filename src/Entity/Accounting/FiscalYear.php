<?php

namespace App\Entity\Accounting;

use App\Entity\Admin\Agency;
use App\Entity\Trustee\Trustee;
use App\Helpers\EntityHelper;
use App\Repository\Accounting\FiscalYearRepository;
use App\Traits\EntityStateTrait;
use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @ORM\Entity(repositoryClass=FiscalYearRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class FiscalYear
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectTrait;
    use EntityStateTrait;
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"fiscal"})
     */
    private $id;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"fiscal"})
     */
    private $mois;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"fiscal"})
     */
    private $dateD;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"fiscal"})
     */
    private $dateF;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"fiscal"})
     */
    private $status = EntityHelper::STATUS['OUVERT'];

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="fiscalYears")
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Trustee::class, inversedBy="fiscalYears")
     */
    private $trustee;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): self
    {
        $this->status = $status;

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

    public function getTrustee(): ?Trustee
    {
        return $this->trustee;
    }

    public function setTrustee(?Trustee $trustee): self
    {
        $this->trustee = $trustee;

        return $this;
    }

    public function getMois(): ?string
    {
        return $this->mois;
    }

    public function setMois(?string $mois): self
    {
        $this->mois = $mois;

        return $this;
    }

    public function getDateD(): ?\DateTimeInterface
    {
        return $this->dateD;
    }

    public function setDateD(?\DateTimeInterface $dateD): self
    {
        $this->dateD = $dateD;

        return $this;
    }

    public function getDateF(): ?\DateTimeInterface
    {
        return $this->dateF;
    }

    public function setDateF(?\DateTimeInterface $dateF): self
    {
        $this->dateF = $dateF;

        return $this;
    }

    /**
     * @Groups({"fiscal"})
     */
    public function getMonthInNumber() {
        return DateTime::createFromFormat("F", $this->getMois())->format("m");
    }
}
