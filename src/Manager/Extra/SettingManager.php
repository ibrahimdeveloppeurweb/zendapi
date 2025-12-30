<?php

namespace App\Manager\Extra;

use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Admin\Site;
use App\Entity\Extra\Country;
use App\Entity\Extra\Setting;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Entity\Extra\SettingSms;
use App\Entity\Extra\SettingMail;
use App\Entity\Extra\SettingTemplate;
use App\Entity\Extra\Signature;
use App\Manager\Extra\UploaderManager;
use App\Manager\Client\ContraintManager;
use App\Repository\Admin\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\SettingRepository;
use App\Repository\Extra\CountryRepository;
use App\Repository\Extra\FileRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class SettingManager
{
    /**
     * @var EntityManagerInterface
     */
    private $em;
    /** @var User $user */
    private $user;
    private $type;
    private $uploaderManager;
    private $userRepository;
    private $fileRepository;
    private $contraintManager;
    private $settingRepository;
    private $countryRepository;
    public function __construct(
        TypeVariable $type,
        EntityManagerInterface $em,
        UserRepository $userRepository,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        ContraintManager $contraintManager,
        TokenStorageInterface $tokenStorage,
        SettingRepository $settingRepository,
        CountryRepository $countryRepository
    ) {
        $this->em = $em;
        $this->type = $type;
        $this->userRepository = $userRepository;
        $this->fileRepository = $fileRepository;
        $this->uploaderManager = $uploaderManager;
        $this->contraintManager = $contraintManager;
        $this->settingRepository = $settingRepository;
        $this->countryRepository = $countryRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Ajouter des parametre de configuration
     * @param object $data
     * @param Agency|null $agency
     * @param string|null $type
     * @param Country $country
     * @return Setting
     */
    public function create(object $data, ?Agency $agency, ?string $type, Country $country): Setting
    {
        $setting = new Setting();
        $setting = $this->add($data, $setting, $type, $country, $agency);
        $setting->setTemplate(new SettingTemplate());

        if ($agency->getId()) {
            $setting
                ->setImpot($data->impot)
                ->setTva($data->tva);
        }
        $this->defaultSmsMail($setting);
        $this->em->persist($setting);

        if (isset($type) && $type === 'ADMIN') {
            $this->em->flush();
        }
        return $setting;
    }

    /**
     * Modifier les parametres de frais de pre-resrvation
     * @param object $data
     * @param Agency|null $agency
     * @return Agency
     */
    public function frais(object $data, ?Agency $agency): Agency
    {
        if ($agency) {
            $this->contraintManager->actif(AgencyHelper::agency($this->user));
        }
        $agency
            ->setFraisVente($data->fraisVente)
            ->setVente(Agency::VENTE[$data->vente])
            ->setFraisLocation($data->fraisLocation)
            ->setLocation(Agency::VENTE[$data->location]);

        $this->em->persist($agency);
        $this->em->flush();
        return $agency;
    }

    /**
     * Modifier le chef commercial
     * @param object $data
     * @param Agency|null $agency
     * @return Agency
     */
    public function commercial(object $data, ?Agency $agency): Agency
    {
        if ($agency) {
            $this->contraintManager->actif(AgencyHelper::agency($this->user));
        }
        $user = $this->userRepository->findOneByUuid($data->user);
        $site = $agency->getSite() ? $agency->getSite() : new Site(); 
        $site
            ->setAgency($agency)
            ->setChef($user);

        $this->em->persist($site);
        $this->em->flush();
        return $agency;
    }

    /**
     * Modifier les parametres generaux
     * @param object $data
     * @param Agency|null $agency
     * @return Setting
     */
    public function update(object $data, ?Agency $agency): Setting
    {
        if ($agency && isset($data->interface) && $data->interface !== 'web') {
            $this->contraintManager->actif(AgencyHelper::agency($this->user));
        }
        $this->checkRequirements($data, $agency);
        /** @var Setting $setting */
        $setting = $agency->getSetting();
        $country = null;
        // /** @var Country $country */
        if(isset($data->interface) && $data->interface !== 'web') {
            $country = $this->countryRepository->findOneByUuid($data->country);
        }
        $type = $setting ? 'AGENCY' : 'ADMIN';
        $setting = $this->add($data, $setting, $type, $country, $agency);
        if ($agency  && isset($data->interface) && $data->interface !== 'web') {
            $setting
                ->setImpot(isset($data->impot) ? $data->impot : null)
                ->setTva(isset($data->tva) ? $data->tva : null);
        }
        $this->em->persist($setting);

        $signature = $setting->getSignature() ? $setting->getSignature() : new Signature();
        $signature->setSetting($setting);
        $this->em->persist($signature);

        if(isset($data->interface) && $data->interface !== 'web') {
            $this->upload($data, $setting);

            $this->uploadF($data, $signature);
        }
        $this->em->flush();
        return $setting;
    }

    /**
     * Parametrage par default
     * @param Setting $setting
     * @return void
     */
    public function defaultSmsMail(Setting $setting)
    {
        $sms = new SettingSms();
        $sms
            ->setAkwaba('Z_AGENCY : Félicitations Z_CIVILITE Z_NOM, votre compte a été créé. Login : Z_LOGIN, Mot de passe : Z_MDP. Vous devrez modifier ce mot de passe à votre première connexion.')
            ->setForgotPassword('Z_AGENCY : Bonjour Z_CIVILITE Z_NOM, votre mot de passe a été réinitialisé avec succès. Nouveau mot de passe : Z_MDP. Vous devrez le modifier à votre première connexion.')
            ->setFacture("Z_AGENCY : Bonjour Z_CIVILITE Z_NOM, Z_DEPOSANT a déposé Z_MONTANT le Z_DATE pour Z_TITRE. Il reste un impayé de Z_RESTE.")
            ->setReversement("Z_AGENCY : Bonjour Z_CIVILITE Z_NOM, votre reversement du mois de Z_MOIS a été effectué. Il vous reste Z_RESTE comme impayé.")
            ->setPaiement("Z_AGENCY : Bonjour Z_CIVILITE Z_NOM, Z_TITRE. Montant : Z_MONTANT. Reste : Z_RESTE. Date : Z_DATE.")
            ->setContrat("Z_AGENCY : Bonjour Z_CIVILITE Z_NOM, contrat Z_LOCATIVE. Loyer : Z_LOYERS. Début : Z_DEBUT_CONTRAT. Fin : Z_FIN_CONTRAT. Facture d’entrée : Z_FACTURE_ENTRE. Merci de votre confiance.")
            ->setTicket("Z_AGENCY : Bonjour Z_CIVILITE Z_NOM, vous avez émis une réclamation le Z_DATE concernant Z_MOTIF. Numéro du ticket : Z_TICKET_ID.")
            ->setAnniversaire("Z_AGENCY : Bonjour Z_CIVILITE Z_NOM, votre agence vous souhaite un joyeux anniversaire.")
            ->setAvis("Z_AGENCY : Bonjour Z_CIVILITE Z_NOM, Z_TITRE. Vous devez régler la somme de Z_MONTANT.");
        $this->em->persist($sms);

        $mail = new SettingMail();
        $mail
            ->setAkwaba('Felicitation, Z_NOM, votre compte à été crée. Votre login: Z_LOGIN,Mdp: Z_MDP. vous devez changer le mot de passe à votre première connexion.')
            ->setForgotPassword('Felicitation, Z_NOM, votre Mot de passe a été reinitialisé avec success. Votre nouveau Mdp: Z_MDP. vous devez changer le mot de passe à votre première connexion.')
            ->setFacture("Bonjour Z_NOM, La somme de Z_MONTANT déposé pour Z_TITRE a été traité avec succés, montant Z_MONTANT, le contrat débutera le Z_DEBUT_CONTRAT et prendra fin le Z_FIN_CONTRAT, la facture d'entrée est de Z_FACTURE_ENTRE, il vous reste Z_REST comme impayé.")
            ->setReversement("Z_NOM votre reversement du mois de Z_MOIS a été effectue il vous reste la somme de Z_RESTE comme impayé")
            ->setPaiement("Bonjour Z_NOM, le Z_TITRE a été effectué avec succès le Z_DATE pour un montant de Z_MONTANT il reste a payé Z_RESTE. Merci de nous faire confiance")
            ->setContrat("Bonjour Z_NOM, Z_TITRE a été activé avec succès pour un loyer de Z_LOYERS, le contrat débutera le Z_DEBUT_CONTRAT et prendra fin le Z_FIN_CONTRAT, la facture d'entrée est de Z_FACTURE_ENTRE.")
            ->setTicket("Vous avez émis une reclamation le Z_DATE concernant Z_MOTIF, le numéro du ticket est Z_TICKET_ID")
            ->setAnniversaire("Joyeux anniversaire Z_NOM de l'agence Z_AGENCY")
            ->setAvis("Bonjour Z_NOM, Z_TITRE. Vous devez régler la somme de Z_MONTANT");
        $this->em->persist($mail);

        $setting
            ->setSms($sms)
            ->setMail($mail);
        $this->em->persist($setting);
    }

    /**
     * Function Add
     * @param object $data
     * @param Setting $setting
     * @param string|null $type
     * @param Country $country
     * @param Agency|null $agency
     * @return Setting
     */
    public function add(object $data, Setting $setting, ?string $type, ?Country $country, ?Agency $agency): Setting
    {
        if(isset($data->interface) && $data->interface === 'web') { // mis pour le crm
            $setting
                ->setAgency((null !== $agency && $type === 'AGENCY') ? $agency : null)
                ->setCapital(isset($data->capital) ? $data->capital : null)
                ->setEmail(isset($data->email) ? $data->email : null)
                // ->setContact(isset($data->telephone) ? $data->telephone : null)
                // ->setContact2(isset($data->telephone2) ? $data->telephone2 : null)
                ->setAdresse(isset($data->adresse) ? $data->adresse : null)
                ->setFaxe(isset($data->faxe) ? $data->faxe : null)           
                ->setLongitude(isset($data->longitude) ? $data->longitude : null)
                ->setLatitude(isset($data->latitude) ? $data->latitude : null)
                ->setLienInstagram(isset($data->lienInstagram) ? $data->lienInstagram : null)
                ->setLienTwitter(isset($data->lienTwitter) ? $data->lienTwitter : null)
                ->setLienYoutube(isset($data->lienYoutube) ? $data->lienYoutube : null)
                ->setLienFacebook(isset($data->lienFacebook) ? $data->lienFacebook : null)
            ;
        }else {
            $setting
            ->setAgency((null !== $agency && $type === 'AGENCY') ? $agency : null)
            ->setNom($data->nom ? $data->nom : null)
            ->setType(isset($data->type) && $data->type ? $data->type : null)
            ->setPaiement(isset($data->paiement) && TypeVariable::is_not_null($data->paiement) ? $data->paiement : Setting::PAIEMENT['NON'])
            ->setPuEnergie(isset($data->puEnergie) && $data->puEnergie ? $data->puEnergie : null)
            ->setPrcFraisOrange(isset($data->prcFraisOrange) && $data->prcFraisOrange ? $data->prcFraisOrange : null)
            ->setPrcFraisMtn(isset($data->prcFraisMtn) && $data->prcFraisMtn ? $data->prcFraisMtn : null)
            ->setPrcFraisMoov(isset($data->prcFraisMoov) && $data->prcFraisMoov ? $data->prcFraisMoov : null)
            ->setPrcFraisWave(isset($data->prcFraisWave) && $data->prcFraisWave ? $data->prcFraisWave : null)
            ->setPrcFraisDebitcard(isset($data->prcFraisDebitCard) && $data->prcFraisDebitCard ? $data->prcFraisDebitCard : null)
            ->setContact($data->contact ? $data->contact : null)
            ->setResponsable($data->responsable ? $data->responsable : null)
            ->setCapital(isset($data->capital) ? $data->capital : null)
            ->setEmail(isset($data->email) ? $data->email : null)
            ->setNrc(isset($data->nrc) ? ((null !== $agency && $type === 'AGENCY') ? $data->nrc : null) : null)
            ->setNcc(isset($data->ncc) ? ((null !== $agency && $type === 'AGENCY') ? $data->ncc : null) : null)
            ->setAdresse(isset($data->adresse) ? $data->adresse : null)
            ->setFaxe(isset($data->faxe) ? $data->faxe : null)
            ->setSender(isset($data->nom) ? $data->nom : null)
            ->setDomicile(isset($data->domicile) ? $data->domicile : null)
            ->setVille(isset($data->ville) ? $data->ville : null)
            ->setCommune(isset($data->commune) ? $data->commune : null)
            ->setEtat(isset($data->etat) && $data->etat ? $data->etat : Setting::ETAT['DESACTIVE'])
            ->setQuartier(isset($data->quartier) ? $data->quartier : null)
            ->setDateG((null !== $agency && $type === 'AGENCY') ? (isset($data->dateG) ? $data->dateG : 1) : null)
            ->setAgree(isset($data->agree) ? ($type === 'AGENCY' ? $data->agree : false) : false)
            ->setEntete(isset($data->entete) ? $data->entete : null)
            ->setPiedPage(isset($data->piedPage) ? $data->piedPage : null)
            ->setModeGeneration((isset($data->modeGeneration) && \in_array(\strtoupper($data->modeGeneration), Setting::MODE_GENERATION))?Setting::MODE_GENERATION[\strtoupper($data->modeGeneration)]:Setting::MODE_GENERATION['CALENDAIRE'])
            ->setCountry($country ? $country : null)
            ->setPrcFraisDebitcard(isset($data->prcFraisDebitcard) ? $data->prcFraisDebitcard : 2)
            ->setPrcFraisWave(isset($data->prcFraisWave) ? $data->prcFraisWave : 2)
            ->setPrcFraisMtn(isset($data->prcFraisMtn) ? $data->prcFraisMtn : 2)
            ->setPrcFraisMoov(isset($data->prcFraisMoov) ? $data->prcFraisMoov : 2)
            ->setPrcFraisOrange(isset($data->prcFraisOrange) ? $data->prcFraisOrange : 2)

            ->setLongitude(isset($data->longitude) ? $data->longitude : null)
            ->setLatitude(isset($data->latitude) ? $data->latitude : null)
            ->setLienInstagram(isset($data->lienInstagram) ? $data->lienInstagram : null)
            ->setLienTwitter(isset($data->lienTwitter) ? $data->lienTwitter : null)
            ->setLienYoutube(isset($data->lienYoutube) ? $data->lienYoutube : null)
            ->setLienFacebook(isset($data->lienFacebook) ? $data->lienFacebook : null)
        ;
        }
        return $setting;
    }

    /**
     * Upload de fichier
     * @param object $data
     * @param mixed $entity
     * @return void
     */
    public function upload(object $data, $entity)
    {
        if($data->editFile && $entity->getPhotoSrc() && count($data->files) === 0 ){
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
    public function uploadSignature(object $data, $entity){
        if(count($data->signatures) === 0){
            if($entity->getSignature()){
                $src=$entity->getSignature()->getSrc();
                $entity->getSignature(null);
                $file = $this->fileRepository->findOneBySrc($src);
                $path = __DIR__ . '/../../../public/' . $entity->getFolderPath() . $src;
                if (file_exists($path)) 
                    @unlink($path);
                $this->em->remove($file);
            }
        }
        if (isset($data->signatures) && $data->signatures) {
            foreach ($data->signatures as $item) {
                $this->uploaderManager->create($item, $entity, 'signature');
            }
        }
       
    }

    /**
     * Upload de fichier
     * @param object $data
     * @param mixed $entity
     * @return void
     */
    public function uploadF(object $data, $entity)
    {
        if($data->editFileS && $entity->getPhotoSrc() && count($data->filesSign) === 0 ){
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
        if (isset($data->filesSign) && $data->filesSign) {
            foreach ($data->filesSign as $item) {
                $this->uploaderManager->create($item, $entity);
            }
        }
    }

    /**
     * Validation
     * @param object $data
     * @param Agency|null $agency
     * @return void
     */
    public function checkRequirements(object $data, ?Agency $agency)
    {
        /** @var Setting $setting */
        $setting = $agency->getSetting();
        if (!$setting) {
            throw new ExceptionApi(
                'Ce parametre n\'existe pas.',
                ['msg' => 'Ce parametre n\'existe pas.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($agency !== null && $setting->getAgency() !== $agency) {
            throw new ExceptionApi(
                'Vous ne pouvez pas avoir accès aux parametres de cette agence.',
                ['msg' => 'Vous ne pouvez pas avoir accès aux parametres de cette agence.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($agency !== null && isset($data->interface) && $data->interface !== 'web' && $this->user->getAgency() !== $agency ) {
            throw new ExceptionApi(
                'Vous n\'avez pas accès à ces données.',
                ['msg' => 'Vous n\'avez pas accès à ces données.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
