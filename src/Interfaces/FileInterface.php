<?php

namespace App\Interfaces;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\UploadedFile;

interface FileInterface
{
    public function getFile(): ?string;

    public function setFile(UploadedFile $file): void;

    public function getFolder(): string;

    public function getFileName(): string;

    /**
     * @param UploadedFile $file
     * @param string $name
     * @return string
     * @ORM\PreFlush()
     */
    public function uploadToFile($args);

    /**
     * @return mixed
     */
    public function getAlt();

    /**
     * @param mixed $alt
     */
    public function setAlt($alt): void;

    /**
     * @return mixed
     */
    public function getPhoto();

    /**
     * @param mixed $photo
     */
    public function setPhoto($photo): void;

}
