<?php

declare(strict_types=1);

namespace App\Tests\Command;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Console\Application;

class ParseInvoicesCommandTest extends KernelTestCase
{
    public function testCommandRunsSuccessfully(): void
    {
        self::bootKernel();
        $application = new Application();
        $command = self::getContainer()->get(\App\Command\ParseInvoicesCommand::class);
        $application->add($command);

        $commandTester = new CommandTester($command);
        $commandTester->execute([]);

        $commandTester->assertCommandIsSuccessful();
    }
}
