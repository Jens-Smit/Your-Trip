<?php

declare(strict_types=1);

namespace App\AI;

use Symfony\AI\Agent\AgentInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class AiTripPlannerAgent implements TripPlannerAgentInterface
{
    public function __construct(
        #[Autowire(service: 'ai.agent.trip_planner')]
        private AgentInterface $agent,
    ) {
    }

    public function generatePlanJson(string $prompt): string
    {
        $messages = new \Symfony\AI\Platform\Message\MessageBag(
            \Symfony\AI\Platform\Message\Message::ofUser($prompt),
        );

        $content = $this->agent->call($messages)->getContent();
        \assert(is_string($content));

        return $content;
    }
}
