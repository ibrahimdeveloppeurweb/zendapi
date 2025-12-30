<?php

namespace App\Entity\Client;

use App\Entity\Admin\Admin;
use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Repository\Client\HistoriqueRepository;
use App\Traits\FolderTrait;
use App\Traits\PhotoTrait;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=HistoriqueRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class Historique
{
    use PhotoTrait;
    use EntityTrait;
    use FolderTrait;
    use UserObjectTrait;    
    use SoftDeleteableEntity;

    const ABOUTIE = [
        'OUI' => 'OUI',
        'NON' => 'NON',
    ];
    const HORS = [
        'HORS_SERVICE' => 'HORS_SERVICE',
        'FERME' => 'FERME'
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"historique","ressource","ticket"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"historique","ressource","ticket"})
     */
    private $objet;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"historique","ressource","ticket"})
     */
    private $description;

    /**
     * @ORM\ManyToOne(targetEntity=Ressource::class, inversedBy="historiques")
     * @Groups({"historique"})
     */
    private $ressource;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="historiques")
     * @ORM\JoinColumn(nullable=false)
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Ticket::class, inversedBy="historiques")
     * @Groups({"historique"})
     */
    private $ticket;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"historique"})
     */
    private $aboutie;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"historique"})
     */
    private $horsService;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"historique","ressource","ticket"})
     */
    private $ferme;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getRessource(): ?Ressource
    {
        return $this->ressource;
    }

    public function setRessource(?Ressource $ressource): self
    {
        $this->ressource = $ressource;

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

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'ressource/';
    }

    public function getTicket(): ?Ticket
    {
        return $this->ticket;
    }

    public function setTicket(?Ticket $ticket): self
    {
        $this->ticket = $ticket;

        return $this;
    }

    public function getAboutie(): ?string
    {
        return $this->aboutie;
    }

    public function setAboutie(?string $aboutie): self
    {
        $this->aboutie = $aboutie;

        return $this;
    }

    public function getHorsService(): ?string
    {
        return $this->horsService;
    }

    public function setHorsService(?string $horsService): self
    {
        $this->horsService = $horsService;

        return $this;
    }

    public function getFerme(): ?string
    {
        return $this->ferme;
    }

    public function setFerme(?string $ferme): self
    {
        $this->ferme = $ferme;

        return $this;
    }


}
