<?php

namespace App\Manager\Client;

use App\Entity\Client\Lot;
use App\Utils\TypeVariable;
use App\Entity\Client\Report;
use App\Entity\Client\OptionReport;
use App\Entity\Client\Home;
use App\Entity\Admin\Agency;
use App\Entity\Client\ReportLink;
use App\Exception\ExceptionApi;
use App\Repository\Client\HomeRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\ReportRepository;
use App\Repository\Client\TaskRepository;
use App\Repository\Client\OptionReportRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

class ReportManager
{
    private $em;
    /** @var User */
    private $user;
    private $homeRepository;
    private $taskRepository;
    private $reportRepository;
    private $optionReportRepository;
    public function __construct(
        EntityManagerInterface $em,
        HomeRepository $homeRepository,
        TaskRepository $taskRepository,
        ReportRepository $reportRepository,
        OptionReportRepository $optionReportRepository,
        TokenStorageInterface $tokenStorage
    ) {
        $this->em = $em;
        $this->homeRepository = $homeRepository;
        $this->taskRepository = $taskRepository;
        $this->reportRepository = $reportRepository;
        $this->optionReportRepository = $optionReportRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, Agency $agency)
    {
        $this->checkRequirements($data, $agency);
        $datas = $this->add($data, $agency);
        return $datas;
    }

    public function update($data, Agency $agency)
    {        
        $datas = $this->add($data, $agency);
        return $datas;
    }

    public function add($data, Agency $agency)
    {
        $report = $this->reportRepository->findOneByUuid($data->uuid);
        $home = $this->homeRepository->findOneByUuid($data->home);                        
        $report = $report ? $report : new Report();
        $report
            ->setLibelle($data->libelle)       
            ->setAgency($agency);
            if($data->type == Report::TYPE['QUOTIDIEN']) {
                $report
                    ->setDateD(isset($data->date) ? new \DateTime($data->date) : null)
                    ->setDateF(isset($data->date) ? new \DateTime($data->date) : null);
            }else {
                $report
                    ->setDateD(isset($data->dateD) ? new \DateTime($data->dateD) : null)
                    ->setDateF(isset($data->dateF) ? new \DateTime($data->dateF) : null);
            }
            if($data->uuid == null) {
                $report->setHome($home);
             }
        $this->em->persist($report);
        $this->option($data,$report, $agency);
        $this->em->flush();
        return $report;
    }

    public function delete($uuid)
    {
        /** @var Report $report */
        $report = $this->reportRepository->findOneByUuid($uuid);
        if (!$report) {
            throw new ExceptionApi('Ce rapport est introuvable');
        }
        $this->em->remove($report);
        $this->em->flush();
        return $report;
    }

    public function option($options,$report ,$agency)
    {
        foreach ($options->realisations as $opt) {          
            $optionReport = $this->optionReportRepository->findOneByUuid($opt->uuid);  
            $task = $this->taskRepository->findOneByUuid(isset($opt->task) ? $opt->task :null);                            
            $option = $optionReport ? $optionReport : new OptionReport();
            // dd($task);
            $option               
                ->setQte($opt->qteRealise)
                ->setReport($report)
                ->setAgency($agency);
            if($task != null) {
                $option->setTask($task);
            }

            $this->em->persist($option);
        }
    }

    public function checkRequirements($data, $agency)
    {
        // dd($data,$data->home);
        $home = $this->homeRepository->findOneByUuid($data->home);                
        if (!$home) {
            throw new ExceptionApi("Cette maison est introuvable.",
                Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $report = $this->reportRepository->findOneBy(['dateF'=> new \DateTime($data->dateD),'type'=>$data->type,'home'=>$home]);                

        if ($report) {
            throw new ExceptionApi("Il existe déja un rapport journalier pour ce lot de travaux.",
                Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous ne pouvez pas avoir accès aux données de ce utilisateur.",
                ["msg" => "Vous ne pouvez pas avoir accès aux données de ce utilisateur."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
