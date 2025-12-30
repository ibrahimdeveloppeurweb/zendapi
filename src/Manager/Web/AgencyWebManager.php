<?php

namespace App\Manager\Web;

use App\Entity\Admin\Agency;
use App\Mailing\AgencyMailing;
use App\Exception\ExceptionApi;
use App\Manager\Admin\UserManager;
use App\Manager\Admin\AgencyManager;
use App\Manager\Extra\SettingManager;
use App\Manager\Api\ApiVeriffManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\CountryRepository;
use Symfony\Component\HttpFoundation\Response;

class AgencyWebManager
{
    private $em;
    private $userManager;
    private $agencyMailing;
    private $agencyManager;
    private $settingManager;
    private $apiVeriffManager;
    private $agencyRepository;
    private $countryRepository;
    public function __construct(
        UserManager $userManager,
        EntityManagerInterface $em,
        AgencyMailing $agencyMailing,
        AgencyManager $agencyManager,
        SettingManager $settingManager,
        ApiVeriffManager $apiVeriffManager,
        AgencyRepository $agencyRepository,
        CountryRepository $countryRepository
    ) {
        $this->em = $em;
        $this->userManager = $userManager;
        $this->agencyMailing = $agencyMailing;
        $this->agencyManager = $agencyManager;
        $this->settingManager = $settingManager;
        $this->apiVeriffManager = $apiVeriffManager;
        $this->agencyRepository = $agencyRepository;
        $this->countryRepository = $countryRepository;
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
        $this->agencyManager->add($agency, $data);
        $this->em->persist($agency);

        $user = $this->userManager->createUserAgency($data, $agency, true, $data->password);
        //Creer les  parametres par defaut
        $this->agencyManager->addDefault($agency, $user);
        $this->settingManager->create($data, $agency, 'AGENCY', $country);
        $this->em->flush();

        //Envoi de mail/SMS
        $this->agencyMailing->create($agency);
        $this->agencyMailing->prospect($agency);
        return $agency;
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
        return $agency;
    }
}
