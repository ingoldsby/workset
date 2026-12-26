<?php

namespace App\Services;

use App\Enums\CardioType;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use SimpleXMLElement;

class TcxActivityReader
{
    public function read(string $xml, ?CardioType $type): array
    {
        if (str_contains($xml, "\0") || str_contains($xml, '<!DOCTYPE')) {
            $this->reject();
        }

        $document = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        if (! $document || $document->getName() !== 'TrainingCenterDatabase') {
            $this->reject();
        }

        if (count($document->Activities) !== 1 || count($document->Activities->Activity) !== 1) {
            $this->reject();
        }

        $activity = $document->Activities->Activity;
        $start = (string) ($activity->Lap[0]['StartTime'] ?? $activity->Id);
        $startedAt = $this->startTime($start);
        $seconds = 0;
        $metres = 0;
        $calories = 0;
        $weightedBpm = 0;
        $heartRateSeconds = 0;
        $peak = 0;

        foreach ($activity->Lap as $lap) {
            if (count($lap->TotalTimeSeconds) !== 1) {
                $this->reject();
            }

            $duration = $this->number($lap->TotalTimeSeconds);
            $seconds += $duration;
            $metres += $this->number($lap->DistanceMeters);
            $calories += $this->number($lap->Calories);

            $average = $this->number($lap->AverageHeartRateBpm->Value);
            $peak = max($peak, $this->number($lap->MaximumHeartRateBpm->Value));

            if ($average > 0) {
                $weightedBpm += $average * $duration;
                $heartRateSeconds += $duration;
            }

            if ($average > 300 || $peak > 300 || $seconds > 604_800 || $metres > 10_000_000 || $calories > 1_000_000) {
                $this->reject();
            }
        }

        if (round($seconds) < 1) {
            $this->reject();
        }

        return [
            'startedAt' => $startedAt,
            'type' => $type ?? $this->sport((string) $activity['Sport']),
            'duration' => (int) round($seconds),
            'kilometres' => $metres > 0 ? round($metres / 1000, 2) : null,
            'calories' => $calories > 0 ? (int) round($calories) : null,
            'averageBpm' => $heartRateSeconds > 0 ? (int) round($weightedBpm / $heartRateSeconds) : null,
            'maxBpm' => $peak > 0 ? (int) round($peak) : null,
        ];
    }

    private function startTime(string $value): CarbonImmutable
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/D', $value)) {
            $this->reject();
        }

        $parts = date_parse($value);

        if ($parts['error_count'] || $parts['warning_count']) {
            $this->reject();
        }

        $date = CarbonImmutable::parse($value)->setTimezone(config('app.timezone'));

        if ($date->year < 1971 || $date->isFuture()) {
            $this->reject();
        }

        return $date;
    }

    private function number(?SimpleXMLElement $node): float
    {
        if (! isset($node[0])) {
            return 0;
        }

        $text = (string) $node;

        if (! is_numeric($text) || ! is_finite((float) $text) || (float) $text < 0) {
            $this->reject();
        }

        return (float) $text;
    }

    private function sport(string $sport): CardioType
    {
        return match ($sport) {
            'Biking', 'Cycling' => CardioType::Cycling,
            'Running' => CardioType::Running,
            'Walking' => CardioType::Walking,
            default => throw ValidationException::withMessages([
                'cardioType' => __('Choose the activity type and select your file again.'),
            ]),
        };
    }

    private function reject(): never
    {
        throw ValidationException::withMessages([
            'activity' => __('Choose a TCX file with one activity, a valid start time and lap duration.'),
        ]);
    }
}
