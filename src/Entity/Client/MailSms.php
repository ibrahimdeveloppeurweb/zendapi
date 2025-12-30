<?php

namespace App\Entity\Client;

use App\Traits\EntityTrait;
use App\Entity\Admin\Agency;
use App\Traits\SearchableTrait;
use App\Traits\UserObjectTrait;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=mailSmsRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 */
class MailSms
{

    use EntityTrait;
    use UserObjectTrait;
    use SearchableTrait;
    use SoftDeleteableEntity;

    const ETAT = [
        'ENVOYE' => 'ENVOYE',
        'ATTENTE' => 'ATTENTE',
        'CORBEILLE' => 'CORBEILLE',
        'NON-ENVOYE' => 'NON-ENVOYE',
    ];
    
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"mailSms"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"mailSms"})
     */
    private $type;

    /**
     * @ORM\Column(type="array")
     * @Groups({"mailSms"})
     */
    private $destinataire;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"mailSms"})
     */
    private $objet;

    /**
     * @ORM\Column(type="text", length=65535)
     * @Groups({"mailSms"})
     */
    private $content;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"mailSms"})
     */
    private $etat = MailSms::ETAT['ATTENTE'];

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"mailSms"})
     */
    private $personalise;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="mailSms")
     */
    private $agency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getDestinataire(): ?array
    {
        return $this->destinataire;
    }

    public function setDestinataire(array $destinataire): self
    {
        $this->destinataire = $destinataire;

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

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(string $content): self
    {
        $this->content = $content;

        return $this;
    }

    /**
     * @Groups({"mailsms"})
     */
    function getSearchableTitle(): string
    {
        return $this->getObjet();
    }

    /**
     * @Groups({"mailsms"})
     */
    function getSearchableDetail(): string
    {
        return '';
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

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function setAgency(?Agency $agency): self
    {
        $this->agency = $agency;

        return $this;
    }

    public function getPersonalise(): ?string
    {
        return $this->personalise;
    }

    public function setPersonalise(string $personalise): self
    {
        $this->personalise = $personalise;

        return $this;
    }
}
