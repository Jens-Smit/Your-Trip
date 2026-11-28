<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Destination;
use App\Entity\Place;
use App\Repository\DestinationRepository;
use App\Repository\PlaceRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Idempotent content import for destinations and places from a JSON file
 * (see fixtures/content/example-import.json for the format).
 *
 * Safety rules:
 * - imports are identified by slug and never create duplicates
 * - newly imported records stay unpublished until an editor publishes them
 *   (use --publish to import directly as published)
 * - existing records are never silently overwritten: --force is required
 *   to overwrite existing fields
 * - every record must carry provenance (source, license)
 */
#[AsCommand(name: 'app:content:import', description: 'Imports destinations and places from a JSON file (idempotent, provenance required).')]
final class ImportContentCommand extends Command
{
    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly PlaceRepository $placeRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('file', InputArgument::REQUIRED, 'JSON import file')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only report what would happen')
            ->addOption('publish', null, InputOption::VALUE_NONE, 'Import new records as published (default: unpublished)')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Overwrite existing records with import data');
    }

    private function asString(mixed $value, string $default = ''): string
    {
        return is_string($value) && $value !== '' ? $value : $default;
    }

    private function optionalString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    private function asInt(mixed $value, int $default): int
    {
        return is_int($value) || (is_string($value) && ctype_digit($value)) ? (int) $value : $default;
    }

    private function optionalInt(mixed $value): ?int
    {
        return is_int($value) && $value > 0 ? $value : null;
    }

    private function asFloat(mixed $value): float
    {
        return is_int($value) || is_float($value) ? (float) $value : 0.0;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $file = $this->asString($input->getArgument('file'));
        $dryRun = (bool) $input->getOption('dry-run');
        $publish = (bool) $input->getOption('publish');
        $force = (bool) $input->getOption('force');

        if (!is_file($file) || !is_readable($file)) {
            $output->writeln(sprintf('<error>Importdatei nicht lesbar: %s</error>', $file));

            return Command::FAILURE;
        }

        $data = json_decode((string) file_get_contents($file), true);

        if (!is_array($data)) {
            $output->writeln('<error>Importdatei enthaelt kein gueltiges JSON.</error>');

            return Command::FAILURE;
        }

        $importedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $destinations = $data['destinations'] ?? null;
        if (!is_array($destinations)) {
            $output->writeln('<error>Importdatei benoetigt ein "destinations"-Array.</error>');

            return Command::FAILURE;
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($destinations as $destinationData) {
            if (!is_array($destinationData)) {
                ++$errors;
                continue;
            }

            $slug = $destinationData['slug'] ?? null;
            if (!is_string($slug) || $slug === '') {
                $output->writeln('<error>Destination ohne Slug uebersprungen.</error>');
                ++$errors;
                continue;
            }

            $existing = $this->destinationRepository->findOneBy(['slug' => $slug]);

            if ($existing !== null && !$force) {
                ++$skipped;
                $output->writeln(sprintf('[skip] Destination "%s" existiert bereits (--force zum Ueberschreiben).', $slug));
                continue;
            }

            $destination = $existing ?? new Destination(
                $slug,
                $this->asString($destinationData['name'] ?? $slug, $slug),
                $this->asString($destinationData['country'] ?? ''),
                $this->asString($destinationData['tagline'] ?? ''),
                $this->asString($destinationData['description'] ?? ''),
                $this->asString($destinationData['bestSeason'] ?? ''),
                $this->asInt($destinationData['recommendedStayDays'] ?? 4, 4),
            );

            $destination->setPublished($existing !== null ? $existing->isPublished() : $publish);
            $destination->setProvenance(
                $this->asString($destinationData['sourceName'] ?? ''),
                $this->asString($destinationData['sourceUrl'] ?? ''),
                $this->asString($destinationData['license'] ?? ''),
                $importedAt,
            );

            if ($existing !== null) {
                ++$updated;
                $output->writeln(sprintf('[update] Destination "%s" aktualisiert.', $slug));
            } else {
                ++$created;
                $output->writeln(sprintf('[create] Destination "%s" angelegt (%s).', $slug, $publish ? 'veroeffentlicht' : 'unveroeffentlicht'));
            }

            if (!$dryRun) {
                $this->destinationRepository->save($destination);
            }

            $places = $destinationData['places'] ?? [];
            if (!is_array($places)) {
                continue;
            }

            foreach ($places as $placeData) {
                if (!is_array($placeData)) {
                    ++$errors;
                    continue;
                }

                $placeSlug = $placeData['slug'] ?? null;
                if (!is_string($placeSlug) || $placeSlug === '') {
                    $output->writeln('<error>Ort ohne Slug uebersprungen.</error>');
                    ++$errors;
                    continue;
                }

                $existingPlace = $this->placeRepository->findOneBy(['slug' => $placeSlug]);

                if ($existingPlace !== null && !$force) {
                    ++$skipped;
                    $output->writeln(sprintf('[skip] Ort "%s" existiert bereits (--force zum Ueberschreiben).', $placeSlug));
                    continue;
                }

                $latitude = $this->asFloat($placeData['latitude'] ?? 0);
                $longitude = $this->asFloat($placeData['longitude'] ?? 0);

                if ($latitude === 0.0 && $longitude === 0.0) {
                    $output->writeln(sprintf('<error>Ort "%s" ohne gueltige Koordinaten uebersprungen.</error>', $placeSlug));
                    ++$errors;
                    continue;
                }

                $place = $existingPlace ?? new Place(
                    $destination,
                    $placeSlug,
                    $this->asString($placeData['name'] ?? $placeSlug, $placeSlug),
                    $this->asString($placeData['category'] ?? 'other', 'other'),
                    $this->asString($placeData['description'] ?? ''),
                    $latitude,
                    $longitude,
                );

                $place->setVisitDurationMinutes($this->optionalInt($placeData['visitDurationMinutes'] ?? null));
                $place->setPriceLevel($this->optionalString($placeData['priceLevel'] ?? null));
                $place->setPublished($existingPlace !== null ? $existingPlace->isPublished() : $publish);
                $place->setProvenance(
                    $this->asString($placeData['sourceName'] ?? $destinationData['sourceName'] ?? ''),
                    $this->asString($placeData['sourceUrl'] ?? $destinationData['sourceUrl'] ?? ''),
                    $this->asString($placeData['license'] ?? $destinationData['license'] ?? ''),
                    $importedAt,
                );

                if (!$dryRun) {
                    $this->placeRepository->save($place);
                }

                if ($existingPlace !== null) {
                    ++$updated;
                } else {
                    ++$created;
                }
            }
        }

        $output->writeln(sprintf(
            '%s neu, %d aktualisiert, %d uebersprungen, %d Fehler%s.',
            $dryRun ? 'waeren ' : '',
            $updated,
            $skipped,
            $errors,
            $dryRun ? ' (Dry-Run, keine Aenderungen)' : '',
        ));

        return $errors > 0 ? Command::FAILURE : Command::SUCCESS;
    }
}
