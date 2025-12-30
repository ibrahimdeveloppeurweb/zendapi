<?php

namespace App\Manager\Client;

use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Rdv;
use App\Exception\ExceptionApi;
use App\Manager\Extra\UploaderManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\RdvRepository;
use App\Repository\Client\ProspectRepository;
use App\Repository\Extra\FileRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class RdvManager
{
    private $em;
    /** @var User $user */
    private $user;
    private $type;
    private $rdvRepository;
    private $fileRepository;
    private $uploaderManager;
    private $prospectRepository;
    public function __construct(
        TypeVariable $type,
        EntityManagerInterface $em,
        RdvRepository $rdvRepository,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        TokenStorageInterface $tokenStorage,
        ProspectRepository $prospectRepository
    ){
        $this->em = $em;
        $this->type = $type;
        $this->rdvRepository = $rdvRepository;
        $this->fileRepository = $fileRepository;
        $this->uploaderManager = $uploaderManager;
        $this->prospectRepository = $prospectRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    {
        $this->checkRequirements($data, $agency);
        $rdv = new Rdv();
        $rdv
            ->setAgency($agency)
            ->setFolderUuid(isset($data->folderUuid) ? $this->type->text($data->folderUuid) : null)
        ;
        $this->add($rdv, $data);
        $this->em->persist($rdv);
        $this->upload($data, $rdv);
        $this->em->flush();
        return $rdv;
    }

    public function update($data, $uuid)
    {
        $rdv = $this->rdvRepository->findOneByUuid($uuid);
        $rdv->hydrate([$data]);
        $this->em->persist($rdv);
        return $rdv;
    }

    public function delete($Rdv)
    {
        $user = $this->user;
        if ($user->getAgency() === $Rdv->getCreateBy()->getAgency()) {
            $this->em->remove($Rdv);
        }else{
            throw new ExceptionApi("Vous n'avez pas les accès pour supprimer ce proprietaire.",
                ['msg' => "Vous n'avez pas les accès pour supprimer ce proprietaire."], Response::HTTP_FORBIDDEN);
        }
        return $Rdv;
    }

    /**
     * Liste des Rdvs
     * @param object $data
     * @param Agency $agency
     * @return array Rdvs
     */
    public function RdvList(Object $data=null, Agency $agency)
    {
        $activities = [];
        // La liste des Rdvs liées a un prospect
        if(isset($data->prospect) && TypeVariable::is_not_null($data->prospect) && $data->prospect){
            $prospect = $this->prospectRepository->findOneByUuid($data->prospect);
            if ($prospect) {
                $activities = $this->rdvRepository->findBy(['prospect' => $prospect], ['createdAt' => 'DESC']);
            }
        }
        // La liste des Prospects
        else{
            if (isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all === 'ALL') {
                $activities = $this->rdvRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC']);
            }else{
                $activities = $this->rdvRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
            }
        }
        return $activities;
    }

    public function add($rdv, $data)
    {
        $prospect = $this->prospectRepository->findOneByUuid($data->prospect);
        $rdv
            ->setUser($this->user)
            ->setProspect($prospect)
            ->setLieux(isset($data->lieu) ? $data->lieu : null)
            ->setMotif(isset($data->motif) ? $data->motif : null)
            ->setHeure(isset($data->heure) ? $data->heure : null)
            ->setDate(isset($data->date) ? new \DateTime($data->date) : null)
            ->setDescription(isset($data->description) ? $data->description : null)
        ;
        return $rdv;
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
    public function checkRequirements($data, Agency $agency, ?Rdv $Rdv = null)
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
