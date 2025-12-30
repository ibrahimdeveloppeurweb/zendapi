<?php

namespace App\Entity\Client;

use App\Entity\Admin\User;
use App\Repository\Client\OptionTicketRepository;
use App\Traits\EntityTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=OptionTicketRepository::class)
 */
class OptionTicket
{
    use EntityTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;

    const ETAT = [
        "ATTENTE" =>  "ATTENTE",
        "MIGRER" =>  "MIGRER",
        "EN COURS" =>  "EN COURS",
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"optT","ticket"})
     */
    private $etat= OptionTicket::ETAT['ATTENTE'];

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"default","ticket"})
     */
    private $migrateAt;

    /**
      * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"default","ticket"})
     */
    private $oldMigrate;

    /**
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="optionTickets")
     */
    private $migrateBy;

    /**
     * @ORM\ManyToOne(targetEntity=EtapeTraitement::class, inversedBy="optionTickets")
     * @Groups({"optP", "ticket"})
     */
    private $etape;

    /**
     * @ORM\ManyToOne(targetEntity=Ticket::class, inversedBy="optionTicket")
     * @Groups({"optT"})
     */
    private $ticket;

  

   

   

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(?string $etat): self
    {
        $this->etat = $etat;

        return $this;
    }

    public function getMigrateAt(): ?\DateTimeInterface
    {
        return $this->migrateAt;
    }

    public function setMigrateAt(?\DateTimeInterface $migrateAt): self
    {
        $this->migrateAt = $migrateAt;

        return $this;
    }

    public function getOldMigrate(): ?\DateTimeInterface
    {
        return $this->oldMigrate;
    }

    public function setOldMigrate(?\DateTimeInterface $oldMigrate): self
    {
        $this->oldMigrate = $oldMigrate;

        return $this;
    }

    public function getMigrateBy(): ?User
    {
        return $this->migrateBy;
    }

    public function setMigrateBy(?User $migrateBy): self
    {
        $this->migrateBy = $migrateBy;

        return $this;
    }

    public function getEtape(): ?EtapeTraitement
    {
        return $this->etape;
    }

    public function setEtape(?EtapeTraitement $etape): self
    {
        $this->etape = $etape;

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
