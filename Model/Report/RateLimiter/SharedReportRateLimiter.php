<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Csp\Model\Report\RateLimiter;

use Hryvinskyi\Csp\Api\Config\ReportingConfigInterface;
use Hryvinskyi\Csp\Api\Data\Area;
use Hryvinskyi\RateLimit\Api\RateLimiterInterface;

/**
 * Counts violations per client in one-minute windows, in a bucket of each area, through the shared rate limiter.
 *
 * The limit is the configured report limit. The shared limiter lets everything through, and logs, when it cannot
 * read or write its counters.
 */
class SharedReportRateLimiter implements ReportRateLimiterInterface
{
    private const BUCKET_PREFIX = 'csp_report_';
    private const WINDOW_SECONDS = 60;

    /**
     * @param RateLimiterInterface $rateLimiter
     * @param ReportingConfigInterface $config
     */
    public function __construct(
        private readonly RateLimiterInterface $rateLimiter,
        private readonly ReportingConfigInterface $config
    ) {
    }

    /**
     * @inheritDoc
     */
    public function allow(string $clientKey, Area $area, int $requested): int
    {
        return $this->rateLimiter->take(
            self::BUCKET_PREFIX . $area->value,
            $clientKey,
            $requested,
            $this->config->getReportRateLimit(),
            self::WINDOW_SECONDS
        );
    }
}
