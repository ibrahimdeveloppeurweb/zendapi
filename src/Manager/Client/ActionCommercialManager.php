<?php

namespace App\Manager\Client;

use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Action;
use App\Entity\Client\ActionCommercial;
use App\Exception\ExceptionApi;
// use App\Mailing\ProspectMailing;
use App\Manager\Extra\UploaderManager;
use App\Repository\Extra\FileRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\ActionRepository;
use App\Repository\Client\CustomerRepository;
use App\Repository\Client\ProspectRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\ActionCommercialRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ActionCommercialManager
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
    private $actionRepository;
    public function __construct(
        TypeVariable $type,
        EntityManagerInterface $em,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        OwnerRepository $ownerRepository,
        // ProspectMailing $prospectMailing,
        TenantRepository $tenantRepository,
        TokenStorageInterface $tokenStorage,
        ActionCommercialRepository $actionRepository,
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
        $this->actionRepository = $actionRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Liste des Actions commercial
     * @param object $data
     * @param Agency $agency
     * @return array Actions
     */
    public function index(Object $data=null, Agency $agency)
    {
    }

    public function create($data, $agency, ?object $user = null)
    {
        $this->checkRequirements($data, $agency, null, $user);
       
        $prospect = $this->prospectRepository->findOneByUuid($data->prospect);
        $action = new ActionCommercial();
        $action
            ->setAgency($agency)
            ->setType($data->type)
            ->setObjet($data->objet)
            ->setProspect($prospect)
            ->setEtape($prospect->getEtape())
            ->setDescription($data->description)
            ->setFolderUuid(isset($data->folderUuid) ? $this->type->text($data->folderUuid) : null)
        ;
        $this->em->persist($action);
        $this->upload($data, $action);
        $this->em->flush();

        // ENVOIS DE MAIL AU CHEF COMMERCIAL ET AU COMMERCIAL LUI MEME
        
        return $action;
    }

    public function update($data, $uuid)
    {
        $action = $this->actionRepository->findOneByUuid($uuid);
        $action
            ->setAgency($action->getAgency())
            ->setObjet($data->objet)
            ->setDescription($data->description)
            ->setFolderUuid(isset($data->folderUuid) ? $this->type->text($data->folderUuid) : null)
        ;
        $this->em->persist($action);
        return $action;
    }

    public function delete($Action)
    {
        $user = $this->user;
        if ($user->getAgency() === $Action->getCreateBy()->getAgency()) {
            $this->em->remove($Action);
        }else{
            throw new ExceptionApi("Vous n'avez pas les accès pour supprimer ce proprietaire.",
                ['msg' => "Vous n'avez pas les accès pour supprimer ce proprietaire."], Response::HTTP_FORBIDDEN);
        }
        return $Action;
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
    public function checkRequirements($data, Agency $agency, ?ActionCommercial $Action = null, ?User $user = null)
    {
        $checkUser = $this->user ? $this->user : $user;
        if ($checkUser->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à ces données.",
                ["msg" => "Vous n'avez pas accès à ces données."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

}
