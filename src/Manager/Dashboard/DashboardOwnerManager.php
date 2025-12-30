<?php

namespace App\Manager\Dashboard;

use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\House;
use App\Entity\Client\Owner;
use App\Entity\Client\Rental;
use App\Exception\ExceptionApi;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\RentalRepository;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\MandateRepository;
use App\Repository\Client\RepaymentRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class DashboardOwnerManager
{
    /** @var User */
    private $user;
    private $houseRepository;
    private $rentalRepository;
    private $mandateRepository;
    private $invoiceRepository;
    private $repaymentRepository;
    public function __construct(
        HouseRepository $houseRepository,
        RentalRepository $rentalRepository,
        TokenStorageInterface $tokenStorage,
        MandateRepository $mandateRepository,
        InvoiceRepository $invoiceRepository,
        RepaymentRepository $repaymentRepository
    ) {
        $this->houseRepository = $houseRepository;
        $this->rentalRepository = $rentalRepository;
        $this->mandateRepository = $mandateRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->repaymentRepository = $repaymentRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Requete du tableau de bord proprietaire
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function owner(object $data, Agency $agency, Owner $owner){
        $this->chechRequirements($data, $agency);
        $datas = [];

        $dateD = isset($data->dateD) && TypeVariable::is_not_null($data->dateD) ? new \DateTime($data->dateD) : null;
        $dateF = isset($data->dateF) && TypeVariable::is_not_null($data->dateF) ? new \DateTime($data->dateF) : null;

        $nbrD = 0;
        $nbrR = 0;
        $nbrO = 0;
        $rentals = $this->rentalRepository->findBoard($dateD, $dateF, $agency, $data, $owner);
        foreach ($rentals as $rental) {
            $nbrD += ($rental->getEtat() === Rental::ETAT['DISPONIBLE']) ? 1 : 0;
            $nbrR += ($rental->getEtat() === Rental::ETAT['RESERVE']) ? 1 : 0;
            $nbrO += ($rental->getEtat() === Rental::ETAT['OCCUPE']) ? 1 : 0;
        }
        $total = $nbrD + $nbrR + $nbrO;
        $datas['rental']['d'] = $nbrD ;
        $datas['rental']['o'] = $nbrO ;
        $datas['rental']['r'] = $nbrR ;
        $datas['rental']['t'] = $total ;
        // RESULTAT  NOMDRE TOTAL DE BIEN QUELQUE SOI LE TYPE
        $datas['bien']['total'] = $this->houseRepository->findCountBoard($dateD, $dateF, $agency, null, null, $data, $owner);
        // RESULTAT BIEN EN VENTE DES NOMBRES
        $datas['bien']['venteO'] = $this->houseRepository->findCountBoard($dateD, $dateF, $agency, House::DISPONIBLE['VENTE'], House::ETAT['VENDU'], $data, $owner);
        $datas['bien']['venteR'] = $this->houseRepository->findCountBoard($dateD, $dateF, $agency, House::DISPONIBLE['VENTE'], House::ETAT['RESERVE'], $data, $owner);
        $datas['bien']['venteD'] =  $this->houseRepository->findCountBoard($dateD, $dateF, $agency, House::DISPONIBLE['VENTE'], House::ETAT['DISPONIBLE'], $data, $owner);
        $datas['bien']['vente'] =  $datas['bien']['venteD'] + $datas['bien']['venteR'] + $datas['bien']['venteO'];
        // RESULTAT  NOMDRE TOTAL DE MANDAT DE GESTION 
        $datas['mandat']['total'] =  $this->mandateRepository->findCountBoard($dateD, $dateF, $agency, null, $data, $owner);
        // RESULTAT  NOMDRE TOTAL DE REVERSEMENT DE GESTION 
        $datas['reversement']['total'] =  $this->repaymentRepository->findCountBoard($dateD, $dateF, $agency, null, $data, $owner);


        $inv =  $this->invoiceRepository->findOwnerBoard($dateD, $dateF, $agency, $owner, $data, null, 'COUNT');
        $invA =  $this->invoiceRepository->findOwnerBoard($dateD, $dateF, $agency, $owner, $data, 'ATTENTE', 'COUNT');
        $invE =  $this->invoiceRepository->findOwnerBoard($dateD, $dateF, $agency, $owner, $data, 'EN COURS', 'COUNT');
        $invI =  $this->invoiceRepository->findOwnerBoard($dateD, $dateF, $agency, $owner, $data, 'IMPAYE', 'COUNT');
        $invS =  $this->invoiceRepository->findOwnerBoard($dateD, $dateF, $agency, $owner, $data, 'SOLDE', 'COUNT');

        $datas['pieInvoice']['att'] = $invA === 0 ? 0 : ($invA * 100)/$inv;
        $datas['pieInvoice']['enc'] = $invE === 0 ? 0 : ($invE * 100)/$inv;
        $datas['pieInvoice']['imp'] = $invI === 0 ? 0 : ($invI * 100)/$inv;
        $datas['pieInvoice']['sol'] = $invS === 0 ? 0 : ($invS * 100)/$inv;

        dd($datas);



        //DIAGRAMME CIRCULAIRE DES LOCATIVES EN FONCTION DE LA DISPONIBILITE
        $total = $nbrD + $nbrR + $nbrO;
        $datas['pieLocative']['nbrD'] = $nbrD === 0 ? 0 : ($nbrD * 100)/$total;
        $datas['pieLocative']['nbrR'] = $nbrR === 0 ? 0 : ($nbrR * 100)/$total;
        $datas['pieLocative']['nbrO'] = $nbrO === 0 ? 0 : ($nbrO * 100)/$total;
    
        return $datas;
    }

    public function month($dateD, $dateF) 
    {
        $m = [];
        $interval = ((int)($dateD->diff($dateF))->format('%m'));
        $nbrMois = $interval > 0 ? $interval : 1;
        $first = "first day of " . $dateD->format('M') . " " . $dateD->format('Y');
        $today = new \DateTime($first);
        $m[] = $today->format('Y-m-01') . ',' . $today->format('Y-m-t');
        for ($i = 1; $i <= $nbrMois; $i++) {
            $date = $nbrMois > 1 ? $today->modify('next month') : null;
            if($date) {
                $m[] = $today->format('Y-m-01') . ',' . $today->format('Y-m-t');
            }
        }
        return $m;
    }

    /**
     * Validation
     * @param object $data
     * @param Agency|null $agency
     * @return void
     */
    public function chechRequirements(object $data, ?Agency $agency){
        if (empty($data->type)) {
            throw new ExceptionApi("Votre requete ne peut aboutir.",
            ['msg' => "Votre requete ne peut aboutir."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!$agency) {
            throw new ExceptionApi("Veuillez spécifier l'agence concerné.",
            ['msg' => "Veuillez spécifier l'agence concerné."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($this->user->getAgency()->getUuid() !== $agency->getUuid()) {
            throw new ExceptionApi("Vous n'etes pas autorisé à avoir accès a ces données.",
            ['msg' => "Vous n'etes pas autorisé à avoir accès a ces données."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }   
}
