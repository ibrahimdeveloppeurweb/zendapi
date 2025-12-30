<?php

namespace App\Manager\Client;

use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Activity;
use App\Exception\ExceptionApi;
// use App\Mailing\ProspectMailing;
use App\Manager\Extra\UploaderManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\ActivityRepository;
use App\Repository\Client\ProspectRepository;
use App\Repository\Client\CustomerRepository;
use App\Repository\Extra\FileRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ActivityManager
{
    private $em;
    /** @var User $user */
    private $user;
    private $type;
    private $fileRepository;
    private $uploaderManager;
    // private $prospectmailing;
    private $ownerRepository;
    private $tenantRepository;
    private $customerRepository;
    private $prospectRepository;
    private $activityRepository;
    public function __construct(
        TypeVariable $type,
        EntityManagerInterface $em,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        OwnerRepository $ownerRepository,
        // ProspectMailing $prospectMailing,
        TenantRepository $tenantRepository,
        TokenStorageInterface $tokenStorage,
        ActivityRepository $activityRepository,
        ProspectRepository $prospectRepository,
        CustomerRepository $customerRepository
    ){
        $this->em = $em;
        $this->type = $type;
        $this->fileRepository = $fileRepository;
        $this->uploaderManager = $uploaderManager;
        $this->ownerRepository = $ownerRepository;
        // $this->prospectMailing = $prospectMailing;
        $this->tenantRepository = $tenantRepository;
        $this->customerRepository = $customerRepository;
        $this->prospectRepository = $prospectRepository;
        $this->activityRepository = $activityRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    {
        $this->checkRequirements($data, $agency);
        $activity = new Activity();
        $activity
            ->setAgency($agency)
            ->setFolderUuid(isset($data->folderUuid) ? $this->type->text($data->folderUuid) : null)
        ;
        $this->add($activity, $data);
        $this->em->persist($activity);
        $this->upload($data, $activity);
        $this->em->flush();
        
        return $activity;
    }

    public function update($data, $uuid)
    {
        $activity = $this->activityRepository->findOneByUuid($uuid);
        $activity->hydrate([$data]);
        $this->em->persist($activity);
        return $activity;
    }

    public function delete($Activity)
    {
        $user = $this->user;
        if ($user->getAgency() === $Activity->getCreateBy()->getAgency()) {
            $this->em->remove($Activity);
        }else{
            throw new ExceptionApi("Vous n'avez pas les accès pour supprimer ce proprietaire.",
                ['msg' => "Vous n'avez pas les accès pour supprimer ce proprietaire."], Response::HTTP_FORBIDDEN);
        }
        return $Activity;
    }

    /**
     * Liste des Activitys
     * @param object $data
     * @param Agency $agency
     * @return array Activitys
     */
    public function ActivityList(Object $data=null, Agency $agency)
    {
        $activities = [];
        // La liste des Activitys liées a un prospect
        if(isset($data->prospect) && TypeVariable::is_not_null($data->prospect) && $data->prospect){
            $prospect = $this->prospectRepository->findOneByUuid($data->prospect);
            if ($prospect) {
                $activities = $this->activityRepository->findBy(['prospect' => $prospect], ['createdAt' => 'DESC']);
            }
        }
        // La liste des Prospects
        else{
            if (isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all === 'ALL') {
                $activities = $this->activityRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC']);
            }else{
                $activities = $this->activityRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
            }
        }
        return $activities;
    }

    public function add($activity, $data)
    {
        // $owner = $this->ownerRepository->findOneByUuid($data->owner);
        // $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
        $prospect = $this->prospectRepository->findOneByUuid($data->prospect);
        // $customer = $this->customerRepository->findOneByUuid($data->customer);
        // if ($owner)
        //     $activity->setOwner($owner);
        // if ($tenant)
        //     $activity->setTenant($tenant);
        if ($prospect)
            $activity->setProspect($prospect);
        // if ($customer)
        //     $activity->setCustomer($customer);

        $activity
            ->setUser($this->user)
            ->setObjet(isset($data->objet) ? $data->objet : null)
            ->setDescription(isset($data->description) ? $data->description : null)
        ;

        //Mails concernant l'ajout d'activité 

        //  foreach ($prospect->getAbonnements() as $key => $items) {
        //     $items->getUser()->getEmail();
        // $this->prospectmailing->notifActivitiesSendToUser($prospect);
        // }

        //  foreach ($prospect->getUser() as $key => $items) {
        //     $items->getEmail();
        // $this->prospectmailing->notifActivitiesSendToUser($user);
        // }
        
        return $activity;
    }

    /**
     * Upload d'image
     * @param object $data
     * @param mixed $entity
     * @return void
     */
    public function upload(object $data, $entity)
    {
        // if(count($data->files) === 0 ){
        //     if($entity->getPhoto()){
        //         $src = $entity->getPhoto()->getSrc();
        //         $entity->setPhoto(null);
        //         $file = $this->fileRepository->findOneBySrc($src);
        //         $path = __DIR__ . '/../../../public/' . $entity->getFolderPath() . $src;
        //         if (file_exists($path)) 
        //         @unlink($path);
        //         $this->em->remove($file);
        //     }
        // }
        // if (isset($data->files) && $data->files) {
        //     foreach ($data->files as $item) {
        //         $this->uploaderManager->create($item, $entity);
        //     }
        // }
    }
    public function checkRequirements($data, Agency $agency, ?Activity $Activity = null)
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
