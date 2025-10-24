<?php
/**
 * Bash Server - Server-side detection of curl|bash execution
 * 
 * Copyright (C) 2025 Eric Mann
 * Copyright (C) 2016 Phil (Original Research)
 * 
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 * 
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 * 
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

namespace BashServer;

/**
 * Detection engine for identifying curl|bash execution patterns
 * 
 * Uses timing analysis to detect when HTTP responses are being consumed
 * line-by-line by bash versus buffered normally.
 */
class DetectionEngine
{
    private float $minJump;
    private float $maxVariance;

    public function __construct(float $minJump = 2.0, float $maxVariance = 0.1)
    {
        $this->minJump = $minJump;
        $this->maxVariance = $maxVariance;
    }

    /**
     * Analyze timing data to detect bash pipe execution
     * 
     * @param array<float> $timings Array of timestamps when chunks were sent
     * @return bool True if bash pipe execution detected
     */
    public function detectBashPipe(array $timings): bool
    {
        if (count($timings) < 2) {
            return false;
        }

        // Calculate differences between consecutive timestamps
        $differences = [];
        for ($i = 1; $i < count($timings); $i++) {
            $differences[] = $timings[$i] - $timings[$i - 1];
        }

        // Find maximum jump (the delay from sleep/bash execution)
        $maxJump = max($differences);

        // Remove the maximum jump and calculate variance of remaining data
        $filtered = array_diff($differences, [$maxJump]);
        
        if (empty($filtered)) {
            return false;
        }

        $variance = $this->calculateVariance($filtered);

        // Bash pipe detected if:
        // 1. There's a significant jump in timing (> minJump)
        // 2. The variance of other timings is low (< maxVariance) indicating stable connection
        $detected = $variance < $this->maxVariance && $maxJump > $this->minJump;

        return $detected;
    }

    /**
     * Calculate variance of an array of values
     * 
     * @param array<float> $values
     * @return float
     */
    private function calculateVariance(array $values): float
    {
        if (empty($values)) {
            return 0.0;
        }

        $count = count($values);
        $mean = array_sum($values) / $count;

        $squaredDiffs = array_map(fn($x) => ($x - $mean) ** 2, $values);
        
        return array_sum($squaredDiffs) / $count;
    }

    /**
     * Get detection statistics for logging/debugging
     * 
     * @param array<float> $timings
     * @return array{variance: float, max_jump: float, detected: bool}
     */
    public function getDetectionStats(array $timings): array
    {
        if (count($timings) < 2) {
            return [
                'variance' => 0.0,
                'max_jump' => 0.0,
                'detected' => false
            ];
        }

        $differences = [];
        for ($i = 1; $i < count($timings); $i++) {
            $differences[] = $timings[$i] - $timings[$i - 1];
        }

        $maxJump = max($differences);
        $filtered = array_diff($differences, [$maxJump]);
        $variance = $this->calculateVariance($filtered);

        return [
            'variance' => $variance,
            'max_jump' => $maxJump,
            'detected' => $this->detectBashPipe($timings)
        ];
    }
}
