<?php

namespace App\Manager\Admin;

use App\Entity\Admin\Package;
use App\Exception\ExceptionApi;
use App\Entity\Admin\Subscription;
use App\Entity\Admin\OptionPackage;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\PackageRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Admin\SubscriptionRepository;
use App\Repository\Admin\OptionPackageRepository;

class PackageManager
{
    private $em;
    private $packageRepository;
    private $optionPackageRepository;
    private $subscriptionRepository;
    public function __construct(
        EntityManagerInterface $em,
        OptionPackageRepository $optionPackageRepository,
        SubscriptionRepository $subscriptionRepository,
        PackageRepository $packageRepository
    ) {
        $this->em = $em;
        $this->packageRepository = $packageRepository;
        $this->optionPackageRepository = $optionPackageRepository;
        $this->subscriptionRepository = $subscriptionRepository;
    }

    public function create($data) {
        $this->checkRequirements($data, false);
        $package = new Package();
        $package
            ->setLibelle($data->libelle)
            ->setType(Package::TYPE[$data->type])
            ->setMois($data->mois)
            ->setEtat(Package::ETAT[$data->etat])
            ->setPublier(Package::PUBLIER[$data->publier])
            ->setMontantHt($data->montantHt)
            ->setMontantTva($data->montantTva)
            ->setMontant($data->montant)
            ->setDescription($data->description)
        ;
        if($data->type === Package::TYPE['LICENCE']) {
            $package->setPack(Package::PACK[$data->pack]);
        }
        foreach ($data->options as $item) {
            $option = new OptionPackage();
            $option
                ->setLibelle($item->libelle)
                ->setMontant($item->montant)
                ->setNbr($item->nbr)
                ->setPackage($package)
            ;
            $this->em->persist($option);
        }
        $this->em->persist($package);
        $this->em->flush();
        return $package;
    }
    
    public function update($data, string $package) {
        $this->checkRequirements($data, true);
        /** @var Package $package */
        $package = $this->packageRepository->findOneByUuid($package);
        $package
            ->setLibelle($data->libelle)
            ->setType(Package::TYPE[$data->type])
            ->setPack($data->type === Package::TYPE['LICENCE'] ? Package::PACK[$data->pack] :null)
            ->setMois($data->mois)
            ->setEtat(Package::ETAT[$data->etat])
            ->setPublier(Package::PUBLIER[$data->publier])
            ->setMontantHt($data->montantHt)
            ->setMontantTva($data->montantTva)
            ->setMontant($data->montant)
            ->setDescription($data->description)
        ; 
        $this->em->persist($package);   

        //OPTOPNS DU PACKAGE
        if(!empty($data->options)){ 
            foreach ($package->getOptions() as $key => $value) {
                $uuidO[] = !empty($data->options[$key]->uuid) ? $data->options[$key]->uuid : null;
                if ($uuidO !== null) {
                    if (!in_array($value->getUuid(), $uuidO)) {
                        $this->em->remove($value); 
                    }
                } else { $this->em->remove($value); }
            }

            foreach ($data->options as $item) {
                /** @var OptionPackage $check */
                $check = $this->optionPackageRepository->findOneByUuid($item->uuid);
                $option = ($check !== null) ? $check: new OptionPackage();
                $option
                    ->setLibelle($item->libelle)
                    ->setNbr($item->nbr)
                    ->setMontant($item->montant)
                    ->setPackage($package)
                ;
                $this->em->persist($option);
            }
        }
        $this->em->flush();
        return $package;
    }

    public function delete($package) {
        /** @var Package $package */
        $package = $this->packageRepository->findOneByUuid($package);
        /** @var Subscription[] $subscription */
        $subscription = $this->subscriptionRepository->findBy(['package' => $package]);
        if ($subscription) {
            throw new ExceptionApi('Vous ne pouvez pas supprimer car cette formule a déja éte attribué.',
                ['msg' => 'Vous ne pouvez pas supprimer car Cette formule a déja éte attribué.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $this->em->remove($package);
        $this->em->flush();
        return $package;
    }
    
    public function checkRequirements($data, $up) {
        /** @var Package $check */
        $check = $this->packageRepository->findOneByLibelle($data->libelle);
        if ($up === false && $check) {
            throw new ExceptionApi('Cette formule existe déja.',
                ['msg' => 'Cette formule existe déja.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $package = $this->packageRepository->findOneByUuid($data->uuid);
        if ($up === true && !$package) {
            throw new ExceptionApi('Cette formule est introuvale.',
                ['msg' => 'Cette formule est introuvale.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    } 
}