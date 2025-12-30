<?php

namespace App\Manager\Accounting;

use App\Entity\Accounting\DefaultAccount;
use App\Entity\Admin\User;
use App\Exception\ExceptionApi;
use App\Helpers\EntityHelper;
use App\Repository\Accounting\AccountRepository;
use App\Repository\Accounting\DefaultAccountRepository;
use App\Repository\Admin\AgencyRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class DefaultAccountManager {

    /** @var User */
    private $user;
    public $em;
    public $defaultAccountRepository;
    public $accountRepository;
    public $agencyRepository;

    public function __construct(
        EntityManagerInterface $em,
        DefaultAccountRepository $defaultAccountRepository,
        AccountRepository $accountRepository,
        AgencyRepository $agencyRepository,
        TokenStorageInterface $tokenStorage
    ) {
        $this->em = $em;
        $this->defaultAccountRepository = $defaultAccountRepository;
        $this->accountRepository = $accountRepository;
        $this->agencyRepository = $agencyRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create(Request $request) { }

    public function add($data) { 
        $agency = $this->user->getAgency();
        foreach ($data as $key => $value) {
            if ($key === "syndics") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "SYNDIC",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('SYNDIC')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['SYNDIC'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'SYNDIC') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "SYNDIC",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('SYNDIC')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['SYNDIC'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "fournisseurs") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "FOURNISSEUR",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('FOURNISSEUR')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['FOURNISSEUR'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'FOURNISSEUR') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "FOURNISSEUR",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('FOURNISSEUR')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['FOURNISSEUR'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "salaries") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "SALARIE",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('SALARIE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['SALARIE'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'SALARIE') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "SALARIE",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('SALARIE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['SALARIE'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "produitVendus") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "PRODUIT_VENDU",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('PRODUIT_VENDU')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['PRODUIT_VENDU'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'PRODUIT_VENDU') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "PRODUIT_VENDU",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('PRODUIT_VENDU')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['PRODUIT_VENDU'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "produitVenduExport") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "PRODUIT_VENDU_EXPORTE",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('PRODUIT_VENDU_EXPORTE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['PRODUIT_VENDU_EXPORTE'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'PRODUIT_VENDU_EXPORTE') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "PRODUIT_VENDU_EXPORTE",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('PRODUIT_VENDU_EXPORTE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['PRODUIT_VENDU_EXPORTE'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "produitAchete") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "PRODUIT_ACHETE",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('PRODUIT_ACHETE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['PRODUIT_ACHETE'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'PRODUIT_ACHETE') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "PRODUIT_ACHETE",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('PRODUIT_ACHETE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['PRODUIT_ACHETE'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "produitAcheteImport") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "PRODUIT_ACHETE_IMPORTE",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('PRODUIT_ACHETE_IMPORTE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['PRODUIT_ACHETE_IMPORTE'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'PRODUIT_ACHETE_IMPORTE') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "PRODUIT_ACHETE_IMPORTE",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('PRODUIT_ACHETE_IMPORTE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['PRODUIT_ACHETE_IMPORTE'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "serviceVendu") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "SERVICE_VENDU",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('SERVICE_VENDU')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['SERVICE_VENDU'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'SERVICE_VENDU') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "SERVICE_VENDU",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('SERVICE_VENDU')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['SERVICE_VENDU'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "serviceVenduExport") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "SERVICE_VENDU_EXPORTE",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('SERVICE_VENDU_EXPORTE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['SERVICE_VENDU_EXPORTE'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'SERVICE_VENDU_EXPORTE') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "SERVICE_VENDU_EXPORTE",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('SERVICE_VENDU_EXPORTE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['SERVICE_VENDU_EXPORTE'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "serviceAchete") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "SERVICE_ACHETE",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('SERVICE_ACHETE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['SERVICE_ACHETE'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'SERVICE_ACHETE') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "SERVICE_ACHETE",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('SERVICE_ACHETE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['SERVICE_ACHETE'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "serviceAcheteImport") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "SERVICE_ACHETE_IMPORTE",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('SERVICE_ACHETE_IMPORTE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['SERVICE_ACHETE_IMPORTE'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'SERVICE_ACHETE_IMPORTE') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "SERVICE_ACHETE_IMPORTE",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('SERVICE_ACHETE_IMPORTE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['SERVICE_ACHETE_IMPORTE'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "tvaSurAchat") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "TVA_ACHAT",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('TVA_ACHAT')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['TVA_ACHAT'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'TVA_ACHAT') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "TVA_ACHAT",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('TVA_ACHAT')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['TVA_ACHAT'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "tvaSurVente") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "TVA_VENTE",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('TVA_VENTE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['TVA_VENTE'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'TVA_VENTE') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "TVA_VENTE",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('TVA_VENTE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['TVA_VENTE'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "paiementTva") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "PAIEMENT_TVA",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('PAIEMENT_TVA')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['PAIEMENT_TVA'])
                        ;

                        if (!$selectedAccount->getDefaultAccount()) {
                            $defaultAccount->setAccount($selectedAccount);
                        } else {
                            if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'PAIEMENT_TVA') {
                                throw new ExceptionApi(
                                    'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                    ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                    Response::HTTP_UNPROCESSABLE_ENTITY
                                );
                            }
                        }

                        $this->em->persist($defaultAccount);
                    }
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "PAIEMENT_TVA",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('PAIEMENT_TVA')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['PAIEMENT_TVA'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "virementInterne") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "VIREMENT_INTERNE",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('VIREMENT_INTERNE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['VIREMENT_INTERNE'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'VIREMENT_INTERNE') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "VIREMENT_INTERNE",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('VIREMENT_INTERNE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['VIREMENT_INTERNE'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "comptablisationDon") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "DONS",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('DONS')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['DONS'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'DONS') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "DONS",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('DONS')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['DONS'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "capital") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "CAPITAL",
                        'agency' => $agency
                    ]);
                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('CAPITAL')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['CAPITAL'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'CAPITAL') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "CAPITAL",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('CAPITAL')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['CAPITAL'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "interet") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "INTERET",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('INTERET')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['INTERET'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'INTERET') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "INTERET",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('INTERET')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['INTERET'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "assurance") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "ASSURANCE",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('ASSURANCE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['ASSURANCE'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'ASSURANCE') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "ASSURANCE",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('ASSURANCE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['ASSURANCE'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }

            if ($key === "operations") {
                if ($value !== null) {
                    $selectedAccount = $this->accountRepository->findOneByUuid($value);
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "OPERATION_ATTENTE",
                        'agency' => $agency
                    ]);

                    $defaultAccount = $existingDefaultAccount;

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('OPERATION_ATTENTE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['OPERATION_ATTENTE'])
                        ;
                    }

                    if (!$selectedAccount->getDefaultAccount()) {
                        $defaultAccount->setAccount($selectedAccount);
                    } else {
                        if ($selectedAccount->getDefaultAccount()->getAccountValue() !== 'OPERATION_ATTENTE') {
                            throw new ExceptionApi(
                                'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".',
                                ['msg' => 'Le compte comptable "' . $selectedAccount->getNumero() . ' - ' . $selectedAccount->getLibelle() . '" a déjà été définit comme compte par défault pour "' . $selectedAccount->getDefaultAccount()->getLibelle() . '".'],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $this->em->persist($defaultAccount);
                } else {
                    $existingDefaultAccount = $this->defaultAccountRepository->findOneBy([
                        'accountValue' => "OPERATION_ATTENTE",
                        'agency' => $agency
                    ]);

                    if (!$existingDefaultAccount) {
                        $defaultAccount = new DefaultAccount();
                        $defaultAccount->setAccountValue('OPERATION_ATTENTE')
                            ->setAgency($agency)
                            ->setLibelle(EntityHelper::DEFAULT_ACCOUNT['OPERATION_ATTENTE'])
                        ;
                        $this->em->persist($defaultAccount);
                    }
                }
            }
        }
    }

    public function update($data) { 

        $this->checkRequirements($data);
        $this->add($data);
        $this->em->flush();

        return $data;
    }

    public function checkRequirements($data) {       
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