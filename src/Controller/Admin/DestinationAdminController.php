<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AbstractController;
use App\Entity\Activity;
use App\Entity\Accommodation;
use App\Entity\AffiliateOffer;
use App\Entity\Destination;
use App\Entity\GeoImportRun;
use App\Entity\Place;
use App\Form\DestinationAdminType;
use App\Geo\DestinationCsvService;
use App\Message\EnrichDestinationMessage;
use App\Message\ImportCountryMessage;
use App\Message\ImportGeoHierarchyMessage;
use App\Repository\AccommodationRepository;
use App\Repository\ActivityRepository;
use App\Repository\AffiliateOfferRepository;
use App\Repository\CountryRepository;
use App\Repository\DataSourceRepository;
use App\Repository\DestinationRepository;
use App\Repository\GeoImportRunRepository;
use App\Repository\PlaceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Central destination manager: browse countries, regions and destinations,
 * monitor and retrigger imports, review enriched content, keep an eye on
 * affiliate assignments and use CSV import/export as an optional tool.
 */
#[Route('/admin/destinations')]
final class DestinationAdminController extends AbstractController
{
    private const int PAGE_SIZE = 50;

    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly CountryRepository $countryRepository,
        private readonly PlaceRepository $placeRepository,
        private readonly AccommodationRepository $accommodationRepository,
        private readonly ActivityRepository $activityRepository,
        private readonly AffiliateOfferRepository $offerRepository,
        private readonly GeoImportRunRepository $runRepository,
        private readonly DataSourceRepository $dataSourceRepository,
        private readonly DestinationCsvService $csvService,
        private readonly MessageBusInterface $messageBus,
        private readonly EntityManagerInterface $entityManager,
        #[Autowire(env: 'GEONAMES_USERNAME')]
        private readonly string $geonamesUsername = '',
    ) {
    }

    #[Route('', name: 'app_admin_destinations_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim((string) $request->query->get('q', ''));
        $countryId = (int) $request->query->get('country', 0);

        $destinations = $query !== ''
            ? $this->destinationRepository->searchByName($query, 100)
            : $this->destinationRepository->findBy([], ['name' => 'ASC'], self::PAGE_SIZE);

        if ($countryId > 0) {
            $country = $this->countryRepository->find($countryId);
            if ($country !== null) {
                $destinations = array_values(array_filter(
                    $destinations,
                    static fn (Destination $destination): bool => $destination->getCountryEntity()?->getId() === $country->getId(),
                ));
            }
        }

        return $this->render('admin/destinations/index.html.twig', [
            'destinations' => $destinations,
            'countries' => $this->countryRepository->findAllOrderedByName(),
            'dataSources' => $this->dataSourceRepository->findAll(),
            'runs' => $this->runRepository->findRecent(25),
            'failedRuns' => $this->runRepository->findFailed(),
            'geonamesConfigured' => $this->geonamesUsername !== '',
            'coverage' => $this->destinationRepository->dataCoverage(),
            'query' => $query,
            'selectedCountry' => $countryId,
            'counts' => [
                'destinations' => $this->destinationRepository->countAll(),
                'countries' => $this->countryRepository->count([]),
            ],
        ]);
    }

    #[Route('/{id}', name: 'app_admin_destinations_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id): Response
    {
        $destination = $this->destination($id);

        return $this->render('admin/destinations/show.html.twig', [
            'destination' => $destination,
            'places' => $this->placeRepository->findByDestination($destination),
            'accommodations' => $this->accommodationRepository->findByDestinationOrderedByName($destination),
            'activities' => $this->activityRepository->findByDestinationOrderedByName($destination),
            'offers' => $this->offerRepository->findAdvertisedForDestination($destination, 50),
            'runs' => $this->runRepository->findRecent(100),
            'duplicates' => $this->destinationRepository->searchByName($destination->getName(), 10),
        ]);
    }

    #[Route('/import/continent', name: 'app_admin_destinations_import', methods: ['POST'])]
    public function triggerImport(Request $request): Response
    {
        $this->assertCsrfTokenValid('admin_destination_import', (string) $request->request->get('_token', ''));
        $continent = strtoupper(trim((string) $request->request->get('continent', 'EU')));

        $this->messageBus->dispatch(new ImportGeoHierarchyMessage($continent !== '' ? $continent : 'EU'));
        $this->addFlash('success', sprintf('Import für Kontinent %s wurde asynchron gestartet.', $continent !== '' ? $continent : 'EU'));

        return $this->redirectToRoute('app_admin_destinations_index');
    }

    #[Route('/import/country', name: 'app_admin_destinations_import_country', methods: ['POST'])]
    public function triggerCountryImport(Request $request): Response
    {
        $this->assertCsrfTokenValid('admin_destination_import_country', (string) $request->request->get('_token', ''));
        $iso = strtoupper(trim((string) $request->request->get('country', '')));

        if (!preg_match('/^[A-Z]{2}$/', $iso)) {
            $this->addFlash('error', 'Ungueltiger ISO-Laendercode.');

            return $this->redirectToRoute('app_admin_destinations_index');
        }

        $this->messageBus->dispatch(new ImportCountryMessage($iso));
        $this->addFlash('success', sprintf('Import für %s wurde asynchron gestartet.', $iso));

        return $this->redirectToRoute('app_admin_destinations_index');
    }

    #[Route('/{id}/enrich', name: 'app_admin_destinations_enrich', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function enrich(int $id, Request $request): Response
    {
        $destination = $this->destination($id);
        $this->assertCsrfTokenValid('admin_destination_enrich', (string) $request->request->get('_token', ''));

        $this->messageBus->dispatch(new EnrichDestinationMessage((int) $destination->getId(), true));
        $this->addFlash('success', sprintf('Anreicherung für %s wurde asynchron gestartet.', $destination->getName()));

        return $this->redirectToRoute('app_admin_destinations_show', ['id' => (string) $destination->getId()]);
    }

    #[Route('/runs/{id}/retry', name: 'app_admin_destinations_retry_run', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function retryRun(int $id, Request $request): Response
    {
        $run = $this->runRepository->find($id);
        if ($run === null) {
            throw new NotFoundHttpException('Importlauf nicht gefunden.');
        }

        $this->assertCsrfTokenValid('admin_destination_retry', (string) $request->request->get('_token', ''));

        match ($run->getScope()) {
            GeoImportRun::SCOPE_CONTINENT => $this->messageBus->dispatch(new ImportGeoHierarchyMessage($run->getSubject())),
            GeoImportRun::SCOPE_COUNTRY => $this->messageBus->dispatch(new ImportCountryMessage($run->getSubject())),
            GeoImportRun::SCOPE_ENRICH => $this->dispatchEnrichForSubject($run->getSubject()),
            default => null,
        };

        $this->addFlash('success', 'Der Importlauf wurde erneut gestartet.');

        return $this->redirectToRoute('app_admin_destinations_index');
    }

    #[Route('/csv/export', name: 'app_admin_destinations_csv_export', methods: ['GET'])]
    public function csvExport(): Response
    {
        $all = $this->destinationRepository->findBy([], ['name' => 'ASC']);
        $csv = $this->csvService->export($all);

        $response = new Response($csv);
        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="destinations.csv"');

        return $response;
    }

    #[Route('/csv/import', name: 'app_admin_destinations_csv_import', methods: ['POST'])]
    public function csvImport(Request $request): Response
    {
        $this->assertCsrfTokenValid('admin_destination_csv_import', (string) $request->request->get('_token', ''));
        $csv = (string) $request->request->get('csv', '');

        if (trim($csv) === '') {
            $this->addFlash('error', 'Keine CSV-Daten uebermittelt.');

            return $this->redirectToRoute('app_admin_destinations_index');
        }

        try {
            $counts = $this->csvService->import($csv);
        } catch (\InvalidArgumentException $exception) {
            $this->addFlash('error', $exception->getMessage());

            return $this->redirectToRoute('app_admin_destinations_index');
        }

        $this->addFlash(
            'success',
            sprintf('CSV-Import: %d neu, %d aktualisiert, %d uebersprungen.', $counts['created'], $counts['updated'], $counts['skipped']),
        );

        return $this->redirectToRoute('app_admin_destinations_index');
    }

    #[Route('/new', name: 'app_admin_destinations_new', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(DestinationAdminType::class, null, ['create' => true, 'data_class' => null]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $slugData = $form->get('slug')->getData();
            $slug = trim(is_string($slugData) ? $slugData : '');
            if (!preg_match('/^[a-z0-9-]{2,100}$/', $slug) || $this->destinationRepository->findOneBySlugIncludingUnpublished($slug) !== null) {
                $this->addFlash('error', 'Ungueltiger oder bereits vergebener Slug.');

                return $this->redirectToRoute('app_admin_destinations_new');
            }

            $name = $form->get('name')->getData();
            $country = $form->get('country')->getData();
            $tagline = $form->get('tagline')->getData();
            $description = $form->get('description')->getData();
            $bestSeason = $form->get('bestSeason')->getData();
            $stayDays = $form->get('recommendedStayDays')->getData();
            $published = $form->get('published')->getData();

            $destination = new Destination(
                $slug,
                is_string($name) ? $name : $slug,
                is_string($country) ? $country : '',
                is_string($tagline) ? $tagline : '',
                is_string($description) ? $description : '',
                is_string($bestSeason) ? $bestSeason : '',
                is_int($stayDays) ? $stayDays : 2,
            );
            $destination->setPublished(is_bool($published) ? $published : false);
            $destination->setManualOverride(true);

            $this->entityManager->persist($destination);
            $this->entityManager->flush();
            $this->addFlash('success', sprintf('Destination %s angelegt.', $destination->getName()));

            return $this->redirectToRoute('app_admin_destinations_show', ['id' => (string) $destination->getId()]);
        }

        return $this->render('admin/destinations/form.html.twig', [
            'form' => $form,
            'title' => 'Destination anlegen',
            'destination' => null,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_destinations_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request): Response
    {
        $destination = $this->destination($id);
        $form = $this->createForm(DestinationAdminType::class, $destination, ['create' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $destination->setManualOverride(true);
            $this->entityManager->flush();
            $this->addFlash('success', sprintf('Destination %s gespeichert.', $destination->getName()));

            return $this->redirectToRoute('app_admin_destinations_show', ['id' => (string) $destination->getId()]);
        }

        return $this->render('admin/destinations/form.html.twig', [
            'form' => $form,
            'title' => 'Destination bearbeiten',
            'destination' => $destination,
        ]);
    }

    #[Route('/{id}/toggle-publish', name: 'app_admin_destinations_toggle_publish', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function togglePublish(int $id, Request $request): Response
    {
        $destination = $this->destination($id);
        $this->assertCsrfTokenValid('admin_destination_publish', (string) $request->request->get('_token', ''));

        $destination->setPublished(!$destination->isPublished());
        $this->entityManager->flush();
        $this->addFlash('success', $destination->isPublished()
            ? sprintf('Destination %s veroeffentlicht.', $destination->getName())
            : sprintf('Destination %s deaktiviert (unveroeffentlicht).', $destination->getName()));

        return $this->redirectToRoute('app_admin_destinations_show', ['id' => (string) $destination->getId()]);
    }

    #[Route('/{id}/places/{placeId}/toggle-publish', name: 'app_admin_places_toggle_publish', requirements: ['id' => '\d+', 'placeId' => '\d+'], methods: ['POST'])]
    public function togglePlacePublish(int $id, int $placeId, Request $request): Response
    {
        $destination = $this->destination($id);
        $this->assertCsrfTokenValid('admin_place_publish', (string) $request->request->get('_token', ''));

        $place = $this->placeRepository->find($placeId);
        if (!$place instanceof Place || $place->getDestination()->getId() !== $destination->getId()) {
            throw new NotFoundHttpException('Place nicht gefunden.');
        }

        $place->setPublished(!$place->isPublished());
        $place->setManualOverride(true);
        $this->entityManager->flush();
        $this->addFlash('success', $place->isPublished()
            ? sprintf('Place %s veroeffentlicht.', $place->getName())
            : sprintf('Place %s deaktiviert (unveroeffentlicht).', $place->getName()));

        return $this->redirectToRoute('app_admin_destinations_show', ['id' => (string) $destination->getId()]);
    }

    #[Route('/{id}/delete', name: 'app_admin_destinations_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(int $id, Request $request): Response
    {
        $destination = $this->destination($id);
        $this->assertCsrfTokenValid('admin_destination_delete', (string) $request->request->get('_token', ''));

        foreach ($this->placeRepository->findBy(['destination' => $destination]) as $place) {
            \assert($place instanceof Place);
            $this->entityManager->remove($place);
        }

        foreach ($this->accommodationRepository->findBy(['destination' => $destination]) as $accommodation) {
            \assert($accommodation instanceof Accommodation);
            $this->entityManager->remove($accommodation);
        }

        foreach ($this->activityRepository->findBy(['destination' => $destination]) as $activity) {
            \assert($activity instanceof Activity);
            $this->entityManager->remove($activity);
        }

        foreach ($this->offerRepository->findBy(['destination' => $destination]) as $offer) {
            \assert($offer instanceof AffiliateOffer);
            $offer->setDestination(null);
        }

        foreach ($this->entityManager->getRepository(\App\Entity\Trip::class)->findBy(['destination' => $destination]) as $trip) {
            \assert($trip instanceof \App\Entity\Trip);
            $trip->setDestination(null);
        }

        $name = $destination->getName();
        $this->entityManager->remove($destination);
        $this->entityManager->flush();
        $this->addFlash('success', sprintf('Destination %s geloescht.', $name));

        return $this->redirectToRoute('app_admin_destinations_index');
    }

    #[Route('/{id}/merge', name: 'app_admin_destinations_merge', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function merge(int $id, Request $request): Response
    {
        $source = $this->destination($id);
        $this->assertCsrfTokenValid('admin_destination_merge', (string) $request->request->get('_token', ''));
        $targetId = (int) $request->request->get('target', 0);

        /** @var Destination|null $target */
        $target = $this->destinationRepository->find($targetId);
        if ($target === null || $target->getId() === $source->getId()) {
            $this->addFlash('error', 'Bitte ein gueltiges Ziel für die Zusammenfuehrung waehlen.');

            return $this->redirectToRoute('app_admin_destinations_show', ['id' => (string) $source->getId()]);
        }

        foreach ($this->placeRepository->findBy(['destination' => $source]) as $place) {
            \assert($place instanceof Place);
            $source->getPlaces()->removeElement($place);
            $place->setDestination($target);
            $target->getPlaces()->add($place);
        }

        foreach ($this->accommodationRepository->findBy(['destination' => $source]) as $accommodation) {
            \assert($accommodation instanceof Accommodation);
            $accommodation->setDestination($target);
        }

        foreach ($this->activityRepository->findBy(['destination' => $source]) as $activity) {
            \assert($activity instanceof Activity);
            $activity->setDestination($target);
        }

        foreach ($this->offerRepository->findBy(['destination' => $source]) as $offer) {
            \assert($offer instanceof AffiliateOffer);
            $offer->setDestination($target);
        }

        foreach ($this->entityManager->getRepository(\App\Entity\Trip::class)->findBy(['destination' => $source]) as $trip) {
            \assert($trip instanceof \App\Entity\Trip);
            $trip->setDestination($target);
        }

        $this->entityManager->remove($source);
        $this->entityManager->flush();
        $this->addFlash('success', sprintf('Destinationen zusammengefuehrt: %s in %s.', $source->getName(), $target->getName()));

        return $this->redirectToRoute('app_admin_destinations_show', ['id' => (string) $target->getId()]);
    }

    private function destination(int $id): Destination
    {
        /** @var Destination|null $destination */
        $destination = $this->destinationRepository->find($id);
        if ($destination === null) {
            throw new NotFoundHttpException('Destination nicht gefunden.');
        }

        return $destination;
    }

    private function dispatchEnrichForSubject(string $slug): void
    {
        $destination = $this->destinationRepository->findOneBySlugIncludingUnpublished($slug);
        if ($destination !== null && $destination->getId() !== null) {
            $this->messageBus->dispatch(new EnrichDestinationMessage((int) $destination->getId(), true));
        }
    }
}
