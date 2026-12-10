<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Csp\Test\Unit\Model\Report;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\Csp\Api\Config\ReportingConfigInterface;
use Hryvinskyi\Csp\Api\Data\Area;
use Hryvinskyi\Csp\Model\Report\ReportIngestion;
use Hryvinskyi\Csp\Model\Report\ReportRequestHandler;
use Hryvinskyi\RateLimit\Api\ClientAddressKeyInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * A report is counted against the key of the visitor's address the store's client-address reader answers
 */
class ReportRequestHandlerTest extends TestCase
{
    /**
     * @dataProvider clients
     * @param string $clientAddress
     * @param string $expectedKey
     */
    public function testHandsTheIngestionTheKeyOfTheClientAddress(
        string $clientAddress,
        string $expectedKey
    ): void {
        $ingestion = $this->createMock(ReportIngestion::class);
        $ingestion->expects($this->once())
            ->method('ingest')
            ->with('{}', 'application/csp-report', $expectedKey, Area::ADMINHTML, 0)
            ->willReturn(['accepted' => 0, 'rejected' => 1]);

        $raw = new Raw();

        $handler = $this->handler($ingestion, $clientAddress, $raw);

        $this->assertSame($raw, $handler->handle($this->request(), Area::ADMINHTML));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function clients(): array
    {
        return [
            'known' => ['203.0.113.7', 'key-of(203.0.113.7)'],
            'unknown' => ['', 'key-of()'],
        ];
    }

    /**
     * @param ReportIngestion $ingestion
     * @param string $clientAddress
     * @param Raw $raw
     * @return ReportRequestHandler
     */
    private function handler(ReportIngestion $ingestion, string $clientAddress, Raw $raw): ReportRequestHandler
    {
        $config = $this->createStub(ReportingConfigInterface::class);
        $config->method('getMaxReportBodyBytes')->willReturn(65536);
        $address = $this->createStub(ClientAddressInterface::class);
        $address->method('current')->willReturn($clientAddress);
        $rawFactory = $this->createStub(RawFactory::class);
        $rawFactory->method('create')->willReturn($raw);
        $clientKey = $this->createStub(ClientAddressKeyInterface::class);
        $clientKey->method('of')->willReturnCallback(static fn (string $address): string => 'key-of(' . $address . ')');

        return new ReportRequestHandler(
            $ingestion,
            $config,
            $address,
            $clientKey,
            $this->createStub(StoreManagerInterface::class),
            $rawFactory
        );
    }

    /**
     * @return HttpRequest
     */
    private function request(): HttpRequest
    {
        $request = $this->createStub(HttpRequest::class);
        $request->method('getHeader')->willReturnCallback(
            static fn (string $name): string|false => match ($name) {
                'Content-Type' => 'application/csp-report',
                'Content-Length' => '2',
                default => false,
            }
        );
        $request->method('getContent')->willReturn('{}');

        return $request;
    }
}
