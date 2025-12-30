<?php

namespace App\Command;

use Locale;
use GuzzleHttp\Client;
use App\Utils\Constants;
use App\Entity\Extra\Country;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\CountryRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CommandCountry extends Command
{
    private $em;
    private $client;
    private $countryRepository;
    private $urlCountries = 'http://www.geognos.com/api/en/countries/info/all.json';
    private $urlCurrency = 'https://countriesnow.space/api/v0.1/countries/currency';
    protected static $defaultName = 'z:g:c';
    public function __construct(
        EntityManagerInterface $em,
        CountryRepository $countryRepository
    )
    {
        parent::__construct();
        $this->em = $em;
        $this->client = new Client();
        $this->countryRepository = $countryRepository;            
    }
        
    protected function configure(): void
    {
        // ...
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln("Génération des pays...");
        $this->create($this->urlCountries);
        $output->writeln("La génération des pays s'est déroulé avec succès.");
        $output->writeln("");
        $output->writeln("Génération des devises...");
        $this->create(null,$this->urlCurrency);
        $output->writeln("La génération des devises s'est déroulé avec succès.");
        return Command::SUCCESS;
    }

    public function create(
        $urlCountries = null,
        $urlCurrency = null
    ) {
        $url = $urlCountries ? $urlCountries : $urlCurrency;
        $response = $this->client->request('GET', $url, []);
        $datas = json_decode($response->getBody()->getContents());
        $countrys = $urlCountries ? $datas->Results : $datas->data;
        foreach ($countrys as $item) {
            $nom = $urlCountries ? $item->Name : $item->name;
            $ckeck = $this->countryRepository->findOneByNom($nom);
            if ($urlCountries) {
                $mask = (array_key_exists($item->CountryCodes->iso2, Constants::COUNTRIES)) ? Constants::COUNTRIES[$item->CountryCodes->iso2] : null;
                $country = $ckeck ? $ckeck : new Country();
                $translate = Locale::getDisplayRegion('-'.$item->CountryCodes->iso3, 'fr');
                $country
                    ->setNom($translate)
                    ->setIndicatif(isset($item->TelPref) ? $item->TelPref : null)
                    ->setCapital(isset($item->Capital->Name) ? $item->Capital->Name : null)
                    ->setIsoCode2($item->CountryCodes->iso2)
                    ->setIsoCode3($item->CountryCodes->iso3)
                    ->setIsoNumber($item->CountryCodes->isoN)
                    ->setLtd($item->CountryCodes->tld)
                    ->setMask($mask)
                ;
                $this->em->persist($country);
            }
            
            if ($urlCurrency && $ckeck) {
                $ckeck->setMonnaieCode(isset($item->currency) ? $item->currency : null);
                $this->em->persist($ckeck);
            }
        }
        $this->em->flush();
    }
}