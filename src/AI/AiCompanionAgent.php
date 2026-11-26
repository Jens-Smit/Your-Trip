<?php

declare(strict_types=1);

namespace App\AI;

use Symfony\AI\Agent\AgentInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class AiCompanionAgent implements CompanionAgentInterface
{
    public function __construct(
        #[Autowire(service: 'ai.agent.companion')]
        private AgentInterface $agent,
    ) {
    }

    public function answer(string $question, string $tripContext): string
    {
        $messages = new \Symfony\AI\Platform\Message\MessageBag(
            \Symfony\AI\Platform\Message\Message::ofUser(
                "Trip context:\n".$tripContext."\n\nQuestion: ".$question,
            ),
        );

        $content = $this->agent->call($messages)->getContent();
        \assert(is_string($content));

        return $content;
    }
}
