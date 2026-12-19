<?php

declare(strict_types=1);

namespace App\AI;

use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Platform\TokenUsage\TokenUsageInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class AiActivitySeederAgent implements ActivitySeederAgentInterface
{
    /** @var array{prompt_tokens?: int, completion_tokens?: int, total_tokens?: int, model?: string}|null */
    private ?array $lastTokenUsage = null;

    public function __construct(
        #[Autowire(service: 'ai.agent.activity_seeder')]
        private readonly AgentInterface $agent,
    ) {
    }

    public function generateActivitySuggestionsJson(string $prompt): string
    {
        $messages = new \Symfony\AI\Platform\Message\MessageBag(
            \Symfony\AI\Platform\Message\Message::ofUser($prompt),
        );

        $execution = $this->agent->call($messages);
        $content = $execution->getContent();
        \assert(is_string($content));
        $this->lastTokenUsage = $this->extractTokenUsage($execution->getMetadata()->all());

        return $content;
    }

    /** @return array{prompt_tokens?: int, completion_tokens?: int, total_tokens?: int, model?: string}|null */
    public function lastTokenUsage(): ?array
    {
        return $this->lastTokenUsage;
    }

    /**
     * @param array<string, mixed> $metadata
     *
     * @return array{prompt_tokens?: int, completion_tokens?: int, total_tokens?: int, model?: string}|null
     */
    private function extractTokenUsage(array $metadata): ?array
    {
        foreach ($metadata as $value) {
            if ($value instanceof TokenUsageInterface) {
                $usage = [];
                $promptTokens = $value->getPromptTokens();
                $completionTokens = $value->getCompletionTokens();
                $totalTokens = $value->getTotalTokens();

                if ($promptTokens !== null) {
                    $usage['prompt_tokens'] = $promptTokens;
                }
                if ($completionTokens !== null) {
                    $usage['completion_tokens'] = $completionTokens;
                }
                if ($totalTokens !== null) {
                    $usage['total_tokens'] = $totalTokens;
                }
                if ($value instanceof \Symfony\AI\Platform\TokenUsage\TokenUsage && $value->getModel() !== null) {
                    $usage['model'] = $value->getModel();
                }

                return $usage === [] ? null : $usage;
            }
        }

        return null;
    }
}
