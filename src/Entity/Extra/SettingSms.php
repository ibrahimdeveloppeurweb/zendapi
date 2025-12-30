<?php

namespace App\Entity\Extra;

use App\Traits\EntityTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Extra\SettingSmsRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=SettingSmsRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class SettingSms
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"sms"})
     */
    private $id;

    /**
     * @ORM\Column(type="text", length=65535, nullable=true)
     * @Groups({"agency","sms"})
     */
    private $reversement;

    /**
     * @ORM\Column(type="text", length=65535, nullable=true)
     * @Groups({"agency","sms"})
     */
    private $paiement;

    /**
     * @ORM\Column(type="text", length=65535, nullable=true)
     * @Groups({"agency","sms"})
     */
    private $contrat;

    /**
     * @ORM\Column(type="text", length=65535, nullable=true)
     * @Groups({"agency","sms"})
     */
    private $ticket;

    /**
     * @ORM\Column(type="text", length=65535, nullable=true)
     * @Groups({"agency","sms"})
     */
    private $akwaba;

    /**
     * @ORM\Column(type="text", length=65535, nullable=true)
     * @Groups({"agency","sms"})
     */
    private $forgotPassword;

    /**
     * @ORM\Column(type="text", length=65535, nullable=true)
     * @Groups({"agency","sms"})
     */
    private $facture;

    /**
     * @ORM\Column(type="text", length=65535, nullable=true)
     * @Groups({"agency","sms"})
     */
    private $avis;

    /**
     * @ORM\Column(type="text", length=65535, nullable=true)
     * @Groups({"agency","sms"})
     */
    private $anniversaire;

    /**
     * @ORM\OneToOne(targetEntity=Setting::class, mappedBy="sms", cascade={"persist", "remove"})
     */
    private $setting;

    public function getId(): ?int
    {
        return $this->id;
    }


    public function getSetting(): ?Setting
    {
        return $this->setting;
    }

    public function setSetting(?Setting $setting): self
    {
        // unset the owning side of the relation if necessary
        if ($setting === null && $this->setting !== null) {
            $this->setting->setSms(null);
        }

        // set the owning side of the relation if necessary
        if ($setting !== null && $setting->getSms() !== $this) {
            $setting->setSms($this);
        }

        $this->setting = $setting;

        return $this;
    }

    public function getReversement(): ?string
    {
        return $this->reversement;
    }

    public function setReversement(?string $reversement): self
    {
        $this->reversement = $reversement;

        return $this;
    }

    public function getPaiement(): ?string
    {
        return $this->paiement;
    }

    public function setPaiement(?string $paiement): self
    {
        $this->paiement = $paiement;

        return $this;
    }

    public function getContrat(): ?string
    {
        return $this->contrat;
    }

    public function setContrat(?string $contrat): self
    {
        $this->contrat = $contrat;

        return $this;
    }

    public function getTicket(): ?string
    {
        return $this->ticket;
    }

    public function setTicket(?string $ticket): self
    {
        $this->ticket = $ticket;

        return $this;
    }

    public function getAkwaba(): ?string
    {
        return $this->akwaba;
    }

    public function setAkwaba(?string $akwaba): self
    {
        $this->akwaba = $akwaba;

        return $this;
    }

    public function getForgotPassword(): ?string
    {
        return $this->forgotPassword;
    }

    public function setForgotPassword(?string $forgotPassword): self
    {
        $this->forgotPassword = $forgotPassword;

        return $this;
    }

    public function getFacture(): ?string
    {
        return $this->facture;
    }

    public function setFacture(?string $facture): self
    {
        $this->facture = $facture;

        return $this;
    }

    public function getAvis(): ?string
    {
        return $this->avis;
    }

    public function setAvis(?string $avis): self
    {
        $this->avis = $avis;

        return $this;
    }

    public function getAnniversaire(): ?string
    {
        return $this->anniversaire;
    }

    public function setAnniversaire(?string $anniversaire): self
    {
        $this->anniversaire = $anniversaire;

        return $this;
    }
}
