<?php

namespace App\Manager\Client;

use App\Entity\Client\Chat;
use App\Entity\Client\Historique;
use App\Entity\Client\NoteTraitement;
use App\Entity\Client\OptionTicket;
use App\Entity\Client\Ticket;
use App\Exception\ExceptionApi;
use App\Manager\Extra\UploaderManager;
use App\Repository\Admin\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Admin\ServiceRepository;
use App\Repository\Client\RentalRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\TicketRepository;
use App\Repository\Client\CategoryRepository;
use App\Repository\Client\CustomerRepository;
use App\Repository\Client\EtapeTraitementRepository;
use App\Repository\Client\OptionTicketRepository;
use App\Repository\Client\RessourceRepository;
use App\Repository\Extra\FileRepository;
use App\Utils\TypeVariable;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class TicketManager
{
    private $em;
    /** @var User */
    private $user;
    private $token;
    private $userRepository;
    private $ownerRepository;
    private $houseRepository;
    private $rentalRepository;
    private $ticketRepository;
    private $tenantRepository;
    private $sericeRepository;
    private $customerRepository;
    private $categoryRepository;
    private $ressourceRepository;
    private $fileRepository;
    private $uploaderManager;
    private $constructionManager;
    private $etapeRepository;
    public function __construct(
        EntityManagerInterface $em,
        UserRepository $userRepository,
        OwnerRepository $ownerRepository,
        HouseRepository $houseRepository,
        RentalRepository $rentalRepository,
        TicketRepository $ticketRepository,
        TenantRepository $tenantRepository,
        TokenStorageInterface $tokenStorage,
        ServiceRepository $serviceRepository,
        CustomerRepository $customerRepository,
        CategoryRepository $categoryRepository,
        RessourceRepository $ressourceRepository,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        ConstructionManager $constructionManager,
        OptionTicketRepository $etapeRepository
    ) {
        $this->em = $em;
        $this->token = $tokenStorage;
        $this->userRepository = $userRepository;
        $this->houseRepository = $houseRepository;
        $this->ownerRepository = $ownerRepository;
        $this->rentalRepository = $rentalRepository;
        $this->ticketRepository = $ticketRepository;
        $this->tenantRepository = $tenantRepository;
        $this->sericeRepository = $serviceRepository;
        $this->customerRepository = $customerRepository;
        $this->categoryRepository = $categoryRepository;
        $this->ressourceRepository = $ressourceRepository;
        $this->fileRepository = $fileRepository;
        $this->uploaderManager = $uploaderManager;
        $this->constructionManager =$constructionManager;
        $this->etapeRepository =$etapeRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    {
      
        $ticket =  new Ticket();
        $emitter = null;
        if ($data->type == Ticket::TYPE['CLIENT']) {
            $emitter = $this->customerRepository->findOneByUuid($data->emitter);
            $ticket->setCustomer($emitter);
        } elseif ($data->type == Ticket::TYPE['LOCATAIRE']) {
            $emitter = $this->tenantRepository->findOneByUuid($data->emitter);
            $ticket->setTenant($emitter);
        } elseif ($data->type == Ticket::TYPE['PROPRIETAIRE']) {
            $emitter = $this->ownerRepository->findOneByUuid($data->emitter);
            $ticket->setOwner($emitter);
        } elseif ($data->type == Ticket::TYPE['AUTRES']) {
            $ticket->setPlaignant($data->emitter);
        }
        if ($data->concerne == "HOUSE") {
            $house = $this->houseRepository->findOneByUuid($data->house);
            $ticket->setHouse($house);
        }if ($data->concerne == "RENTAL") {
            $house = $this->houseRepository->findOneByUuid($data->house);
            $ticket->setHouse($house);
            $rental = $this->rentalRepository->findOneByUuid($data->rental);
            $ticket->setRental($rental);
        }if ($data->concerne == "RESSOURCE") {
            $house = $this->houseRepository->findOneByUuid($data->house);
            $ticket->setHouse($house);
            $rental = $this->rentalRepository->findOneByUuid($data->rental);
            $ticket->setRental($rental);
            $ressource = $this->ressourceRepository->findOneByUuid($data->ressource);
            $ticket->setRessource($ressource);
        }
       
        $user = $this->userRepository->findOneById($data->user);
        $service = $this->sericeRepository->findOneByUuid($data->service);
        $category = $this->categoryRepository->findOneByUuid($data->category);
        $userTwo = $this->userRepository->findOneById($this->getUser());
    
        $this->checkRequirements($data, $agency);
       
        $ticket
            ->setAgency($agency)
            ->setService($service)
            ->setCategory($category)
            ->setQualifier("OUI")
            ->setEtat(Ticket::ETAT['EN COURS'])
            ->setUser($user)
            ->setQualifiedAt(new \DateTime('now'))
            ->setQualifieBy($userTwo);
          
        $this->add($data, $ticket);
       
        $tickerChat = new Chat();
        $tickerChat
            ->setAgency($agency)
            ->setDate(isset($data->date) ? new \DateTime($data->date) : null)
            ->setMessage($data->description)
            ->setUser($emitter->getUser())
            ->setIsFirst(true);
        ;
   

        $process  = $category->getProcedures();
        if (!$process) {
            throw new ExceptionApi(
                "Aucun processus de traitement n'a été défini pour cette categorie de plainte.",
                ['msg' => "Aucun processus de traitement n'a été défini pour cette categorie de plainte."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
      
        $array = $process->getOptionProcesses();
        
        foreach ($array as $key => $item) {
            $opt = new OptionTicket();
            $opt
                ->setEtape($item->getEtape())
                ->setTicket($ticket);

            $this->em->persist($opt);
            if ($key == 0) {
                $opt->setOldMigrate(new \DateTime('now'));
                $ticket->setEtape($opt);
            }
        }
        $this->em->persist($tickerChat);
        $ticket->addChat($tickerChat);
    
        $ticket->setTopicUri(Ticket::TOPIC_URI);
        $this->em->persist($ticket);

        if (isset($data->intervention) && !empty($data->intervention) && $data->intervention == "OUI") {
            $this->constructionManager->create($data, $agency,$ticket);
        }
      
        $this->em->flush();
        return $ticket;
    }
    
    public function add($data, $ticket)
    {
        $ticket
            ->setDate(isset($data->date) ? new \DateTime($data->date) : null)
            ->setType($data->type)
            ->setUrgence($data->urgence)
            ->setObjet($data->objet)
            ->setDescription($data->description)
            ->setConcerne($data->concerne)
            ->setFolderUuid($data->folderUuid);
            if (isset($data->bien)) {
                $ticket->setBien($data->bien);
            }
    }

    public function update($data, $ticket, $agency)
    {
        /** @var Ticket $ticket */
        $ticket = $this->ticketRepository->findOneByUuid($ticket);
        $emitter = null;
        if ($data->type == Ticket::TYPE['CLIENT']) {
            $emitter = $this->customerRepository->findOneByUuid($data->emitter);
            $ticket->setCustomer($emitter);
        } elseif ($data->type == Ticket::TYPE['LOCATAIRE']) {
            $emitter = $this->tenantRepository->findOneByUuid($data->emitter);
            $ticket->setTenant($emitter);
        } elseif ($data->type == Ticket::TYPE['PROPRIETAIRE']) {
            $emitter = $this->ownerRepository->findOneByUuid($data->emitter);
            $ticket->setOwner($emitter);
        } elseif ($data->type == Ticket::TYPE['AUTRES']) {
            $ticket->setPlaignant($data->emitter);
        }
        if ($data->concerne == "HOUSE") {
            $house = $this->houseRepository->findOneByUuid($data->house);
            $ticket->setHouse($house);
        }if ($data->concerne == "RENTAL") {
            $house = $this->houseRepository->findOneByUuid($data->house);
            $ticket->setHouse($house);
            $rental = $this->rentalRepository->findOneByUuid($data->rental);
            $ticket->setRental($rental);
        }if ($data->concerne == "RESSOURCE") {
            $house = $this->houseRepository->findOneByUuid($data->house);
            $ticket->setHouse($house);
            $rental = $this->rentalRepository->findOneByUuid($data->rental);
            $ticket->setRental($rental);
            $ressource = $this->ressourceRepository->findOneByUuid($data->ressource);
            $ticket->setRessource($ressource);
        }
        $user = $this->userRepository->findOneById($data->user);
        $service = $this->sericeRepository->findOneByUuid($data->service);
        $category = $this->categoryRepository->findOneByUuid($data->category);
        $this->checkRequirements($data, $agency);
        $ticket
            ->setAgency($agency)
            ->setService($service)
            ->setCategory($category)
            ->setQualifier("OUI")
            ->setUser($user);
            $this->add($data, $ticket);
    
        $ticket->setTopicUri(Ticket::TOPIC_URI);

        $process  = $category->getProcedures();
        if (!$process) {
            throw new ExceptionApi(
                "Aucun processus de traitement n'a été défini pour cette categorie de plainte.",
                ['msg' => "Aucun processus de traitement n'a été défini pour cette categorie de plainte."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $array = $process->getOptionProcesses();
        foreach ($array as $key => $item) {
            $opt = new OptionTicket();
            $opt
                ->setEtape($item->getEtape())
                ->setTicket($ticket);

            $this->em->persist($opt);
            if ($key == 0) {
                $opt->setOldMigrate(new \DateTime('now'));
                $ticket->setEtape($opt);
            }
        }
        $this->em->persist($ticket);
        $this->em->flush();

        return $ticket;
    }

    public function qualification($data, $agency)
    {
        /** @var Ticket $ticket */
        $ticket = $this->ticketRepository->findOneByUuid($data->ticket);
        $emitter = null;
        if ($data->type == Ticket::TYPE['CLIENT']) {
            $emitter = $this->customerRepository->findOneByUuid($data->emitter);
            $ticket->setCustomer($emitter);
        } elseif ($data->type == Ticket::TYPE['LOCATAIRE']) {
            $emitter = $this->tenantRepository->findOneByUuid($data->emitter);
            $ticket->setTenant($emitter);
        } elseif ($data->type == Ticket::TYPE['PROPRIETAIRE']) {
            $emitter = $this->ownerRepository->findOneByUuid($data->emitter);
            $ticket->setOwner($emitter);
        } elseif ($data->type == Ticket::TYPE['AUTRES']) {
            $ticket->setPlaignant($data->emitter);
        }
        if ($data->concerne == "HOUSE") {
            $house = $this->houseRepository->findOneByUuid($data->house);
            $ticket->setHouse($house);
        }if ($data->concerne == "RENTAL") {
            $house = $this->houseRepository->findOneByUuid($data->house);
            $ticket->setHouse($house);
            $rental = $this->rentalRepository->findOneByUuid($data->rental);
            $ticket->setRental($rental);
        }if ($data->concerne == "RESSOURCE") {
            $house = $this->houseRepository->findOneByUuid($data->house);
            $ticket->setHouse($house);
            $rental = $this->rentalRepository->findOneByUuid($data->rental);
            $ticket->setRental($rental);
            $ressource = $this->ressourceRepository->findOneByUuid($data->ressource);
            $ticket->setRessource($ressource);
        }
        $user = $this->userRepository->findOneById($data->user);
        $userTwo = $this->userRepository->findOneById($this->getUser());

        $service = $this->sericeRepository->findOneByUuid($data->service);
        $category = $this->categoryRepository->findOneByUuid($data->category);
        $this->checkRequirements($data, $agency);
        $ticket
            ->setAgency($agency)
            ->setService($service)
            ->setCategory($category)
            ->setQualifier("OUI")
            ->setEtat(Ticket::ETAT['EN COURS'])
            ->setUser($user)
            ->setDate(isset($data->date) ? new \DateTime($data->date) : null)
            ->setType($data->type)
            ->setUrgence($data->urgence)
            ->setQualifiedAt(new \DateTime('now'))
            ->setQualifieBy($userTwo);


            $process  = $category->getProcedures();
            if (!$process) {
                throw new ExceptionApi(
                    "Aucun processus de traitement n'a été défini pour cette categorie de plainte.",
                    ['msg' => "Aucun processus de traitement n'a été défini pour cette categorie de plainte."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            $array = $process->getOptionProcesses();
            foreach ($array as $key => $item) {
                $opt = new OptionTicket();
                $opt
                    ->setEtape($item->getEtape())
                    ->setTicket($ticket);

                $this->em->persist($opt);
                if ($key == 0) {
                    $opt->setOldMigrate(new \DateTime('now'));
                    $ticket->setEtape($opt);
                }
            }

    
        $ticket->setTopicUri(Ticket::TOPIC_URI);
        $this->em->persist($ticket);
        $this->em->flush();
        
        return $ticket;
    }

    public function ferme($data, $agency)
    { 
        /** @var Ticket $ticket */
        $ticket = $this->ticketRepository->findOneByUuid($data->ticket);
        if (!$ticket) {
            throw new ExceptionApi('Ticket introuvable');
        }
        $history = new Historique();
        $history
            ->setObjet($data->objet)
            ->setAgency($agency)
             ->setTicket($ticket)
             ->setAboutie($data->aboutie)
             ->setFerme(Ticket::ETAT['FERME'])
             ->setDescription($data->description);
            
        $this->em->persist($history);
        $this->upload($data, $history, $agency);
        $ticket->setEtat(Ticket::ETAT['FERME']);

        $this->em->flush();
        return $ticket;
    }

    public function note($data, $agency)
    { 
        /** @var Ticket $ticket */
        $ticket = $this->ticketRepository->findOneByUuid($data->ticket);
        if (!$ticket) {
            throw new ExceptionApi('Ticket introuvable');
        }
        $note = new NoteTraitement();
        $note
            ->setObjet($data->objet)
            ->setAgency($agency)
             ->setTicket($ticket)
             ->setDescription($data->description);
        
        if(isset($data->etape) && TypeVariable::is_not_null($data->etape) && $data->etape){
            $userTwo = $this->userRepository->findOneById($this->getUser());
            $oldEtape = $ticket->getEtape();
            $oldEtape
                ->setMigrateBy($userTwo)
                ->setMigrateAt(new \DateTime('now'))
                ->setEtat(OptionTicket::ETAT['MIGRER']);
    
            $etape = $this->etapeRepository->findByProcess($ticket, $data->etape);
            $etape->setOldMigrate(new \DateTime('now'));
            $this->em->persist($etape);
            $ticket->setEtape($etape);
        }
  

        $this->em->persist($note);
        $this->upload($data, $note, $agency);
        $this->em->flush();
        return $ticket;
    }

    public function delete($uuid)
    {
        /** @var Ticket $ticket */
        $ticket = $this->ticketRepository->findOneByUuid($uuid);
        if (!$ticket) {
            throw new ExceptionApi('Ticket introuvable');
        }
        $this->em->remove($ticket);
        $this->em->flush();
        return $ticket;
    }

    public function close($uuid)
    {
        /** @var Ticket $ticket */
        $ticket = $this->ticketRepository->findOneByUuid($uuid);
        $ticket->setEtat(Ticket::ETAT['FERME']);
        $this->em->persist($ticket);
        $this->em->flush();
        return $ticket;
    }

    public function assign($uuid, $data, $agency)
    {

        $user = $this->userRepository->findOneByid($data->user);
        $ticket = $this->ticketRepository->findOneByUuid($uuid);
        if (!$ticket) {
            throw new ExceptionApi(
                'Ce ticket n\'existe pas.',
                ['msg' => 'Ce ticket n\'existe pas.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!$user) {
            throw new ExceptionApi(
                'Ce utilisateur n\'existe pas.',
                ['msg' => 'Ce utitisaleur n\'existe pas.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($user->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous ne pouvez pas avoir accès aux données de ce utilisateur.",
                ["msg" => "Vous ne pouvez pas avoir accès aux données de ce utilisateur."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $ticket->setUser($user);
        $this->em->persist($ticket);
        $this->em->flush();
        return $ticket;
    }


    public function checkRequirements($data, $agency)
    {
        $emitter = null;
        if ($data->type == Ticket::TYPE['CLIENT']) {
            $emitter = $this->customerRepository->findOneByUuid($data->emitter);
            if (!$emitter) {
                throw new ExceptionApi(
                    'Ce client n\'existe pas.',
                    ['msg' => 'Ce client n\'existe pas.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($emitter->getAgency() !== $agency) {
                throw new ExceptionApi(
                    "Vous ne pouvez pas avoir accès aux données de ce client.",
                    ["msg" => "Vous ne pouvez pas avoir accès aux données de ce client."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        } elseif ($data->type == Ticket::TYPE['LOCATAIRE']) {
            $emitter = $this->tenantRepository->findOneByUuid($data->emitter);
            if (!$emitter) {
                throw new ExceptionApi(
                    'Ce locataire n\'existe pas.',
                    ['msg' => 'Ce locataire n\'existe pas.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($emitter->getAgency() !== $agency) {
                throw new ExceptionApi(
                    "Vous ne pouvez pas avoir accès aux données de ce locataire.",
                    ["msg" => "Vous ne pouvez pas avoir accès aux données de ce locataire."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        } elseif ($data->type == Ticket::TYPE['PROPRIETAIRE']) {
            $emitter = $this->ownerRepository->findOneByUuid($data->emitter);
            if (!$emitter) {
                throw new ExceptionApi(
                    'Ce propriétaire n\'existe pas.',
                    ['msg' => 'Ce propriétaire n\'existe pas.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($emitter->getAgency() !== $agency) {
                throw new ExceptionApi(
                    "Vous ne pouvez pas avoir accès aux données de ce propriétaire.",
                    ["msg" => "Vous ne pouvez pas avoir accès aux données de ce propriétaire."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }

        // $user = $this->userRepository->findOneById($data->user);
        // if (!$user) {
        //     throw new ExceptionApi(
        //         'Ce utilisateur n\'existe pas.',
        //         ['msg' => 'Ce utitisaleur n\'existe pas.'],
        //         Response::HTTP_UNPROCESSABLE_ENTITY
        //     );
        // }

        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous ne pouvez pas avoir accès aux données de ce utilisateur.",
                ["msg" => "Vous ne pouvez pas avoir accès aux données de ce utilisateur."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        
    }

    public function getUser()
    {
        if ($this->token->getToken()) {
            $this->user = $this->token->getToken()->getUser();
        }
        return $this->user;
    }

        /**
     * Upload d'image
     * @param object $data
     * @param mixed $entity
     * @return void
     */
    public function upload(object $data, $entity)
    {
        if(count($data->files) === 0 ){
            if($entity->getPhoto()){
                $src = $entity->getPhoto()->getSrc();
                $entity->setPhoto(null);
                $file = $this->fileRepository->findOneBySrc($src);
                $path = __DIR__ . '/../../../public/' . $entity->getFolderPath() . $src;
                if (file_exists($path)) 
                @unlink($path);
                $this->em->remove($file);
            }
        }
        if (isset($data->files) && $data->files) {
            foreach ($data->files as $item) {
                $this->uploaderManager->create($item, $entity);
            }
        }
    }

 
}