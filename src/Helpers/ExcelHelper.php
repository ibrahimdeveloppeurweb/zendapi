<?php

namespace App\Helpers;

use App\Exception\ExceptionApi;
use App\Utils\Constants;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Symfony\Component\HttpFoundation\Response;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelHelper
{
    const APHABET = [
        1 => 'A',
        2 => 'B',
        3 => 'C',
        4 => 'D',
        5 => 'E',
        6 => 'F',
        7 => 'G',
        8 => 'H',
        9 => 'I',
        10 => 'J',
        11 => 'K',
        12 => 'L',
        13 => 'M',
        14 => 'N',
        15 => 'O',
        16 => 'P',
        17 => 'Q',
        18 => 'R',
        19 => 'S',
        20 => 'T',
        21 => 'U',
        22 => 'V',
        23 => 'W',
        24 => 'X',
        25 => 'Y',
        26 => 'Z'
    ];

    public function input($file)
    {
        $i = 0;
        $this->checkRequirements($file);
        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        $sheet = $reader->load($file['file']['tmp_name']);
        $sheets = $sheet->getSheet($i)->toArray();                                              
        return $sheets;         
    }

    public function upload($data, $entete)
    {
        $tab = [];  
        $result = [];  
        unset($data[array_search(0, $data)]);
        foreach($data as $i => $item) {
            if(count($entete) === count($item)) {
                for($i = 0; $i < count($entete); $i++) {                       
                    $tab[$entete[$i]] = $item[$i];        
                }  
                $result[] = $tab;              
            }
        }      
        return $result;       
    }

    public function inputType($file, $feuille)
    {
        $this->checkRequirements($file);
        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();   
        $sheet = $reader->load($file['file']['tmp_name']);
        $sheets = $sheet->getSheet($feuille)->toArray();     
        $title = $sheet->getSheet($feuille)->getTitle();       
        return ['type' => $title, 'data'=> $sheets];         
    }

    public function inputTypeHouse($file, $feuille)
    {        
        $this->checkRequirements($file);
        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();   
        $sheet = $reader->load($file['file']['tmp_name']);
        $sheets = $sheet->getSheet($feuille)->toArray();     
        $title = $sheet->getSheet($feuille)->getTitle();       
        return ['disponible' => $title, 'data'=> $sheets];         
    }

    public function inputTypeData($data, $entete)
    {
        $sheets = array_slice($data['data'], 1); // on suprime la ligne des entetes
        $result = [];   
        $tab = [];  
        foreach($sheets as $i => $item) {
            $item[11] = $data['type'];
            if(count($entete) === count($item)) {                  
                for($i = 0; $i < count($entete); $i++) {                                   
                    if($i != count($item)) {
                        $tab[$entete[$i]] = $item[$i];
                    }else {
                        $tab['type'] = $data['type'];                        
                        $tab['files'] = [];                        
                    }                                                   
                    if($data['type'] == 'PARTICULIER') {
                        $tab['user'] = ["email"=> $item[8], "password"=> $item[7]];
                    }else {
                        $tab['user'] = ["email"=> $item[2], "password"=> $item[1]];                        
                    }      
                }                
                $result[] = $tab;
            }
        }
        return $result;         
    }

    public function inputTypeDataHouse($data, $entete)
    {
        $sheets = array_slice($data['data'], 1); // on suprime la ligne des entetes
        $result = [];   
        $tab = [];  
        foreach($sheets as $i => $item) {  
            if(count($entete) === count($item)) {                               
                for($i = 0; $i<count($entete); $i++) {                                                        
                    if($i != count($item)) {
                        $tab[$entete[$i]] = $item[$i];
                    }else {
                        $tab['disponible'] = $data['disponible'];                        
                        $tab['files'] = [];                        
                    }   
                }                
                $result[] = $tab;       
            }
        }    
        return $result;         
    }
    
    public function export($entete, $colonne, $titre, $name)
    {
        $i = 0;
        $excel = new Spreadsheet();
        foreach ($colonne as $item) {
            $excel->setActiveSheetIndex(0)->setTitle($name)->setCellValue($item.'1', $entete[$i]);
            $sheet = $excel->getActiveSheet();          
            $sheet->getColumnDimension($item)->setWidth(30);
            $style = $sheet->getStyle($item.'1');
            $this->color($style);
            $i++;
        }

        return $this->output($excel, $titre, null);
    }
    
    public function exportType($data, string $titre)
    {
        $excel = new Spreadsheet();
        foreach ($data as $item) {   
            $j = 2;
            $excel->createSheet(0)->setTitle($item->type);
            $this->entete($item->entete, $excel, $item->type);
            foreach ($item->data as $data) {            
                $k = 0;
                foreach ($item->colonne as $colonne) {                        
                    $excel->setActiveSheetIndex(0)->setCellValue($colonne.$j, $data[$k]);
                    $k++;
                }
                $j++;                
            }
        }
        return $this->output($excel, $titre, 2);
    }

    public function model($entete, $colonne, $titre, $name, $list = null)
    {
        $excel = new Spreadsheet();
        $i = 0;
        foreach ($colonne as $item) {
            $excel->setActiveSheetIndex(0)->setTitle($name)->setCellValue($item.'1', $entete[$i]);
            $sheet = $excel->getActiveSheet();
            $this->entete($entete, $excel, $name);
            $i++;
        }

        //LISTE DEROULANTE
        if($list !== null) {
            $cle = array_keys($list);
            foreach ($colonne as $key => $item) {
                if(array_key_exists($key, $cle)) {
                    $select = $sheet->getCell($cle[$key].'2')->getDataValidation();
                    $select->setType(DataValidation::TYPE_LIST);
                    $select->setFormula1($list[$cle[$key]]);
                    $select->setShowDropDown(true);
                    $sheet->getCell($cle[$key].'2')->setDataValidation($select);
                }
            }
        }
        
        return $this->output($excel, $titre, null);
    }

    public function modelType($data, string $titre)
    {
        $excel = new Spreadsheet();
        $i = 0;
        foreach ($data as $item) {
            $excel->createSheet(0)->setTitle($item->type);
            $this->entete($item->entete, $excel, $item->type);
            //LISTE DEROULANTE
            if($item->list !== null) {
                $cle = array_keys(get_object_vars($item->list));
                foreach ($item->colonne as $key => $row) {
                    if(array_key_exists($key, $cle)) {
                        $sheet = $excel->getActiveSheet();
                        $select = $sheet->getCell($cle[$key].'2')->getDataValidation();
                        $select->setType(DataValidation::TYPE_LIST);
                        $select->setFormula1(get_object_vars($item->list)[$cle[$key]]);
                        $select->setShowDropDown(true);
                        $sheet->getCell($cle[$key].'2')->setDataValidation($select);
                    }
                }
            }
            $i++;
        }
        
        return $this->output($excel, $titre, $i);
    }

    public function entete($entete, object $excel, string $titre) 
    {
        $i = 0;
        $colonne = $this->colonne(count($entete));
        foreach ($colonne as $item) {
            $excel->setActiveSheetIndex(0)->setTitle($titre)->setCellValue($item.'1', $entete[$i]);
            $sheet = $excel->getActiveSheet();          
            $sheet->getColumnDimension($item)->setWidth(30);
            $style = $sheet->getStyle($item.'1');
            $this->color($style);
            $i++;
        }
    }

    public function output($excel, $titre, ?int $i) 
    {
        $excel
            ->getProperties()
            ->setCreator("ZENAPI")
            ->setTitle($titre)
            ->setSubject($titre)
            ->setDescription($titre)
        ;

        if($i)
            $excel->removeSheetByIndex($i);

        $writer = new Xlsx($excel);
        $response = new StreamedResponse();
        $contentType = 'application/vnd.oasis.opendocument.spreadsheet';
        $response->headers->set('Content-Type', $contentType);
        $response->headers->set('Content-Disposition', 'attachment;filename="'.$titre.'.xlsx'.'"');
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-cache', true);
        $response->headers->addCacheControlDirective('must-revalidate', true);
        $response->setCallback(function () use ($writer) {
            $writer->save('php://output');
        });
        return $response;
    }
    
    public function inputSelectNum($tabs, $type = 'LOCALISATION')
    {
        if(!is_array($tabs)) {   
            throw new ExceptionApi("Les données envoyeés ne sont pas dans un format tableau.", 
            ["msg" => "Les données envoyeés ne sont pas dans un format tableau."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $i = 0;
        $result = null;
        foreach ($tabs as $item) {
            $i++;
            $label = $item->getCode();
            if ($type === 'LOCALISATION') {
                $label = $item->getNom() .'_'. $item->getUuid();
            }else {
                $label = $type === 'CODE' ? $item->getCode() : $item->getNumero();
            }
            $result .= $label.Constants::END($i, count($tabs), ", ");
        }
        return $result;
    }

    
    public function colonne(int $taille): array
    {
        $i = 0;
        $colonne = [];
        for ($i=1; $i <= $taille; $i++) { 
            $colonne[] = ExcelHelper::APHABET[$i];
        }
        return $colonne;
    }

    public function color($style) 
    {
        //Couleur de fond
        $style
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB('4680ff')
        ;
        //Style des cellule du titre
        $style
            ->getFont()
            ->applyFromArray([
                'bold' => true, 
                'size' => 10, 
                'name' => 'Calibri',
                'color' => ['rgb' => 'ffffff']
            ])
        ;
        //Style des bordures
        $style
            ->getBorders()
            ->applyFromArray([
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => 'ffffff']],
                'top' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => 'ffffff']],
                'left' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => 'ffffff']],
                'right' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => 'ffffff']]
            ])
        ;
    }

    public function checkRequirements($file) {
        $filename = $file['file']['name'];
        $size = $file['file']['size'];
        $maxsize = 2097152;           
        if (isset($file)) {            
            if ($filename != null) {
                if ($size > $maxsize) {      
                    throw new ExceptionApi("Veuillez sélectinner un fichier dont la taille est inférieur a 2 Mo.", 
                    ["msg" => "Veuillez sélectinner un fichier dont la taille est inférieur a 2 Mo."],
                        Response::HTTP_UNPROCESSABLE_ENTITY);
                }    
            }      
        }               
    }
}
