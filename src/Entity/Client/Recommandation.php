<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Extra\Country;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\RecommandationRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=RecommandationRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\HasLifecycleCallbacks()
 */
class Recommandation
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    const TYPE = [
        "AGENCE" => "AGENCE",
        "PROPRIETAIRE" => "PROPRIETAIRE",
        "AMI" => "AMI"
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"recommandation"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"recommandation"})
     */
    private $type = Recommandation::TYPE["PROPRIETAIRE"];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"recommandation"})
     */
    private $nom;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"recommandation"})
     */
    private $initiateur;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"recommandation"})
     */
    private $contact;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"recommandation"})
     */
    private $email;

    /**
     * @ORM\ManyToOne(targetEntity=Country::class, inversedBy="recommandations")
     */
    private $country;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): self
    {
        $this->nom = $nom;

        return $this;
    }

    public function getInitiateur(): ?string
    {
        return $this->initiateur;
    }

    public function setInitiateur(?string $initiateur): self
    {
        $this->initiateur = $initiateur;

        return $this;
    }

    public function getContact(): ?string
    {
        return $this->contact;
    }

    public function setContact(?string $contact): self
    {
        $this->contact = $contact;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getCountry(): ?Country
    {
        return $this->country;
    }

    public function setCountry(?Country $country): self
    {
        $this->country = $country;

        return $this;
    }
}
