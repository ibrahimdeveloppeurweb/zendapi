<?php

namespace App\Manager\Filter;

use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Extra\RoleRepository;
use App\Repository\Admin\BillRepository;
use App\Repository\Admin\PathRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Admin\DisbursRepository;
use App\Repository\Admin\PackageRepository;
use App\Repository\Admin\ServiceRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Admin\PaymentBillRepository;
use App\Repository\Admin\SubscriptionRepository;
use App\Repository\Client\RecommandationRepository;

class FilterAdminManager
{
    /** @var User */
    private $user;
    private $userRepository;
    private $roleRepository;
    private $billRepository;
    private $pathRepository;
    private $agencyRepository;
    private $serviceRepository;
    private $packageRepository;
    private $paymentRepository;
    private $disbursRepository;
    private $subscriptionRepository;
    private $recommandationRepository;
    public function __construct(
        UserRepository $userRepository,
        RoleRepository $roleRepository,
        BillRepository $billRepository,
        PathRepository $pathRepository,
        AgencyRepository $agencyRepository,
        DisbursRepository $disbursRepository,
        ServiceRepository $serviceRepository,
        PackageRepository $packageRepository,
        PaymentBillRepository $paymentRepository,
        SubscriptionRepository $subscriptionRepository,
        RecommandationRepository $recommandationRepository
    )
    {
        $this->userRepository = $userRepository;
        $this->roleRepository = $roleRepository;
        $this->billRepository = $billRepository;
        $this->pathRepository = $pathRepository;
        $this->agencyRepository = $agencyRepository;
        $this->disbursRepository = $disbursRepository;
        $this->serviceRepository = $serviceRepository;
        $this->packageRepository = $packageRepository;
        $this->paymentRepository = $paymentRepository;
        $this->subscriptionRepository = $subscriptionRepository;
        $this->recommandationRepository = $recommandationRepository;
    }

    /**
     * @param object $data
     * @param string|null $uuid
     * @return array
     */
    public function agency(object $data, ?string $uuid): array
    {
        $this->chechRequirements($data);
        $agency = ($uuid) ? $this->agencyRepository->findOneByUuid($uuid): null;
        $datas = [];
        if($data->type === 'CLIENT'){
            $datas = $this->agencyRepository->findFilter($data);
        } elseif($data->type === 'REABONNEMENT'){
            $datas = $this->subscriptionRepository->findFilter($data,$agency);
        } elseif($data->type === 'FACTURE'){
            $datas = $this->billRepository->findFilter($data, $agency);
        } elseif($data->type === 'PAIEMENT'){
            $datas = $this->paymentRepository->findFilter($data, $agency);
        } elseif($data->type === 'PAIEMENT'){
            $datas = $this->recommandationRepository->findFilter($data, $agency);
        }
        return $datas;
    }

    /**
     * @param object $data
     * @return array
     */
    public function package(object $data): array
    {
        $this->chechRequirements($data);
        $datas = [];
        if($data->type === 'LICENCE' || $data->type === 'AUTRE' ){
            $datas = $this->packageRepository->findFilter($data);
        }
        return $datas;
    }

    /**
     * @param object $data
     * @param string|null $uuid
     * @param Agency|null $agency
     * @return array
     */
    public function user(object $data, ?string $uuid, ?Agency $agency): array
    {
        $this->chechRequirements($data);
        $user = ($uuid) ? $this->userRepository->findOneByUuid($uuid): null;
        $datas = [];
        if($data->type === 'USER'){
            $datas = $this->userRepository->findFilter($data, null);
        } elseif ($data->type === 'PERMISSION') {
            $datas = $this->roleRepository->findFilter($data, $user, null);
        } elseif ($data->type === 'SERVICE') {
            $datas = $this->serviceRepository->findFilter($data, $user, $agency);
        } elseif ($data->type === 'PATH') {
            $datas = $this->pathRepository->findFilter($data);
        }
        return $datas;
    }

    /**
     * @param object $data
     * @return array
     */
    public function bill(object $data, ?string $agencyKey){
        $this->chechRequirements($data);
        $agency = $this->agencyRepository->findOneByUuid($agencyKey);
        $datas = $this->billRepository->finderFilterBill($data, $agency);
        return $datas;
    }
    
    public function chechRequirements($data){
        if (empty($data->type)) {
            throw new ExceptionApi("Votre requete ne peut aboutir.",
            ['msg' => "Votre requete ne peut aboutir."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * @param object $data
     * @param string|null $uuid
     * @return array
     */
    public function disburs(object $data, ?string $uuid): array
    {
        $this->chechRequirements($data);
        $disburs = ($uuid) ? $this->disbursRepository->findOneByUuid($uuid): null;
        $datas = [];
        if($data->type === 'DECAISSEMENT'){
            $datas = $this->disbursRepository->findFilter($data);
        }
        return $datas;
    }
}