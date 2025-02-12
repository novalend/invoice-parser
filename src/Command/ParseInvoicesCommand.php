<?php

declare(strict_types=1);


namespace App\Command;

use App\Entity\Invoice;
use App\Service\InvoiceParser;
use App\Helper\Utils;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:parse')]
class ParseInvoicesCommand extends Command
{
    private InvoiceParser $parser;
    private EntityManagerInterface $em;

    public function __construct(InvoiceParser $parser, EntityManagerInterface $em)
    {
        parent::__construct();
        $this->parser = $parser;
        $this->em = $em;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {

            $invoiceData = $this->parser->parseFilesFromFolder('/data/invoices');

            $mapping = [
                'montant' => 'amount',
                'devise'  => 'currency',
                'nom'     => 'name',
                'prenom'  => 'firstname',
                'date'    => 'emitted_at',
            ];

            $invoiceRepository = $this->em->getRepository(Invoice::class);

            foreach ($invoiceData as $invoiceRow) {
                $invoiceRow = Utils::convertKeys($invoiceRow, $mapping);

                $isInvoiceAlreadyExist = $invoiceRepository->count([
                    'name'       => $invoiceRow['name'],
                    'firstname'  => $invoiceRow['firstname'],
                    'amount'     => $invoiceRow['amount'],
                    'emitted_at' => $invoiceRow['emitted_at'],
                ]);

                // On pourrait utiliser cette logique pour émettre un log si la ligne est déjà présente,
                // il est probable que l'ensemble d'un des fichiers ait déjà été traité si $isInvoiceAlreadyExist est à true
                if(!$isInvoiceAlreadyExist) {
                    $invoice = new Invoice($invoiceRow);
                    $this->em->persist($invoice);
                    // Nécessaire pour filtrer nos doublons dans les fichiers, il serait préférable de flush à la fin de chaque fichier
                    $this->em->flush();
                }
            }

            return Command::SUCCESS;
        }catch (\Exception $exception){
            //TODO Ajouter des logs
            var_dump($exception->getMessage());
            return Command::FAILURE;
        }
    }
}
