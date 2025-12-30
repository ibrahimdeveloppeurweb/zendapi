<?php

namespace App\Manager\Admin;

use App\Utils\Constants;
use App\Utils\Fonctions;
use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Fiche;
use App\Entity\Admin\Agency;
use App\Entity\Admin\Service;
use App\Helpers\ContactHelper;
use App\Mailing\AgencyMailing;
use App\Entity\Client\Treasury;
use App\Exception\ExceptionApi;
use App\Entity\Client\Equipment;
use App\Manager\Extra\SettingManager;
use App\Manager\Api\ApiVeriffManager;
use App\Manager\Extra\UploaderManager;
use App\Manager\Client\TreasuryManager;
use App\Manager\Client\EquipmentManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Admin\PackageRepository;
use App\Repository\Extra\CountryRepository;
use App\Repository\Extra\FileRepository;
use Symfony\Component\HttpFoundation\Response;

class AgencyManager
{
    private $em;
    private $userManager;
    private $agencyMailing;
    private $settingManager;
    private $serviceManager;
    private $fileRepository;
    private $uploaderManager;
    private $treasuryManager;
    private $apiVeriffManager;
    private $agencyRepository;
    private $equipmentManager;
    private $packageRepository;
    private $countryRepository;
    private $subscriptionManager;
    public function __construct(
        UserManager $userManager,
        EntityManagerInterface $em,
        AgencyMailing $agencyMailing,
        ServiceManager $serviceManager,
        FileRepository $fileRepository,
        SettingManager $settingManager,
        TreasuryManager $treasuryManager,
        UploaderManager $uploaderManager,
        EquipmentManager $equipmentManager,
        AgencyRepository $agencyRepository,
        ApiVeriffManager $apiVeriffManager,
        PackageRepository $packageRepository,
        CountryRepository $countryRepository,
        SubscriptionManager $subscriptionManager
    ) {
        $this->em = $em;
        $this->userManager = $userManager;
        $this->fileRepository = $fileRepository;
        $this->agencyMailing = $agencyMailing;
        $this->serviceManager = $serviceManager;
        $this->settingManager = $settingManager;
        $this->treasuryManager = $treasuryManager;
        $this->uploaderManager = $uploaderManager;
        $this->equipmentManager = $equipmentManager;
        $this->apiVeriffManager = $apiVeriffManager;
        $this->agencyRepository = $agencyRepository;
        $this->packageRepository = $packageRepository;
        $this->countryRepository = $countryRepository;
        $this->subscriptionManager = $subscriptionManager;
    }

    /**
     * Ajouter une agence
     * @param object $data
     * @throws ExceptionApi
     * @return Agency
     */
    public function create(object $data): Agency
    {
        $this->checkRequirements($data);
        $country = $this->countryRepository->findOneByUuid(isset($data->country) ? $data->country : null);
        $agency = new Agency();
        $this->add($agency, $data);
        $this->em->persist($agency);

        $password = Fonctions::password(8);
        $password = $data->contact;
        $user = $this->userManager->createUserAgency($data, $agency, true, $password);
        $this->subscriptionManager->firstSubscription($agency, $data);

        //Creer les paramètres par defaut
        $this->addDefault($agency, $user);
        $this->settingManager->create($data, $agency, 'AGENCY', $country);
        $this->upload($data, $agency);

        $this->em->flush();
        // $this->agencyMailing->create($agency);
        return $agency;
    }

    /**
     * Modification d'une agence
     * @param string $agency
     * @param object $data
     * @throws ExceptionApi
     * @return Agency
     */
    public function update(string $uuid, object $data): Agency
    {
        $agency = $this->agencyRepository->findOneByUuid($uuid);
        if (!$agency) {
            throw new ExceptionApi(
                'Cette agence est introuvable.',
                ['msg' => 'Cette agence est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $nom = $agency->getNom();
        $country = $this->countryRepository->findOneByUuid($data->country);
        $setting = $agency->getSetting();
        $setting->setCountry($country);
        $this->em->persist($setting);
        $agency
            ->setNom($data->nom)
            ->setType($data->type)
            ->setContact($data->contact)
            ->setResponsable($data->responsable)
            ->setEmail($data->email)
            ->setAdresse($data->adresse)
            ->setDomicile($data->domicile)
            ->setVille($data->ville)
            ->setCommune($data->commune)
            ->setQuartier($data->quartier)
            ->setAgree($data->agree)
            ->setFolderUuid($data->folderUuid);
        $this->em->persist($agency);
        $this->upload($data, $agency);
        $this->em->flush();
        $this->uploaderManager->renameFolder($agency, $nom);
        return $agency;
    }

    /**
     * Activation d'une agence
     * @param string $uuid
     * @param string $etat
     * @throws ExceptionApi
     * @return Agency
     */
    public function activate(string $uuid, string $etat): Agency
    {
        /** @var Agency $agency */
        $agency = $this->agencyRepository->findOneByUuid($uuid);
        if ($agency->getEtat() !== Agency::ETAT[$etat]) {
            throw new ExceptionApi(
                'Action impossible.',
                ['msg' => 'Action impossible.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $agency->setEtat(Agency::ETAT[$etat === Agency::ETAT['ACTIF'] ? 'SUSPENDU' : 'ACTIF']);
        $this->em->persist($agency);
        $this->em->flush();
        return $agency;
    }

    /**
     * Supprimer une agence
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid)
    {
        $agency = $this->agencyRepository->findOneByUuid($uuid);
        if (!$agency) {
            throw new ExceptionApi(
                'Cette agence est introuvable.',
                ['msg' => 'Cette agence est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($agency);
        $this->em->flush();
    }

    /**
     * Add function
     * @param Agency $agency
     * @param object $data
     * @return void
     */
    public function add(Agency $agency, object $data)
    {
        $agency
            ->setNom(isset($data->nom) ? $data->nom : null)
            ->setType(isset($data->type) ? $data->type : null)
            ->setNrc(isset($data->nrc) ? $data->nrc : null)
            ->setNcc(isset($data->ncc) ? $data->ncc : null)
            ->setCree(Agency::CREE[isset($data->cree) ? $data->cree : null])
            ->setContact(isset($data->contact) ? $data->contact : null)
            ->setResponsable(isset($data->responsable) ? $data->responsable : null)
            ->setEmail(isset($data->email) ? $data->email : null)
            ->setAdresse(isset($data->adresse) ? $data->adresse : null)
            ->setDomicile(isset($data->domicile) ? $data->domicile : null)
            ->setVille(isset($data->ville) ? $data->ville : null)
            ->setCommune(isset($data->commune) ? $data->commune : null)
            ->setAgree(isset($data->agree) ? $data->agree : false);
        if ($data->type === "ENTREPRISE") {
            $agency->setQuartier(isset($data->quartier) ? $data->quartier : null);
        } else if ($data->type === "PARTICULIER") {
            $agency->setQuartier(isset($data->domicile) ? $data->domicile : null);
        }

        if (isset($data->nbrClient) || isset($data->nbrLoc) || isset($data->taille) || isset($data->module)) {
            $fiche = $agency->getFiche() ? $agency->getFiche() : new Fiche();
            $fiche
                ->setAgency($agency)
                ->setNbrClient(isset($data->nbrClient) && TypeVariable::is_not_null($data->nbrClient) ? $data->nbrClient : null)
                ->setNbrLoc(isset($data->nbrLoc) && TypeVariable::is_not_null($data->nbrLoc) ? $data->nbrLoc : null)
                ->setTaille(isset($data->taille) && TypeVariable::is_not_null($data->taille) ? $data->taille : null)
                ->setModule(isset($data->module) && TypeVariable::is_not_null($data->module) ? $data->module : []);
            $this->em->persist($fiche);
        }
    }

    /**
     * Upload de fichier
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
        if (isset($data->files)) {
            foreach ($data->files as $item) {
                $this->uploaderManager->create($item, $entity);
            }
        }
    }

    /**
     * Ajout des parametre de config par defaut
     * @param Agency $agency
     * @param User $user
     * @return void
     */
    public function addDefault(Agency $agency, User $user)
    {
        //Creer par defaut des services
        $services = Constants::SERVICES;
        foreach ($services as $item) {
            $service = json_decode(json_encode([
                'nom' => $item,
                'description' => $item,
                'direction' => "Direction générale",
                'responsable' => $user->getUuid()
            ]));
            $this->serviceManager->add(new Service(), $service, $agency);
        }

        //Creer par defaut d'une caisse
        $caisses = Constants::CAISSE;
        foreach ($caisses as $row) {
            $treasury = json_decode(json_encode([
                'nom' => $row,
                'commentaire' => "Trésorerie principale (crée par défaut)",
                'compte' => null,
                'seuilMax' => 0,
                'seuilMin' => 0,
                'type' => "CAISSE",
                'gerant' => $user->getUuid()
            ]));
            $this->treasuryManager->add($treasury, new Treasury(), $agency);
        }

        //Creer par defaut d'une caisse
        $equipments = Constants::EQUIPEMENT;
        foreach ($equipments as $rows) {
            $equipment = json_decode(json_encode([
                'libelle' => $rows,
                'description' => $rows
            ]));
            $this->equipmentManager->add($equipment, new Equipment(), $agency);
        }
    }

    /**
     * Validation
     * @param object $data
     * @throws ExceptionApi
     * @return Agency|null
     */
    public function checkRequirements(object $data): ?Agency
    {
        // if (isset($data->email) && $data->email)
        //     $this->apiVeriffManager->apiMailer(isset($data->email) ? $data->email : null);

        // if (isset($data->contact) && $data->contact)
        //     $this->apiVeriffManager->apiPhone(isset($data->contact) ? $data->contact : null);

        $agency = $this->agencyRepository->findOneByNom(isset($data->nom) ? $data->nom : null);
        if ($agency) {
            throw new ExceptionApi(
                'Un compte portant ce nom existe déja.',
                ['msg' => 'Un compte portant ce nom existe déja.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $agencyMail = $this->agencyRepository->findOneByEmail(isset($data->email) ? $data->email : null);
        if ($agencyMail) {
            throw new ExceptionApi(
                'Cet E-mail est déjà associé à un compte',
                ['msg' => 'Cet E-mail est déjà associé à un compte'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $package = $this->packageRepository->findOneByUuid($data->package);
        if ($package->getMois() > $data->mois) {
            throw new ExceptionApi(
                "La quantité de l'option correspondant à la formule ne peut être inférieur au nombre minimun de mois de la formule.",
                ["msg" => "La quantité de l'option correspondant à la formule ne peut être inférieur au nombre minimun de mois de la formule."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (isset($data->cree) && $data->cree === "WEB") {
            if (!isset($data->mode) or $data->mode === null) {
                throw new ExceptionApi(
                    'Veuillez signifier le mode paiement.',
                    ['msg' => 'Veuillez signifier le mode paiement.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($data->mode !== 'MTN_MONEY') {
                throw new ExceptionApi(
                    'Tout autre mode de paiement différent de MTN Money ne sera pris en compte.',
                    ['msg' => 'Tout autre mode de paiement différent de MTN Money ne sera pris en compte.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if (!isset($data->contactD) or $data->contactD === null) {
                throw new ExceptionApi(
                    'Veuillez signifier le N° téléphone à débiter.',
                    ['msg' => 'Veuillez signifier le N° téléphone à débiter.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if (strlen(ContactHelper::FORMAT($data->contactD)) < 14) {
                throw new ExceptionApi(
                    'Veuillez renseigner un format correct correspondant au pays dans lequel vous vous trouvez.',
                    ['msg' => 'Veuillez renseigner un format correct correspondant au pays dans lequel vous vous trouvez.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
        return $agency;
    }
}
