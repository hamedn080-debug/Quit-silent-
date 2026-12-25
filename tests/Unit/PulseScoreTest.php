<?php

namespace Tests\Unit;

use App\Support\PulseScore;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PulseScoreTest extends TestCase
{
    private function answers(int $energy, int $workload, int $communication, int $feeling): array
    {
        return compact('energy', 'workload', 'communication', 'feeling');
    }

    public function test_only_the_workload_is_turned_around(): void
    {
        $this->assertSame(5.0, PulseScore::state($this->answers(5, 1, 5, 5)));
        $this->assertSame(1.0, PulseScore::state($this->answers(1, 5, 1, 1)));
        $this->assertSame(3.0, PulseScore::state($this->answers(3, 3, 3, 3)));
    }

    public function test_an_exhausted_employee_has_a_high_risk_and_not_a_low_one(): void
    {
        $exhausted = $this->answers(2, 5, 2, 2);

        $this->assertSame(1.75, PulseScore::state($exhausted));
        $this->assertSame(4.25, PulseScore::risk($exhausted));
    }

    public function test_more_workload_always_means_more_risk(): void
    {
        $risks = array_map(fn (int $workload) => PulseScore::risk($this->answers(3, $workload, 3, 3)), [1, 2, 3, 4, 5]);
        $sorted = $risks;
        sort($sorted);

        $this->assertSame($sorted, $risks);
        $this->assertSame(1.0, $risks[4] - $risks[0]);
    }

    public function test_an_answer_outside_the_scale_is_an_error_and_not_a_number(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PulseScore::state($this->answers(3, 6, 3, 3));
    }
}
