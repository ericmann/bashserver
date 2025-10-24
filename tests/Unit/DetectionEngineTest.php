<?php

declare(strict_types=1);

namespace BashServer\Tests\Unit;

use BashServer\DetectionEngine;
use PHPUnit\Framework\TestCase;

class DetectionEngineTest extends TestCase
{
    private DetectionEngine $detector;

    protected function setUp(): void
    {
        $this->detector = new DetectionEngine(2.0, 0.1);
    }

    public function testDetectsBashPipeWithSignificantJump(): void
    {
        // Simulate timing data with a clear delay (sleep execution)
        $timings = [
            0.0,    // Start
            0.01,   // Chunk 1
            0.02,   // Chunk 2
            3.03,   // Chunk 3 (after 3 second sleep!)
            3.04,   // Chunk 4
            3.05,   // Chunk 5
        ];

        $this->assertTrue($this->detector->detectBashPipe($timings));
    }

    public function testDoesNotDetectWithoutSignificantJump(): void
    {
        // Normal buffered download - consistent timing
        $timings = [
            0.0,
            0.01,
            0.02,
            0.03,
            0.04,
            0.05,
        ];

        $this->assertFalse($this->detector->detectBashPipe($timings));
    }

    public function testDoesNotDetectWithHighVariance(): void
    {
        // Unstable connection - high variance in timing even without big jump
        // This simulates an unstable network where timings vary significantly
        $timings = [
            0.0,
            0.05,
            0.2,
            0.5,
            0.9,
            1.5,
        ];

        // High variance indicates unreliable connection, not bash pipe
        // Max jump is 0.6s (< 2.0 threshold) but variance is high
        $this->assertFalse($this->detector->detectBashPipe($timings));
    }

    public function testReturnsStatsCorrectly(): void
    {
        $timings = [
            0.0,
            0.01,
            0.02,
            3.03,
            3.04,
        ];

        $stats = $this->detector->getDetectionStats($timings);

        $this->assertArrayHasKey('variance', $stats);
        $this->assertArrayHasKey('max_jump', $stats);
        $this->assertArrayHasKey('detected', $stats);
        $this->assertIsFloat($stats['variance']);
        $this->assertIsFloat($stats['max_jump']);
        $this->assertIsBool($stats['detected']);
        $this->assertGreaterThan(2.0, $stats['max_jump']);
    }

    public function testHandlesEmptyTimings(): void
    {
        $this->assertFalse($this->detector->detectBashPipe([]));
    }

    public function testHandlesSingleTiming(): void
    {
        $this->assertFalse($this->detector->detectBashPipe([0.0]));
    }
}
