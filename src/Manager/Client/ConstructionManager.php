<?php

namespace App\Manager\Client;

use App\Exception\ExceptionApi;
use App\Entity\Client\Construction;
use App\Repository\Budget\OptionBudgetRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Trustee\HouseCoRepository;
use App\Repository\Trustee\InfrastructureRepository;
use App\Repository\Trustee\TrusteeRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\RentalRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\ConstructionRepository;
use App\Repository\Client\TicketRepository;
use App\Utils\TypeVariable;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ConstructionManager
{
    private $em;
    /** @var string|\Stringable|\Symfony\Component\Security\Core\User\UserInterface */
    private $user;
    private $houseRepository;
    private $rentalRepository;
    private $trusteeRepository;
    private $homeCoRepository;
    private $houseCoRepository;
    private $optionBudgetRepository;
    private $constructionRepository;
    private $infrastructureRepository;
    private $ticketRepository;
    
    public function __construct(
        EntityManagerInterface $em,
        HouseRepository $houseRepository, 
        RentalRepository $rentalRepository,
        HomeCoRepository $homeCoRepository,
        TokenStorageInterface $tokenStorage,
        HouseCoRepository $houseCoRepository,
        TrusteeRepository $trusteeRepository,
        OptionBudgetRepository $optionBudgetRepository, 
        ConstructionRepository $constructionRepository,
        InfrastructureRepository $infrastructureRepository,
        TicketRepository $ticketRepository
    ) {
        $this->em = $em;
        $this->houseRepository = $houseRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->rentalRepository = $rentalRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->houseCoRepository = $houseCoRepository;
        $this->optionBudgetRepository = $optionBudgetRepository;
        $this->constructionRepository = $constructionRepository;
        $this->infrastructureRepository = $infrastructureRepository;
        $this->ticketRepository = $ticketRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency,$ticket=null )
    {
        $rental = $this->rentalRepository->findOneByUuid($data->rental);
        $house = $this->houseRepository->findOneByUuid($data->house);
        $trustee = isset($data->trustee)? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
        $infrastructure =  isset($data->trustee)? $this->infrastructureRepository->findOneByUuid($data->infrastructure): null;
        $nature =  isset($data->trustee)? $this->optionBudgetRepository->findOneByUuid($data->nature): null;
        $houseCo = null;
        $homeCo = null;
        if (isset($data->copropriete)) {
            if ($data->copropriete->type === 'VERTICAL') {
                $houseCo = $this->houseCoRepository->findOneByUuid($data->copropriete->uuid);
            }else{
                $homeCo = $this->homeCoRepository->findOneByUuid($data->copropriete->uuid);
                if ($data->copropriete->houseCo) {
                    $houseCo = $this->houseCoRepository->findOneByUuid($data->copropriete->houseCo->uuid);
                }
            }
        }

        $this->checkRequirements($data, $agency);

     
        $construction = new Construction();
        $construction
            ->setAgency($agency)
            ->setRental($rental)
            ->setHouse($house)
            ->setTrustee($trustee)
            ->setHouseCo($houseCo)
            ->setHomeCo($homeCo)
            ->setInfrastructure($infrastructure)
            ->setNature($nature)
        ;
        
        $this->add($data, $construction,$ticket);

        $this->em->persist($construction);
        $this->em->flush();
        return $construction;
    }

    public function import($data, $agency) 
    {
        foreach($data as $item) {
            $this->checkRequirements($data, $agency);
            $house = $this->houseRepository->findOneByUuid($item->house);
            $construction = new Construction();
            $construction
                ->setAgency($agency)
                ->setHouse($house)
            ;
            $this->add($item, $construction);
            $this->em->persist($construction);
        }
        $this->em->flush();
    }

    public function add($data, $construction,$ticket=null )
    {
        if (isset($data->ticket) && !empty($data->ticket) && TypeVariable::is_not_null($data->ticket)) {
                 /** @var Ticket $ticket */
                $ticket = $this->ticketRepository->findOneByUuid($data->ticket);
                if (!$ticket) {
                    throw new ExceptionApi('Ticket introuvable');
                }
                $construction
                    ->setTicket($ticket);

        } 
        if (isset($data->nom) && !empty($data->nom) && TypeVariable::is_not_null($data->nom)) {
           $construction
                ->setNom($data->nom);
        } 
        if (isset($data->objet) && !empty($data->objet) && TypeVariable::is_not_null($data->objet)) {
            $construction
                 ->setNom($data->objet);
         }

         if (isset($ticket) && !empty($ticket) && TypeVariable::is_not_null($ticket)) {
            $construction
                ->setTicket($ticket);
         }
         
        
        $construction
            ->setEtat(Construction::ETAT['PREVU'])
            ->setLie(Construction::LIE[$data->lie])
            ->setDescription(isset($data->description) ? $data->description : null)
            ->setDateD(new \DateTime($data->dateD))
            ->setDateF(new \DateTime($data->dateF))
        ;
    }

    public function update($data, $uuid)
    { 
        $construction = $this->constructionRepository->findOneByUuid($uuid);
        $this->add($data, $construction);
        $this->em->persist($construction);
        $this->em->flush();
        return $construction;
    }

    public function delete($construction)
    {
        $construction = $this->constructionRepository->findOneByUuid($construction);
        $this->em->remove($construction);
        $this->em->flush();
        return $construction;
    }

    public function checkRequirements($data, $agency)
    {
        // $check = $this->constructionRepository->findOneBy(["nom" => $data->nom, "agency" => $agency]);
        // if ($check) {
        //     throw new ExceptionApi('Il existe déjà une intervention avec ce nom',
        //         ['msg' => 'Il existe déjà une intervention avec ce nom'], Response::HTTP_BAD_REQUEST);
        // }
    }
}
