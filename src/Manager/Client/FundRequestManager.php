<?php

namespace App\Manager\Client;

use App\Entity\Admin\User;
use App\Entity\Client\Day;
use App\Exception\ExceptionApi;
use App\Entity\Client\FundRequest;
use App\Repository\Client\DayRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\FundRequestRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class FundRequestManager
{
    private $em;
    /** @var User */
    private $user;
    private $dayRepository;
    private $treasuryRepository;
    private $fundRequestRepository;
    public function __construct(
        EntityManagerInterface $em,
        DayRepository $dayRepository,
        TokenStorageInterface $tokenStorage,
        TreasuryRepository $treasuryRepository,
        FundRequestRepository $fundRequestRepository
    )
    {
        $this->em = $em;
        $this->dayRepository = $dayRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->fundRequestRepository = $fundRequestRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    {
        $treasury =  $this->treasuryRepository->findOneByUuid($data->treasury);
        $fundRequest =  new FundRequest();
        $fundRequest
            ->setTreasury($treasury)    
            ->setAgency($agency)    
        ;

        $fundRequest = $this->add($data, $fundRequest);        
        $this->em->persist($fundRequest);
        $this->em->flush();
        return $fundRequest;
    }

    public function update($fundRequest, $data)
    {
        $fundRequest = $this->fundRequestRepository->findOneByUuid($fundRequest);     
        $fundRequest = $this->add($data, $fundRequest);
        $this->em->flush();
        return $fundRequest;
    }
    
    public function import($data, $agency) {
        foreach ($data as $item) {
            $treasury =  $this->treasuryRepository->findOneByUuid($item->treasury);
            $fundRequest =  new FundRequest();
            $fundRequest
                ->setDate(isset($item->date) ? new \DateTime($item->date) : null)    
                ->setMontant($item->montant)    
                ->setMotif($item->motif)    
                ->setPriorite(FundRequest::PRIORITE[$item->priorite])    
                ->setDemandeur($this->user)    
                ->setTreasury($treasury)    
                ->setAgency($agency)    
            ;
            $this->em->persist($fundRequest);
        }
        $this->em->flush();
    }

    public function add($data, $fundRequest)
    {
        $fundRequest
            ->setDate(isset($data->date) ? new \DateTime($data->date) : null)    
            ->setMontant($data->montant)    
            ->setMotif($data->motif)    
            ->setPriorite(FundRequest::PRIORITE[$data->priorite])    
            ->setDemandeur($this->user)    
            ->setFolderUuid(isset($data->folderUuid) ? $data->folderUuid : null)
        ;
        $this->em->persist($fundRequest);
        return $fundRequest;
    }

    public function send($uuid)
    {        
        $fund = $this->fundRequestRepository->findOneByUuid($uuid);
        if ($fund->getStatus() !== FundRequest::STATUS['TRANSMIS']) {
            
            $fund->setStatus(FundRequest::STATUS['TRANSMIS']);
            $fund->setValid(FundRequest::VALID['ATTENTE']);
            $this->em->persist($fund);
            $this->em->flush();
            return $fund;
        }else {
            throw new ExceptionApi("Cette demande a déja été transmise.", 
            ["msg" => "Cette demande a déja été transmise"],
                Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function validate($uuid)
    {   
        $fund = $this->fundRequestRepository->findOneByUuid($uuid);
        if ($fund->getValid() !== FundRequest::VALID['VALIDE']) {
            
            $fund->setValid(FundRequest::VALID['VALIDE']);
            $fund->setEtat(FundRequest::ETAT['ATTENTE']);
            $this->em->persist($fund);
            $this->em->flush();
            return $fund;
        }else {
            throw new ExceptionApi("Cette demande a déja été validé.", 
            ["msg" => "Cette demande a déja été validé"],
                Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function disburse($data, $agency)
    {   
        $fund = $this->fundRequestRepository->findOneByUuid($data->fund);
        $day = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $fund->getTreasury(), 'agency' => $agency]);
        $this->checkRequirements($data, $fund, $agency);
        if ($fund->getEtat() !== FundRequest::ETAT['DECAISSER']) {
            $fund
                ->setEtat(FundRequest::ETAT['DECAISSER'])
                ->setDateD(new \DateTime($data->date))
                ->setMontantD($data->montant)
                ->setDay($day)
            ;
            $this->em->persist($fund);
            $this->em->flush();
            return $fund;
        }else {
            throw new ExceptionApi("Cette demande a déja ete confirmer.", 
                ["msg" => "Cette demande a déja ete cconfirmer."],
            Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }  

    public function reject($uuid)
    {        
        $fund = $this->fundRequestRepository->findOneByUuid($uuid);
        if ($fund->getEtat() !== FundRequest::ETAT['REJETER']) {
            $fund->setEtat(FundRequest::ETAT['REJETER']);
            $this->em->persist($fund);
            $this->em->flush();
            return $fund;
        }else {
            throw new ExceptionApi("Cette demande a déja été rejeté.", 
            ["msg" => "Cette demande a déja été rejeté"],
                Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function delete($uuid)
    {
        /** @var FundRequest $fund */
        $fund = $this->fundRequestRepository->findOneByUuid($uuid);
        if (!$fund) { throw new ExceptionApi('Demande introuvable'); }
        if ($fund->getStatus() === FundRequest::STATUS['CONFIRMER'] ) { throw new ExceptionApi('Cette demande a ete confirmer'); }

        $this->em->remove($fund);
        $this->em->flush();
        return $fund;
    }

    public function checkRequirements($data, $fund, $agency)
    {
        if ($fund->getEtat() === FundRequest::ETAT['DECAISSER']) {
            throw new ExceptionApi("Cette demande a déja ete confirmer.", 
                ["msg" => "ette demande a déja ete cconfirmer."],
            Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.", 
                ["msg" => "Vous n'avez pas accès à cette ressource."],
            Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
