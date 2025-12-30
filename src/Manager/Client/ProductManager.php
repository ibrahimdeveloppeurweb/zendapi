<?php

namespace App\Manager\Client;

use App\Entity\Accounting\Account;
use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Client\Product;
use App\Exception\ExceptionApi;
use App\Helpers\EntityHelper;
use App\Manager\Accounting\AccountManager;
use App\Repository\Accounting\AccountingSettingRepository;
use App\Repository\Accounting\AccountRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\ProductRepository;
use App\Repository\Client\SubFamilyRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ProductManager
{
    private $em;
    private $productRepository;
    private $subFamilyRepository;
    /** @var User */
    private $user;
    private $accountRepository;
    private $accountingSettingRepository;
    public function __construct(
        EntityManagerInterface $em,
        TokenStorageInterface $tokenStorage,
        SubFamilyRepository $subFamilyRepository,
        ProductRepository $productRepository,
        AccountRepository $accountRepository,
        AccountingSettingRepository $accountingSettingRepository
    ) {
        $this->em = $em;
        $this->subFamilyRepository = $subFamilyRepository;
        $this->productRepository = $productRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
        $this->accountRepository = $accountRepository;
        $this->accountingSettingRepository = $accountingSettingRepository;
    }

    public function create($data, $agency)
    { 
        $this->checkRequirements($agency, $data);
        $product = new Product();
        $product->setAgency($agency);
        $product = $this->add($data, $product);
        
        $this->em->persist($product);
        $this->em->flush();
        return $product;
    }

    public function import($data, $agency) {

        foreach($data as $item) {
            
        $product = new Product();
        $product->setAgency($agency);
        $product = $this->add($item, $product);
        
        $this->em->persist($product);
        $this->em->flush();
        }
    }

    public function add($data, $product)
    {
        $subFamily = $this->subFamilyRepository->findOneByUuid($data->subFamily);    
        $product
            ->setLibelle($data->libelle)
            ->setPrix($data->prix)
            ->setPrixVHT($data->prixVHT)
            ->setUnite($data->unite)
            ->setStock($data->stock)
            ->setStockAlerte($data->stockAlerte)
            ->setSubFamily($subFamily)
            ->setEtat(Product::ETAT[$data->etat])
            ->setType(Product::TYPE[$data->type])           
        ;

        if (isset($data->account) && $data->account !== null) {
            $account = is_object($data->account) ? $this->accountRepository->findOneByUuid($data->account->uuid) :
            $this->accountRepository->findOneByUuid($data->account);
            $product->setAccount($account);
            $this->createAuxiliaryAccount($product, $account, $data->numero);
        }

        $this->em->persist($product);
        return $product;
    }

    public function update($data, $uuid)
    {
        $product = $this->productRepository->findOneByUuid($uuid);
        if (!$product) {
            throw new ExceptionApi('Ce produit est introuvable',
                ['msg' => 'Ce produit est introuvable'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $product = $this->add($data, $product);
        $this->em->persist($product);
        $this->em->flush();
        return $product;
    }

    public function delete($product, $agency)
    {
        $product = $this->productRepository->findOneByUuid($product);
        if ($product && $product->getAgency()->getUuid() === $agency->getUuid()) {
            $this->em->remove($product);
            $this->em->flush();
            return $product;
        } else {
            throw new ExceptionApi("Vous n'etes pas autorisé a supprimé ce produit.",
                ['msg' => "Vous n'etes pas autorisé a supprimé ce produit."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function createAuxiliaryAccount(Product $product, Account $parent, $customNumber) {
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
            ->setLibelle($product->getLibelle())
            ->setClasseParent($parent)
            ->setModel($parent->getModel())
            ->setBaseNumero($customNumber)
            ->setNumero($numero)
            ->setProduct($product)
            ->setEtat(EntityHelper::ETAT['ACTIF'])
        ;

        $this->em->persist($auxiliary);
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

    public function genererNumero(Agency $agency, $numero) {

        $accountingSetting = $this->accountingSettingRepository->findByAgency($agency);

        $settings =  (count($accountingSetting) > 0) ? $accountingSetting[0] : null;

        $accountLength = $settings ? $settings->getGeneralAccountLength() : 6;

        return $numero = $this->addPaddingToCode($numero, $accountLength);
    }

    public function checkRequirements($agency, $data)
    {
        $check = $this->productRepository->findOneBy(['agency' => $agency,'libelle' => $data->libelle]);
        if ($check) {
            throw new ExceptionApi('Un produit avec ce libéllé existe déjà.',
                ['msg' => 'Un produit avec ce libéllé existe déjà.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (isset($data->account) && $data->account !== null) {
            $account = is_object($data->account) ? $this->accountRepository->findOneByUuid($data->account->uuid) :
            $this->accountRepository->findOneByUuid($data->account);
            if (!$account) {
                throw new ExceptionApi('Ce compte comptable est introuvable.',
                    ['msg' => 'Ce compte comptable est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            if (!isset($data->numero)) {
                throw new ExceptionApi('Le numéro comptable est requis.',
                    ['msg' => 'Le numéro comptable est requis.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.",
                ['msg' => "Vous n'avez pas accès à cette ressource."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
