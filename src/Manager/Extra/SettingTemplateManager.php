<?php

namespace App\Manager\Extra;

use App\Entity\Extra\Setting;
use App\Exception\ExceptionApi;
use App\Entity\Extra\SettingTemplate;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Extra\SettingTemplateRepository;

class SettingTemplateManager
{
    /**
    * @var EntityManagerInterface
    */
    private $em;
    private $settingTemplateRepository;
    public function __construct(
        EntityManagerInterface $em,
        SettingTemplateRepository $settingTemplateRepository
    ) {
        $this->em = $em;
        $this->settingTemplateRepository = $settingTemplateRepository;
    }

    public function create($data, $agency) {
        $setting = $this->agencyRepository->findOneByAgency($agency);
        $setting = $setting ? $setting : new Setting();
        $template = new SettingTemplate();
        $template->setSetting($setting);
        $template = $this->add($template, $data);
        $setting->setTemplate($template);
        $this->em->persist($template);
        $this->em->persist($setting);
        $this->em->flush();
        return $template;
    }

    public function update($data, $agency)
    {
        $this->checkRequirements($data, $agency);
        $template = $this->settingTemplateRepository->findOneByUuid($data->uuid);
        $template            
            ->setFacture($data->facture)
            ->setAvisEchenace($data->avisEcheance)
            ->setContrat($data->contrat)            
            ->setMandat($data->mandat)            
            ->setSetting($template)
        ;
        $this->em->persist($template);
        $this->em->flush();
    }

    public function add($sms, $data)
    {
        /** @var SettingTemplate $template */
        $template
            ->setAvisEcheance(isset($data->avisEcheance) && $data->avisEcheance ? $data->avisEcheance : null)
            ->setContrat(isset($data->contrat) && $data->contrat ? $data->contrat : null)
            ->setFacture(isset($data->facture) && $data->facture ? $data->facture : null)
            ->setMandat(isset($data->mandat) && $data->mandat ? $data->mandat : null)
        ;
        $this->em->persist($sms);
        return $sms;
    }
    
    public function checkRequirements($data, $agency)
    {
        $template = $this->settingSmsRepository->findOneByUuid($data->uuid);        
        if (!$template) {
            throw new ExceptionApi(
                "Ce parametre n'existe pas.",
                ["msg" => "Ce parametre n'existe pas."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($template->getSetting()->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous ne pouvez pas avoir accès aux templates de cette agence.",
                ["msg" => "Vous ne pouvez pas avoir accès aux templates de cette agence."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à ces données.",
                ["msg" => "Vous n'avez pas accès à ces données."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
