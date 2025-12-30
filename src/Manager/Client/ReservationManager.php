<?php

namespace App\Manager\Client;

// use App\Sms\ReservationSms;
use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Mailing\SecurityMailing;
use App\Entity\Client\Reservation;
use App\Manager\Api\ApiVeriffManager;
use App\Manager\Extra\UploaderManager;
use App\Entity\Client\OptionReservation;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\LotRepository;
use App\Repository\Extra\FileRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\HomeRepository;
use App\Entity\Client\InvoicePreservation;
use App\Repository\Client\AgentRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\RentalRepository;
use App\Repository\Client\ProspectRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\ReservationRepository;
use App\Repository\Client\OptionReservationRepository;
use App\Repository\Extra\CityRepository;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ReservationManager
{
    private $em;
    /** @var User */
    private $user;
    private $type;
    private $lotRepository;
    private $homeRepository;
    private $uploaderManager;
    private $houseRepository;
    private $optionRepository;
    private $rentalRepository;
    private $prospectRepository;
    private $cityRepository;
    private $commonRepository;
    private $neighborhoodRepository;
    private $reservationRepository;
    public function __construct(
        TypeVariable $type,
        EntityManagerInterface $em,
        LotRepository $lotRepository,
        HomeRepository $homeRepository,
        UploaderManager $uploaderManager,
        HouseRepository $houseRepository,
        RentalRepository $rentalRepository,
        TokenStorageInterface $tokenStorage,
        ProspectRepository $prospectRepository,
        CityRepository $cityRepository,
        ReservationRepository $reservationRepository,
        OptionReservationRepository $optionRepository
    ) {
        $this->em = $em;
        $this->type = $type;
        $this->lotRepository = $lotRepository;
        $this->homeRepository = $homeRepository;
        $this->houseRepository = $houseRepository;
        $this->uploaderManager = $uploaderManager;
        $this->optionRepository = $optionRepository;
        $this->rentalRepository = $rentalRepository;
        $this->prospectRepository = $prospectRepository;
        $this->cityRepository = $cityRepository;
        $this->reservationRepository = $reservationRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Liste des reservation en fonction du user connecter et du type
     * @throws ExceptionApi
     * @return Prospect[]
     */
    public function index(Agency $agency, $data)
    {
        $reservations = [];
        $prospect = null;
        $city = null;
        $common = null;
        $neighborhood = null;
        $chef = $agency->getSite()->getChef();
        if(isset($data->prospect) && TypeVariable::is_not_null($data->prospect) && $data->prospect){
            $prospect = $this->prospectRepository->findOneByUuid($data->prospect);
        }
        if(isset($data->city) && TypeVariable::is_not_null($data->city) && $data->city){
            $city = $this->cityRepository->findOneByUuid($data->city);
        }
        if($chef && $chef->getId() == $this->user->getId()){
            $reservations = $this->reservationRepository->findAttribution($agency, $this->user, $data, $prospect, $city);
        }else{
            $reservations = $this->reservationRepository->findAttribution($agency, null, $data, $prospect, $city);
        }
        return $reservations;
    }

    /**
     * Ajouter un reservation
     * @param object $data
     * @param Agency $agency
     * @param string|null $mode
     * @throws ExceptionApi
     * @return Reservation|void
     */
    public function create(object $data, Agency $agency)
    {
        $this->checkRequirements($data, $agency);
        $reservation = new Reservation();
        $reservation
            ->setFolderUuid(isset($data->folderUuid) ? $this->type->text($data->folderUuid) : null)
            ->setAgency($agency)
        ;
        $this->add($agency, $reservation, $data);
        $this->em->persist($reservation);

        $this->em->flush();
        return $reservation;
    }

    /**
     * Modifier un reservation
     * @param string $reservation
     * @param object $data
     * @throws ExceptionApi
     * @return Reservation
     */
    public function update(string $reservation, object $data): Reservation
    {
        /** @var Reservation */
        $reservation = $this->reservationRepository->findOneByUuid($reservation);
        $this->add($reservation->getAgency(), $reservation, $data);
        $this->em->persist($reservation);
        $this->em->flush();
        return $reservation;
    }

    /**
     * Valider une reservation
     * @param object $data
     * @throws ExceptionApi
     * @return Reservation
     */
    public function valider(object $data): Reservation
    {
        /** @var Reservation */
        $reservation = $this->reservationRepository->findOneByUuid($data->reservation);
        $reservation->setEtat(Reservation::ETAT["VALIDE"]);
        $this->em->persist($reservation);
        $this->em->flush();
        return $reservation;
    }


    /**
     * Supprimer une reservation
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        /** @var Reservation */
        $reservation = $this->reservationRepository->findOneBy(['agency' => $agency, 'uuid' => $uuid]);
        if (!$reservation) {
            throw new ExceptionApi(
                'reservation introuvable.',
                ['msg' => 'reservation introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($reservation);
        $this->em->flush();
    }

    /**
     * Supprimer un fichier
     * @param Reservation $reservation
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(Reservation $reservation, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $reservation->setFolder(null);
        } else {
            $reservation->setFolderUuid($folderUuid);
        }
    }

    /**
     * Add function
     * @param Reservation $reservation
     * @param object $data
     * @return void
     */
    public function add(Agency $agency, Reservation $reservation, object $data)
    {
        $prospect = $this->prospectRepository->findOneByUuid($data->prospect);
        $city = $this->cityRepository->findOneByUuid($data->city);
        $common = $this->commonRepository->findOneByUuid($data->common);
        $neighborhood = $this->neighborhoodRepository->findOneByUuid($data->neighborhood);
        $numero = 'JDI-DI-242565';
        $reservation
            ->setNumero($numero)
            ->setMin($data->min)
            ->setMax($data->max)
            ->setMode($data->mode)
            ->setType($data->type)
            ->setProspect($prospect)
            ->setCity($city)
            ->setCommon($common)
            ->setNeighborhood($neighborhood)
            ->setApport($data->apport)
            ->setCommentaire($data->commentaire)
            ->setDate(new \DateTime($data->date))
            ->setDateL(new \DateTime($data->date))
        ;
        $this->em->persist($reservation);

        $isFrais = $data->status === "VENTE" ? $agency->getVente() : $agency->getLocation();
        $frais = $data->status === "VENTE" ? $agency->getFraisVente() : $agency->getFraisLocation();
        if ($isFrais === "OUI" && $frais > 0) {
            $libelle = "Facture de pré-réservation du dossier ".$reservation->getnumero();
            $invoice = $reservation->getInvoice() ? $reservation->getInvoice() : new InvoicePreservation();
            $invoice
                ->setQte(1)
                ->setMontant($frais)
                ->setAgency($agency)
                ->setPrixUnit($frais)
                ->setLibelle($libelle)
                ->setReservation($reservation)
                ->setDate(new \DateTime($data->date))
            ;
            $this->em->persist($reservation);
        }else{
            $reservation->setEtat(Reservation::ETAT['VALIDE']);
        }

        foreach ($reservation->getOptions() as $key => $value) {
            $this->em->remove($value);
        }

        if (!empty($data->options)) {
            foreach ($data->options as $item) {
                $check = $this->optionRepository->findOneByUuid($item->uuid);
                $option = ($check !== null) ? $check : new OptionReservation();
                $option
                    ->setAgency($agency)
                    ->setchoix($item->choix)
                    ->setReservation($reservation);

                if ($data->type === "LOTISSEMENT") {
                    $lot = $this->lotRepository->findOneByUuid($item->offre);
                    $option->setLot($lot);
                }elseif ($data->type === "PROMOTION") {
                    $home = $this->homeRepository->findOneByUuid($item->offre);
                    $option->setHome($home);
                } elseif ($data->type === "HOUSE") {
                    $house = $this->houseRepository->findOneByUuid($item->offre);
                    $option->setHouse($house);
                } elseif ($data->type === "RENTAL") {
                    $rental = $this->rentalRepository->findOneByUuid($item->offre);
                    $option->setRental($rental);
                }  
                $this->em->persist($option);
            }
        }

        return $reservation;
    }

    /**
     * Validation
     * @param object $data
     * @param Agency $agency
     * @param Reservation|null $reservation
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency, ?Reservation $reservation = null)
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
