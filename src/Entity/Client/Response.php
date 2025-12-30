<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Traits\QrCodeTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Client\Reservation;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\ResponseRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=ResponseRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Response
{
    // use QrCodeTrait; 
    use EntityTrait;
    use FolderTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"response"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"response"})
     */
    private $statut;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"response"})
     */
    private $disponibilite;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"response"})
     */
    private $evaluation;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"response"})
     */
    private $bien;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"response"})
     */
    private $objet;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"response"})
     */
    private $description;

    /**
     * @ORM\ManyToOne(targetEntity=Reservation::class, inversedBy="responses")
     * @Groups({"response"})
     */
    private $besoin;

    /**
     * @ORM\ManyToOne(targetEntity=Reservation::class, inversedBy="responses")
     * @Groups({"response"})
     */
    private $reservation;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="responses")
     * @Groups({"response"})
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(?string $statut): self
    {
        $this->statut = $statut;

        return $this;
    }

    public function getDisponibilite(): ?string
    {
        return $this->disponibilite;
    }

    public function setDisponibilite(?string $disponibilite): self
    {
        $this->disponibilite = $disponibilite;

        return $this;
    }

    public function getEvaluation(): ?string
    {
        return $this->evaluation;
    }

    public function setEvaluation(?string $evaluation): self
    {
        $this->evaluation = $evaluation;

        return $this;
    }

    public function getBien(): ?string
    {
        return $this->bien;
    }

    public function setBien(?string $bien): self
    {
        $this->bien = $bien;

        return $this;
    }

    public function getObjet(): ?string
    {
        return $this->objet;
    }

    public function setObjet(?string $objet): self
    {
        $this->objet = $objet;

        return $this;
    }

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'response/';
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getBesoin(): ?Reservation
    {
        return $this->besoin;
    }

    public function setBesoin(?Reservation $besoin): self
    {
        $this->besoin = $besoin;

        return $this;
    }
    
    public function getReservation(): ?Reservation
    {
        return $this->reservation;
    }

    public function setReservation(?Reservation $reservation): self
    {
        $this->reservation = $reservation;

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
}

