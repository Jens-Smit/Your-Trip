<?php

declare(strict_types=1);

namespace App\AI;

use App\Entity\ActivityComment;
use Symfony\AI\Agent\AgentInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * AI pre-publication check of user comments (hate, personal data, low
 * value). Returns a validated verdict or null when the model answer is
 * unusable - invalid output never auto-publishes a comment.
 */
final class AiCommentModerationAgent implements CommentModerationAgentInterface
{
    private const string CATEGORY_LABEL_PLACEHOLDER = 'unbekannt';

    public function __construct(
        #[Autowire(service: 'ai.agent.comment_moderation')]
        private readonly AgentInterface $agent,
    ) {
    }

    public function review(string $commentText, string $activityName, string $category): ?ModerationVerdict
    {
        $prompt = sprintf(
            "Kommentar: %s\nAktivität: %s\nKategorie: %s",
            $commentText,
            $activityName,
            $category !== '' ? $category : self::CATEGORY_LABEL_PLACEHOLDER,
        );

        $messages = new \Symfony\AI\Platform\Message\MessageBag(
            \Symfony\AI\Platform\Message\Message::ofUser($prompt),
        );

        try {
            $content = $this->agent->call($messages)->getContent();
        } catch (\Throwable) {
            return null;
        }

        if (!is_string($content)) {
            return null;
        }

        return $this->parseVerdict($content);
    }

    /**
     * Strict JSON parsing: only exact fixed values for reason and a
     * confidence clamped to [0, 1] are accepted.
     */
    public function parseVerdict(string $content): ?ModerationVerdict
    {
        $trimmed = trim($content);
        $start = strpos($trimmed, '{');
        $end = strrpos($trimmed, '}');

        if ($start === false || $end === false || $end <= $start) {
            return null;
        }

        try {
            $decoded = json_decode(substr($trimmed, $start, $end - $start + 1), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        if (!is_array($decoded) || !array_key_exists('approved', $decoded)) {
            return null;
        }

        $approved = $decoded['approved'];
        if (!is_bool($approved)) {
            return null;
        }

        $reason = $decoded['reason'] ?? null;
        if ($reason !== null && !in_array($reason, [
            ActivityComment::REASON_HATE,
            ActivityComment::REASON_LOW_VALUE,
            ActivityComment::REASON_PERSONAL_DATA,
            ActivityComment::REASON_OFF_TOPIC,
        ], true)) {
            return null;
        }

        if ($approved && $reason !== null) {
            return null;
        }

        if (!$approved && $reason === null) {
            return null;
        }

        $confidence = $decoded['confidence'] ?? null;
        if ($confidence !== null && !is_numeric($confidence)) {
            return null;
        }

        $confidenceValue = $confidence === null ? 1.0 : (float) $confidence;
        $confidenceValue = max(0.0, min(1.0, $confidenceValue));

        return new ModerationVerdict($approved, $reason, $confidenceValue);
    }
}
