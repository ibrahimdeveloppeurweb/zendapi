<?php

namespace App\Manager\Provider;

use App\Exception\ExceptionApi;
use App\Entity\Provider\ProviderContract;
use App\Manager\Extra\UploaderManager;
use App\Repository\Budget\OptionBudgetRepository;
use App\Repository\Client\ProviderRepository;
use App\Repository\Extra\FileRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Trustee\HouseCoRepository;
use App\Repository\Trustee\InfrastructureRepository;
use App\Repository\Trustee\TrusteeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Provider\ProviderContractRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ProviderContractManager
{
    private $em;
    /** @var string|\Stringable|\Symfony\Component\Security\Core\User\UserInterface */
    private $user;
    private $fileRepository;
    private $uploaderManager;
    private $trusteeRepository;
    private $homeCoRepository;
    private $houseCoRepository;
    private $providerRepository;
    private $optionBudgetRepository;
    private $providerContractRepository;
    private $infrastructureRepository;
    
    public function __construct(
        EntityManagerInterface $em,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        HomeCoRepository $homeCoRepository,
        TokenStorageInterface $tokenStorage,
        HouseCoRepository $houseCoRepository,
        TrusteeRepository $trusteeRepository,
        ProviderRepository $providerRepository,
        OptionBudgetRepository $optionBudgetRepository, 
        ProviderContractRepository $providerContractRepository,
        InfrastructureRepository $infrastructureRepository
    ) {
        $this->em = $em;
        $this->fileRepository = $fileRepository;
        $this->uploaderManager = $uploaderManager;
        $this->trusteeRepository = $trusteeRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->houseCoRepository = $houseCoRepository;
        $this->providerRepository = $providerRepository;
        $this->optionBudgetRepository = $optionBudgetRepository;
        $this->providerContractRepository = $providerContractRepository;
        $this->infrastructureRepository = $infrastructureRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    {
        $provider =  $this->providerRepository->findOneByUuid($data->provider);
        $trustee = $this->trusteeRepository->findOneByUuid($data->trustee);
        $infrastructure = $this->infrastructureRepository->findOneByUuid($data->infrastructure);
        $ligneBudgetaire = $this->optionBudgetRepository->findOneByUuid($data->ligneBudgetaire);
        $houseCo = null;
        $homeCo = null;
        if (isset($data->copropriete)) {
            if ($data->copropriete->type === 'IMMEUBLE') {
                $houseCo = $this->houseCoRepository->findOneByUuid($data->copropriete->uuid);
            }else{
                $homeCo = $this->homeCoRepository->findOneByUuid($data->copropriete->uuid);
                if ($data->copropriete->houseCo) {
                    $houseCo = $this->houseCoRepository->findOneByUuid($data->copropriete->houseCo->uuid);
                }
            }
        }
        $this->checkRequirements($data, $agency);
        $providerContract = new ProviderContract();
        $providerContract
            ->setAgency($agency)
            ->setTrustee($trustee)
            ->setHouseCo($houseCo)
            ->setHomeCo($homeCo)
            ->setProvider($provider)
            ->setInfrastructure($infrastructure)
            ->setLigneBudgetaire($ligneBudgetaire)
        ;
        $this->add($data, $providerContract);

        $this->em->persist($providerContract);
        $this->em->flush();
        return $providerContract;
    }

    public function import($data, $agency) 
    {
        foreach($data as $item) {
            $this->checkRequirements($data, $agency);
            $providerContract = new ProviderContract();
            $providerContract
                ->setAgency($agency)
            ;
            $this->add($item, $providerContract);
            $this->em->persist($providerContract);
        }
        $this->em->flush();
    }

    public function add($data, ProviderContract $providerContract)
    {
        $providerContract
            ->setLibelle($data->libelle)
            ->setType(ProviderContract::TYPE[$data->type])
            ->setPeriodicite(ProviderContract::PERIODICITE[$data->periodicite])
            ->setMontant($data->montant)
            ->setDateD(new \DateTime($data->dateD))
            ->setDateF(new \DateTime($data->dateF))
            ->setDateSign(new \DateTime($data->dateSign))
            ->setDescription($data->description)
            ->setFolderUuid($data->folderUuid)
        ;
    }

    public function update($data, $uuid)
    { 
        $providerContract = $this->providerContractRepository->findOneByUuid($uuid);
        $folderUuid = $providerContract->getFolder() ? $providerContract->getFolder()->getUuid() : null;
        $this->add($data, $providerContract);
        $this->upload($data, $providerContract);
        if (count($data->folders) > 0) {
            foreach ($data->folders as $item) {
                $file = $this->fileRepository->findOneByUuid($item->uuid);
                $this->uploaderManager->deleteFile($item->path);
                $this->em->remove($file);
            }
        } else {
            if ($folderUuid) {
                $this->deleteFolder($providerContract, $data, $folderUuid);
            } else {
                if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                    $providerContract->setFolderUuid($data->folderUuid);
                }
            }
        }
        $this->em->persist($providerContract);
        $this->em->flush();
        return $providerContract;
    }

    public function delete($providerContract)
    {
        $providerContract = $this->providerContractRepository->findOneByUuid($providerContract);
        $this->em->remove($providerContract);
        $this->em->flush();
        return $providerContract;
    }

    public function validate($uuid)
    {
        $providerContract = $this->providerContractRepository->findOneByUuid($uuid);
        if ($providerContract->getEtat() !== ProviderContract::ETAT['VALIDE']) {
            $providerContract
                ->setEtat(ProviderContract::ETAT['VALIDE'])
                ->setDateValid(new \DateTime());
            $this->em->persist($providerContract);
            $this->em->flush();
            return $providerContract;
        } else {
            throw new ExceptionApi(
                "Cet contrat a été déja validé.",
                ["msg" => "Cet contrat a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    /**
     * Upload d'image et de fichiers
     * @param object $data
     * @param mixed $entity
     * @return void
     */
    public function upload(object $data, $entity)
    {
        if (isset($data->files) && $data->files) {
            foreach ($data->files as $item) {
                $this->uploaderManager->create($item, $entity);
            }
        }
    }

    /**
     * Supprimer une fichier
     * @param ProviderContract $qutoe
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(ProviderContract $providerContract, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $providerContract->setFolder(null);
        } else {
            $providerContract->setFolderUuid($folderUuid);
        }
    }

    public function checkRequirements($data, $agency)
    {
        // $check = $this->providerContractRepository->findOneBy(["nom" => $data->nom, "agency" => $agency]);
        // if ($check) {
        //     throw new ExceptionApi('Il existe déjà une intervention avec ce nom',
        //         ['msg' => 'Il existe déjà une intervention avec ce nom'], Response::HTTP_FORBIDDEN);
        // }
    }
}
