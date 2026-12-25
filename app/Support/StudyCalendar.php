<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Which week of the study is it? Counted from the first day of the company's own study and in the
 * company's own time zone, so it does not matter on which day its working week begins.
 *
 *     week 0  = the seven days before the start
 *     week 1  = day 1 to day 7
 *     week 12 = day 78 to day 84
 */
final class StudyCalendar
{
    private const DAYS = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

    private const MONTHS = [1 => 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

    public readonly int $week;

    private DateTimeImmutable $start;

    public function __construct(string $startsOn, string $timezone, DateTimeInterface $now)
    {
        $zone = new DateTimeZone($timezone);
        $this->start = new DateTimeImmutable(substr($startsOn, 0, 10), $zone);
        $today = DateTimeImmutable::createFromInterface($now)->setTimezone($zone)->setTime(0, 0);

        // Calendar days, not hours: a day with a clock change is still one day.
        $this->week = (int) floor((int) $this->start->diff($today)->format('%r%a') / 7) + 1;
    }

    /** @param array{0: int, 1: int} $weeks first and last week */
    public function isIn(array $weeks): bool
    {
        return $this->week >= $weeks[0] && $this->week <= $weeks[1];
    }

    public function firstDay(int $week): string
    {
        return $this->arabic($this->start->modify(sprintf('%+d days', ($week - 1) * 7)));
    }

    public function lastDay(int $week): string
    {
        return $this->arabic($this->start->modify(sprintf('%+d days', $week * 7 - 1)));
    }

    private function arabic(DateTimeImmutable $day): string
    {
        return self::DAYS[(int) $day->format('w')].' '.$day->format('j').' '.self::MONTHS[(int) $day->format('n')];
    }
}
