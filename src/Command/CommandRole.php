<?php

namespace App\Command;

use App\Entity\Extra\Role;
use App\Entity\Admin\Path;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\PathRepository;
use App\Repository\Extra\RoleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CommandRole extends Command
{
    private $em;
    private $route;
    private $userRepository;
    private $roleRepository;
    private $pathRepository;
    protected static $defaultName = 'z:g:role';
    public function __construct(
        RouterInterface $route,
        EntityManagerInterface $em,
        UserRepository $userRepository,
        RoleRepository $roleRepository,
        PathRepository $pathRepository
    ) {
        parent::__construct();
        $this->em = $em;
        $this->route = $route;
        $this->userRepository = $userRepository;
        $this->roleRepository = $roleRepository;
        $this->pathRepository = $pathRepository;
    }

    protected function configure(): void
    {
        // ...
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $paths = $this->pathRepository->findAll();
        $users = $this->userRepository->findAll();
        $role = new Role();
        $role 
            ->setIsAdmin(true)
            ->setNom('Super Admin Manager');
        $this->em->persist($role);
        foreach ($paths as $item) {
            $role->addPath($item);
            $this->em->persist($item);
        }
        foreach ($users as $item) {
            $item->addDroit($role);
            $this->em->persist($item);
        }
        $this->em->flush();
        $output->writeln("La regulation des roles s'est déroulé avec succès.");
        return Command::SUCCESS;
    }

    protected function executeL(InputInterface $input, OutputInterface $output): int
    {
        $roles = $this->roleRepository->findLikeNom();
        foreach ($roles as $item) {
            $item->setIsAdmin(true);
            $this->em->persist($item);
        }
        $this->em->flush();
        $output->writeln("La regulation des roles s'est déroulé avec succès.");
        return Command::SUCCESS;
    }
}
