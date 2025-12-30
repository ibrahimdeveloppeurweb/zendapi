<?php

namespace App\Manager\Client;

use App\Sms\OwnerSms;
use App\Utils\Fonctions;
use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Contract;
use App\Entity\Client\House;
use App\Entity\Client\Invoice;
use App\Entity\Client\Owner;
use App\Entity\Client\Mandate;
use App\Entity\Client\Payment;
use App\Entity\Client\Spent;
use App\Entity\Client\Wallet;
use App\Exception\ExceptionApi;
use App\Mailing\SecurityMailing;
use App\Manager\Api\ApiVeriffManager;
use App\Manager\Extra\UploaderManager;
use App\Repository\Admin\AgencyRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\UserRepository;
use App\Repository\Extra\FileRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\MandateRepository;
use App\Repository\Client\RentRepository;
use DateTime;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class OwnerManager
{
    private $em;
    /** @var User */
    private $user;
    private $type;
    private $ownerSms;
    private $userRepository;
    private $fileRepository;
    private $passwordEncoder;
    private $ownerRepository;
    private $uploaderManager;
    private $houseRepository;
    private $securityMailing;
    private $apiVeriffManager;
    private $mandateRepository;
    private $rentRepository;
    private $houseRepositorty;
    private $agencyRepository;
    public function __construct(
        TypeVariable $type,
        OwnerSms $ownerSms,
        EntityManagerInterface $em,
        UserRepository $userRepository,
        FileRepository $fileRepository,
        SecurityMailing $securityMailing,
        OwnerRepository $ownerRepository,
        UploaderManager $uploaderManager,
        HouseRepository $houseRepository,
        ApiVeriffManager $apiVeriffManager,
        TokenStorageInterface $tokenStorage,
        MandateRepository $mandateRepository,
        UserPasswordEncoderInterface $passwordEncoder,
        RentRepository $rentRepository,
        HouseRepository $houseRepositorty,
        AgencyRepository $agencyRepository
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
        $this->ownerRepository = $ownerRepository;
        $this->apiVeriffManager = $apiVeriffManager;
        $this->mandateRepository = $mandateRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
        $this->rentRepository= $rentRepository;
        $this->houseRepositorty = $houseRepositorty;
        $this->agencyRepository = $agencyRepository;
    }

    /**
     * Ajouter un propriétaire
     * @param object $data
     * @param Agency $agency
     * @param string|null $mode
     * @throws ExceptionApi
     * @return Owner|void
     */
    public function create(object $data, Agency $agency, string $mode = null)
    {
        $this->checkRequirements($data, $agency);
        $owner = new Owner();
        
        $wallet = $owner->getWallet() ? $owner->getWallet() : new Wallet();
        $wallet->setType(Wallet::TYPE['OWNER']);

        $owner
            ->setWallet($wallet)
            ->setAgency($this->user->getAgency())
            ->setFolderUuid(isset($data->folderUuid) ? $data->folderUuid : null);
        $this->add($data, $owner);
        $user = $this->operationFromUser($owner, $data);
        $owner->setUser($user);
        $this->em->persist($owner);
        $this->upload($data, $owner, $agency);
        $this->em->flush();
        if ($mode !== 'IMPORT') {
            $this->ownerSms->create($owner);
            return $owner;
        }
    }

    /**
     * Modifier un propriétaire
     * @param object $data
     * @param string $owner
     * @throws ExceptionApi
     * @return Owner
     */
    public function update(object $data, string $owner): Owner
    {
        /** @var Owner */
        $owner = $this->ownerRepository->findOneByUuid($owner);
        $this->checkRequirements($data, $owner->getAgency(), $owner);

        $folderUuid = $owner->getFolder() ? $owner->getFolder()->getUuid() : null;
        $this->add($data, $owner);
        $this->upload($data, $owner);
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
                $this->deleteFolder($owner, $data, $folderUuid);
            } else {
                // pas de suppression donc liaison du dossier au proprietaire
                if (isset($data->folderUuid) && TypeVariable::is_not_null($data->folderUuid) && $data->folderUuid !== "DELETE") {
                    $owner->setFolderUuid($data->folderUuid);
                }
            }
        }
        $this->em->persist($owner);
        $this->em->flush();
        return $owner;
    }

    /**
     * Supprimer un fichier
     * @param Owner $owner
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(Owner $owner, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $owner->setFolder(null);
        } else {
            $owner->setFolderUuid($folderUuid);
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
        /** @var Owner */
        $owner = $this->ownerRepository->findOneBy(['agency' => $agency, 'uuid' => $uuid]);
        if (!$owner) {
            throw new ExceptionApi(
                'Propriétaire introuvable.',
                ['msg' => 'Propriétaire introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        /** @var House[] */
        $houses = $this->houseRepository->findBy(['agency' => $agency, 'owner' => $owner]);
        /** @var Mandate */
        $mandate = $this->mandateRepository->findOneBy(['agency' => $agency, 'house' => $houses]);
        if ($mandate) {
            throw new ExceptionApi(
                'Ce propriétaire ne peut être supprimé, cas il existe un mandat lié à ce propriétaire.',
                ['msg' => 'Ce propriétaire ne peut être supprimé, cas il existe un mandat lié à ce propriétaire.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($owner);
        $this->em->flush();
    }

    /**
     * Ajout d'un utilisateur propriétaire
     * @param Owner $owner
     * @param object $data
     * @return User
     */
    public function operationFromUser(Owner $owner, object $data)
    {
        $password = Fonctions::password(8);
        // $password = $owner->getTelephone();
        /** @var User */
        $user = $owner->getUser();
        $user = $user ? $user : new User();
        $user
            ->setNom($owner->getNom())
            ->setEmail(isset($data->user->email) && TypeVariable::is_not_null($data->user->email) ? $data->user->email : null)
            ->setIsEnabled(true)
            ->setTelephone($owner->getTelephone())
            ->setCivilite($owner->getCivilite())
            ->setUsername($owner->getEmail() ? $owner->getEmail() : $owner->getTelephone())
            ->setPassword($this->passwordEncoder->encodePassword($user, $password));
        $this->em->persist($user);
        $this->securityMailing->userCreate($user, $password, $owner->getAgency());
        return $user;
    }

    /**
     * Add function
     * @param object $data
     * @param Owner $owner
     * @return void
     */
    public function add(object $data, Owner $owner)
    {
        $owner
            ->setEmail(isset($data->user->email) && TypeVariable::is_not_null($data->user->email) ? $data->user->email : null)
            ->setCodePostal(isset($data->codePostal) && TypeVariable::is_not_null($data->codePostal) ? $data->codePostal : null)
            ->setProfession(isset($data->profession) && TypeVariable::is_not_null($data->profession) ? $data->profession : null)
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
            ->setNationalite(isset($data->nationalite) && TypeVariable::is_not_null($data->nationalite) && $data->type === 'PARTICULIER' ? $data->nationalite : null)
            ->setSituationMatrimoniale(isset($data->situationMatrimoniale) && TypeVariable::is_not_null($data->situationMatrimoniale) && $data->type === 'PARTICULIER' ? $data->situationMatrimoniale : null)
            ->setEnfant(isset($data->enfant) && TypeVariable::is_not_null($data->enfant) && $this->type->integer($data->type === 'PARTICULIER' ? $data->enfant : null))
            ->setNomUrgence(isset($data->nomUrgence) && TypeVariable::is_not_null($data->nomUrgence) && $data->type === 'PARTICULIER' ? $data->nomUrgence : null)
            ->setAffiniteUrgence(isset($data->affiniteUrgence) && TypeVariable::is_not_null($data->affiniteUrgence) && $data->type === 'PARTICULIER' ? $data->affiniteUrgence : null)
            ->setAutreAffinite(isset($data->autreAffinite) && TypeVariable::is_not_null($data->autreAffinite) && $data->type === 'PARTICULIER' ? $data->autreAffinite : null)
            ->setContactUrgence(isset($data->contactUrgence) && TypeVariable::is_not_null($data->contactUrgence) && $data->type === 'PARTICULIER' ? $this->type->not_carractere($data->contactUrgence) : null)
            ->setNcc(isset($data->ncc) && TypeVariable::is_not_null($data->ncc) && $data->type === 'ENTREPRISE' ? $data->ncc : null)
            ->setNrc(isset($data->nrc) && TypeVariable::is_not_null($data->nrc) && $data->type === 'ENTREPRISE' ? $data->nrc : null)
            ->setCapital(isset($data->capital) && TypeVariable::is_not_null($data->capital) && $data->type === 'ENTREPRISE' ? $data->capital : null)
            ->setSiegeSocial(isset($data->siegeSocial) && TypeVariable::is_not_null($data->siegeSocial) && $data->type === 'ENTREPRISE' ? $data->siegeSocial : null)
            ->setNomResponsable(isset($data->nomResponsable) && TypeVariable::is_not_null($data->nomResponsable) && $data->type === 'ENTREPRISE' ? $data->nomResponsable : null)
            ->setPosteOccupe(isset($data->posteOccupe) && TypeVariable::is_not_null($data->posteOccupe) && $data->type === 'ENTREPRISE' ? $data->posteOccupe : null)
            ->setTelResponsable(isset($data->telResponsable) && TypeVariable::is_not_null($data->telResponsable) && $data->type === 'ENTREPRISE' ? $this->type->not_carractere($data->telResponsable) : null)
            ->setConjoint(isset($data->conjoint) && TypeVariable::is_not_null($data->conjoint) ? $this->type->not_carractere($data->conjoint) : null)
            ->setEmployeur(isset($data->employeur) && TypeVariable::is_not_null($data->employeur) ? $this->type->not_carractere($data->employeur) : null)
            ->setRib(isset($data->rib) && TypeVariable::is_not_null($data->rib) ? $this->type->not_carractere($data->rib) : null)
            ->setNumbWhatsapp(isset($data->numbWhatsapp) && TypeVariable::is_not_null($data->numbWhatsapp) ? $this->type->not_carractere($data->numbWhatsapp) : null)

        ;

    }

    /**
     * Ajout de fichier
     * @param object $data
     * @param mixed $entity
     * @return void
     */
    public function upload(object $data, $entity)
    {
        if (isset($data->files)) {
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
            if (isset($data->files) && $data->files)
                foreach ($data->files as $item) {
                    $this->uploaderManager->create($item, $entity);
                }
        }
    }

    /**
     * Validation
     * @param object $data
     * @param Agency $agency
     * @param Owner|null $owner
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency, ?Owner $owner = null)
    {
        // if (isset($data->user->email) && $data->user->email)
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
        if (isset($data->user->email) && TypeVariable::is_not_null($data->user->email)) {
            //S'il existe un user avec le meme email
            /** @var User */
            $checkEmail = $this->userRepository->findOneByEmail($data->user->email);
            if (!($owner && $owner->getUser()->getEmail() === $data->user->email)) {
                if ($checkEmail) {
                    throw new ExceptionApi(
                        'L\'email ' . $data->user->email . ' est déjà lié à un compte utilisateur.',
                        ['msg' => 'L\'email ' . $data->user->email . ' est déjà lié à un compte utilisateur.'],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
            //S'il existe un user avec le meme username
            /** @var User */
            $checkUsername = $this->userRepository->findOneByUsername($data->user->email);
            if (!($owner && $owner->getUser()->getUsername() === $data->user->email)) {
                if ($checkUsername) {
                    throw new ExceptionApi(
                        'Ce nom d\'utilisateur ' . $data->user->email . ' est déjà lié à un compte utilisateur.',
                        ['msg' => 'Ce nom d\'utilisateur ' . $data->user->email . ' est déjà lié à un compte utilisateur.'],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
        }
        if (isset($data->user->email) && !TypeVariable::is_not_null($data->user->email) && TypeVariable::is_not_null($data->telephone)) {
            //S'il existe un user avec le meme username, mais cette fois avec le numero de telephone
            /** @var User */
            $checkContact = $this->userRepository->findOneByUsername($this->type->not_carractere($data->telephone));
            if (!($owner && $owner->getTelephone() === $this->type->not_carractere($data->telephone))) {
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

    public function withoutOutdatedMandates($owners) {
        $filtered = [];

        if ($owners && count($owners) > 0) {
            foreach ($owners as $owner) {
                $mandates = [];
                $houses = $owner->getHouses();

                if ($houses && count($houses) > 0) {
                    foreach ($houses as $house) {
                        $check = $house->getMandate();
                        if ($check) {
                            $mandates[] = $house->getMandate();
                        }
                    }
                }

                // Check if the owner has any mandates with "etat" not equal to "RESILIE"
                $hasActiveMandates = false;
                foreach ($mandates as $mandate) {
                    if ($mandate->getEtat() !== Mandate::ETAT['RESILIE']) {
                        $hasActiveMandates = true;
                        break; // No need to check further, we found an active mandate
                    }
                }

                // If no active mandates were found, add the owner to the filtered array
                if (!$hasActiveMandates) {
                    $filtered[] = $owner;
                }

                if (count($mandates) === 0) {
                    $filtered[] = $owner;
                }
            }
        }

        return $filtered;
    }

    public function withoutOnlyOutdatedMandates($owners) {
        $filtered = [];

        if ($owners && count($owners) > 0) {
            foreach ($owners as $owner) {
                $mandates = [];
                $houses = $owner->getHouses();

                if ($houses && count($houses) > 0) {
                    foreach ($houses as $house) {
                        $check = $house->getMandate();
                        if ($check) {
                            $mandates[] = $house->getMandate();
                        }
                    }
                }

                // Check if all mandates are "RESILIE"
                $allMandatessResilie = true;
                foreach ($mandates as $mandate) {
                    if ($mandate->getEtat() !== Mandate::ETAT['RESILIE']) {
                        $allMandatessResilie = false;
                        break; // No need to check further, we found a non-"RESILIE" mandate
                    }
                }

                // If not all mandates are "RESILIE," add the owner to the filtered array
                if (!$allMandatessResilie) {
                    $filtered[] = $owner;
                }

                if (count($mandates) === 0) {
                    $filtered[] = $owner;
                }
            }
        }

        return $filtered;
    }

    public function withOnlyNoMandates($owners) {
        $filtered = [];
        if ($owners && count($owners) > 0) {
            foreach ($owners as $owner) {
                $houses = $owner->getHouses();
                if ($houses && count($houses) > 0) {
                    $hasAtLeastOneMandate = false;
                    foreach ($houses as $house) {
                        if ($house->getMandate()) {
                            $mandates[] = $house->getMandate();
                            $hasAtLeastOneMandate = true;
                            break;
                        }
                    }

                    if (!$hasAtLeastOneMandate) {
                        $filtered[] = $owner;
                    }
                }

                if (count($houses) === 0) {
                    $filtered[] = $owner;
                }
            }
        }
        return $filtered;
    }

    public function getAccountStatements($data) {
        $statements = [];
        $owner =  $this->ownerRepository->findOneByUuid($data->ownerUuid);
        if (!$owner) {
            throw new ExceptionApi(
                'Propriétaire introuvable.',
                ['msg' => 'Propriétaire introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        // Loyers
        $rents = $this->rentRepository->findByOwner($owner, $owner->getAgency());
        foreach ($rents as $rent) {
            $invoice = $rent->getInvoice();
            if ($invoice) {
                $payments = $invoice->getPayments();
                if ($payments && count($payments) > 0) {
                    foreach ($payments as $payment) {
                        if ($payment->getEtat() === Payment::ETAT['VALIDE'] && $payment->getStatus() === Payment::STATUS['CONFIRMER']) {
                            // if ($payment->getEtat() === Payment::ETAT['VALIDE']) {
                            $dateD = new DateTime($data->dateD);
                            $dateF = new DateTime($data->dateF);
                            if ($payment->getDate() >= $dateD && $payment->getDate() <= $dateF) {
                                $statements[] = [
                                    'type' => $payment->getCompte(),
                                    'libelle' => $payment->getInvoice()->getContract()->getTenant()->getNom() . ' - ' .
                                        ' REF: ' . $payment->getInvoice()->getCode() . ' - ' .
                                        $payment->getInvoice()->getLibelle(),
                                    'montant' => $payment->getMontant(),
                                    'date' => $payment->getDate(),
                                ];
                            }
                        }
                    }
                }
            }
        }

        // Reversements
        $repayments = $owner->getRepayments();

        foreach ($repayments as $repayment) {
            $invoice = $repayment->getInvoice();
            $options = $repayment->getOptionInvoiceRepayments();

            if ($invoice) {
                $payments = $invoice->getPayments();
                if ($payments && count($payments) > 0) {
                    foreach ($payments as $payment) {
                        if ($payment->getEtat() === Payment::ETAT['VALIDE'] && $payment->getStatus() === Payment::STATUS['CONFIRMER']) {
                            // if ($payment->getEtat() === Payment::ETAT['VALIDE']) {
                            $dateD = new DateTime($data->dateD);
                            $dateF = new DateTime($data->dateF);
                            if ($payment->getDate() >= $dateD && $payment->getDate() <= $dateF) {
                                $statements[] = [
                                    'type' => $payment->getCompte(),
                                    'libelle' => $repayment->getHouse()->getNom() . ' - ' . $payment->getInvoice()->getLibelle() . ' | ' . $payment->getInvoice()->getRepayment()->getDateD()->format('d/m/Y') . ' - ' . $payment->getInvoice()->getRepayment()->getDateF()->format('d/m/Y'),
                                    'montant' => $payment->getMontant(),
                                    'date' => $payment->getDate(),
                                ];
                            }
                        }
                    }
                }
            }
        }

        $houses = $owner->getHouses();

        foreach ($houses as $house) {
            $spents = $house->getSpents();
            if ($spents && count($spents) > 0) {
                foreach ($spents as $spent) {
                    if ($spent->getEtat() === Spent::ETAT['VALIDE'] && $spent->getStatus() === Spent::STATUS['CONFIRMER']) {
                        // if ($spent->getEtat() === Spent::ETAT['VALIDE']) {
                        $dateD = new DateTime($data->dateD);
                        $dateF = new DateTime($data->dateF);
                        if ($spent->getDate() >= $dateD && $spent->getDate() <= $dateF) {
                            $statements[] = [
                                'type' => 'DEBIT',
                                'libelle' => $house->getNom().' - '. $spent->getMotif(),
                                'montant' => $spent->getMontant(),
                                'date' => $spent->getDate(),
                            ];
                        }
                    }
                }
            }
        }

        return $statements;
    }

    public function getCommittees($data) {
        $owner = null;
        // $agency = $this->user->getAgency();
        $agency = $this->agencyRepository->findOneByUuid($data->agency);
        $houses = [];
        $committees = [];

        if (isset($data->type) && $data->type === 'SELECTED') {
            $owner =  $this->ownerRepository->findOneByUuid($data->ownerUuid);
            if (!$owner) {
                throw new ExceptionApi(
                    'Propriétaire introuvable.',
                    ['msg' => 'Propriétaire introuvable.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }

        // Biens
        if (isset($data->houseUuid) && $data->houseUuid !== "null") {
            $house = $this->houseRepositorty->findOneByUuid($data->houseUuid);
            if (!$house) {
                throw new ExceptionApi(
                    'Bien introuvable.',
                    ['msg' => 'Bien introuvable.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            $houses[] = $house;
        } else {
            $houses = $owner ? $owner->getHouses() : $agency->getHouses();
        }

        foreach ($houses as $house) {
            $prcCommission = $house->getMandate() ? $house->getMandate()->getCommission() : 0;
            $totalAttendu = 0;
            $totalRecouvre = 0;
            $reste = 0;
            $commission = 0;
            $taux = 0;
            $taux += $house->getMandate() ? $house->getMandate()->getCommission() : 0;
            // $ecart = 0;

            // Rentals && Payments

            $payments = [];
            $rentals = $house->getRentals();
            if ($rentals && count($rentals) > 0) {
                foreach ($rentals as $rental) {
                    $totalAttendu += $rental->getMontant();

                    $contracts = $rental->getContracts();

                    if ($contracts && count($contracts) > 0) {
                        foreach ($contracts as $contract) {
                            if ($contract->getEtat() === Contract::ETAT['ACTIF']) {
                                $invoices = $contract->getInvoices();
                                if ($invoices && count($invoices) > 0) {
                                    foreach ($invoices as $invoice) {
                                        if ($invoice->getType() === Invoice::TYPE['LOYER']) {
                                            foreach ($invoice->getPayments() as $payment) {
                                                $payments[] = $payment;
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }

            if ($payments && count($payments) > 0) {
                foreach ($payments as $payment) {
                    $dateD = new DateTime($data->dateD);
                    $dateF = new DateTime($data->dateF);
                    if (($payment->getDate() >= $dateD && $payment->getDate() <= $dateF)) {
                        $totalRecouvre += $payment->getMontant();
                        $commission += (($payment->getMontant() * $prcCommission) / 100);
                    }
                }
            }

            // Reversements
            // $repayments =  $house->getRepayments();
            // if ($repayments && count($repayments) > 0) {
            //     foreach ($repayments as $repayment) {
            //         $dateD = new DateTime($data->dateD);
            //         $dateF = new DateTime($data->dateF);
            //         if (($repayment->getDateD() >= $dateD && 
            //         $repayment->getDateD() <= $dateF) && ($repayment->getDateF() >= $dateD && 
            //         $repayment->getDateF() <= $dateF)
            //         ) {
            //             $totalRecouvre += $repayment->getMontant();
            //             $commission += $repayment->getCommission();
            //         }
            //     }
            // }

            $committees[] = [
                'bien' => $house->getNom(),
                'totalAttendu' => $totalAttendu,
                'totalRecouvre' => $totalRecouvre,
                'reste' => $totalAttendu - $totalRecouvre,
                'commission' => $commission,
                'taux' => $taux,
                // 'ecart' => 0,
            ];
        }

        return $committees;
    }
}
