<?php

namespace App\Manager\Dashboard;

use App\Helpers\DateHelper;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\House;
use App\Entity\Admin\Package;
use App\Entity\Client\Rental;
use App\Entity\Client\Invoice;
use App\Entity\Client\Payment;
use App\Entity\Client\Mandate;
use App\Entity\Client\Contract;
use App\Exception\ExceptionApi;
use App\Entity\Admin\PaymentBill;
use App\Entity\Admin\Subscription;
use App\Entity\Client\FolderCustomer;
use App\Repository\Admin\BillRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Admin\PackageRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\RentalRepository;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\PaymentRepository;
use App\Repository\Client\CustomerRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Admin\SubscriptionRepository;

class DashboardAdminManager
{
    private $billRepository;
    private $ownerRepository;
    private $houseRepository;
    private $agencyRepository;
    private $tenantRepository;
    private $rentalRepository;
    private $packageRepository;
    private $invoiceRepository;
    private $paymentRepository;
    private $customerRepository;
    private $subscriptionRepository;
    public function __construct(
        BillRepository $billRepository,
        OwnerRepository $ownerRepository,
        HouseRepository $houseRepository,
        RentalRepository $rentalRepository,
        TenantRepository $tenantRepository,
        AgencyRepository $agencyRepository,
        PaymentRepository $paymentRepository,
        InvoiceRepository $invoiceRepository,
        PackageRepository $packageRepository,
        CustomerRepository $customerRepository,
        SubscriptionRepository $subscriptionRepository
    )
    {
        $this->billRepository = $billRepository;
        $this->houseRepository = $houseRepository;
        $this->ownerRepository = $ownerRepository;
        $this->tenantRepository = $tenantRepository;
        $this->agencyRepository = $agencyRepository;
        $this->rentalRepository = $rentalRepository;
        $this->paymentRepository = $paymentRepository;
        $this->packageRepository = $packageRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->customerRepository = $customerRepository;
        $this->subscriptionRepository = $subscriptionRepository;
    }

    public function default(object $data){
        $this->chechRequirements($data);
        $datas = [];

        $dateD = isset($data->dateD) && TypeVariable::is_not_null($data->dateD) ? new \DateTime($data->dateD) : new \DateTime((new \DateTime())->format('Y-m-01'));
        $dateF = isset($data->dateF) && TypeVariable::is_not_null($data->dateF) ? new \DateTime($data->dateF) : new \DateTime((new \DateTime())->format('Y-m-t'));

        $dateDe = isset($data->dateD) && TypeVariable::is_not_null($data->dateD) ? new \DateTime($data->dateD) : null;
        $dateFi = isset($data->dateF) && TypeVariable::is_not_null($data->dateF) ? new \DateTime($data->dateF) : null;

        $mois = $this->month($dateD, $dateF);
        //PAIEMENT DES ABONNENMENT
        foreach ($mois as $list) {
            $tab = explode(",", $list);
            $tmp = [];
            $tmp['total'] = $this->billRepository->findTotalBoardDefault($tab[0], $tab[1], null);
            $tmp['paye'] = $this->billRepository->findTotalBoardDefault($tab[0], $tab[1], PaymentBill::ETAT['VALIDE']);
            $tmp['impaye'] = $tmp['total'] - $tmp['paye'];
            $tmp['date'] = DateHelper::MONTH_UPP_FR[(new \DateTime($tab[0]))->format("F")];
            $datas['facture'][] = $tmp;
        }

        //PAIEMENT DES LOYERS
        foreach ($mois as $listL) {
            $tabL = explode(",", $listL);
            $tmpL = [];            
            $tmpL['total'] = $this->invoiceRepository->findTotalBoardDefault($tabL[0], $tabL[1], null, Invoice::TYPE['LOYER'], null);
            $tmpL['paye'] = $this->invoiceRepository->findTotalBoardDefault($tabL[0], $tabL[1], null, Invoice::TYPE['LOYER'], Payment::ETAT['VALIDE']);
            $tmpL['impaye'] = $tmpL['total'] - $tmpL['paye'];
            $tmpL['date'] = DateHelper::MONTH_UPP_FR[(new \DateTime($tabL[0]))->format("F")];
            $datas['loyer'][] = $tmpL;
        }

        $nbrD = 0;
        $nbrR = 0;
        $nbrO = 0;
        $rentals = $this->rentalRepository->findBoard($dateDe, $dateFi, null, $data->name);
        foreach ($rentals as $rental) {
            $nbrD += ($rental->getEtat() === Rental::ETAT['DISPONIBLE']) ? 1 : 0;
            $nbrR += ($rental->getEtat() === Rental::ETAT['RESERVE']) ? 1 : 0;
            $nbrO += ($rental->getEtat() === Rental::ETAT['OCCUPE']) ? 1 : 0;
        }
        //DIAGRAMME CIRCULAIRE DES LOCATIVES EN FONCTION DE LA DISPONIBILITE
        $total = $nbrD + $nbrR + $nbrO;
        $datas['pieLocative']['nbrD'] = $nbrD === 0 ? 0 : ($nbrD * 100)/$total;
        $datas['pieLocative']['nbrR'] = $nbrR === 0 ? 0 : ($nbrR * 100)/$total;
        $datas['pieLocative']['nbrO'] = $nbrO === 0 ? 0 : ($nbrO * 100)/$total;

        // DETAILS DES PAIEMENTS
        $datas['widget']['payment']['espece'] = $this->paymentRepository->findAmountByModeBoard($dateDe, $dateFi, null, 'ESPECE');
        $datas['widget']['payment']['cheque'] = $this->paymentRepository->findAmountByModeBoard($dateDe, $dateFi, null, 'CHEQUE');
        $datas['widget']['payment']['mobile'] = $this->paymentRepository->findAmountByModeBoard($dateDe, $dateFi, null, 'MOBILE');

        // DETAILS DES CLIENTS        
        $datas['widget']['customer']['tout'] = $this->customerRepository->findCountBoard($dateDe, $dateFi, null, null);
        $datas['widget']['customer']['actif'] = $this->customerRepository->findCountBoard($dateDe, $dateFi, null, FolderCustomer::ETAT['VALIDE']);
        $datas['widget']['customer']['inactif'] = $datas['widget']['customer']['tout'] - $datas['widget']['customer']['actif'];

        // DETAILS DES LOCATAIRES
        $datas['widget']['tenant']['tout'] = $this->tenantRepository->findCountBoard($dateDe, $dateFi, null, null);
        $datas['widget']['tenant']['actif'] = $this->tenantRepository->findCountBoard($dateDe, $dateFi, null, Contract::ETAT['ACTIF']);
        $datas['widget']['tenant']['inactif'] =  $datas['widget']['tenant']['tout'] - $datas['widget']['tenant']['actif'];

        // DETAILS DES PROPRIETAIRES
        $datas['widget']['owner']['tout'] = $this->ownerRepository->findCountBoard($dateDe, $dateFi, null, null);
        $datas['widget']['owner']['actif'] = $this->ownerRepository->findCountBoard($dateDe, $dateFi, null, Mandate::ETAT['VALIDE']);
        $datas['widget']['owner']['inactif'] =  $datas['widget']['owner']['tout'] - $datas['widget']['owner']['actif'];

        // DETAILS DES BIENS
        $datas['widget']['house']['tout'] = $this->houseRepository->findCountBoard($dateDe, $dateFi, null,null, null, null);
        $datas['widget']['house']['location'] = $this->houseRepository->findCountBoard($dateDe, $dateFi, null, House::DISPONIBLE['LOCATION'], null, null);
        $datas['widget']['house']['vente'] = $this->houseRepository->findCountBoard($dateDe, $dateFi, null, House::DISPONIBLE['VENTE'], null, null);

        // DETAILS DES LOCATIVES
        $datas['widget']['rental']['tout'] = $this->rentalRepository->findCountBoard($dateDe, $dateFi, null, null, null);
        $datas['widget']['rental']['res'] = $this->rentalRepository->findCountBoard($dateDe, $dateFi, null, Rental::ETAT['RESERVE'], null);
        $datas['widget']['rental']['dispo'] = $this->rentalRepository->findCountBoard($dateDe, $dateFi, null, Rental::ETAT['DISPONIBLE'], null);
        $datas['widget']['rental']['occup'] = $this->rentalRepository->findCountBoard($dateDe, $dateFi, null, Rental::ETAT['OCCUPE'], null);

        // DETAILS DES LOYERS
        $datas['widget']['rent']['tout'] = $this->invoiceRepository->findTotalBoard($dateDe, $dateFi, Invoice::TYPE['LOYER'], null, null, null);
        $datas['widget']['rent']['paye'] = $this->invoiceRepository->findTotalBoard($dateDe, $dateFi, Invoice::TYPE['LOYER'], Invoice::ETAT['SOLDE'], null, null);
        $datas['widget']['rent']['impaye'] = $this->invoiceRepository->findTotalBoard($dateDe, $dateFi, Invoice::TYPE['LOYER'], Invoice::ETAT['IMPAYE'], null, null);
        $datas['widget']['rent']['cours'] = $this->invoiceRepository->findTotalBoard($dateDe, $dateFi, Invoice::TYPE['LOYER'], Invoice::ETAT['EN COURS'], null, null);
        $datas['widget']['rent']['attente'] = $this->invoiceRepository->findTotalBoard($dateDe, $dateFi, Invoice::TYPE['LOYER'], Invoice::ETAT['ATTENTE'], null, null);

        $datas['widget']['agency']['tout'] = $this->agencyRepository->findCountBoard($dateDe, $dateFi, null);
        $datas['widget']['agency']['actif'] = $this->agencyRepository->findCountBoard($dateDe, $dateFi, Agency::ETAT['ACTIF']);
        $datas['widget']['agency']['inactif'] =  $datas['widget']['agency']['tout'] - $datas['widget']['agency']['actif'];

        $datas['widget']['abonnement']['tout'] = $this->subscriptionRepository->findCountBoard($dateDe, $dateFi, null);
        $datas['widget']['abonnement']['valide'] = $this->subscriptionRepository->findCountBoard($dateDe, $dateFi, Subscription::ETAT['VALIDE']);
        $datas['widget']['abonnement']['expire'] = $this->subscriptionRepository->findCountBoard($dateDe, $dateFi, Subscription::ETAT['EXPIRE']);
        $datas['widget']['abonnement']['invalide'] = $this->subscriptionRepository->findCountBoard($dateDe, $dateFi, Subscription::ETAT['INVALIDE']);

        $datas['widget']['package']['tout'] = $this->packageRepository->findCountBoard($dateDe, $dateFi, null);
        $datas['widget']['package']['actif'] = $this->packageRepository->findCountBoard($dateDe, $dateFi, Package::ETAT['ACTIF']);
        $datas['widget']['package']['inactif'] = $datas['widget']['package']['tout'] - $datas['widget']['package']['actif'];
        
        // LISTE DES 10 DERNIERS AGENCE ACTIF
        $agencyList = $this->agencyRepository->findArrayBoard($dateDe, $dateFi, Agency::ETAT['ACTIF']);
        $datas['listing']['agency'] = $agencyList;
        // LISTE DES 10 DERNIERS ABONNEMENT ACTIF
        $subscriptionList = $this->subscriptionRepository->findArrayBoard($dateDe, $dateFi, Subscription::ETAT['VALIDE']);
        $datas['listing']['subscription'] = $subscriptionList;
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
            $dateT = $nbrMois > 1 ? $today->modify('next month') : null;
            if($dateT) {
                $m[] = $today->format('Y-m-01') . ',' . $today->format('Y-m-t');
            }
        }
        return $m;
    }

    public function chechRequirements($data){
        if (empty($data->type)) {
            throw new ExceptionApi("Votre requete ne peut aboutir.",
            ['msg' => "Votre requete ne peut aboutir."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }   
}
