<?php

namespace App\Services;

use App\Entity\Extra\QrCode;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\Label\Font\NotoSans;
use Doctrine\ORM\EntityManagerInterface;
use Endroid\QrCode\Builder\BuilderInterface;
use Symfony\Component\Filesystem\Filesystem;
use Endroid\QrCode\Label\Alignment\LabelAlignmentCenter;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelHigh;

class QrCodeService
{
    /**
     * @var EntityManagerInterface
     */
    private $em;
    protected $builder;
    private $filesystem;
    public function __construct(
        BuilderInterface $builder,
        EntityManagerInterface $em
    ) {
        $this->em = $em;
        $this->builder = $builder;
        $this->filesystem = new Filesystem();
    }

    public function qrCode($entity)
    {

        $result = $this->builder
            ->errorCorrectionLevel(new ErrorCorrectionLevelHigh())
            ->encoding(new Encoding('UTF-8'))
            ->data($entity->getCode())
            ->labelText($entity->getAgency()->getNom())
            // ->labelMargin(new Marginn, n,(0, 10, 10, 10))
            ->labelFont(new NotoSans(20))
            ->labelAlignment(new LabelAlignmentCenter())
            ->size(400)
            ->margin(10)
            ->build();

        // create et enregistrement de l'image qrCode dans le dossier public uploads qr-code 
        $namePng = uniqid() . '.png';
        $path = dirname(__DIR__, 2) . '/public/uploads/qr-code/';
        if (is_dir($path)) {
            $path = $path;
        } else {
            $this->filesystem->mkdir($path);
        }
        $result->saveToFile($path . $namePng);
        $qrcode = new QrCode();
        $qrcode->setNom($namePng);
        $entity->setQrCode($qrcode);
        $this->em->persist($entity);
        $this->em->persist($qrcode);
        $this->em->flush();
        return $result->getDataUri();
    }

    public function qrCodeLink($entity)
    {
        $url = "http://127.0.0.1:8000/ressource/".$entity->getCodeGestion().'_'.$entity->getAgency()->getCode();
        $result = $this->builder
            ->errorCorrectionLevel(new ErrorCorrectionLevelHigh())
            ->encoding(new Encoding('UTF-8'))
            ->data($url)
            ->labelText($entity->getAgency()->getNom())
            ->labelFont(new NotoSans(20))
            ->labelAlignment(new LabelAlignmentCenter())
            ->size(400)
            ->margin(10)
            ->build()
        ;

        // create et enregistrement de l'image qrCode dans le dossier public uploads qr-code 
        $namePng = uniqid() . '.png';
        $path = dirname(__DIR__, 2) . '/public/uploads/qr-code/';
        if (is_dir($path)) {
            $path = $path;
        } else {
            $this->filesystem->mkdir($path);
        }
        $result->saveToFile($path . $namePng);
        $qrcode = new QrCode();
        $qrcode->setNom($namePng);
        $entity->setQrCode($qrcode);
        $this->em->persist($entity);
        $this->em->persist($qrcode);
        $this->em->flush();
        return $result->getDataUri();
    }
}
