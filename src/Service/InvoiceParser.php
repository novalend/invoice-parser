<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class InvoiceParser
{
    private ParameterBagInterface $parameters;

    public function __construct(ParameterBagInterface $parameters)
    {
        $this->parameters = $parameters;
    }

    /**
     * @throws \Exception
     */
    public function parseFilesFromFolder(string $folderpath): array|object
    {
        // Si les fichiers sont très volumineux, ça peut être problématique (Saturation de la RAM)
        $folder = $this->parameters->get('kernel.project_dir') . $folderpath;

        if (!is_dir($folder)) {
            throw new \Exception("The folder doesn't exist, specified path: $folder");
        }

        $filePaths = $this->getPathFiles($folder);

        $data = [];

        foreach ($filePaths as $filepath) {

            if (!file_exists($filepath) || !is_readable($filepath)) {
                throw new \Exception("File can't be access or read: " . $filepath);
            }

            $fileParser = new FileParser();

            // On pourrait vouloir un array et pas un object (exemple: XML)
            $data [] = $fileParser->parse($filepath, false);
        }

        return array_merge(...$data);
    }

    private function getPathFiles($folder): array
    {
        $filePaths = [];
        $iterator = new \DirectoryIterator($folder);

        foreach ($iterator as $fileinfo) {
            if ($fileinfo->isFile()) {
                $filePaths[] = $fileinfo->getPathname();
            }
        }

        return $filePaths;
    }

}
