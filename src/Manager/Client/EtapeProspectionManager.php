<?php

namespace App\Manager\Client;

use App\Controller\Client\EtapeController;
use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Etape;
use App\Exception\ExceptionApi;
use App\Manager\Extra\UploaderManager;
use App\Entity\Client\EtapeProspection;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\EtapeRepository;
use App\Repository\Client\CustomerRepository;
use App\Repository\Client\EtapeProspectionRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\ProspectRepository;
use App\Repository\Client\TenantRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class EtapeProspectionManager
{
    private $em;
    /** @var User $user */
    private $user;
    private $type;
    private $prospectRepository;
    private $etapeRepository;
    public function __construct(
        TypeVariable $type,
        EntityManagerInterface $em,
        TokenStorageInterface $tokenStorage,
        ProspectRepository $prospectRepository,
        EtapeProspectionRepository $etapeRepository
    ){
        $this->em = $em;
        $this->type = $type;
        $this->etapeRepository = $etapeRepository;
        $this->prospectRepository = $prospectRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    {
        $this->checkRequirements($data, $agency);
        $etape = new EtapeProspection();
        $etape
            ->setAgency($agency)
        ;
        $this->add($etape, $data);
        $this->em->flush();
        return $etape;
    }

    public function update($data, $uuid)
    {
        $etape = $this->etapeRepository->findOneByUuid($uuid);
        $prospects = $this->prospectRepository->findByEtape($etape->getLibelle());
        foreach ($prospects as $key => $prospect) {
            $prospect->setEtape($data->libelle);
            $this->em->persist($prospect);
        }
        $etape->hydrate([$data]);
        $this->em->persist($etape);
        $this->em->flush();
        return $etape;
    }

    public function delete($etape)
    {
        $user = $this->user;
        if ($user->getAgency() === $etape->getCreateBy()->getAgency()) {
            $this->em->remove($etape);
        }else{
            throw new ExceptionApi("Vous n'avez pas les accès pour supprimer cette etape de prospection.",
                ['msg' => "Vous n'avez pas les accès pour supprimer cette etape de prospection."], Response::HTTP_FORBIDDEN);
        }
        return $etape;
    }

    public function add($etape, $data)
    {
        $etape
            ->setLibelle($data->libelle)
        ;
        $this->em->persist($etape);
        return $etape;
    }

    public function checkRequirements($data, Agency $agency, ?EtapeProspection $Etape = null)
    {
        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à ces données.",
                ["msg" => "Vous n'avez pas accès à ces données."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

}
