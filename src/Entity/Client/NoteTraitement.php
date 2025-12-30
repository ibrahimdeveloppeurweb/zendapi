<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Repository\Client\NoteTraitementRepository;
use App\Traits\EntityTrait;
use App\Traits\FolderTrait;
use App\Traits\PhotoTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=NoteTraitementRepository::class)
 */
class NoteTraitement
{
    use PhotoTrait;
    use EntityTrait;
    use FolderTrait;
    use UserObjectTrait;    
    use SoftDeleteableEntity;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     *  @Groups({"note","ticket"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     *  @Groups({"note","ticket"})
     */
    private $objet;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     *  @Groups({"note","ticket"})
     */
    private $description;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="noteTraitements")
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Ticket::class, inversedBy="noteTraitements")
     */
    private $ticket;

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

    public function getFolderPath(): string
    {
        return 'uploads/' . $this->getAgency()->getUuid() . '_' . str_replace(' ', '', $this->getAgency()->getNom()) . '/' . 'ressource/';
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

    public function getTicket(): ?Ticket
    {
        return $this->ticket;
    }

    public function setTicket(?Ticket $ticket): self
    {
        $this->ticket = $ticket;

        return $this;
    }
}
