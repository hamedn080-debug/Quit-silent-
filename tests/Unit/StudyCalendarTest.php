<?php

namespace Tests\Unit;

use App\Support\StudyCalendar;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

class StudyCalendarTest extends TestCase
{
    private function calendar(string $now, string $timezone = 'Africa/Khartoum'): StudyCalendar
    {
        return new StudyCalendar('2027-05-30', $timezone, new DateTimeImmutable($now, new DateTimeZone('UTC')));
    }

    public function test_the_weeks_begin_on_the_first_day_of_the_study(): void
    {
        $this->assertSame(-1, $this->calendar('2027-05-22 10:00')->week);
        $this->assertSame(0, $this->calendar('2027-05-23 10:00')->week);
        $this->assertSame(0, $this->calendar('2027-05-29 10:00')->week);
        $this->assertSame(1, $this->calendar('2027-05-30 10:00')->week);
        $this->assertSame(1, $this->calendar('2027-06-05 10:00')->week);
        $this->assertSame(2, $this->calendar('2027-06-06 10:00')->week);
        $this->assertSame(12, $this->calendar('2027-08-21 10:00')->week);
        $this->assertSame(13, $this->calendar('2027-08-22 10:00')->week);
    }

    public function test_the_week_changes_at_midnight_in_the_company_and_not_on_the_server(): void
    {
        $this->assertSame(1, $this->calendar('2027-06-05 21:59')->week);            // 23:59 in Khartoum
        $this->assertSame(2, $this->calendar('2027-06-05 22:01')->week);            // 00:01 in Khartoum
        $this->assertSame(2, $this->calendar('2027-06-05 20:30', 'Asia/Dubai')->week);
    }

    public function test_the_dates_that_people_read(): void
    {
        $calendar = $this->calendar('2027-06-01 10:00');

        $this->assertSame('الأحد 30 مايو', $calendar->firstDay(1));
        $this->assertSame('السبت 5 يونيو', $calendar->lastDay(1));
        $this->assertSame('السبت 21 أغسطس', $calendar->lastDay(12));
    }
}
