<?php

namespace App\Manager\Client;

use App\Utils\Fonctions;
// use App\Sms\ProspectSms;
use App\Entity\Admin\User;
// use App\Mailing\CrmMailing;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Activity;
use App\Entity\Client\Customer;
use App\Entity\Client\Prospect;
use App\Exception\ExceptionApi;
// use App\Mailing\ProspectMailing;
use App\Mailing\SecurityMailing;
use App\Entity\Client\Abonnement;
use App\Entity\Client\Attribuate;
use App\Entity\Client\OptionProspect;
use App\Manager\Extra\UploaderManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Extra\FileRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\TunnelRepository;
use App\Repository\Client\ProspectRepository;

use App\Repository\Extra\CityRepository;
use App\Repository\Extra\CountryRepository;
use App\Repository\Extra\CommonRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\AttribuateRepository;
use App\Repository\Extra\NeighborhoodRepository;
use App\Repository\Client\OptionProspectRepository;
use App\Repository\Client\EtapeProspectionRepository;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ProspectManager
{
    private $em;
    /** @var User */
    private $user;
    private $type;
    private $mailing;
    // private $prospectSms;
    private $fileRepository;
    private $userRepository;
    private $etapeRepository;
    private $uploaderManager;
    private $customerManager;
    private $passwordEncoder;
    private $securityMailing;
    private $tunnelRepository;
    private $optionRepository;
    private $agentRepository;
    private $prospectRepository;
    private $cityRepository;
    private $countryRepository;
    private $commonRepository;
    private $neighborhoodRepository;
    private $attribuateRepository;
    public function __construct(
        TypeVariable $type,
        // CrmMailing $mailing,
        // ProspectSms $prospectSms,
        EntityManagerInterface $em,
        UserRepository $userRepository,
        FileRepository $fileRepository,
        SecurityMailing $securityMailing,
        UploaderManager $uploaderManager,
        CustomerManager $customerManager,
        TunnelRepository $tunnelRepository,
        
        CityRepository $cityRepository,
        CountryRepository $countryRepository,
        CommonRepository $commonRepository,
        TokenStorageInterface $tokenStorage,
        ProspectRepository $prospectRepository,
        OptionProspectRepository $optionRepository,
        AttribuateRepository $attribuateRepository,
        EtapeProspectionRepository $etapeRepository,
        UserPasswordEncoderInterface $passwordEncoder,
        NeighborhoodRepository $neighborhoodRepository
    ){
        $this->em = $em;
        $this->type = $type;
        // $this->mailing = $mailing;
        $this->cityRepository = $cityRepository;
        $this->commonRepository = $commonRepository;
        $this->fileRepository = $fileRepository;
        $this->userRepository = $userRepository;
        $this->customerManager = $customerManager;
        $this->etapeRepository = $etapeRepository;
        $this->passwordEncoder = $passwordEncoder;
        $this->uploaderManager = $uploaderManager;
        $this->securityMailing = $securityMailing;
        $this->optionRepository = $optionRepository; 
        $this->tunnelRepository = $tunnelRepository; 
        $this->countryRepository = $countryRepository;
        $this->prospectRepository = $prospectRepository; 
        $this->attribuateRepository = $attribuateRepository;
        $this->neighborhoodRepository = $neighborhoodRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Liste des prospects en fonction du user connecter et du type
     * @throws ExceptionApi
     * @return Prospect[]
     */
    public function index(Agency $agency, $data)
    {
        $prospects = [];
        $prospect = null;
        $user = $this->user;
        $chef = $agency && $agency->getSite() && $agency->getSite()->getChef() ? $agency->getSite()->getChef() : null;
        if(isset($data->prospect) && TypeVariable::is_not_null($data->prospect) && $data->prospect){
            $prospect = $this->prospectRepository->findOneByUuid($data->prospect);
        }
        if($chef && $chef->getId() == $user->getId()){
            $prospects = $this->prospectRepository->findAttribution($agency, $user, $data, $prospect);
        }else{
            $prospects = $this->prospectRepository->findAttribution($agency, null, $data, $prospect);
        }
        return $prospects;
    }

    /**
     * Ajouter un prospect
     * @param object $data
     * @param Agency $agency
     * @param string|null $mode
     * @throws ExceptionApi
     * @return Prospect|void
     */
    public function create(object $data, Agency $agency, ?string $mode)
    {
        $this->checkRequirements($data, $agency, $mode = null);
        $prospect = new Prospect();
        
        $prospect
            ->setFolderUuid(isset($data->folderUuid) ? $this->type->text($data->folderUuid) : null)
            ->setAgency($agency)
        ;
        $this->add($agency, $prospect, $data);
        $user = $this->createUser($prospect, $data, true);
        $prospect->setUser($user);
        $this->em->persist($prospect);
        
        // Assigner le prospect a l utilisateur qui la creer dans le systeme
        $attribuate = new Attribuate();
        $attribuate
            ->setUser($this->user)
            ->setAgency($agency)
            ->setProspect($prospect)
        ;
        $this->em->persist($attribuate);
       
        // mettre les options de traitement
        $tunnel = $this->tunnelRepository->findOneBy(["type" => "VENTE", "agency" => $agency]);
        if($data->status === 'LOCATION'){
            $tunnel = $this->tunnelRepository->findOneBy(["type" => "LOCATION", "agency" => $agency]);
        }
        $array = $tunnel->getEtapes();
        foreach ($array as $key => $item) {
            // Récupération de la durée sous forme d'entier
            $durer = $item->getDurer();
            // Initialisation de la date de début (maintenant)
            $debut = new \DateTime('now');
            // Calcul de la date d'échéance en ajoutant la durée
            $echeance = clone $debut; // Cloner la date de début pour éviter de la modifier
            $echeance->add(new \DateInterval('P' . $durer . 'D'));
           
            $opt = new OptionProspect();
            $opt
                ->setEtape($item)
                ->setAgency($agency)
                ->setProspect($prospect)
                ->setEcheance($echeance)
                ->setDebut(new \DateTime('now'))
            ;
            if ($key == 0) {
                $opt
                    ->setEcheance($echeance)
                    ->setDebut(new \DateTime('now'))
                ;
            }
            $this->em->persist($opt);
    
        }
       
        $this->upload($data, $prospect);
        $this->em->flush();

        //Envoi d'SMS & MAIL
        if ($mode !== 'IMPORT') {
            // $this->prospectSms->create($prospect);
            return $prospect;
        }

        // ENVOIS DE MAIL AU COMMERCIAUX
        // foreach ($prospect->getAttribuates() as $key => $item) {
        //     $item->getUser()->getEmail();
        //     $this->prospectmailing->notifAssigmentSendToCommercial($prospect);
        // }
        // ENVOIS DE MAIL CHEF COMMERCIAL
    }

    /**
     * Ajouter un prospect
     * @param object $data
     * @param Agency $agency
     * @param string|null $mode
     * @throws ExceptionApi
     * @return Prospect|void
     */
    public function convertir(object $data, Agency $agency, ?string $mode)
    {
        $this->checkRequirements($data, $agency, $mode = null);
        $prospect = $this->prospectRepository->findOneByUuid($data->uuid);
        $customer = new Customer();
        $customer
            ->setFolderUuid(isset($data->folderUuid) ? $this->type->text($data->folderUuid) : null)
            ->setAgency($agency)
            ->setProspect($prospect)
        ;

        $customer
            ->setEmail(isset($data->email) && TypeVariable::is_not_null($data->email) ? $data->email : null)
            ->setProfession(isset($data->profession) && TypeVariable::is_not_null($data->profession) ? $data->profession : null)
            ->setCodePostal(isset($data->adresse) && TypeVariable::is_not_null($data->adresse) ? $data->adresse : null)
            ->setNom(isset($data->nom) && TypeVariable::is_not_null($data->nom) ? $data->nom : null)
            ->setTelephone(isset($data->telephone) && TypeVariable::is_not_null($data->telephone) ? $this->type->not_carractere($data->telephone) : null)
            ->setCivilite(isset($data->civilite) && TypeVariable::is_not_null($data->civilite) ? $data->civilite : null)
            ->setDateN(isset($data->dateN) && TypeVariable::is_not_null($data->dateN) ? $this->type->date($data->dateN) : null)
            ->setLieuN(isset($data->lieuN) && TypeVariable::is_not_null($data->lieuN) ? $data->lieuN : null)
            ->setSexe(isset($data->sexe) && TypeVariable::is_not_null($data->sexe) ? $data->sexe : null)
            ->setNaturePiece(isset($data->piece) && TypeVariable::is_not_null($data->piece) ? $data->piece : null)
            ->setDateEmission(isset($data->dateEmission) && TypeVariable::is_not_null($data->dateEmission) ? $this->type->date($data->dateEmission) : null)
            ->setNumPiece(isset($data->numPiece) && TypeVariable::is_not_null($data->numPiece) ? $data->numPiece : null)
            ->setDateExpirePiece(isset($data->dateExpire) && TypeVariable::is_not_null($data->dateExpire) ? $this->type->date($data->dateExpire) : null)
            ->setType(Customer::TYPE['PARTICULIER'])
            ->setNationalite(isset($data->nationalite) && TypeVariable::is_not_null($data->nationalite) ? $data->nationalite : null)
            ->setSituationMatrimoniale(isset($data->situation) && TypeVariable::is_not_null($data->situation) ? $data->situation : null)
        ;

        $user = $this->customerManager->operationFromUser($customer, $data);
        $customer->setUser($user);
        $this->em->persist($customer);
        $this->upload($data, $customer);
        $this->em->flush();

        //Envoi d'SMS & MAIL
        if ($mode !== 'IMPORT') {
            // $this->prospectSms->create($prospect);

            //Mails concernant la convertion du prospect en client 

            // foreach ($customer->getUser() as $key => $items) {
            //     $items->getEmail();
            // $this->prospectmailing->notifConversionSendToClient($customer);
            // }
            // foreach ($propspect->getUser() as $key => $items) {
            //     $items->getEmail();
            // $this->prospectmailing->notifConversionSendToUser($user);
            // }
            return $customer;
        }
    }

    /**
     * Modifier un prospect
     * @param string $prospect
     * @param object $data
     * @throws ExceptionApi
     * @return Prospect
     */
    public function update(string $prospect, object $data): Prospect
    {
        /** @var Prospect */
        $prospect = $this->prospectRepository->findOneByUuid($prospect);
        $this->checkRequirements($data, $prospect->getAgency(), $prospect);

        $folderUuid = $prospect->getFolder() ? $prospect->getFolder()->getUuid() : null;
        $this->add($prospect->getAgency(), $prospect, $data);
        $this->upload($data, $prospect);
        if (count($data->folders) > 0) {
            // supprimer des fichiers dans le dossier du prospect
            foreach ($data->folders as $item) {
                $file = $this->fileRepository->findOneByUuid($item->uuid);
                $this->uploaderManager->deleteFile($item->path);
                $this->em->remove($file);
            }
        } else {
            if ($folderUuid) {
                // suppression complet du dossier du prospect
                $this->deleteFolder($prospect, $data, $folderUuid);
            } else {
                // pas de suppression donc liaison du dossier au prospect
                if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                    $prospect->setFolderUuid($data->folderUuid);
                }
            }
        }
        $this->em->persist($prospect);
        $this->em->flush();


        return $prospect;
    }

    /**
     * Assigner un prospect a un agent 
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Prospect
     */
    public function assigner(object $data, Agency $agency): Prospect
    {
        /** @var Prospect */
        $prospect = $this->prospectRepository->findOneByUuid($data->prospect);
        foreach ($data->user as $item) {
            $user = $this->userRepository->findOneByUuid($item);
            $check = $this->attribuateRepository->findOneBy(["user" => $user, "prospect" => $prospect]);
            $attribuate = $check ? $check : new Attribuate();
            $attribuate
                ->setUser($user)
                ->setAgency($agency)
                ->setProspect($prospect)
            ;
            $this->em->persist($attribuate);
        }
        $this->em->persist($prospect);
        $this->em->flush();
        
        // // mail envoyer aux commerciaux 
        // if($prospect && count($prospect->getAttribuates()) > 0){
        //     foreach ($prospect->getAttribuates() as $key => $item) {
        //         $email = $item->getUser()->getEmail();
        //         $this->mailing->prospectAssign($prospect, $email, "COMMERCIAUX");
        //     }
        // }
        // // mail envoyer aux abonnés 
        // if($prospect && count($prospect->getAbonnements()) > 0){
        //     foreach ($prospect->getAbonnements() as $key => $item) {
        //         $email = $item->getUser()->getEmail();
        //         $this->mailing->prospectAssign($prospect, $email, "ABONNEES");
        //     }
        // }

        // // mail envoyer aux chef commercial 
        // $chef = $agency && $agency->getSite() ? $agency->getSite()->getChef() : null;
        // if($chef && isset($chef) && !TypeVariable::is_not_null($chef) && TypeVariable::is_not_null($chef)){
        //     $this->mailing->prospectAssign($prospect, $email, "CHEF");
        // }

        return $prospect;
    }

    /**
     * Migrer un prospect
     * @param object $data
     * @throws ExceptionApi
     * @return Prospect
     */
    public function migrer(object $data): Prospect
    {
        /** @var Prospect */
        $prospect = $this->prospectRepository->findOneByUuid($data->prospect);
        $this->checkRequirements($data, $prospect->getAgency(), $prospect);

        $agency = $prospect->getAgency();
        $etape = $prospect->getEtape();

        // on recupere le niveau actuelle et on set la date de traitement et celui qui a traiter
        $currentEtape = $prospect->getCurrent();
        if($currentEtape){
            $currentEtape
                ->setMigrateBy($this->user)
                ->setDateT(new \DateTime('now'))
            ;
            $this->em->persist($prospect);
        }

        $prospect->setEtape($data->etape);
        $this->em->persist($prospect);

        $opt = $this->optionRepository->findEtapeProspect($agency, $prospect, $data->etape);
        if($opt){
            // Récupération de la durée sous forme d'entier
            $durer = $opt->getEtape()->getDurer();
            // Initialisation de la date de début (maintenant)
            $debut = new \DateTime('now');
            // Calcul de la date d'échéance en ajoutant la durée
            $echeance = clone $debut; // Cloner la date de début pour éviter de la modifier
            $echeance->add(new \DateInterval('P' . $durer . 'D'));
            $opt
                ->setEcheance($echeance)
                ->setDebut(new \DateTime('now'))
            ;
            $this->em->persist($opt);
        }

        // Creation d'activiter retracant le deplacement du prospect a une autre etape
        $objet = "Passage du prospect de l'étape ". $etape ." á l'étape de ". $data->etape;
        $activity = new Activity();
        $activity
            ->setUser($this->user)
            ->setProspect($prospect)
            ->setAgency($prospect->getAgency())
            ->setObjet($objet)
            ->setDescription(null)
        ;
        $this->em->persist($activity);
        $this->em->flush();
        
        // // mail envoyer aux commerciaux 
        // if($prospect && count($prospect->getAttribuates()) > 0){
        //     foreach ($prospect->getAttribuates() as $key => $item) {
        //         $email = $item->getUser()->getEmail();
        //         $this->mailing->prospectMigrer($prospect, $email, "COMMERCIAUX");
        //     }
        // }
        // // mail envoyer aux abonnés 
        // if($prospect && count($prospect->getAbonnements()) > 0){
        //     foreach ($prospect->getAbonnements() as $key => $item) {
        //         $email = $item->getUser()->getEmail();
        //         $this->mailing->prospectMigrer($prospect, $email, "ABONNEES");
        //     }
        // }

        // // mail envoyer aux chef commercial 
        // $chef = $agency && $agency->getSite() ? $agency->getSite()->getChef() : null;
        // if($chef && isset($chef) && !TypeVariable::is_not_null($chef) && TypeVariable::is_not_null($chef)){
        //     $this->mailing->prospectMigrer($prospect, $email, "CHEF");
        // }

        return $prospect;
    }

    /**
     * Abonner un prospect
     * @param object $data
     * @throws ExceptionApi
     * @return Prospect
     */
    public function abonner(object $data): Prospect
    {
        /** @var Prospect */
        $prospect = $this->prospectRepository->findOneByUuid($data->prospect);
        $this->checkRequirements($data, $prospect->getAgency(), $prospect);
        $description = null;
        foreach ($data->user as $key => $item) {
            $user = $this->userRepository->findOneByUuid($item);
            $description = $description . ", ". $user->getNom();
            $abonner = new Abonnement();
            $abonner
                ->setUser($user)
                ->setProspect($prospect)
                ->setAgency($prospect->getAgency())
            ;
            $this->em->persist($abonner);
        }

        // Creation d'activiter retracant l'abonnement au compte du prospect'
        $objet = "Abonnement au compte du prospect";
        $description = "Abonnement au compte du prospect";
        $activity = new Activity();
        $activity
            ->setUser($this->user)
            ->setObjet($objet)
            ->setProspect($prospect)
            ->setAgency($prospect->getAgency())
            ->setDescription($description)
        ;
        $this->em->persist($activity);
        $this->em->flush();

        // Mails concernant l'abonnement 
        
        // foreach($propect->getAbonnee() as $key => $value){
        //     $items->getUser()->getEmail();
        // $this->prospectmailing->notifsuscribersSendTosubscriber($propect);
        // }

        return $prospect;
    }

    /**
     * Abonner un prospect
     * @param object $data
     * @throws ExceptionApi
     * @return Prospect
     */
    public function archiver(object $data): Prospect
    {
        /** @var Prospect */
        $prospect = $this->prospectRepository->findOneByUuid($data->prospect);
        $this->em->persist($prospect);

        $prospect   
            ->setArchiveBy($this->user)
            ->setMotifArchiver($data->motif)
            ->setArchiverAt(new \DateTime('now'))
            ->setArchiver(Prospect::ARCHIVER['OUI']);
        $this->em->persist($prospect);

        // Creation d'activiter retracant l'abonnement au compte du prospect'
        $objet = "Prospect Archiver";
        $description = "";
        $activity = new Activity();
        $activity
            ->setUser($this->user)
            ->setObjet($objet)
            ->setProspect($prospect)
            ->setAgency($prospect->getAgency())
            ->setDescription($description)
        ;
        $this->em->persist($activity);
        $this->em->flush();

        return $prospect;
    }

    /**
     * Supprimer un prospect
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        /** @var Prospect */
        $prospect = $this->prospectRepository->findOneBy(['agency' => $agency, 'uuid' => $uuid]);
        if (!$prospect) {
            throw new ExceptionApi(
                'prospect introuvable.',
                ['msg' => 'prospect introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($prospect);
        $this->em->flush();
    }

    /**
     * Supprimer un fichier
     * @param Prospect $prospect
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(Prospect $prospect, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $prospect->setFolder(null);
        } else {
            $prospect->setFolderUuid($folderUuid);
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
     * Ajout d'un utilisateur prospect
     * @param Prospect $prospect
     * @param object $data
     * @return User
     */
    public function createUser(Prospect $prospect, object $data, $check): User
    {
        // $password = Fonctions::password(8);
        if ($check) {
            $password = $prospect->getTelephone();
        }else{
            $password = $data->password;
        }
        /** @var User */
        $user = $prospect->getUser();
        $user = $user ? $user : new User();
        $user
            ->setNom($prospect->getNom())
            ->setEmail(isset($data->email) && TypeVariable::is_not_null($data->email) ? $data->email : null)
            ->setIsEnabled(true)
            ->setTelephone($prospect->getTelephone())
            ->setCivilite('MR')
            ->setUsername(isset($data->email) && TypeVariable::is_not_null($data->email) ? $data->email : $this->type->not_carractere($data->telephone))
            ->setPassword($this->passwordEncoder->encodePassword($user, $password))
        ;
        $this->em->persist($user);
        // $this->securityMailing->userCreate($user, $password, $prospect->getAgency());
        return $user;
    }

    /**
     * Liste des PROSPECT
     * @param object $data
     * @param Agency $agency
     * @return array prospects
     */
    public function prospectList(Object $data, Agency $agency)
    {
        $prospects = [];
       
        // La liste des Prospects liées a un commercial
        if(isset($data->agent) && TypeVariable::is_not_null($data->agent) && $data->agent){
            $agent = $this->agentRepository->findOneByUuid($data->agent);
            if ($agent) {
                $prospects = $this->prospectRepository->findAgent($agency, $agent, $data);
            }
        }
        // La liste des Prospects liées a un etape
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $etape = $this->etapeRepository->findOneByUuid($data->etat);
            if ($etape) {
                $prospects = $this->prospectRepository->findBy(['etape' => $etape]);
            }
        }

        if(isset($data->convertir) && TypeVariable::is_not_null($data->convertir) && $data->convertir){
       
            $prospects = $this->prospectRepository->findBy(['agency' => $agency,'status' => $data->status,'convertir' => $data->convertir], ['createdAt' => 'DESC']);

        }
        // La liste des Prospects
        else{
            if (isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all === 'ALL') {
                $prospects = $this->prospectRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC']);
            }else{
                $prospects = $this->prospectRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
            }
        }
        return $prospects;
    }

    /**
     */
    public function checkChefCommercial($agency, $user)
    {
        if($agency && $agency->getSite() && $agency->getSite()->getUser() && $user->getId() === $agency->getSite()->getUser()->getId()){
            return null;
        }else {
            return $user;
        }

    }

    /**
     * Add function
     * @param Prospect $prospect
     * @param object $data
     * @return void
     * @var City $city 
     * @var Common $common
     * @var Country $country
     * @var neighborhood $neighborhood 
     */
    public function add(Agency $agency, Prospect $prospect, object $data)
    {
        
        $city  = $this->cityRepository->findOneByUuid($data->city);
        $common = $this->commonRepository->findOneByUuid($data->common);
        // $country = $this->countryRepository->findOneByUuid($data->pays);
        $neighborhood = $this->neighborhoodRepository->findOneByUuid($data->quartier);

        $tunnel = $this->tunnelRepository->findOneBy(["type" => "VENTE", "agency" => $agency]);
        if($data->status === 'LOCATION'){
            $tunnel = $this->tunnelRepository->findOneBy(["type" => "LOCATION", "agency" => $agency]);
        }
        $etape = $tunnel->getEtapes()->first();

        if ($etape) {
            $prospect
            
                ->setEtape($etape->getLibelle())
                ->setCity($city)
                ->setCommon($common)
                // ->setCountry($country)
                ->setNeighborhood($neighborhood)
                ->setStatus(isset($data->status) && TypeVariable::is_not_null($data->status) ? $data->status : null)
                ->setSite(isset($data->site) && TypeVariable::is_not_null($data->site) ? $data->site : null)
                ->setSexe(isset($data->sexe) && TypeVariable::is_not_null($data->sexe) ? $data->sexe : null)
                ->setCivilite(isset($data->civilite) && TypeVariable::is_not_null($data->civilite) ? $data->civilite : null)
                ->setNom(isset($data->nom) && TypeVariable::is_not_null($data->nom) ? $data->nom : null)
                ->setPays(isset($data->pays) && TypeVariable::is_not_null($data->pays) ? $data->pays : null)
                ->setEmail(isset($data->email) && TypeVariable::is_not_null($data->email) ? $data->email : null)
                ->setTelephone(isset($data->telephone) && TypeVariable::is_not_null($data->telephone) ? $data->telephone : null)
                ->setDateN(isset($data->dateN) && TypeVariable::is_not_null($data->dateN) ? new \DateTime($data->dateN) : null)
                ->setStatutM(isset($data->statutM) && TypeVariable::is_not_null($data->statutM) ? $data->statutM : null)
                ->setSituationB(isset($data->situationB) && TypeVariable::is_not_null($data->situationB) ? $data->situationB : null)
                ->setOrigine(isset($data->origne) && TypeVariable::is_not_null($data->origne) ? $data->origne : null)
                ->setSource(isset($data->source) && TypeVariable::is_not_null($data->source) ? $data->source : null)
                ->setEnfant(isset($data->enfant) && TypeVariable::is_not_null($data->enfant) ? $data->enfant : null)
                ->setNbEnfant(isset($data->nbEnfant) && TypeVariable::is_not_null($data->nbEnfant) ? $data->nbEnfant : null)
                ->setProfession(isset($data->profession) && TypeVariable::is_not_null($data->profession) ? $data->profession : null)
                ->setVoiture(isset($data->voiture) && TypeVariable::is_not_null($data->voiture) ? $data->voiture : null)
                ->setTypeP(isset($data->occupation) && TypeVariable::is_not_null($data->occupation) ? $data->occupation : null)
                ->setMobilite(isset($data->mobilite) && TypeVariable::is_not_null($data->mobilite) ? $data->mobilite : null)
                ->setEtablissementB(isset($data->etablissementB) && TypeVariable::is_not_null($data->etablissementB) ? $data->etablissementB : null)
                ->setPourcentage(isset($data->pourcentage) && TypeVariable::is_not_null($data->pourcentage) ? $data->pourcentage : null)
                ->setAutreSource(isset($data->autreSource) && TypeVariable::is_not_null($data->autreSource) ? $data->autreSource : null)
                ->setEtablissementB(isset($data->etablissementB) && TypeVariable::is_not_null($data->etablissementB) ? $data->etablissementB : null)
                ->setDestinationA(isset($data->destinationA) && TypeVariable::is_not_null($data->destinationA) ? $data->destinationA : null)
                ->setBesoin(isset($data->besoin) && TypeVariable::is_not_null($data->besoin) ? $data->besoin : null)
                ->setNbrLocataire(isset($data->nbrLocataire) && TypeVariable::is_not_null($data->nbrLocataire) ? $data->nbrLocataire : null)
                ->setNbrPiece(isset($data->nbrPiece) && TypeVariable::is_not_null($data->nbrPiece) ? $data->nbrPiece : null)
                ->setNiveau(isset($data->nbrPiece) && TypeVariable::is_not_null($data->nbrPiece) ? $data->nbrPiece : null)
                // ->setVille(isset($data->ville) && TypeVariable::is_not_null($data->ville) ? $data->ville : null)
                // ->setQuartier(isset($data->quartier) && TypeVariable::is_not_null($data->quartier) ? $data->quartier : null)
                // ->setBienM(isset($data->bienM) && TypeVariable::is_not_null($data->bienM) ? $data->bienM : null)
                ->setBudgetMin(isset($data->budgetMin) && TypeVariable::is_not_null($data->budgetMin) ? $data->budgetMin : null)
                ->setBudgetMax(isset($data->budgetMax) && TypeVariable::is_not_null($data->budgetMax) ? $data->budgetMax : null)
                ->setSuperficie(isset($data->superficie) && TypeVariable::is_not_null($data->superficie) ? $data->superficie : null)
                ->setRevenueL(isset($data->revenueL) && TypeVariable::is_not_null($data->revenueL) ? $data->revenueL : null)
                ->setBienM(isset($data->bienM) && TypeVariable::is_not_null($data->bienM) ? $data->bienM : null)
                ->setBien(isset($data->bien) && TypeVariable::is_not_null($data->bien) ? $data->bien : null)
                ->setCommentaire(isset($data->commentaire) && TypeVariable::is_not_null($data->commentaire) ? $data->commentaire : null)
                // ->setDateExpire(isset($data->dateExpire) && TypeVariable::is_not_null($data->dateExpire) ? new \DateTime($data->dateExpire) : null)
                // ->setDateEmission(isset($data->dateEmission) && TypeVariable::is_not_null($data->dateEmission) ? new \DateTime($data->dateEmission) : null)
                // ->setPays(isset($data->pays) && TypeVariable::is_not_null($data->pays) ? $data->pays : null)
                // ->setAdresse(isset($data->adresse) && TypeVariable::is_not_null($data->adresse) ? $data->adresse : null)
                // ->setEmail(isset($data->email) && TypeVariable::is_not_null($data->email) ? $data->email : null)
                // ->setStatus(isset($data->status) && TypeVariable::is_not_null($data->status) ? $data->status : null)
            ;
        }else{
            throw new ExceptionApi(
                "Veuillez configurer le tunnel de prospection pour votre agence.",
                ["msg" => "Veuillez configurer le tunnel de prospection pour votre agence."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    /**
     * Validation
     * @param object $data
     * @param Agency $agency
     * @param Prospect|null $prospect
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency, ?Prospect $prospect = null)
    {
        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à ces données.",
                ["msg" => "Vous n'avez pas accès à ces données."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        //Si l'email existe
        if (isset($data->email) && TypeVariable::is_not_null($data->email)) {
            //S'il existe un user avec le meme email
            /** @var User */
            $checkEmail = $this->userRepository->findOneByEmail($data->email);
            if (!($prospect && $prospect->getUser()->getEmail() === $data->email)) {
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
            if (!($prospect && $prospect->getUser()->getUsername() === $data->email)) {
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
            if (!($prospect && $prospect->getTelephone() === $this->type->not_carractere($data->telephone))) {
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
