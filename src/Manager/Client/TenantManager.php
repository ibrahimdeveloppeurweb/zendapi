<?php

namespace App\Manager\Client;

use App\Sms\TenantSms;
use App\Utils\Fonctions;
use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Tenant;
use App\Entity\Client\Contract;
use App\Entity\Client\Prospect;
use App\Exception\ExceptionApi;
use App\Mailing\SecurityMailing;
use App\Manager\Api\ApiVeriffManager;
use App\Manager\Extra\UploaderManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Extra\FileRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\ProspectRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class TenantManager
{
    private $em;
    private $type;
    /** @var User */
    private $user;
    private $tenantSms;
    private $fileRepository;
    private $userRepository;
    private $uploaderManager;
    private $passwordEncoder;
    private $securityMailing;
    private $tenantRepository;
    private $apiVeriffManager;
    private $contractRepository;
    private $prospectRepository;
    private $tenatrManager;
    public function __construct(
        TypeVariable $type,
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        FileRepository $fileRepository,
        UserRepository $userRepository,
        SecurityMailing $securityMailing,
        UploaderManager $uploaderManager,
        ApiVeriffManager $apiVeriffManager,
        TenantRepository $tenantRepository,
        TokenStorageInterface $tokenStorage,
        ContractRepository $contractRepository,
        UserPasswordEncoderInterface $passwordEncoder,
        ProspectRepository $prospectRepository,
        CustomerManager $customerManager
    ) {
        $this->em = $em;
        $this->type = $type;
        $this->tenantSms = $tenantSms;
        $this->fileRepository = $fileRepository;
        $this->userRepository = $userRepository;
        $this->securityMailing = $securityMailing;
        $this->passwordEncoder = $passwordEncoder;
        $this->uploaderManager = $uploaderManager;
        $this->tenantRepository = $tenantRepository;
        $this->apiVeriffManager = $apiVeriffManager;
        $this->contractRepository = $contractRepository;
        $this->prospectRepository  = $prospectRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Ajouter un locataire
     * @param object $data
     * @param Agency $agency
     * @param string|null $mode
     * @throws ExceptionApi
     * @return Tenant|void
     */
    public function create(object $data, Agency $agency, ?string $mode)
    {
      
        $this->checkRequirements( $data, $agency,null);
        $tenant = new Tenant();
        $tenant
            ->setFolderUuid(isset($data->folderUuid) ? $this->type->text($data->folderUuid) : null)
            ->setAgency($agency);
        $this->add($tenant, $data);
        $user = $this->operationFromUser($tenant, $data);
        $tenant->setUser($user);
        $this->em->persist($tenant);
        $this->upload($data, $tenant);
        $this->em->flush();
        if ($mode !== 'IMPORT') {
            $this->tenantSms->create($tenant);
        }
        return $tenant;
    }

      /**
     * Ajouter un prospect
     * @param object $data
     * @param Agency $agency
     * @param string|null $mode
     * @throws ExceptionApi
     * @return Tenant|void
     */
    public function convertir(object $data, Agency $agency, ?string $mode)
    {
       
        // $this->checkRequirements($data, $agency, $mode = null);
    
        $prospect = $this->prospectRepository->findOneByUuid($data->uuid);
       
        // if ($prospect->getConvertir() == Prospect::CONVERTIR["OUI"]) {
        //     throw new ExceptionApi(
        //         'Ce nom d\'utilisateur ' . $data->email . ' est déjà lié à un compte utilisateur.',
        //         ['msg' => 'Ce nom d\'utilisateur ' . $data->email . ' est déjà lié à un compte utilisateur.'],
        //         Response::HTTP_UNPROCESSABLE_ENTITY
        //     );
        // }
        // $prospect
        //     ->setConvertir(Prospect::CONVERTIR["OUI"]);
     
        $tenant = new Tenant();
        $tenant
            ->setFolderUuid(isset($data->folderUuid) ? $this->type->text($data->folderUuid) : null)
            ->setAgency($agency)
        ;

        $tenant
            ->setEmail(isset($data->email) && TypeVariable::is_not_null($data->email) ? $data->email : null)
            ->setProfession(isset($data->profession) && TypeVariable::is_not_null($data->profession) ? $data->profession : null)
            ->setCodePostal(isset($data->adresse) && TypeVariable::is_not_null($data->adresse) ? $data->adresse : null)
            ->setNom(isset($data->nom) && TypeVariable::is_not_null($data->nom) ? $data->nom : null)
            ->setTelephone(isset($data->telephone) && TypeVariable::is_not_null($data->telephone) ? $this->type->not_carractere($data->telephone) : null)
            ->setSecondTelephone(isset($data->second_telephone) && TypeVariable::is_not_null($data->second_telephone) ? $this->type->not_carractere($data->second_telephone) : null)
            ->setCivilite(isset($data->civilite) && TypeVariable::is_not_null($data->civilite) ? $data->civilite : null)
            ->setDateN(isset($data->dateN) && TypeVariable::is_not_null($data->dateN) ? $this->type->date($data->dateN) : null)
            ->setLieuN(isset($data->lieuN) && TypeVariable::is_not_null($data->lieuN) ? $data->lieuN : null)
            ->setSexe(isset($data->sexe) && TypeVariable::is_not_null($data->sexe) ? $data->sexe : null)
            ->setNaturePiece(isset($data->piece) && TypeVariable::is_not_null($data->piece) ? $data->piece : null)
            ->setDateEmission(isset($data->dateEmission) && TypeVariable::is_not_null($data->dateEmission) ? $this->type->date($data->dateEmission) : null)
            ->setNumPiece(isset($data->numPiece) && TypeVariable::is_not_null($data->numPiece) ? $data->numPiece : null)
            ->setDateExpirePiece(isset($data->dateExpire) && TypeVariable::is_not_null($data->dateExpire) ? $this->type->date($data->dateExpire) : null)
            ->setType(Tenant::TYPE['PARTICULIER'])
            ->setNationalite(isset($data->nationalite) && TypeVariable::is_not_null($data->nationalite) ? $data->nationalite : null)
            ->setSituationMatrimoniale(isset($data->situation) && TypeVariable::is_not_null($data->situation) ? $data->situation : null)
        ;

        $user = $this->operationFromUser($tenant, $data);
        $tenant->setUser($user);
        $this->em->persist($prospect);
        $this->em->persist($tenant);
        $this->upload($data, $tenant);
        $this->em->flush();
        return $prospect;
    }

    /**
     * Modifier un locataire
     * @param object $data
     * @param string $uuid
     * @throws ExceptionApi
     * @return Tenant
     */
    public function update(object $data, string $uuid): Tenant
    {
     
        /** @var Tenant */
        $tenant = $this->tenantRepository->findOneByUuid($uuid);
        $this->checkRequirements($data, $tenant->getAgency(), $tenant);

        $folderUuid = $tenant->getFolder() ? $tenant->getFolder()->getUuid() : null;
        $this->add($tenant, $data);

        $this->upload($data, $tenant);
        if (count($data->folders) > 0) {
            // supprimer des fichiers dans le dossier du locataire
            foreach ($data->folders as $item) {
                $file = $this->fileRepository->findOneByUuid($item->uuid);
                $this->uploaderManager->deleteFile($item->path);
                $this->em->remove($file);
            }
        } else {
            if ($folderUuid) {
                // suppression complet du dossier du locataire
                $this->deleteFolder($tenant, $data, $folderUuid);
            } else {
                // pas de suppression donc liaison du dossier au locataire
                if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                    $tenant->setFolderUuid($data->folderUuid);
                }
            }
        }

        $user = $this->updateUserFromTenant($tenant, $data);
        $tenant->setUser($user);
        $this->em->persist($tenant);
        $this->em->flush();
        return $tenant;
    }

    /**
     * Supprimer un locataire
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        $tenant = $this->tenantRepository->findOneBy(['agency' => $agency, 'uuid' => $uuid]);
        if (!$tenant) {
            throw new ExceptionApi(
                'Locataire introuvable.',
                ['msg' => 'Locataire introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $contract = $this->contractRepository->findOneBy(['agency' => $agency, 'tenant' => $tenant]);
        if ($contract) {
            throw new ExceptionApi(
                'Ce locataire ne peut être supprimé cas il existe un contrat lié à ce locataire.',
                ['msg' => 'Ce locataire ne peut être supprimé cas il existe un contrat lié à ce locataire.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($tenant);
        $this->em->flush();
    }

    /**
     * Supprimer une fichier
     * @param Tenant $tenant
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(Tenant $tenant, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $tenant->setFolder(null);
        } else {
            $tenant->setFolderUuid($folderUuid);
        }
    }

    /**
     * Enregistrement d'user de type locataire
     * @param Tenant $tenant
     * @param object $data
     * @return User
     */
    public function operationFromUser(Tenant $tenant, object $data): User
    {
        $password = Fonctions::password(8);
        // $password = $tenant->getTelephone();
        /** @var User */
        $user = $tenant->getUser();
        $user = $user ? $user : new User();
        $user
            ->setNom($tenant->getNom())
            ->setEmail(isset($data->email) && TypeVariable::is_not_null($data->email) ? $data->email : null)
            ->setIsEnabled(true)
            ->setTelephone($tenant->getTelephone())
            ->setCivilite($tenant->getCivilite())
            ->setUsername($tenant->getEmail() ? $tenant->getEmail() : $tenant->getTelephone())
            ->setPassword($this->passwordEncoder->encodePassword($user, $password));
        $this->em->persist($user);
        $this->securityMailing->userCreate($user, $password, $tenant->getAgency());
        return $user;
    }

    /**
     * Enregistrement d'user de type locataire
     * @param Tenant $tenant
     * @param object $data
     * @return User
     */
    public function updateUserFromTenant(Tenant $tenant, object $data): User
    {
        
        /** @var User */
        $user = $tenant->getUser();
        $user = $user ? $user : new User();
        $user
            ->setNom($tenant->getNom())
            ->setEmail(isset($data->user->email) && TypeVariable::is_not_null($data->user->email) ? $data->user->email : null)
            ->setTelephone($tenant->getTelephone())
            ->setCivilite($tenant->getCivilite())
            ->setUsername(isset($data->email) && TypeVariable::is_not_null($data->user->email) ? $data->email : $this->type->not_carractere($data->telephone));
        $this->em->persist($user);
        return $user;
    }

    /**
     * Add fonction
     * @param Tenant $tenant
     * @param object $data
     * @return void
     */
    public function add(Tenant $tenant, object $data)
    {
        $tenant
            ->setEmail(isset($data->email) && TypeVariable::is_not_null($data->email) ? $data->email : null)
            ->setProfession(isset($data->profession) && TypeVariable::is_not_null($data->profession) ? $data->profession : null)
            ->setCodePostal(isset($data->codePostal) && TypeVariable::is_not_null($data->codePostal) ? $data->codePostal : null)
            ->setNom(isset($data->nom) && TypeVariable::is_not_null($data->nom) ? $data->nom : null)
            ->setTelephone(isset($data->telephone) && TypeVariable::is_not_null($data->telephone) ? $this->type->not_carractere($data->telephone) : null)
            ->setCivilite(isset($data->civilite) && TypeVariable::is_not_null($data->civilite) ? $data->civilite : null)
            ->setDateN(isset($data->dateN) && TypeVariable::is_not_null($data->dateN) ? $this->type->date($data->dateN) : null)
            ->setLieuN(isset($data->lieuN) && TypeVariable::is_not_null($data->lieuN) ? $data->lieuN : null)
            ->setDomicile(isset($data->domicile) && TypeVariable::is_not_null($data->domicile) ? $data->domicile : null)
            ->setSexe(isset($data->sexe) && TypeVariable::is_not_null($data->sexe) ? $data->sexe : null)
            ->setNaturePiece(isset($data->naturePiece) && TypeVariable::is_not_null($data->naturePiece) ? $data->naturePiece : null)
            ->setAutrePiece(isset($data->autrePiece) && TypeVariable::is_not_null($data->autrePiece) ? $data->autrePiece : null)
            ->setDateEmission(isset($data->dateEmission) && TypeVariable::is_not_null($data->dateEmission) ? $this->type->date($data->dateEmission) : null)
            ->setNumPiece(isset($data->numPiece) && TypeVariable::is_not_null($data->numPiece) ? $data->numPiece : null)
            ->setDateExpirePiece(isset($data->dateExpirePiece) && TypeVariable::is_not_null($data->dateExpirePiece) ? $this->type->date($data->dateExpirePiece) : null)
            ->setSignatureAutorite(isset($data->signatureAutorite) && TypeVariable::is_not_null($data->signatureAutorite) ? $data->signatureAutorite : null)
            ->setType(isset($data->type) && TypeVariable::is_not_null($data->type) ? $data->type : null)
            ->setNationalite(isset($data->nationalite) && TypeVariable::is_not_null($data->nationalite) ? $data->nationalite : null)
            ->setSituationMatrimoniale(isset($data->situationMatrimoniale) && TypeVariable::is_not_null($data->situationMatrimoniale) ? $data->situationMatrimoniale : null)
            ->setEnfant(isset($data->enfant) && TypeVariable::is_not_null($data->enfant) ? $this->type->integer($data->enfant) : null)
            ->setNomUrgence(isset($data->nomUrgence) && TypeVariable::is_not_null($data->nomUrgence) ? $data->nomUrgence : null)
            ->setAffiniteUrgence(isset($data->affiniteUrgence) && TypeVariable::is_not_null($data->affiniteUrgence) ? $data->affiniteUrgence : null)
            ->setAutreAffinite(isset($data->autreAffinite) && TypeVariable::is_not_null($data->autreAffinite) ? $data->autreAffinite : null)
            ->setContactUrgence(isset($data->contactUrgence) && TypeVariable::is_not_null($data->contactUrgence) ? $this->type->not_carractere($data->contactUrgence) : null)
            ->setNcc(isset($data->ncc) && TypeVariable::is_not_null($data->ncc) ? $data->ncc : null)
            ->setNrc(isset($data->nrc) && TypeVariable::is_not_null($data->nrc) ? $data->nrc : null)
            ->setCapital(isset($data->capital) && TypeVariable::is_not_null($data->capital) ? $this->type->float($data->capital) : null)
            ->setSiegeSocial(isset($data->siegeSocial) && TypeVariable::is_not_null($data->siegeSocial) ? $data->siegeSocial : null)
            ->setNomResponsable(isset($data->nomResponsable) && TypeVariable::is_not_null($data->nomResponsable) ? $data->nomResponsable : null)
            ->setPosteOccupe(isset($data->posteOccupe) && TypeVariable::is_not_null($data->posteOccupe) ? $data->posteOccupe : null)
            ->setTelResponsable(isset($data->telResponsable) && TypeVariable::is_not_null($data->telResponsable) ? $this->type->not_carractere($data->telResponsable) : null)
            ->setNumbWhatsapp(isset($data->numbWhatsapp) && TypeVariable::is_not_null($data->numbWhatsapp) ? $this->type->not_carractere($data->numbWhatsapp) : null);
    }

    /**
     * Upload d'image et de fichiers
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

    /**
     * Validation
     * @param Agency $agency
     * @param object $data
     * @param Tenant|null $tenant
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency, ?Tenant $tenant)
    {
        // if (isset($data->user->email) && TypeVariable::is_not_null($data->user->email))
        //     $this->apiVeriffManager->apiMailer(isset($data->user->email) ? $data->user->email : null);

        // if (isset($data->contact) && $data->contact)
        //     $this->apiVeriffManager->apiPhone(isset($data->contact) ? $data->contact : null);

        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à ces données.",
                ["msg" => "Vous n'avez pas accès à ces données."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!isset($data->type) || (isset($data->type) && !TypeVariable::is_not_null($data->type))) {
            throw new ExceptionApi(
                "Veuillez préciser le type de propriétaire que vous comptez enrégistrer.",
                ["msg" => "Veuillez préciser le type de propriétaire que vous comptez enrégistrer."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
       
        //Si l'email existe
        if (isset($data->email) && TypeVariable::is_not_null($data->email)) {
            //S'il existe un user avec le meme email
            /** @var User */
            $checkEmail = $this->userRepository->findOneByEmail($data->email);
            if (!($tenant && $tenant->getUser()->getEmail() === $data->email)) {
                if ($checkEmail) {
                    throw new ExceptionApi(
                        'L\'email ' . $data->email . ' est déjà lié à un compte utilisateur.',
                        ['msg' => 'L\'email ' . $data->email . ' est déjà lié à un compte utilisateur.'],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
            
            //S'il existe un user avec le meme username
            /** @var User */
            $checkUsername = $this->userRepository->findOneByUsername($data->email);
            if (!($tenant && $tenant->getUser()->getUsername() === $data->email)) {
                if ($checkUsername) {
                    throw new ExceptionApi(
                        'Ce nom d\'utilisateur ' . $data->email . ' est déjà lié à un compte utilisateur.',
                        ['msg' => 'Ce nom d\'utilisateur ' . $data->email . ' est déjà lié à un compte utilisateur.'],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
        }
        if (isset($data->email) && !TypeVariable::is_not_null($data->email) && TypeVariable::is_not_null($data->telephone)) {
            //S'il existe un user avec le meme username, mais cette fois avec le numero de telephone
            /** @var User */
            $checkContact = $this->userRepository->findOneByUsername($this->type->not_carractere($data->telephone));
            if (!($tenant && $tenant->getTelephone() === $this->type->not_carractere($data->telephone))) {
                if ($checkContact) {
                    throw new ExceptionApi(
                        'Le contact ' . $data->telephone . ' est déjà lié à un compte utilisateur.',
                        ['msg' => 'Le contact ' . $data->telephone . ' est déjà lié à un compte utilisateur.'],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
        }
    }

    public function withoutOutdatedContracts($tenants) {
        $filtered = [];

        if ($tenants && count($tenants) > 0) {
            foreach ($tenants as $tenant) {
                $contracts = $tenant->getContracts();
    
                // Check if the tenant has any contracts with "etat" not equal to "RESILIE"
                $hasActiveContracts = false;
                foreach ($contracts as $contract) {
                    if ($contract->getEtat() !== Contract::ETAT['RESILIE']) {
                        $hasActiveContracts = true;
                        break; // No need to check further, we found an active contract
                    }
                }
    
                // If no active contracts were found, add the tenant to the filtered array
                if (!$hasActiveContracts) {
                    $filtered[] = $tenant;
                }

                if (count($contracts) === 0) {
                    $filtered[] = $tenant;
                }
            }
        }

        return $filtered;
    }

    public function withoutOnlyOutdatedContracts($tenants) {
        $filtered = [];
    
        if ($tenants && count($tenants) > 0) {
            foreach ($tenants as $tenant) {
                $contracts = $tenant->getContracts();
    
                // Check if all contracts are "RESILIE"
                $allContractsResilie = true;
                foreach ($contracts as $contract) {
                    if ($contract->getEtat() !== Contract::ETAT['RESILIE']) {
                        $allContractsResilie = false;
                        break; // No need to check further, we found a non-"RESILIE" contract
                    }
                }
    
                // If not all contracts are "RESILIE," add the tenant to the filtered array
                if (!$allContractsResilie) {
                    $filtered[] = $tenant;
                }

                if (count($contracts) === 0) {
                    $filtered[] = $tenant;
                }
            }
        }
    
        return $filtered;
    }
}
