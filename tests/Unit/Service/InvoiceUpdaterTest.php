<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Entity\Invoice;
use App\Repository\InvoiceRepository;
use App\Service\InvoiceUpdater;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class InvoiceUpdaterTest extends TestCase
{
    private EntityManagerInterface&MockObject $entityManager;
    private InvoiceRepository&MockObject $repository;
    private InvoiceUpdater $updater;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->entityManager->method('wrapInTransaction')
            ->willReturnCallback(fn (callable $func) => $func($this->entityManager));
        $this->repository = $this->createMock(InvoiceRepository::class);
        $this->updater = new InvoiceUpdater($this->entityManager, $this->repository);
    }

    public function testItUpdatesTheAmountOfStoredInvoicesInOneTransaction(): void
    {
        $johnDoe = $this->storedInvoice(1, 'John Doe', 1.0, 'EUR');
        $obrien = $this->storedInvoice(2, "O'Brien", 2.0, 'USD');

        $this->repository->expects(self::once())
            ->method('findBy')
            ->with(['name' => ['John Doe', "O'Brien", 'Unknown']])
            ->willReturn([$johnDoe, $obrien]);
        $this->entityManager->expects(self::once())->method('wrapInTransaction');
        $this->entityManager->expects(self::once())->method('flush');

        $report = $this->updater->update([
            new Invoice('John Doe', 852.38, 'EUR'),
            new Invoice("O'Brien", 10.5, 'EUR'),
            new Invoice('Unknown', 3.0, 'EUR'),
        ]);

        self::assertSame(852.38, $johnDoe->amount);
        self::assertSame(10.5, $obrien->amount);
        self::assertSame('USD', $obrien->currency, 'Only the amount is updated.');
        self::assertSame(2, $report->updated);
        self::assertSame(['Unknown'], $report->notFoundNames);
    }

    public function testEveryStoredInvoiceSharingTheNameIsUpdatedAndTheLastParsedValueWins(): void
    {
        $first = $this->storedInvoice(1, 'Jane Smith', 1.0, 'USD');
        $second = $this->storedInvoice(2, 'Jane Smith', 2.0, 'JPY');
        $this->repository->method('findBy')->willReturn([$first, $second]);

        $report = $this->updater->update((static function () {
            yield new Invoice('Jane Smith', 135.87, 'USD');
            yield new Invoice('Jane Smith', 572.52, 'JPY');
        })());

        self::assertSame(572.52, $first->amount);
        self::assertSame(572.52, $second->amount);
        self::assertSame(2, $report->updated);
    }

    public function testNothingIsQueriedWhenThereIsNoInvoice(): void
    {
        $this->repository->expects(self::never())->method('findBy');
        $this->entityManager->expects(self::never())->method('flush');

        $report = $this->updater->update([]);

        self::assertSame(0, $report->updated);
        self::assertSame([], $report->notFoundNames);
    }

    private function storedInvoice(int $id, string $name, float $amount, string $currency): Invoice
    {
        $invoice = new Invoice($name, $amount, $currency);
        $invoice->id = $id;

        return $invoice;
    }
}
