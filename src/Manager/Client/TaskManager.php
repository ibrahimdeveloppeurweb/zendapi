<?php

namespace App\Manager\Client;

use App\Entity\Client\Lot;
use App\Utils\TypeVariable;
use App\Entity\Client\Task;
use App\Entity\Client\Home;
use App\Entity\Admin\Agency;
use App\Entity\Client\TaskLink;
use App\Exception\ExceptionApi;
use App\Repository\Client\HomeRepository;
use App\Repository\Client\TaskLinkRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\TaskRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

class TaskManager
{
    private $em;
    /** @var User */
    private $user;
    private $homeRepository;
    private $taskRepository;
    private $taskLinkRepository;
    public function __construct(
        EntityManagerInterface $em,
        HomeRepository $homeRepository,
        TaskRepository $taskRepository,
        TaskLinkRepository $taskLinkRepository,
        TokenStorageInterface $tokenStorage
    ) {
        $this->em = $em;
        $this->homeRepository = $homeRepository;
        $this->taskRepository = $taskRepository;
        $this->taskLinkRepository = $taskLinkRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create(object $data, $homes, Agency $agency)
    {
        $this->checkRequirements($homes, $agency);
        $datas = $this->add($data, $homes, $agency);
        $this->heritage($data->options);
        $this->liaison($data->liaisons, $homes, $agency);
        return $datas;
    }

    public function update(object $data, $home, Agency $agency)
    {        
        $datas = $this->add($data, [$home], $agency);
        $this->heritage($data->options);
        $this->liaison($data->liaisons, [$home], $agency);
        return $datas;
    }

    public function add(object $data, $homes, Agency $agency)
    {
        $options = [];
        foreach ($homes as $value) {
            $home = $this->homeRepository->findOneByUuid($value);
            foreach ($data->options as $option) {
                $task = $this->taskRepository->findOneByUuid($option->id);                
                $task = $task ? $task : new Task();

                $task
                    ->setUuid($option->id)
                    ->setNumero($option->code)
                    ->setLibelle($option->title)
                    ->setQte(isset($option->quantity) ? $option->quantity : null)
                    ->setUnite(isset($option->unite) ? $option->unite : null)
                    ->setDateD(isset($option->start) ? new \DateTime($option->start) : null)
                    ->setDateF(isset($option->end) ? new \DateTime($option->end) : null)
                    ->setHome($home)
                    ->setAgency($agency);

                $this->em->persist($task);
                $this->em->flush();
                $options[] = $task;
            }
        }
        $datas['options'] = $options;
        return $datas;
    }

    public function delete($uuid)
    {
        /** @var Task $task */
        $task = $this->taskRepository->findOneByUuid($uuid);
        if (!$task) {
            throw new ExceptionApi('Cette tâche est introuvable');
        }
        $this->em->remove($task);
        $this->em->flush();
        return $task;
    }

    public function heritage($options)
    {
        foreach ($options as $option) {

            if (isset($option->parentId) && $option->parentId !== null) {
                $parent = $this->taskRepository->findOneByUuid($option->parentId);
                $fils = $this->taskRepository->findOneByUuid($option->id);

                if ($parent && $fils) {
                    $parent->addFils($fils);
                    $this->em->persist($parent);
                }
            }
            $this->em->flush();
        }
    }

    public function liaison($liaisons, $homes, Agency $agency) 
    {
        if (count($liaisons) > 0) {
            foreach ($homes as $value) {
                $home = $this->homeRepository->findOneByUuid($value);                
                foreach ($liaisons as $liaison) {
                    $uuid = $liaison->id;
                    $predecessorId = $liaison->predecessorId;
                    $successorId = $liaison->successorId;
                    $type = $liaison->type;
                    $liaison = $this->taskLinkRepository->findOneByUuid($liaison->id);
                    $liaison = $liaison ? $liaison : new TaskLink();

                    $from = $this->taskRepository->findOneByUuid($predecessorId);
                    $to = $this->taskRepository->findOneByUuid($successorId);

                    $liaison->setUuid($uuid)
                    ->setTaskFrom($from)
                    ->setTaskTo($to)
                    ->setType($type)
                    ->setHome($home)
                    ->setAgency($agency)
                    ;

                    $this->em->persist($liaison);
                    $this->em->flush();
                    $liaisons[] = $liaison;
                }
            }
        }
        
        $datas['options'] = $liaisons;        
        return $datas;

    }
    public function checkRequirements($homes, $agency)
    {
        if (count($homes) > 0) {
            foreach ($homes as $item) {
                $home = $this->homeRepository->findOneByUuid($item);                
                if (!$home) {
                    throw new ExceptionApi("Cette maison est introuvable.",
                        Response::HTTP_UNPROCESSABLE_ENTITY);
                }
            }
        }

        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous ne pouvez pas avoir accès aux données de ce utilisateur.",
                ["msg" => "Vous ne pouvez pas avoir accès aux données de ce utilisateur."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
