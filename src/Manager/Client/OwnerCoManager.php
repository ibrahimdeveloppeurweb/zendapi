<?php

namespace App\Manager\Client;

use App\Entity\Accounting\Account;
use App\Sms\OwnerSms;
use App\Utils\Fonctions;
use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\House;
use App\Entity\Client\Owner;
use App\Entity\Client\Mandate;
use App\Entity\Client\OwnerCo;
use App\Entity\Trustee\FinancialSituation;
use App\Exception\ExceptionApi;
use App\Helpers\EntityHelper;
use App\Mailing\SecurityMailing;
use App\Manager\Api\ApiVeriffManager;
use App\Manager\Extra\UploaderManager;
use App\Repository\Accounting\AccountingSettingRepository;
use App\Repository\Accounting\AccountRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\UserRepository;
use App\Repository\Extra\FileRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\HouseRepository;

use App\Repository\Client\MandateRepository;
use App\Repository\Client\OwnerCoRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Trustee\TrusteeRepository;
use Proxies\__CG__\App\Entity\Trustee\FinancialSituation as TrusteeFinancialSituation;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Validator\Constraints\Date;

class OwnerCoManager
{
    private $em;
    /** @var User */
    private $user;
    private $type;
    private $ownerSms;
    private $userRepository;
    private $fileRepository;
    private $passwordEncoder;
    private $ownerCoRepository;
    private $uploaderManager;
    private $houseRepository;
    private $securityMailing;
    private $apiVeriffManager;
    private $mandateRepository;
    private $trusteeRepository;
    private $accountRepository;
    private $accountingSettingRepository;
    private $homeCoRepository;
    public function __construct(
        TypeVariable $type,
        OwnerSms $ownerSms,
        EntityManagerInterface $em,
        UserRepository $userRepository,
        FileRepository $fileRepository,
        SecurityMailing $securityMailing,
        OwnerCoRepository $ownerCoRepository,
        UploaderManager $uploaderManager,
        HouseRepository $houseRepository,
        HomeCoRepository $homeCoRepository,
        ApiVeriffManager $apiVeriffManager,
        TokenStorageInterface $tokenStorage,
        MandateRepository $mandateRepository,
        TrusteeRepository $trusteeRepository,
        UserPasswordEncoderInterface $passwordEncoder,
        AccountRepository $accountRepository,
        AccountingSettingRepository $accountingSettingRepository
    ) {
        $this->em = $em;
        $this->type = $type;
        $this->ownerSms = $ownerSms;
        $this->fileRepository = $fileRepository;
        $this->userRepository = $userRepository;
        $this->securityMailing = $securityMailing;
        $this->houseRepository = $houseRepository;
        $this->uploaderManager = $uploaderManager;
        $this->passwordEncoder = $passwordEncoder;
        $this->ownerCoRepository = $ownerCoRepository;
        $this->apiVeriffManager = $apiVeriffManager;
        $this->mandateRepository = $mandateRepository;
        $this->trusteeRepository = $trusteeRepository; 
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
        $this->accountRepository = $accountRepository;
        $this->accountingSettingRepository = $accountingSettingRepository;
        $this->homeCoRepository = $homeCoRepository;
    }

    /**
     * Ajouter un propriétaire
     * @param object $data
     * @param Agency $agency
     * @param string|null $mode
     * @throws ExceptionApi
     * @return OwnerCo|void
     */
    public function create(object $data, Agency $agency, string $mode = null)
    {
        
        $this->checkRequirements($data, $agency);
        $ownerco = new OwnerCo();
        $ownerco
            ->setAgency($this->user->getAgency())
            ->setFolderUuid(isset($data->folderUuid) ? $data->folderUuid : null);
           
        $this->add($data, $ownerco);
    

        $this->em->persist($ownerco);
        
        $this->upload($data, $ownerco, $agency);
        $this->em->flush();
      
        return $ownerco;
    }

    /**
     * Modifier un propriétaire
     * @param object $data
     * @param string $owner
     * @throws ExceptionApi
     * @return Owner
     */
    public function update(object $data, string $ownerco): OwnerCo
    {
        /** @var OwnerCo */
        $ownerco = $this->ownerCoRepository->findOneByUuid($ownerco);
        $this->checkRequirements($data, $ownerco->getAgency(), $ownerco);

        $folderUuid = $ownerco->getFolder() ? $ownerco->getFolder()->getUuid() : null;
        $this->add($data, $ownerco);
      

        $this->upload($data, $ownerco);
        if (count($data->folders) > 0) {
            // supprimer des fichiers dans le dossier du proprietaire
            foreach ($data->folders as $item) {
                $file = $this->fileRepository->findOneByUuid($item->uuid);
                $this->uploaderManager->deleteFile($item->path);
                $this->em->remove($file);
            }
        } else {
            if ($folderUuid) {
                // suppression complet du dossier du proprietaire
                $this->deleteFolder($ownerco, $data, $folderUuid);
            } else {
                // pas de suppression donc liaison du dossier au proprietaire
                if (isset($data->folderUuid) && TypeVariable::is_not_null($data->folderUuid) && $data->folderUuid !== "DELETE") {
                    $ownerco->setFolderUuid($data->folderUuid);
                }
            }
        }
        $this->em->persist($ownerco);
        $this->em->flush();

        // if (isset($data->syndic) && $data->syndic !== '' && $data->syndic !== null && $data->syndic !== 'null') {
        //     $trustee = $this->trusteeRepository->findOneByUuid($data->syndic);
        //     // $this->financement($data, $owner, $owner->getAgency(), $trustee);
        // }

        return $ownerco;
    }

  

    /**
     * Supprimer un fichier
     * @param OwnerCo $owner
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(OwnerCo $ownerco, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $ownerco->setFolder(null);
        } else {
            $ownerco->setFolderUuid($folderUuid);
        }
    }

    /**
     * Supprimer un propriétaire
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
       
        /** @var OwnerCo */
        $ownerco = $this->ownerCoRepository->findOneBy(['agency' => $agency, 'uuid' => $uuid]);
        
        if (!$ownerco) {
            throw new ExceptionApi(
                'Propriétaire introuvable.',
                ['msg' => 'Propriétaire introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        // $mandates = ($ownerco->getTrustee() !== null)? $ownerco->getTrustee()->getMandates(): [];
        // if (count($mandates)>0) {
        //     throw new ExceptionApi(
        //         'Ce co-propriétaire ne peut être supprimé, cas il existe un mandat lié à ce co-propriétaire.',
        //         ['msg' => 'Ce co-propriétaire ne peut être supprimé, cas il existe un mandat lié à ce co-propriétaire.'],
        //         Response::HTTP_UNPROCESSABLE_ENTITY
        //     );
        // }
       
        $this->em->remove($ownerco);
        $this->em->flush();
    }


    /**
     * Supprimer un propriétaire
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function  deleteSituation(FinancialSituation $element)
    {  
        $this->em->remove($element);
        $this->em->flush();
    }

    /**
     * Ajout d'un utilisateur propriétaire
     * @param Owner $owner
     * @param object $data
     * @return User
     */
    public function operationFromUser(OwnerCo $ownerco, object $data)
    {
        $password = Fonctions::password(8);
        // $password = $owner->getTelephone();
        /** @var User */
        $user = $ownerco->getUser();
        $user = $user ? $user : new User();
        $user
            ->setNom($ownerco->getNom())
            ->setEmail(isset($data->user->email) && TypeVariable::is_not_null($data->user->email) ? $data->user->email : null)
            ->setIsEnabled(true)
            ->setTelephone($ownerco->getTelephone())
            ->setCivilite($ownerco->getCivilite())
            ->setUsername(isset($data->user->email) && TypeVariable::is_not_null($data->user->email) ? $data->user->email : $this->type->not_carractere($data->telephone))
            ->setPassword($this->passwordEncoder->encodePassword($user, $password));
        $this->em->persist($user);
        $this->securityMailing->userCreate($user, $password, $ownerco->getAgency());
        return $user;
    }

    /**
     * Add function
     * @param object $data
     * @param OwnerCo $ownerco
     * @return void
     */
    public function add(object $data, OwnerCo $ownerco)
    {
        $trustee= null;
      
                if (isset($data->trustee) && $data->trustee !== '' && $data->trustee !== null && $data->trustee !== 'null') {
                    $trustee = $this->trusteeRepository->findOneByUuid($data->trustee);
                    $ownerco
                        ->setTrustee($trustee);
                }

        $ownerco
            ->setProfession(isset($data->profession) && TypeVariable::is_not_null($data->profession) ? $data->profession : null)
            ->setCivilite(isset($data->civilite) && TypeVariable::is_not_null($data->civilite) ? $data->civilite : null)
            ->setNom(isset($data->nom) && TypeVariable::is_not_null($data->nom) ? $data->nom : null)
            ->setCode(isset($data->code) && TypeVariable::is_not_null($data->code) ? $data->code : null)
            ->setCodePostal(isset($data->codePostal) && TypeVariable::is_not_null($data->codePostal) ? $data->codePostal : null)
            ->setTelephone(isset($data->telephone) && TypeVariable::is_not_null($data->telephone) ? $this->type->not_carractere($data->telephone) : null)
            ->setEmail(isset($data->user->email) && TypeVariable::is_not_null($data->user->email) ? $data->user->email : null)
            ->setNcc(isset($data->ncc) && TypeVariable::is_not_null($data->ncc) && $data->type === 'ENTREPRISE' ? $data->ncc : null)
            ->setSexe(isset($data->sexe) && TypeVariable::is_not_null($data->sexe) ? $data->sexe : null)
            ->setType(isset($data->type) && TypeVariable::is_not_null($data->type) ? $data->type : null) 
            ->setAutorisationNotif(isset($data->autorisation) && TypeVariable::is_not_null($data->autorisation) ? Owner::AUTORISATION_NOTIFIER[\strtoupper($data->autorisation)] : null);
        /*
            ->setDateN(isset($data->dateN) && TypeVariable::is_not_null($data->dateN) ? $this->type->date($data->dateN) : null)
            ->setLieuN(isset($data->lieuN) && TypeVariable::is_not_null($data->lieuN) ? $data->lieuN : null)
            ->setDomicile(isset($data->domicile) && TypeVariable::is_not_null($data->domicile) ? $data->domicile : null)
            ->setNaturePiece(isset($data->naturePiece) && TypeVariable::is_not_null($data->naturePiece) ? $data->naturePiece : null)
            ->setAutrePiece(isset($data->autrePiece) && TypeVariable::is_not_null($data->autrePiece) ? $data->autrePiece : null)
            ->setDateEmission(isset($data->dateEmission) && TypeVariable::is_not_null($data->dateEmission) ? $this->type->date($data->dateEmission) : null)
            ->setNumPiece(isset($data->numPiece) && TypeVariable::is_not_null($data->numPiece) ? $data->numPiece : null)
            ->setDateExpirePiece(isset($data->dateExpirePiece) && TypeVariable::is_not_null($data->dateExpirePiece) ? $this->type->date($data->dateExpirePiece) : null)
            ->setSignatureAutorite(isset($data->signatureAutorite) && TypeVariable::is_not_null($data->signatureAutorite) ? $data->signatureAutorite : null)
            ->setNationalite(isset($data->nationalite) && TypeVariable::is_not_null($data->nationalite) && $data->type === 'PARTICULIER' ? $data->nationalite : null)
            ->setSituationMatrimoniale(isset($data->situationMatrimoniale) && TypeVariable::is_not_null($data->situationMatrimoniale) && $data->type === 'PARTICULIER' ? $data->situationMatrimoniale : null)
            ->setEnfant(isset($data->enfant) && TypeVariable::is_not_null($data->enfant) && $this->type->integer($data->type === 'PARTICULIER' ? $data->enfant : null))
            ->setNomUrgence(isset($data->nomUrgence) && TypeVariable::is_not_null($data->nomUrgence) && $data->type === 'PARTICULIER' ? $data->nomUrgence : null)
            ->setAffiniteUrgence(isset($data->affiniteUrgence) && TypeVariable::is_not_null($data->affiniteUrgence) && $data->type === 'PARTICULIER' ? $data->affiniteUrgence : null)
            ->setAutreAffinite(isset($data->autreAffinite) && TypeVariable::is_not_null($data->autreAffinite) && $data->type === 'PARTICULIER' ? $data->autreAffinite : null)
            ->setContactUrgence(isset($data->contactUrgence) && TypeVariable::is_not_null($data->contactUrgence) && $data->type === 'PARTICULIER' ? $this->type->not_carractere($data->contactUrgence) : null)
            ->setNrc(isset($data->nrc) && TypeVariable::is_not_null($data->nrc) && $data->type === 'ENTREPRISE' ? $data->nrc : null)
            ->setCapital(isset($data->capital) && TypeVariable::is_not_null($data->capital) && $data->type === 'ENTREPRISE' ? $data->capital : null)
            ->setSiegeSocial(isset($data->siegeSocial) && TypeVariable::is_not_null($data->siegeSocial) && $data->type === 'ENTREPRISE' ? $data->siegeSocial : null)
            ->setNomResponsable(isset($data->nomResponsable) && TypeVariable::is_not_null($data->nomResponsable) && $data->type === 'ENTREPRISE' ? $data->nomResponsable : null)
            ->setPosteOccupe(isset($data->posteOccupe) && TypeVariable::is_not_null($data->posteOccupe) && $data->type === 'ENTREPRISE' ? $data->posteOccupe : null)
            ->setTelResponsable(isset($data->telResponsable) && TypeVariable::is_not_null($data->telResponsable) && $data->type === 'ENTREPRISE' ? $this->type->not_carractere($data->telResponsable) : null);*/


        if (isset($data->account) && $data->account !== null) {
            $account = is_object($data->account) ? $this->accountRepository->findOneByUuid($data->account->uuid) :
                $this->accountRepository->findOneByUuid($data->account);
            $ownerco->setAccount($account);
            $this->createAuxiliaryAccount($ownerco, $account, $data->numero);
        }
    }

    /**
     * Ajout de fichier
     * @param object $data
     * @param mixed $entity
     * @return void
     */
    public function upload(object $data, $entity)
    {
        if (isset($data->files) && $data->files)
            foreach ($data->files as $item) {
                $this->uploaderManager->create($item, $entity);
            }
    }

    public function createAuxiliaryAccount(OwnerCo $ownerco, Account $parent, $customNumber)
    {
        $numero =  $this->genererNumero($this->user->getAgency(), $customNumber);
        $auxiliary = $this->accountRepository->findOneBy([
            'agency' => $this->user->getAgency(),
            'numero' => $numero
        ]) ? $this->accountRepository->findOneBy([
            'agency' => $this->user->getAgency(),
            'numero' => $numero
        ]) : new Account();

        $auxiliary->setAgency($this->user->getAgency())
            ->setIsAuxiliary(true)
            ->setLibelle($ownerco->getNom())
            ->setClasseParent($parent)
            ->setModel($parent->getModel())
            ->setBaseNumero($customNumber)
            ->setNumero($numero)
            ->setOwnerCo($ownerco)
            ->setEtat(EntityHelper::ETAT['ACTIF']);

        $this->em->persist($auxiliary);
    }

    public function addPaddingToCode(string $code, int $maxLength = 6): string
    {
        $codeLength = strlen($code);
        if ($codeLength >= $maxLength) {
            return $code; // code is already at or above the desired length
        }

        $paddingLength = $maxLength - $codeLength;
        $padding = str_repeat('0', $paddingLength); // add '0' padding

        return $code . $padding;
    }

    public function genererNumero(Agency $agency, $numero)
    {

        $accountingSetting = $this->accountingSettingRepository->findByAgency($agency);

        $settings =  (count($accountingSetting) > 0) ? $accountingSetting[0] : null;

        $accountLength = $settings ? $settings->getGeneralAccountLength() : 6;

        return $numero = $this->addPaddingToCode($numero, $accountLength);
    }

    /**
     * Validation
     * @param object $data
     * @param Agency $agency
     * @param Owner|null $owner
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency, ?OwnerCo $ownerco = null)
    {
        if (!isset($data->nom)) {
            throw new ExceptionApi(
                'nom/raison sociale non definie',
                ['msg' => 'nom/raison sociale non definie.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );

            $ownerco = $this->ownerCoRepository->findOneBy(['nom' => $data->nom,'type' => $data->type]);
            if ($ownerco && !$data->uuid) {
                throw new ExceptionApi(
                    'Ce  nom est déja lié à un propriétaire.',
                    ['msg' => 'Ce nom est déja lié à un propriétaire.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }

        }
       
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
        if (!isset($data->code)) {
            throw new ExceptionApi(
                "Veuillez renseigner le code du propriétaire que vous comptez enrégistrer.",
                ["msg" => "Veuillez renseigner le code du propriétaire que vous comptez enrégistrer."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $ownerco = $this->ownerCoRepository->findOneBy(['agency' => $agency, 'code' => $data->code]);
        if ($ownerco && !$data->uuid) {
            throw new ExceptionApi(
                'Ce code est déja lié à un propriétaire.',
                ['msg' => 'Ce code est déja lié à un propriétaire.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        //Si l'email existe
        if (isset($data->user->email) && TypeVariable::is_not_null($data->user->email)) {
            //S'il existe un user avec le meme email
            /** @var User */
            $checkEmail = $this->userRepository->findOneByEmail($data->user->email);
            /* if (!($owner && $owner->getUser()->getEmail() === $data->user->email)) {
                if ($checkEmail) {
                    throw new ExceptionApi(
                        'L\'email ' . $data->user->email . ' est déjà lié à un compte utilisateur.',
                        ['msg' => 'L\'email ' . $data->user->email . ' est déjà lié à un compte utilisateur.'],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            } */
            //S'il existe un user avec le meme username
            /** @var User */
            $checkUsername = $this->userRepository->findOneByUsername($data->user->email);
            /* if (!($owner && $owner->getUser()->getUsername() === $data->user->email)) {
                if ($checkUsername) {
                    throw new ExceptionApi(
                        'Ce nom d\'utilisateur ' . $data->user->email . ' est déjà lié à un compte utilisateur.',
                        ['msg' => 'Ce nom d\'utilisateur ' . $data->user->email . ' est déjà lié à un compte utilisateur.'],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            } */
        }
        if (isset($data->user->email) && !TypeVariable::is_not_null($data->user->email) && TypeVariable::is_not_null($data->telephone)) {
            //S'il existe un user avec le meme username, mais cette fois avec le numero de telephone
            /** @var User */
            /* $checkContact = $this->userRepository->findOneByUsername($this->type->not_carractere($data->telephone));
            if (!($owner && $owner->getTelephone() === $this->type->not_carractere($data->telephone))) {
                if ($checkContact) {
                    throw new ExceptionApi(
                        'Le contact ' . $data->telephone . ' est déjà lié à un compte utilisateur.',
                        ['msg' => 'Le contact ' . $data->telephone . ' est déjà lié à un compte utilisateur.'],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            } */
        }

        if (!isset($data->autorisation) || (isset($data->autorisation) && !TypeVariable::is_not_null($data->autorisation))) {
            throw new ExceptionApi(
                "Veuillez l'autorisation de notification svp.",
                ["msg" => "Veuillez l'autorisation de notification svp."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        } else {
            if (($data->autorisation == 'MAIL' || $data->autorisation == 'SMS_MAIL') && (!isset($data->user->email) || (isset($data->user->email) && !TypeVariable::is_not_null($data->user->email)))) {
                throw new ExceptionApi(
                    "Veuillez saisir l'email du propriétaire svp.",
                    ["msg" => "Veuillez saisir l'email du propriétaire svp."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            } else if (($data->autorisation == 'SMS' || $data->autorisation == 'SMS_MAIL') && (!isset($data->telephone) || (isset($data->telephone) && !TypeVariable::is_not_null($data->telephone)))) {
                throw new ExceptionApi(
                    "Veuillez saisir le contact du propriétaire svp.",
                    ["msg" => "Veuillez saisir le contact du propriétaire svp."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
    }
}
