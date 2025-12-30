<?php

namespace App\Entity\Client;

use App\Entity\Admin\Agency;
use App\Repository\Client\ProcedureRepository;
use App\Traits\EntityTrait;
use App\Traits\UserObjectNoCodeTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Serializer\Annotation\Groups;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;

/**
 * @ORM\Entity(repositoryClass=ProcedureRepository::class)
 * @Gedmo\SoftDeleteable(fieldName="deletedAt", timeAware=false, hardDelete=true)
 * @ORM\Table(name="`procedure`")
 */
class Procedure
{
    use EntityTrait;
    use SoftDeleteableEntity;
    use UserObjectNoCodeTrait;
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity=Agency::class, inversedBy="procedures")
     * @Groups({"procedure"})
     */
    private $agency;


    /**
     * @ORM\OneToMany(targetEntity=OptionProcedure::class, mappedBy="procedures")
     * @Groups({"procedure","ticket"})
     */
    private $options;

    /**
     * @ORM\OneToMany(targetEntity=OptionProcess::class, mappedBy="process")
     * @Groups({"procedure","ticket"})
     */
    private $optionProcesses;

    /**
     * @ORM\OneToOne(targetEntity=Category::class, inversedBy="procedures", cascade={"persist", "remove"})
     * @Groups({"procedure","ticket"})
     */
    private $category;



  


    public function __construct()
    {
        $this->options = new ArrayCollection();
        $this->optionProcesses = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

 


    /**
     * @return Collection<int, OptionProcedure>
     */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    public function addOption(OptionProcedure $option): self
    {
        if (!$this->options->contains($option)) {
            $this->options[] = $option;
            $option->setProcedures($this);
        }

        return $this;
    }

    public function removeOption(OptionProcedure $option): self
    {
        if ($this->options->removeElement($option)) {
            // set the owning side to null (unless already changed)
            if ($option->getProcedures() === $this) {
                $option->setProcedures(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OptionProcess>
     */
    public function getOptionProcesses(): Collection
    {
        return $this->optionProcesses;
    }

    public function addOptionProcess(OptionProcess $optionProcess): self
    {
        if (!$this->optionProcesses->contains($optionProcess)) {
            $this->optionProcesses[] = $optionProcess;
            $optionProcess->setProcess($this);
        }

        return $this;
    }

    public function removeOptionProcess(OptionProcess $optionProcess): self
    {
        if ($this->optionProcesses->removeElement($optionProcess)) {
            // set the owning side to null (unless already changed)
            if ($optionProcess->getProcess() === $this) {
                $optionProcess->setProcess(null);
            }
        }

        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): self
    {
        $this->category = $category;

        return $this;
    }








}
