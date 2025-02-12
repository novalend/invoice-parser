<?php

namespace App\Service;

class FileParser
{

    public function supports(string $extension): bool
    {
        return in_array($extension, $this->getSupportedExtensions());
    }

    public function getSupportedExtensions(): array
    {
        return ['csv', 'json'];
    }

    /**
     * @throws \Exception
     */
    public function parse(string $filepath, bool $toObject): array|object
    {
        $extension = pathinfo($filepath, PATHINFO_EXTENSION);

        if(!$this->supports($extension)){
            throw new \Exception("File parser supports only " . implode(", ", $this->getSupportedExtensions()));
        }

        switch($extension){
            case "csv": {
                $data = $this->parseCSV($filepath);
                //HotFix invoices
                if(str_contains($filepath, 'invoices')) {
                    foreach($data as &$row){
                        $row['date'] = new \DateTimeImmutable($row['date']);
                    }
                }
                break;
            }
            case "json": {
                $data = $this->parseJSON($filepath);
                //HotFix invoices
                if(str_contains($filepath, 'invoices')) {
                    foreach($data as &$row){
                        $array_name = explode(" ", $row['nom']);
                        $row['prenom'] = $array_name[0];
                        $row['nom'] = $array_name[1];
                        $row['date'] = new \DateTimeImmutable($row['date']);
                    }
                }
                break;
            }
        }

        return $toObject ? (object)$data : $data;
    }

    /**
     * @throws \Exception
     */
    public function parseCSV(string $filepath, string $separator = " "): array
    {
        $content = file_get_contents($filepath);
        $lines = str_getcsv($content, "\n");

        if (empty($lines)) {
            return [];
        }

        $finalArray = [];

        $headers = str_getcsv(array_shift($lines), $separator);

        foreach ($lines as $line) {
            $row = str_getcsv(str_replace("\t", " ",$line), $separator);

            if (count($row) !== count($headers)) {
                throw New \Exception("CSV parse error: the row arguments count isn't the same as the header arguments count");
            }

            $finalArray[] = array_combine($headers, $row);
        }

        return $finalArray;
    }

    /**
     * @throws \Exception
     */
    public function parseJSON(string $filepath): array
    {
        try {
            $data = json_decode(file_get_contents($filepath), true);

            if(empty($data)){
                return [];
            }

            return $data;

        }  catch (\Exception $e) {
            throw new \Exception("JSON parse error: " . $e->getMessage());
        }
    }
}