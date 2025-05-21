<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

class ParseInvoicesCommandTest extends KernelTestCase
{
    private function getCommandTester(): CommandTester
    {
        self::bootKernel();
        $application = new Application(self::$kernel);

        $command = $application->find('app:parse');

        return new CommandTester($command);
    }

    private function executeParseCommand(string $relativePath): CommandTester
    {
        $tester = $this->getCommandTester();

        $filePath = __DIR__ . '/../../data/' . $relativePath;
        $this->assertFileExists($filePath, "Test data file $relativePath is missing.");

        $tester->execute([
            'file' => $filePath
        ]);

        return $tester;
    }

    public function testCommandExecutesWithCsv(): void
    {
        $tester = $this->executeParseCommand('invoices.csv');
        $tester->assertCommandIsSuccessful();
    }

    public function testCommandExecutesWithJson(): void
    {
        $tester = $this->executeParseCommand('invoices.json');
        $tester->assertCommandIsSuccessful();
    }
}
