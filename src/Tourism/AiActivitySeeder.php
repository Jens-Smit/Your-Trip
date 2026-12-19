<?php

declare(strict_types=1);

namespace App\Tourism;

use App\AI\ActivitySeederAgentInterface;
use App\Entity\Activity;
use App\Entity\AiGenerationUsage;
use App\Entity\DataSource;
use App\Entity\Destination;
use App\Repository\ActivityRepository;
use App\Repository\DataSourceRepository;
use App\Service\Planning\AiUsageGuard;
use App\Service\Planning\AiUsageRecorderInterface;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * M4: AI activity seeding for thin destinations. When OpenStreetMap yields
 * fewer activities than a destination needs for planning, a Mistral agent
 * suggests real, well-known activities. Seeded records are stored with the
 * transparent data source "ai_seeded", carry the destination coordinates as
 * a rough position and are deduplicated by name, so repeated runs never
 * duplicate suggestions. Seeding is best effort: any failure is logged and
 * never breaks the enrichment run.
 */
final class AiActivitySeeder
{
    private const int MAX_SEEDS_PER_RUN = 5;

    private const string PROMPT_VERSION = 'activity_seeder.v1';

    public function __construct(
        private readonly ActivitySeederAgentInterface $agent,
        private readonly ActivityRepository $activityRepository,
        private readonly DataSourceRepository $dataSourceRepository,
        private readonly AiUsageGuard $usageGuard,
        private readonly AiUsageRecorderInterface $usageRecorder,
        private readonly EntityManagerInterface $entityManager,
        private readonly SluggerInterface $slugger,
        private readonly LoggerInterface $logger,
        #[Autowire(param: 'app.ai.seeder_model')]
        private readonly string $seederModel = 'mistral-small-latest',
    ) {
    }

    /**
     * Seeds activities until the destination reaches the minimum count.
     * Returns the number of newly created records.
     */
    public function seed(Destination $destination, int $minActivities): int
    {
        $latitude = $destination->getLatitude();
        $longitude = $destination->getLongitude();
        if ($latitude === null || $longitude === null) {
            $this->logger->info('Activity seeding skipped: destination has no coordinates.', ['slug' => $destination->getSlug()]);

            return 0;
        }

        $existing = $this->activityRepository->findByDestinationOrderedByName($destination);
        $missing = $minActivities - count($existing);
        if ($missing <= 0) {
            return 0;
        }

        $target = min($missing, self::MAX_SEEDS_PER_RUN);

        if (!$this->usageGuard->allowsAiCall()) {
            $this->logger->info('Activity seeding skipped: AI rate limit or token budget exhausted.', ['slug' => $destination->getSlug()]);

            return 0;
        }

        $startedAt = microtime(true);

        try {
            $raw = $this->agent->generateActivitySuggestionsJson($this->buildPrompt($destination, $target, $existing));
        } catch (\Throwable $exception) {
            $this->logger->warning('AI activity seeding failed at the provider.', [
                'slug' => $destination->getSlug(),
                'exception' => $exception->getMessage(),
            ]);
            $this->recordUsage(AiGenerationUsage::STATUS_ERROR, null, $startedAt);

            return 0;
        }

        $suggestions = $this->parseSuggestions($raw);
        if ($suggestions === []) {
            $this->logger->info('AI activity seeding returned no usable suggestions.', ['slug' => $destination->getSlug()]);
            $this->recordUsage(AiGenerationUsage::STATUS_ERROR, null, $startedAt);

            return 0;
        }

        $tokenUsage = $this->agent->lastTokenUsage();
        $this->usageGuard->consume(is_array($tokenUsage) && is_int($tokenUsage['total_tokens'] ?? null) ? $tokenUsage['total_tokens'] : 0);
        $this->recordUsage(AiGenerationUsage::STATUS_SUCCESS, $tokenUsage, $startedAt);

        $source = $this->dataSourceRepository->findOrCreate(DataSource::AI_SEEDED);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        $knownNames = [];
        foreach ($existing as $activity) {
            $knownNames[mb_strtolower(trim($activity->getName()))] = true;
        }

        $created = 0;
        foreach ($suggestions as $suggestion) {
            if ($created >= $target) {
                break;
            }

            $name = mb_substr(trim($suggestion['name']), 0, 150);
            $nameKey = mb_strtolower($name);
            if ($name === '' || isset($knownNames[$nameKey])) {
                continue;
            }

            $category = ActivityCategories::isValid($suggestion['category'])
                ? $suggestion['category']
                : ActivityCategories::OTHER;

            $activity = new Activity(
                $destination,
                $name,
                $category,
                $latitude,
                $longitude,
                $this->buildExternalId($destination, $source, $name),
            );
            $activity->setDataSource($source);
            $activity->setLastSyncedAt($now);
            $this->entityManager->persist($activity);
            $knownNames[$nameKey] = true;
            ++$created;
        }

        if ($created > 0) {
            $this->entityManager->flush();
        }

        $this->logger->info('AI activity seeding finished.', [
            'slug' => $destination->getSlug(),
            'created' => $created,
        ]);

        return $created;
    }

    /** @param list<Activity> $existing */
    private function buildPrompt(Destination $destination, int $target, array $existing): string
    {
        $lines = [
            sprintf('Suggest up to %d real activities or excursions for the destination below.', $target),
            sprintf('Destination: %s (%s)', $destination->getName(), $destination->getCountry()),
            sprintf('Allowed categories: %s', implode(', ', ActivityCategories::all())),
        ];

        $existingNames = [];
        foreach ($existing as $activity) {
            $existingNames[] = $activity->getName();
        }
        if ($existingNames !== []) {
            $lines[] = sprintf('Do not suggest any of these existing activities: %s', implode('; ', $existingNames));
        }

        $lines[] = 'Respond with the JSON structure defined in your instructions.';

        return implode("\n", $lines);
    }

    /**
     * @return list<array{name: string, category: string}>
     */
    private function parseSuggestions(string $raw): array
    {
        $trimmed = trim($raw);
        $trimmed = preg_replace('/^```(?:json)?\s*/', '', $trimmed) ?? $trimmed;
        $trimmed = preg_replace('/\s*```$/', '', $trimmed) ?? $trimmed;

        try {
            $decoded = json_decode($trimmed, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        if (!is_array($decoded)) {
            return [];
        }

        $listRaw = $decoded['activities'] ?? null;
        if (!is_array($listRaw)) {
            return [];
        }

        $suggestions = [];
        foreach ($listRaw as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $name = $entry['name'] ?? null;
            $category = $entry['category'] ?? null;
            if (!is_string($name) || trim($name) === '' || !is_string($category)) {
                continue;
            }

            $suggestions[] = ['name' => $name, 'category' => $category];
        }

        return $suggestions;
    }

    private function buildExternalId(Destination $destination, DataSource $source, string $name): string
    {
        $base = 'ai/' . $this->slugger->slug($name)->lower()->toString();
        $candidate = $base;
        $suffix = 2;

        while ($this->activityRepository->findImported($destination, $source, $candidate) !== null) {
            $candidate = sprintf('%s-%d', $base, $suffix);
            ++$suffix;
        }

        return $candidate;
    }

    /**
     * @param array{prompt_tokens?: int, completion_tokens?: int, total_tokens?: int, model?: string}|null $tokenUsage
     */
    private function recordUsage(string $status, ?array $tokenUsage, float $startedAt): void
    {
        try {
            $this->usageRecorder->record(
                AiGenerationUsage::PURPOSE_ACTIVITY_SEEDER,
                $status === AiGenerationUsage::STATUS_SUCCESS,
                'mistral',
                is_array($tokenUsage) && isset($tokenUsage['model']) && is_string($tokenUsage['model'])
                    ? $tokenUsage['model']
                    : ($status === AiGenerationUsage::STATUS_SUCCESS ? $this->seederModel : null),
                self::PROMPT_VERSION,
                $status,
                $tokenUsage,
                (int) round((microtime(true) - $startedAt) * 1000),
            );
        } catch (\Throwable $exception) {
            $this->logger->warning('AI usage accounting for the activity seeder failed (seeding continues).', [
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
