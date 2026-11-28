<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\AffiliateOffer;
use App\Repository\AffiliateOfferRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * AP-8: link health check for advertised affiliate offers. Deliberately
 * cautious: a configurable maximum number of requests per run with a
 * fixed pause between checks, so partner endpoints are not crawled
 * aggressively. Offers are never modified beyond linkVerifiedAt; failures
 * are reported for the operator to decide.
 */
#[AsCommand(
    name: 'app:affiliate:link-check',
    description: 'Checks a limited number of advertised affiliate links for availability.',
)]
final class LinkHealthCheckCommand extends Command
{
    private const int DEFAULT_LIMIT = 20;
    private const int PAUSE_MICROSECONDS = 1000000;
    private const int REQUEST_TIMEOUT_SECONDS = 10;

    public function __construct(
        private readonly AffiliateOfferRepository $offerRepository,
        private readonly HttpClientInterface $httpClient,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit', 'l', InputOption::VALUE_REQUIRED, (string) self::DEFAULT_LIMIT, 'Maximum number of links to check in this run (default 20).');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $limitOption = $input->getOption('limit');
        $limit = max(1, min(200, is_numeric($limitOption) ? (int) $limitOption : self::DEFAULT_LIMIT));

        /** @var list<AffiliateOffer> $offers */
        $offers = $this->offerRepository->createQueryBuilder('o')
            ->andWhere('o.active = true')
            ->andWhere('o.affiliateUrl IS NOT NULL')
            ->orderBy('o.linkVerifiedAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        if ($offers === []) {
            $io->info('Keine aktiven Angebote mit Affiliate-Link vorhanden.');

            return self::SUCCESS;
        }

        $checked = 0;
        $failures = [];

        foreach ($offers as $offer) {
            if ($checked > 0) {
                usleep(self::PAUSE_MICROSECONDS);
            }
            ++$checked;

            $url = $offer->getAffiliateUrl();
            \assert(is_string($url));

            try {
                $response = $this->httpClient->request('HEAD', $url, [
                    'timeout' => self::REQUEST_TIMEOUT_SECONDS,
                    'max_duration' => self::REQUEST_TIMEOUT_SECONDS,
                ]);
                $statusCode = $response->getStatusCode();
            } catch (\Throwable) {
                $statusCode = 0;
            }

            if ($statusCode >= 200 && $statusCode < 400) {
                $offer->setLinkVerifiedAt(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
                $this->offerRepository->save($offer);
                $io->writeln(sprintf('[OK] Angebot %d: HTTP %d', (int) $offer->getId(), $statusCode));
            } else {
                $failures[] = sprintf('Angebot %d (%s): %s', (int) $offer->getId(), $offer->getTitle(), $statusCode === 0 ? 'nicht erreichbar' : sprintf('HTTP %d', $statusCode));
            }
        }

        $io->writeln(sprintf('%d Link(s) geprueft, %d Fehler.', $checked, count($failures)));

        foreach ($failures as $failure) {
            $io->writeln('[FEHLER] ' . $failure);
        }

        if ($failures !== []) {
            $io->warning('Fehlerhafte Links wurden nicht deaktiviert. Der Betreiber entscheidet ueber die Behandlung.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
