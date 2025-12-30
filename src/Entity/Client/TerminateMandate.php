<?php

namespace App\Entity\Client;

use App\Traits\PhotoTrait;
use App\Traits\QrCodeTrait;
use App\Traits\FolderTrait;
use App\Entity\Admin\Agency;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Traits\UserObjectValidateTrait;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Repository\Client\TerminateMandateRepository;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=TerminateMandateRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class TerminateMandate
{
    use PhotoTrait;
    use QrCodeTrait;
    use FolderTrait;
    use UserObjectTrait;
    use SoftDeleteableEntity;
    use UserObjectValidateTrait;
    const ETAT = [
        'INVALIDE' => 'INVALIDE',
        'VALIDE' => 'VALIDE',
    ];

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"terminateM"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"terminateM"})
     */
    private $etat = TerminateMandate::ETAT['INVALIDE'];

    /**
     * @ORM\Column(type="date")
     * @Groups({"terminateM"})
     */
    private $date;

    /**
     * @ORM\ManyToOne(targetEntity=Mandate::class, inversedBy="terminates")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"terminateM"})
     */
    private $mandate;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="terminateMandates")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"terminateM"})
     */
    private $agency;

    /**
     * @ORM\ManyToOne(targetEntity=Owner::class, inversedBy="terminate")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"terminateM"})
     */
    private $owner;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getMandate(): ?Mandate
    {
        return $this->mandate;
    }

    public function setMandate(?Mandate $mandate): self
    {
        $this->mandate = $mandate;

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

    public function getOwner(): ?Owner
    {
        return $this->owner;
    }

    public function setOwner(?Owner $owner): self
    {
        $this->owner = $owner;

        return $this;
    }

    /**
     * @Groups({"terminateM"})
     */
    public function getLibelle(): ?string
    {
        return "La résiliation du mandate N°" . $this->mandate->getCode();
    }

    public function getFolderPath(): string
    {
        return '';
    }
}
