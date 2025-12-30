<?php

namespace App\Entity\Extra;

use App\Traits\EntityTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Traits\UserObjectNoCodeTrait;
use App\Repository\Extra\SettingTemplateRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=SettingTemplateRepository::class)
 */
class SettingTemplate
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"template"})
     */
    private $id;

    /**
     * @ORM\Column(type="text", length=65535, nullable=true)
     * @Groups({"template"})
     */
    private $avisEcheance;

    /**
     * @ORM\Column(type="text", length=65535, nullable=true)
     * @Groups({"template"})
     */
    private $contrat;

    /**
     * @ORM\Column(type="text", length=65535, nullable=true)
     * @Groups({"template"})
     */
    private $facture;

    /**
     * @ORM\Column(type="text", length=65535, nullable=true)
     * @Groups({"template"})
     */
    private $mandat;

    /**
     * @ORM\OneToOne(targetEntity=Setting::class, mappedBy="template", cascade={"persist", "remove"})
     */
    private $setting;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAvisEcheance(): ?string
    {
        return $this->avisEcheance;
    }

    public function setAvisEcheance(?string $avisEcheance): self
    {
        $this->avisEcheance = $avisEcheance;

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

    public function getFacture(): ?string
    {
        return $this->facture;
    }

    public function setFacture(?string $facture): self
    {
        $this->facture = $facture;

        return $this;
    }

    public function getMandat(): ?string
    {
        return $this->mandat;
    }

    public function setMandat(?string $mandat): self
    {
        $this->mandat = $mandat;

        return $this;
    }

    public function getSetting(): ?Setting
    {
        return $this->setting;
    }

    public function setSetting(?Setting $setting): self
    {
        // unset the owning side of the relation if necessary
        if ($setting === null && $this->setting !== null) {
            $this->setting->setTemplate(null);
        }

        // set the owning side of the relation if necessary
        if ($setting !== null && $setting->getTemplate() !== $this) {
            $setting->setTemplate($this);
        }

        $this->setting = $setting;

        return $this;
    }
}
