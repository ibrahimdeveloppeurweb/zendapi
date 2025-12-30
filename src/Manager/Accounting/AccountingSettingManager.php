<?php

namespace App\Manager\Accounting;

use App\Entity\Accounting\AccountingSetting;
use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Exception\ExceptionApi;
use App\Repository\Accounting\AccountingSettingRepository;
use App\Repository\Accounting\AccountRepository;
use App\Repository\Admin\AgencyRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class AccountingSettingManager {

    /** @var User */
    private $user;
    public $em;
    public $accountingSettingRepository;
    public $agencyRepository;
    public $accountRepository;

    public function __construct(
        EntityManagerInterface $em,
        AccountingSettingRepository $accountingSettingRepository,
        AgencyRepository $agencyRepository,
        TokenStorageInterface $tokenStorage,
        AccountRepository $accountRepository
    ) {
        $this->em = $em;
        $this->accountingSettingRepository = $accountingSettingRepository;
        $this->agencyRepository = $agencyRepository;
        $this->accountRepository = $accountRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }
    
    public function create(Request $request, $data) {
        $this->checkRequirements($data);
        $settings =  new AccountingSetting();
        $this->add($settings, $data);
        $this->em->flush();

        return $settings;
    }

    public function add(AccountingSetting $settings, $data) {

        // $agency = is_object($data->agency) ?
        //             $this->agencyRepository->findOneByUuid($data->agency->uuid) :
        //             $this->agencyRepository->findOneByUuid($data->agency);

        $agency = $this->user->getAgency();

        $settings->setGeneralAccountLength($data->generalAccountLength)
        ->setThirdPartyAccountLength($data->thirdPartyAccountLength)
        ->setAgency($agency)
        ;

        $this->updateExistingAccountCodeLength($agency, $data->generalAccountLength);

        $this->em->persist($settings);

        return $settings;
    }

    public function update(string $uuid, $data) {
        $settings = $this->accountingSettingRepository->findOneByUuid($uuid);

        if (!$settings) {
            throw new ExceptionApi(
                'Aucun paramètre n\'a été trouvé.',
                ['msg' => 'Aucun paramètre n\'a été trouvé.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $this->checkRequirements($data, $settings);

        $settings = $this->add($settings, $data);

        $this->em->flush();

        return $settings;
    }

    public function delete(string $uuid) { }

    public function updateExistingAccountCodeLength(Agency $agency, $length) {
        $accounts = $this->accountRepository->findByAgency($agency);
        if ($accounts && count($accounts) > 0) {
            foreach ($accounts as $account) {
                $updatedNumero = $this->addPaddingToCode($account->getNumero(), $length);
                $account->setNumero($updatedNumero);
                $this->em->persist($account);
            }
        }
    }

    public function addPaddingToCode(string $code, int $maxLength = 6): string {
        $codeLength = strlen($code);
        if ($codeLength >= $maxLength) {
            return $code; // code is already at or above the desired length
        }

        $paddingLength = $maxLength - $codeLength;
        $padding = str_repeat('0', $paddingLength); // add '0' padding

        return $code . $padding;
    }

    public function checkRequirements($data, AccountingSetting $settings = null) {

        // if (!(isset($data->agency))) {
        //     throw new ExceptionApi(
        //         'L\'agence est requise.',
        //         ['msg' => 'L\'agence est requise.'],
        //         Response::HTTP_UNPROCESSABLE_ENTITY
        //     );
        // }

        // $agency = is_object($data->agency) ?
        //           $this->agencyRepository->findOneByUuid($data->agency->uuid) :
        //           $this->agencyRepository->findOneByUuid($data->agency);

        // if (!$agency) {
        //     throw new ExceptionApi(
        //         'L\'agence est introuvable.',
        //         ['msg' => 'L\'agence est introuvable.'],
        //         Response::HTTP_UNPROCESSABLE_ENTITY
        //     );
        // } 

        $agency = $this->user->getAgency();

        if (!$agency) {
            throw new ExceptionApi(
                'L\'agence est introuvable. Il se peut que l\'utilisateur connecté ne soit lié à aucune agence.',
                ['msg' => 'L\'agence est introuvable. Il se peut que l\'utilisateur connecté ne soit lié à aucune agence.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}