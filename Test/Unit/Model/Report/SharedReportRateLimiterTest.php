<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Csp\Test\Unit\Model\Report;

use Hryvinskyi\Csp\Api\Config\ReportingConfigInterface;
use Hryvinskyi\Csp\Api\Data\Area;
use Hryvinskyi\Csp\Model\Report\RateLimiter\SharedReportRateLimiter;
use Hryvinskyi\Csp\Test\Unit\Support\CountingRateLimiter;
use PHPUnit\Framework\TestCase;

class SharedReportRateLimiterTest extends TestCase
{
    public function testRecordsOnlyWhatIsLeftOfTheMinutesAllowance(): void
    {
        $counter = new CountingRateLimiter();
        $limiter = $this->limiter($counter, 10);
        $this->assertSame(7, $limiter->allow('203.0.113.7', Area::FRONTEND, 7));

        $this->assertSame(3, $limiter->allow('203.0.113.7', Area::FRONTEND, 5));
        $this->assertSame(0, $limiter->allow('203.0.113.7', Area::FRONTEND, 1));
    }

    /**
     * @dataProvider areas
     * @param Area $area
     * @param string $bucket
     */
    public function testCountsAClientInAMinuteWindowOfTheAreasBucketAtTheConfiguredLimit(
        Area $area,
        string $bucket
    ): void
    {
        $counter = new CountingRateLimiter();

        $this->limiter($counter, 7)->allow('2001:db8:1:2::/64', $area, 5);

        $this->assertSame(
            [['bucket' => $bucket, 'subject' => '2001:db8:1:2::/64', 'requested' => 5, 'limit' => 7, 'window' => 60]],
            $counter->requests
        );
    }

    /**
     * @return array<string, array{Area, string}>
     */
    public static function areas(): array
    {
        return [
            'all' => [Area::ALL, 'csp_report_all'],
            'frontend' => [Area::FRONTEND, 'csp_report_frontend'],
            'adminhtml' => [Area::ADMINHTML, 'csp_report_adminhtml'],
        ];
    }

    /**
     * @param CountingRateLimiter $counter
     * @param int $limit
     * @return SharedReportRateLimiter
     */
    private function limiter(CountingRateLimiter $counter, int $limit): SharedReportRateLimiter
    {
        $config = $this->createStub(ReportingConfigInterface::class);
        $config->method('getReportRateLimit')->willReturn($limit);

        return new SharedReportRateLimiter($counter, $config);
    }
}
