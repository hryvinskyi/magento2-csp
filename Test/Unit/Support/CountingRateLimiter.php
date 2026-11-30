<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Csp\Test\Unit\Support;

use Hryvinskyi\RateLimit\Api\RateLimiterInterface;

/**
 * Rate limiter that keeps one count per bucket and subject and records every request it was asked to grant.
 *
 * Like the real limiter it refuses a bucket outside its grammar, and a limit of 0 grants everything.
 */
class CountingRateLimiter implements RateLimiterInterface
{
    private const BUCKET_PATTERN = '/^[a-z][a-z0-9_]{0,31}\z/';

    /**
     * @var list<array{bucket: string, subject: string, requested: int, limit: int, window: int}>
     */
    public array $requests = [];

    /**
     * @var array<string, int>
     */
    private array $used = [];

    /**
     * @inheritDoc
     */
    public function take(string $bucket, string $subject, int $requested, int $limit, int $windowSeconds): int
    {
        if (preg_match(self::BUCKET_PATTERN, $bucket) !== 1) {
            throw new \InvalidArgumentException('The bucket is outside its grammar.');
        }
        $this->requests[] = [
            'bucket' => $bucket,
            'subject' => $subject,
            'requested' => $requested,
            'limit' => $limit,
            'window' => $windowSeconds,
        ];
        if ($limit === 0) {
            return $requested;
        }
        $key = $bucket . '|' . $subject;
        $granted = max(0, min($requested, $limit - ($this->used[$key] ?? 0)));
        $this->used[$key] = ($this->used[$key] ?? 0) + $granted;

        return $granted;
    }

    /**
     * @inheritDoc
     */
    public function hit(string $bucket, string $subject, int $limit, int $windowSeconds): bool
    {
        return $this->take($bucket, $subject, 1, $limit, $windowSeconds) === 1;
    }
}
