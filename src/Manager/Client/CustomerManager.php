<?php

namespace App\Manager\Client;

use App\Utils\Fonctions;
use App\Sms\CustomerSms;
use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Customer;
use App\Entity\Client\Prospect;
use App\Exception\ExceptionApi;
use App\Mailing\SecurityMailing;
use App\Manager\Api\ApiVeriffManager;
use App\Manager\Extra\UploaderManager;
use App\Repository\Extra\FileRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\CustomerRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\PromotionRepository;
use App\Repository\Client\SubdivisionRepository;
use App\Repository\Client\FolderCustomerRepository;
use App\Repository\Client\ProspectRepository;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class CustomerManager
{
    private $em;
    /** @var User */
    private $user;
    private $type;
    private $customerSms;
    private $userRepository;
    private $fileRepository;
    private $uploaderManager;
    private $passwordEncoder;
    private $securityMailing;
    private $folderRepository;
    private $apiVeriffManager;
    private $customerRepository;
    private $promotionRepository;
    private $subdivisionRepository;
    private $prospectRepository;
    public function __construct(
        TypeVariable $type,
        CustomerSms $customerSms,
        EntityManagerInterface $em,
        UserRepository $userRepository,
        FileRepository $fileRepository,
        SecurityMailing $securityMailing,
        UploaderManager $uploaderManager,
        ApiVeriffManager $apiVeriffManager,
        TokenStorageInterface $tokenStorage,
        CustomerRepository $customerRepository,
        PromotionRepository $promotionRepository,
        FolderCustomerRepository $folderRepository,
        SubdivisionRepository $subdivisionRepository,
        UserPasswordEncoderInterface $passwordEncoder,
        ProspectRepository $prospectRepository
    ) {
        $this->em = $em;
        $this->type = $type;
        $this->customerSms = $customerSms;
        $this->fileRepository = $fileRepository;
        $this->userRepository = $userRepository;
        $this->passwordEncoder = $passwordEncoder;
        $this->uploaderManager = $uploaderManager;
        $this->securityMailing = $securityMailing;
        $this->apiVeriffManager = $apiVeriffManager;
        $this->folderRepository = $folderRepository;
        $this->customerRepository = $customerRepository;
        $this->promotionRepository = $promotionRepository;
        $this->subdivisionRepository = $subdivisionRepository;
        $this->prospectRepository  = $prospectRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Ajouter un client
     * @param object $data
     * @param Agency $agency
     * @param string|null $mode
     * @throws ExceptionApi
     * @return Customer|void
     */
    public function create(object $data, Agency $agency, ?string $mode ,?bool $interface)
    {
        $this->checkRequirements($data, $agency, $mode = null);
    
       if ($interface) {
        $prospect = $this->prospectRepository->findOneByUuid($data->uuid);
        $prospect
            ->setConvertir(Prospect::CONVERTIR["OUI"]);
       }

        $customer = new Customer();
        $customer
            ->setFolderUuid(isset($data->folderUuid) ? $this->type->text($data->folderUuid) : null)
            ->setAgency($agency);
        $this->add($customer, $data);
        $user = $this->operationFromUser($customer, $data);
        $customer->setUser($user);
        $this->em->persist($customer);
        $this->upload($data, $customer);
        $this->em->flush();
        //Envoi d'SMS & MAIL
        if ($mode !== 'IMPORT') {
            $this->customerSms->create($customer);
            return $customer;
        }
    }

    /**
     * Modifier un client
     * @param string $customer
     * @param object $data
     * @throws ExceptionApi
     * @return Customer
     */
    public function update(string $customer, object $data): Customer
    {
        /** @var Customer */
        $customer = $this->customerRepository->findOneByUuid($customer);
        $this->checkRequirements($data, $customer->getAgency(), $customer);

        $folderUuid = $customer->getFolder() ? $customer->getFolder()->getUuid() : null;
        $this->add($customer, $data);
        $this->upload($data, $customer);
        if (count($data->folders) > 0) {
            // supprimer des fichiers dans le dossier du client
            foreach ($data->folders as $item) {
                $file = $this->fileRepository->findOneByUuid($item->uuid);
                $this->uploaderManager->deleteFile($item->path);
                $this->em->remove($file);
            }
        } else {
            if ($folderUuid) {
                // suppression complet du dossier du client
                $this->deleteFolder($customer, $data, $folderUuid);
            } else {
                // pas de suppression donc liaison du dossier au client
                if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                    $customer->setFolderUuid($data->folderUuid);
                }
            }
        }
        $this->em->persist($customer);
        $this->em->flush();
        return $customer;
    }

    /**
     * Supprimer un client
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        /** @var Customer */
        $customer = $this->customerRepository->findOneBy(['agency' => $agency, 'uuid' => $uuid]);
        if (!$customer) {
            throw new ExceptionApi(
                'Client introuvable.',
                ['msg' => 'Client introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $folder = $this->folderRepository->findOneBy(['agency' => $agency, 'customer' => $customer]);
        if ($folder) {
            throw new ExceptionApi(
                'Ce client ne peut être supprimé, cas il existe un dossier lié à ce client.',
                ['msg' => 'Ce client ne peut être supprimé, cas il existe un dossier lié à ce client.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($customer);
        $this->em->flush();
    }

    /**
     * Liste des clients
     * @param object $data
     * @param Agency $agency
     * @return array Customer
     */
    public function customerList(Object $data, Agency $agency)
    {
        $customers = [];
        // La liste des clients liées des promotions
        if(isset($data->type) && TypeVariable::is_not_null($data->type) && $data->type === 'PROMOTION'){
            if(isset($data->uuid) && TypeVariable::is_not_null($data->uuid)){
                $promotion = $this->promotionRepository->findOneByUuid($data->uuid);
                if($promotion){
                    $customers = $this->customerRepository->findAllCustomerByPromotion($promotion, $agency);
                }
            }
        }
        // La liste des clients liées des lotissements
        else if(isset($data->type) && TypeVariable::is_not_null($data->type) && $data->type === 'LOTISSEMENT'){
            if(isset($data->uuid) && TypeVariable::is_not_null($data->uuid)){
                $subdivision = $this->subdivisionRepository->findOneByUuid($data->uuid);
                if($subdivision){
                    $customers = $this->customerRepository->findAllCustomerBySubdivision($subdivision, $agency);
                }
            }
        }
        // La liste des clients ayant des impayés
        else if(isset($data->type) && TypeVariable::is_not_null($data->type) && $data->type === 'IMPAYE'){
            $customers = $this->customerRepository->findAllCustomerImpaye($agency);
        }
        // La liste des clients
        else{
            $customers = $this->customerRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
        }
        return $customers;
    }

    /**
     * Supprimer un fichier
     * @param Customer $customer
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(Customer $customer, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $customer->setFolder(null);
        } else {
            $customer->setFolderUuid($folderUuid);
        }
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

    /**
     * Ajout d'un utilisateur client
     * @param Customer $customer
     * @param object $data
     * @return User
     */
    public function operationFromUser(Customer $customer, object $data): User
    {
        $password = Fonctions::password(8);
        /** @var User */
        $user = $customer->getUser();
        $user = $user ? $user : new User();
        $user
            ->setNom($customer->getNom())
            ->setEmail(isset($data->user->email) && TypeVariable::is_not_null($data->user->email) ? $data->user->email : null)
            ->setIsEnabled(true)
            ->setTelephone($customer->getTelephone())
            ->setCivilite($customer->getCivilite())
            ->setUsername($customer->getEmail() ? $customer->getEmail() : $customer->getTelephone())
            ->setPassword($this->passwordEncoder->encodePassword($user, $password));
        $this->em->persist($user);
        $this->securityMailing->userCreate($user, $password, $customer->getAgency());
        return $user;
    }

    /**
     * Add function
     * @param Customer $customer
     * @param object $data
     * @return void
     */
    public function add(Customer $customer, object $data)
    {
        $customer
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
     * Validation
     * @param object $data
     * @param Agency $agency
     * @param Customer|null $customer
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency, ?Customer $customer = null)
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
            if (!($customer && $customer->getUser()->getEmail() === $data->email)) {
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
            if (!($customer && $customer->getUser()->getUsername() === $data->email)) {
                if ($checkUsername) {
                    throw new ExceptionApi(
                        'Ce nom d\'utilisateur ' . $data->user->email . ' est déjà lié à un compte utilisateur.',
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
            if (!($customer && $customer->getTelephone() === $this->type->not_carractere($data->telephone))) {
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
}
