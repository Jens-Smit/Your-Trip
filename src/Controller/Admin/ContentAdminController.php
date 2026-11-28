<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AbstractController;
use App\Entity\Destination;
use App\Entity\Place;
use App\Repository\DestinationRepository;
use App\Repository\PlaceRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Editorial admin area for destinations and places (P1.3): content can be
 * created, corrected, published and deactivated without database access.
 * Provenance (source, license, last import) is stored per record.
 */
#[Route('/admin/content')]
final class ContentAdminController extends AbstractController
{
    private const PLACE_CATEGORIES = ['sight', 'museum', 'district', 'nature', 'activity', 'restaurant', 'shopping', 'other'];

    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly PlaceRepository $placeRepository,
    ) {
    }

    #[Route('', name: 'app_admin_content_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/content/index.html.twig', [
            'destinations' => $this->destinationRepository->findAll(),
        ]);
    }

    #[Route('/destination/new', name: 'app_admin_content_destination_new', methods: ['GET', 'POST'])]
    public function newDestination(Request $request): Response
    {
        [$destination, $errors] = $this->handleDestinationForm(null, $request);

        if ($destination !== null) {
            return $this->redirectToRoute('app_admin_content_destination_show', ['id' => $destination->getId()]);
        }

        return $this->render('admin/content/destination_form.html.twig', [
            'destination' => null,
            'errors' => $errors,
            'data' => $request->request->all(),
        ]);
    }

    #[Route('/destination/{id}', name: 'app_admin_content_destination_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function showDestination(int $id): Response
    {
        $destination = $this->destinationRepository->find($id);
        if (!$destination instanceof Destination) {
            throw new NotFoundHttpException('Destination nicht gefunden.');
        }

        return $this->render('admin/content/destination_form.html.twig', [
            'destination' => $destination,
            'errors' => [],
            'data' => [
                'slug' => $destination->getSlug(),
                'name' => $destination->getName(),
                'country' => $destination->getCountry(),
                'tagline' => $destination->getTagline(),
                'description' => $destination->getDescription(),
                'bestSeason' => $destination->getBestSeason(),
                'recommendedStayDays' => (string) $destination->getRecommendedStayDays(),
                'published' => $destination->isPublished() ? '1' : '',
                'sourceName' => $destination->getSourceName() ?? '',
                'sourceUrl' => $destination->getSourceUrl() ?? '',
                'license' => $destination->getLicense() ?? '',
            ],
        ]);
    }

    #[Route('/destination/{id}/save', name: 'app_admin_content_destination_save', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function saveDestination(int $id, Request $request): Response
    {
        $destination = $this->destinationRepository->find($id);
        if (!$destination instanceof Destination) {
            throw new NotFoundHttpException('Destination nicht gefunden.');
        }

        [$updated, $errors] = $this->handleDestinationForm($destination, $request);

        if ($errors !== []) {
            return $this->render('admin/content/destination_form.html.twig', [
                'destination' => $destination,
                'errors' => $errors,
                'data' => $request->request->all(),
            ]);
        }

        $this->addFlash('success', 'Destination gespeichert.');

        return $this->redirectToRoute('app_admin_content_destination_show', ['id' => $destination->getId()]);
    }

    #[Route('/destination/{id}/place/new', name: 'app_admin_content_place_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function newPlace(int $id, Request $request): Response
    {
        $destination = $this->destinationRepository->find($id);
        if (!$destination instanceof Destination) {
            throw new NotFoundHttpException('Destination nicht gefunden.');
        }

        [$place, $errors] = $this->handlePlaceForm($destination, null, $request);

        if ($place !== null) {
            return $this->redirectToRoute('app_admin_content_destination_show', ['id' => $destination->getId()]);
        }

        return $this->render('admin/content/place_form.html.twig', [
            'destination' => $destination,
            'place' => null,
            'categories' => self::PLACE_CATEGORIES,
            'errors' => $errors,
            'data' => $request->request->all(),
        ]);
    }

    #[Route('/place/{id}/edit', name: 'app_admin_content_place_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function editPlace(int $id, Request $request): Response
    {
        $place = $this->placeRepository->find($id);
        if (!$place instanceof Place) {
            throw new NotFoundHttpException('Ort nicht gefunden.');
        }

        [$updated, $errors] = $this->handlePlaceForm($place->getDestination(), $place, $request);

        if ($updated !== null) {
            return $this->redirectToRoute('app_admin_content_destination_show', ['id' => $place->getDestination()->getId()]);
        }

        return $this->render('admin/content/place_form.html.twig', [
            'destination' => $place->getDestination(),
            'place' => $place,
            'categories' => self::PLACE_CATEGORIES,
            'errors' => $errors,
            'data' => $request->request->all(),
        ]);
    }

    #[Route('/place/{id}/toggle', name: 'app_admin_content_place_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function togglePlace(int $id, Request $request): Response
    {
        $place = $this->placeRepository->find($id);
        if (!$place instanceof Place) {
            throw new NotFoundHttpException('Ort nicht gefunden.');
        }

        $this->assertCsrfTokenValid('content_place_toggle', (string) $request->request->get('_token', ''));
        $place->setPublished(!$place->isPublished());
        $this->placeRepository->save($place);

        return $this->redirectToRoute('app_admin_content_destination_show', ['id' => $place->getDestination()->getId()]);
    }

    /**
     * @return array{0: ?Destination, 1: list<string>}
     */
    private function handleDestinationForm(?Destination $existing, Request $request): array
    {
        $errors = [];

        if (!$request->isMethod('POST')) {
            return [null, $errors];
        }

        $this->assertCsrfTokenValid('content_destination', (string) $request->request->get('_token', ''));

        $slug = trim((string) $request->request->get('slug', ''));
        $name = trim((string) $request->request->get('name', ''));
        $country = trim((string) $request->request->get('country', ''));
        $tagline = trim((string) $request->request->get('tagline', ''));
        $description = trim((string) $request->request->get('description', ''));
        $bestSeason = trim((string) $request->request->get('bestSeason', ''));
        $stayDays = (int) $request->request->get('recommendedStayDays', '0');
        $published = $request->request->get('published') !== null;
        $sourceName = trim((string) $request->request->get('sourceName', ''));
        $sourceUrl = trim((string) $request->request->get('sourceUrl', ''));
        $license = trim((string) $request->request->get('license', ''));

        if (!preg_match('/^[a-z0-9-]{2,100}$/', $slug)) {
            $errors[] = 'Slug ist ungueltig (2-100 Zeichen, kleinbuchstaben, Zahlen, Bindestriche).';
        }

        foreach ([['Name', $name, 120], ['Land', $country, 80], ['Schlagzeile', $tagline, 200], ['Beschreibung', $description, 5000], ['Beste Reisezeit', $bestSeason, 120]] as [$label, $value, $max]) {
            if (mb_strlen($value) < 3 || mb_strlen($value) > $max) {
                $errors[] = sprintf('%s ist erforderlich (3-%d Zeichen).', $label, $max);
            }
        }

        if ($stayDays < 1 || $stayDays > 30) {
            $errors[] = 'Empfohlene Aufenthaltsdauer muss zwischen 1 und 30 Tagen liegen.';
        }

        if ($sourceUrl !== '' && !preg_match('~^https://\S+$~', $sourceUrl)) {
            $errors[] = 'Quell-URL muss eine HTTPS-URL sein.';
        }

        $conflict = $this->destinationRepository->findOneBy(['slug' => $slug]);
        if ($existing === null && $conflict !== null) {
            $errors[] = 'Slug ist bereits vergeben.';
        } elseif ($existing !== null && $conflict !== null && $conflict->getId() !== $existing->getId()) {
            $errors[] = 'Slug ist bereits vergeben.';
        }

        if ($errors !== []) {
            return [null, $errors];
        }

        $destination = $existing ?? new Destination($slug, $name, $country, $tagline, $description, $bestSeason, $stayDays);
        $destination->setName($name);
        $destination->setCountry($country);
        $destination->setTagline($tagline);
        $destination->setDescription($description);
        $destination->setBestSeason($bestSeason);
        $destination->setRecommendedStayDays($stayDays);
        $destination->setPublished($published);
        $destination->setProvenance(
            $sourceName !== '' ? $sourceName : null,
            $sourceUrl !== '' ? $sourceUrl : null,
            $license !== '' ? $license : null,
            new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
        );

        $this->destinationRepository->save($destination);

        return [$destination, []];
    }

    /**
     * @return array{0: ?Place, 1: list<string>}
     */
    private function handlePlaceForm(Destination $destination, ?Place $existing, Request $request): array
    {
        $errors = [];

        if (!$request->isMethod('POST')) {
            return [null, $errors];
        }

        $this->assertCsrfTokenValid('content_place', (string) $request->request->get('_token', ''));

        $slug = trim((string) $request->request->get('slug', ''));
        $name = trim((string) $request->request->get('name', ''));
        $category = (string) $request->request->get('category', '');
        $description = trim((string) $request->request->get('description', ''));
        $latitude = (float) $request->request->get('latitude', '0');
        $longitude = (float) $request->request->get('longitude', '0');
        $visitDuration = $request->request->get('visitDurationMinutes', '');
        $priceLevel = trim((string) $request->request->get('priceLevel', ''));
        $published = $request->request->get('published') !== null;
        $sourceName = trim((string) $request->request->get('sourceName', ''));
        $sourceUrl = trim((string) $request->request->get('sourceUrl', ''));
        $license = trim((string) $request->request->get('license', ''));

        if (!preg_match('/^[a-z0-9-]{2,120}$/', $slug)) {
            $errors[] = 'Slug ist ungueltig (2-120 Zeichen, kleinbuchstaben, Zahlen, Bindestriche).';
        }

        if (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
            $errors[] = 'Name ist erforderlich (3-150 Zeichen).';
        }

        if (!in_array($category, self::PLACE_CATEGORIES, true)) {
            $errors[] = 'Kategorie ist ungueltig.';
        }

        if (mb_strlen($description) < 10 || mb_strlen($description) > 5000) {
            $errors[] = 'Beschreibung ist erforderlich (10-5000 Zeichen).';
        }

        if ($latitude === 0.0 && $longitude === 0.0) {
            $errors[] = 'Koordinaten sind erforderlich.';
        }

        if ($visitDuration !== '' && (!ctype_digit((string) $visitDuration) || (int) $visitDuration < 5 || (int) $visitDuration > 1440)) {
            $errors[] = 'Besuchsdauer muss zwischen 5 und 1440 Minuten liegen.';
        }

        if ($priceLevel !== '' && !in_array($priceLevel, ['free', 'low', 'medium', 'high'], true)) {
            $errors[] = 'Preisniveau ist ungueltig (free, low, medium, high).';
        }

        if ($sourceUrl !== '' && !preg_match('~^https://\S+$~', $sourceUrl)) {
            $errors[] = 'Quell-URL muss eine HTTPS-URL sein.';
        }

        $conflict = $this->placeRepository->findOneBy(['slug' => $slug]);
        if ($existing === null && $conflict !== null) {
            $errors[] = 'Slug ist bereits vergeben.';
        } elseif ($existing !== null && $conflict !== null && $conflict->getId() !== $existing->getId()) {
            $errors[] = 'Slug ist bereits vergeben.';
        }

        if ($errors !== []) {
            return [null, $errors];
        }

        $place = $existing ?? new Place($destination, $slug, $name, $category, $description, $latitude, $longitude);

        try {
            $place->setCoordinates($latitude, $longitude);
        } catch (\InvalidArgumentException) {
            return [null, ['Koordinaten sind ungueltig.']];
        }

        $place->setName($name);
        $place->setCategory($category);
        $place->setDescription($description);
        $place->setVisitDurationMinutes($visitDuration !== '' ? (int) $visitDuration : null);
        $place->setPriceLevel($priceLevel !== '' ? $priceLevel : null);
        $place->setPublished($published);
        $place->setProvenance(
            $sourceName !== '' ? $sourceName : null,
            $sourceUrl !== '' ? $sourceUrl : null,
            $license !== '' ? $license : null,
            new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
        );

        $this->placeRepository->save($place);

        return [$place, []];
    }
}
