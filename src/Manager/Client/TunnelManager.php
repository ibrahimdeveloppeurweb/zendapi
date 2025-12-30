<?php

namespace App\Manager\Client;

use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Etape;
use App\Entity\Client\Prospect;
use App\Entity\Client\Tunnel;
use App\Exception\ExceptionApi;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\TunnelRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\EtapeProspectionRepository;
use App\Repository\Client\ProspectRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class TunnelManager
{
    private $em;
    /** @var User $user */
    private $user;
    private $type;
    private $etapeRepository;
    private $tunnelRepository;
    private $prospectRepository;
    public function __construct(
        TypeVariable $type,
        EntityManagerInterface $em,
        TokenStorageInterface $tokenStorage,
        TunnelRepository $tunnelRepository,
        ProspectRepository $prospectRepository,
        EtapeProspectionRepository $etapeRepository
    ){
        $this->em = $em;
        $this->type = $type;
        $this->prospectRepository = $prospectRepository;
        $this->etapeRepository = $etapeRepository;
        $this->tunnelRepository = $tunnelRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    {
        $this->checkRequirements($data, $agency);
        $check = $this->tunnelRepository->findOneBy(['type' => $data->type, 'agency' => $agency]);
        $tunnel = $check ? $check : new Tunnel();
        $tunnel->setAgency($agency);
        $this->add($tunnel, $data);
        $this->em->flush();
        return $tunnel;
    }

    public function update($data, $uuid)
    {
        $tunnel = $this->tunnelRepository->findOneByUuid($uuid);
        if (!empty($data->removes)) {
            foreach ($data->removes as $item) {
                $etape = $this->etapeRepository->findOneByUuid($item->uuid);
                $prospects = $this->prospectRepository->findByEtape($etape->getLibelle());
                foreach ($prospects as $key => $prospect) {
                    $prospect->setArchiver(Prospect::ARCHIVER['OUI']);
                    $this->em->persist($prospect);
                }
                $tunnel->removeEtape($etape);
                $this->em->persist($tunnel);
            }
        }
        if (!empty($data->etapes)) {
            foreach ($data->etapes as $item) {
                $etape = $this->etapeRepository->findOneByUuid($item->etape);
                $tunnel->addEtape($etape);
                $this->em->persist($tunnel);
            }
        }
        $this->add($tunnel, $data);
        $this->em->flush();
        return $tunnel;
    }

    public function delete($tunnel)
    {
        $user = $this->user;
        if ($user->getAgency() === $tunnel->getCreateBy()->getAgency()) {
            $this->em->remove($tunnel);
        }else{
            throw new ExceptionApi("Vous n'avez pas les accès pour supprimer cette tunnel de prospection.",
                ['msg' => "Vous n'avez pas les accès pour supprimer cette tunnel de prospection."], Response::HTTP_FORBIDDEN);
        }
        return $tunnel;
    }

    public function add($tunnel, $data)
    {
        $tunnel->setType($data->type);
        foreach ($data->etapes as $key => $item) {
            $etape = $this->etapeRepository->findOneByUuid($item->etape);
            $etape->setDurer($item->dure);
            $etape->setActions($item->action);
            $this->em->persist($etape );

            $tunnel
                ->addEtape($etape)
            ;
            $this->em->persist($tunnel);
        }
        return $tunnel;
    }

    public function checkRequirements($data, Agency $agency)
    {
        $array = [];
        foreach ($data->etapes as $item) { $array[] = $item->etape; }
        $arr = array_count_values($array);
        foreach ($arr as $row) {
            if ($row > 1) {
                throw new ExceptionApi("Le tunnel ne peut pas avoir deux étapes identiques dans le processus.",
                    ['msg' => "Le tunnel ne peut pas avoir deux étapes identiques dans le processus."], Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
        
        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à ces données.",
                ["msg" => "Vous n'avez pas accès à ces données."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

}
