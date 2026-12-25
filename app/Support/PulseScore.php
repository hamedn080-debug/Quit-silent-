<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Three pulse questions are good when high, and one (workload) is bad when high.
 * So the workload is turned around before anything is averaged:
 *
 *     state = average(energy, 6 - workload, communication, feeling)     1 = worst, 5 = best
 *     risk  = 6 - state                                                 1 = lowest, 5 = highest
 *
 * The state is not a risk: an exhausted employee has a LOW state and a HIGH risk.
 */
final class PulseScore
{
    /** For every indicator: is a higher answer better for the employee? */
    public const HIGHER_IS_BETTER = ['energy' => true, 'workload' => false, 'communication' => true, 'feeling' => true];

    public static function reverse(float $value): float
    {
        return 6 - $value;
    }

    /** @param array{energy: float|int, workload: float|int, communication: float|int, feeling: float|int} $answers */
    public static function state(array $answers): float
    {
        $sum = 0.0;
        foreach (self::HIGHER_IS_BETTER as $indicator => $higherIsBetter) {
            $value = $answers[$indicator] ?? null;
            if (! is_numeric($value) || $value < 1 || $value > 5) {
                throw new InvalidArgumentException("The answer \"{$indicator}\" must be from 1 to 5.");
            }
            $sum += $higherIsBetter ? $value : self::reverse($value);
        }

        return $sum / count(self::HIGHER_IS_BETTER);
    }

    public static function risk(array $answers): float
    {
        return self::reverse(self::state($answers));
    }
}
