<?php

namespace App\Services;

use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;

/**
 * A single-use "turn your head left/right" instruction, chosen by the server.
 *
 * The head angle is measured in the browser, so this stops printed photos and photos on a
 * screen, not someone who rewrites the page's JavaScript.
 */
class LivenessChallenge
{
    private const SESSION_KEY = 'liveness_challenge';

    private const SECONDS_VALID = 90;

    /** Largest head offset still counted as looking straight ahead. */
    public const MAX_FRONT_YAW = 0.15;

    /** Smallest head offset counted as a deliberate turn. */
    public const MIN_TURN_YAW = 0.17;

    /**
     * @return array{token: string, direction: 'left'|'right'}
     */
    public function issue(Session $session): array
    {
        $challenge = ['token' => Str::random(40), 'direction' => random_int(0, 1) ? 'left' : 'right'];

        $session->put(self::SESSION_KEY, $challenge + ['expires_at' => now()->addSeconds(self::SECONDS_VALID)->getTimestamp()]);

        return $challenge;
    }

    /**
     * Consume the pending challenge and check the reported movement against it.
     * Positive yaw means the person turned towards their own left.
     */
    public function passes(Session $session, ?string $token, float $frontYaw, float $turnYaw): bool
    {
        $challenge = $session->pull(self::SESSION_KEY);

        if (! $challenge || ! $token || ! hash_equals($challenge['token'], $token) || now()->getTimestamp() > $challenge['expires_at']) {
            return false;
        }

        $sign = $challenge['direction'] === 'left' ? 1 : -1;

        return abs($frontYaw) <= self::MAX_FRONT_YAW && $turnYaw * $sign >= self::MIN_TURN_YAW;
    }
}
