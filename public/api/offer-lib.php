<?php
// Dated offers and the copyright year. They start and stop by themselves, on Pacific time.
// The pages use the same dates from src/lib/offer.ts: keep both files the same.
declare(strict_types=1);

const CHIRP_TRIAL_REGULAR = 14;
const CHIRP_TRIAL_JANUARY = 30;          // Mental Wellness Month offer, for new members who join in January 2027
const CHIRP_JAN_START = 1798790400;      // Jan 1, 2027, 12:00 AM Pacific
const CHIRP_JAN_END = 1801468800;        // Feb 1, 2027, 12:00 AM Pacific
const CHIRP_JAN_GRACE = 7200;            // a sign-up page opened late on Jan 31 still gets the 30 days it promised

/** Free trial length for a brand-new member who goes to checkout now. */
function chirpTrialDays(?int $now = null): int
{
    $now ??= time();
    return $now >= CHIRP_JAN_START && $now < CHIRP_JAN_END + CHIRP_JAN_GRACE ? CHIRP_TRIAL_JANUARY : CHIRP_TRIAL_REGULAR;
}

/** Swaps "14 days" and "14-day" for the trial length on offer now. Only for text about Chirp's own free trial. */
function chirpTrialText(string $s, ?int $now = null): string
{
    $now ??= time();
    if ($now < CHIRP_JAN_START || $now >= CHIRP_JAN_END) return $s;
    return (string) preg_replace('/\b14([- ]days?)\b/', CHIRP_TRIAL_JANUARY . '$1', $s);
}

/** The year for copyright lines. */
function chirpYear(?int $now = null): string
{
    return (new DateTime('@' . ($now ?? time())))->setTimezone(new DateTimeZone('America/Los_Angeles'))->format('Y');
}
