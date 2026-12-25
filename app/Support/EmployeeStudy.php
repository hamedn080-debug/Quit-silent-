<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Where one employee stands in the study today, and what is open for them.
 * Every page asks this class, and asks again when the form comes back.
 */
final class EmployeeStudy
{
    public readonly ?StudyCalendar $calendar;

    public readonly ?object $participant;

    public readonly bool $experimental;

    public readonly int $teamId;

    public function __construct(User $user)
    {
        $this->participant = DB::table('participants')
            ->join('participant_links', 'participant_links.participant_id', '=', 'participants.id')
            ->where('participant_links.user_id', $user->id)
            ->select('participants.*')->first();

        // The team on the day of consent, so moving to another team does not mix the two groups.
        $this->teamId = (int) ($this->participant?->team_id ?? $user->team_id);
        $team = DB::table('teams')->join('companies', 'companies.id', '=', 'teams.company_id')
            ->where('teams.id', $this->teamId)
            ->select('teams.study_group', 'companies.study_starts_on', 'companies.timezone')->first();

        $this->experimental = $team->study_group === 'experimental';
        $this->calendar = $team->study_starts_on ? new StudyCalendar($team->study_starts_on, $team->timezone, now()) : null;
    }

    public function canJoin(): bool
    {
        return ! $this->participant && $this->calendar?->isIn(config('pulsemind.join_weeks'));
    }

    public function isActive(): bool
    {
        return $this->calendar && $this->participant && $this->participant->withdrew_at === null;
    }

    /** The questionnaire that is open now and not filled yet: "pre", "post" or null. */
    public function openSurvey(): ?string
    {
        foreach (['pre', 'post'] as $wave) {
            if ($this->isActive() && $this->calendar->isIn(config("pulsemind.{$wave}_weeks")) && ! $this->hasSurvey($wave)) {
                return $wave;
            }
        }

        return null;
    }

    public function hasSurvey(string $wave): bool
    {
        return DB::table('surveys')->where('participant_id', $this->participant->id)->where('wave', $wave)->exists();
    }

    public function pulseIsOpen(): bool
    {
        // The first questionnaire comes first: it has to describe the time before the study.
        return $this->isActive() && $this->experimental
            && $this->calendar->isIn([1, config('pulsemind.weeks')]) && $this->openSurvey() !== 'pre';
    }

    public function answeredThisWeek(): bool
    {
        return in_array($this->calendar->week, $this->answeredWeeks(), true);
    }

    /** @return list<int> Only WHICH weeks were answered. The answers themselves are never shown again. */
    public function answeredWeeks(): array
    {
        return DB::table('pulse_responses')->where('participant_id', $this->participant->id)
            ->orderBy('week_number')->pluck('week_number')->map(fn ($week) => (int) $week)->all();
    }
}
