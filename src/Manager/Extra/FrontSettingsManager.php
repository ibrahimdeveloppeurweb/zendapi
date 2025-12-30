<?php

namespace App\Manager\Extra;

use App\Entity\Admin\Agency;
use App\Entity\Extra\FrontSettings;
use App\Repository\Client\OffreRepository;
use App\Repository\Extra\FrontSettingsRepository;
use Doctrine\ORM\EntityManagerInterface;

class FrontSettingsManager
{
    private $em;
    private $offreRepository;
    private $frontSettingsRepository;

    const DEFAULTMENUS = [
        "home" => [
            'title' => 'Accueil',
            'icon' => 'home',
            'type' => 'link',
            'active' => false,
            'level' => 1,
            'key' => 'home',
            'order' => 1,
            'path' => '/templates/corporate/accueil',
        ],
        "location" => [
            'title' => 'Location',
            'icon' => 'list',
            'type' => 'link',
            'active' => false,
            'level' => 2,
            'key' => 'location',
            'order' => 2,
            'path' => '/templates/corporate/offres/LOCATION',
        ],
        "programme" => [
            'title' => 'Programmes Immobiliers',
            'icon' => 'home',
            'active' => false,
            'right' => true,
            'type' => 'sub',
            'level' => 2,
            'key' => 'programme',
            'order' => 3,
            'children' => []
        ],
        'lotissement' => [
            'title' => 'Projet de lotissement',
            'icon' => 'grid',
            'active' => false,
            'right' => true,
            'type' => 'sub',
            'level' => 4,
            'order' => 4,
            'key' => 'lotissement',
            'children' => [],
        ],
        "cartographie" => [
            'title' => 'Cartographies',
            'icon' => 'map',
            'type' => 'link',
            'active' => false,
            'level' => 3,
            'key' => 'cartographie',
            'order' => 5,
            'path' => '/templates/corporate/cartographie',
        ],
    ];

    const DEFAULTBLOCKS = [
        "vente" => [
            'title' => 'Biens en vente',
            'key' => 'vente',
            'order' => 1,
            'data' => []
        ],
        "location" => [
            'title' => 'Biens en location',
            'key' => 'location',
            'order' => 2,
            'data' => []
        ],
        "programme" => [
            'title' => 'Programmes Immobiliers',
            'key' => 'programme',
            'order' => 3,
            'data' => []
        ],
        "lotissement" => [
            'title' => 'Projets de lotissement',
            'key' => 'lotissement',
            'order' => 4,
            'data' => []
        ],
    ];


    public function __construct(
        EntityManagerInterface $em,
        OffreRepository $offreRepository,
        FrontSettingsRepository $frontSettingsRepository
    ) {
        $this->em = $em;
        $this->offreRepository = $offreRepository;
        $this->frontSettingsRepository = $frontSettingsRepository;
    }

    public function setupFrontSettings(Agency $agency)
    {
        $settings = $this->frontSettingsRepository->findOneBy(array('agency' => $agency)) ?? new FrontSettings();
        $offres = $this->offreRepository->findBy(["agency" => $agency],null, 10);
        $offreDatas = [];
        foreach ($offres as $key => $value) {
            $offreDatas[] = $value->getUuid();
        }
        $settings
            ->setAgency($agency)
            ->setActiveMenus(self::DEFAULTMENUS)
            ->setActiveBlocks(self::DEFAULTBLOCKS)
            ->setSliderSettings($offreDatas)
            ->setInActiveMenus([])
            ->setInactiveBlocks([]);
        $this->em->persist($settings);
        $this->em->flush();

    }

    public function updateMenus($data, Agency $agency)
    {
        $settings = $this->frontSettingsRepository->findOneBy(array('agency' => $agency)) ?? new FrontSettings();
        $settings
            ->setAgency($agency);
        $menus = [];
        if (isset($data->menus)) {
            foreach ($data->menus as $key => $menu) {
                $menu->order = $key + 1;
                $menus[$menu->key] = $menu;
            }
            if (isset($data->type) && $data->type == 'actif') {
                $settings->setActiveMenus($menus);
            } elseif (isset($data->type) && $data->type == 'inactif') {
                $settings->setInActiveMenus($menus);
            }
            $this->em->persist($settings);
            $this->em->flush();
        }
        return $settings;
    }

    public function updateBlocks($data, Agency $agency)
    {
        $settings = $this->frontSettingsRepository->findOneBy(array('agency' => $agency)) ?? new FrontSettings();
        $settings
            ->setAgency($agency);
        $blocks = [];
        if (isset($data->blocks)) {
            foreach ($data->blocks as $key => $block) {
                $block->order = $key + 1;
                $blocks[$block->key] = $block;
            }
            if (isset($data->type) && $data->type == 'actif') {
                $settings->setActiveBlocks($blocks);
            } elseif (isset($data->type) && $data->type == 'inactif') {
                $settings->setInactiveBlocks($blocks);
            }
            $this->em->persist($settings);
            $this->em->flush();
        }
        return $settings;
    }

    public function updateSlider($data, Agency $agency)
    {
        $settings = $this->frontSettingsRepository->findOneBy(array('agency' => $agency)) ?? new FrontSettings();
        $settings
            ->setAgency($agency);
        if (isset($data->slides)) {
            $settings->setSliderSettings($data->slides);
            $this->em->persist($settings);
            $this->em->flush();
        }
        return $settings;
    }
}