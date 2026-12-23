<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Activity;
use App\Entity\User;
use App\Form\ActivityCommentType;
use App\Geo\DestinationResolver;
use App\Message\ModerateActivityCommentMessage;
use App\Repository\ActivityCommentRepository;
use App\Repository\ActivityLikeRepository;
use App\Repository\ActivityRepository;
use App\Repository\DestinationRepository;
use App\Service\Map\ActivityMapService;
use App\Service\Social\ActivityCommentService;
use App\Service\Social\CommentRateLimitExceededException;
use App\Service\Social\LikeService;
use App\Tourism\ActivityCategories;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ActivityController extends AbstractController
{
    public function __construct(
        private readonly ActivityRepository $activityRepository,
        private readonly DestinationRepository $destinationRepository,
        private readonly DestinationResolver $destinationResolver,
        private readonly ActivityLikeRepository $activityLikeRepository,
        private readonly ActivityCommentRepository $activityCommentRepository,
        private readonly ActivityMapService $activityMapService,
        private readonly LikeService $likeService,
        private readonly ActivityCommentService $commentService,
        private readonly FormFactoryInterface $formFactory,
        private readonly ValidatorInterface $validator,
        private readonly MessageBusInterface $messageBus,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/activities', name: 'app_activity_index', methods: ['GET'])]
    public function index(Request $request, #[CurrentUser] ?User $user): Response
    {
        $query = trim((string) $request->query->get('q', ''));
        $destinationSlug = trim((string) $request->query->get('destination', ''));
        $category = trim((string) $request->query->get('category', ''));

        if ($category !== '' && !ActivityCategories::isValid($category)) {
            $category = '';
        }

        $destination = null;
        $enrichmentTriggered = false;
        if ($destinationSlug !== '') {
            $destination = $this->destinationRepository->findOneBySlug($destinationSlug);
            if ($destination === null) {
                throw new NotFoundHttpException('Destination nicht gefunden.');
            }

            $this->destinationResolver->ensureEnrichment($destination);
            $enrichmentTriggered = true;
        } elseif ($query !== '') {
            $queryDestination = $this->destinationRepository->findOneByName($query);
            if ($queryDestination !== null) {
                $this->destinationResolver->ensureEnrichment($queryDestination);
                $enrichmentTriggered = true;
            }
        }

        $activities = $this->activityRepository->search($query, $destination, $category !== '' ? $category : null);

        return $this->render('activity/index.html.twig', [
            'activities' => $activities,
            'activitiesByCategory' => $this->groupedByCategory($activities),
            'likedActivityIds' => $user !== null ? $this->activityLikeRepository->findLikedActivityIds($user, $activities) : [],
            'mapMarkers' => $this->activityMapService->buildMarkers($activities, $user),
            'query' => $query,
            'destinationSlug' => $destinationSlug,
            'category' => $category,
            'enrichmentTriggered' => $enrichmentTriggered,
            'destinations' => $this->destinationRepository->findPublished(),
            'categoryLabels' => ActivityCategories::labels(),
            'usedCategories' => $this->activityRepository->findUsedCategories($destination),
        ]);
    }

    #[Route('/activities/{id}', name: 'app_activity_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, #[CurrentUser] ?User $user): Response
    {
        $activity = $this->activityRepository->find($id);
        if ($activity === null || !$activity->isPublished() || !$activity->getDestination()->isPublished()) {
            throw new NotFoundHttpException('Aktivität nicht gefunden.');
        }

        return $this->render('activity/show.html.twig', [
            'activity' => $activity,
            'categoryLabels' => ActivityCategories::labels(),
            'liked' => $user !== null && $this->activityLikeRepository->findOneByActivityAndUser($activity, $user) !== null,
            'comments' => $this->commentService->visibleComments($activity, $user),
            'commentForm' => $this->formFactory->create(ActivityCommentType::class)->createView(),
        ]);
    }

    #[Route('/activities/{id}/like', name: 'app_activity_like', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function like(int $id, Request $request, #[CurrentUser] User $user): Response
    {
        $activity = $this->activityRepository->find($id);
        if ($activity === null) {
            throw new NotFoundHttpException('Aktivität nicht gefunden.');
        }

        $this->assertCsrfTokenValid('activity_like_' . $id, $request->request->getString('_token'));
        $liked = $this->likeService->toggleActivityLike($activity, $user);

        if ($request->headers->get('Accept') !== null && str_contains($request->headers->get('Accept'), 'application/json')) {
            return $this->json(['liked' => $liked, 'likeCount' => $activity->getLikeCount()]);
        }

        return $this->redirectToRoute('app_activity_show', ['id' => $id]);
    }

    #[Route('/activities/{id}/comments', name: 'app_activity_comment_create', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function createComment(int $id, Request $request, #[CurrentUser] User $user): Response
    {
        $activity = $this->activityRepository->find($id);
        if ($activity === null) {
            throw new NotFoundHttpException('Aktivität nicht gefunden.');
        }

        $this->assertCsrfTokenValid('activity_comment', $request->request->getString('_token'));

        $text = trim($request->request->getString('text'));
        $violations = $this->validator->validate($text, [
            new \Symfony\Component\Validator\Constraints\NotBlank(),
            new \Symfony\Component\Validator\Constraints\Length(max: 1000),
        ]);
        if (count($violations) > 0) {
            return $this->redirectToRoute('app_activity_show', ['id' => $id]);
        }

        try {
            $comment = $this->commentService->createComment($activity, $user, $text);
        } catch (CommentRateLimitExceededException) {
            return $this->redirectToRoute('app_activity_show', ['id' => $id]);
        }

        if ($comment->getId() !== null) {
            $this->messageBus->dispatch(new ModerateActivityCommentMessage($comment->getId()));
        }

        return $this->redirectToRoute('app_activity_show', ['id' => $id]);
    }

    #[Route('/comments/{id}/report', name: 'app_activity_comment_report', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function reportComment(int $id, Request $request, #[CurrentUser] User $user): Response
    {
        $comment = $this->activityCommentRepository->find($id);
        if ($comment === null) {
            throw new NotFoundHttpException('Kommentar nicht gefunden.');
        }

        $this->assertCsrfTokenValid('comment_report_' . $id, $request->request->getString('_token'));
        $this->commentService->reportComment($comment);
        $this->entityManager->flush();

        return $this->redirectToRoute('app_activity_show', ['id' => $comment->getActivity()->getId()]);
    }

    /**
     * @param list<Activity> $activities
     *
     * @return array<string, list<Activity>> category (in ActivityCategories order) => activities
     */
    private function groupedByCategory(array $activities): array
    {
        $grouped = [];
        foreach (ActivityCategories::all() as $category) {
            $grouped[$category] = [];
        }

        foreach ($activities as $activity) {
            if (isset($grouped[$activity->getCategory()])) {
                $grouped[$activity->getCategory()][] = $activity;
            }
        }

        return array_filter($grouped, static fn (array $entries): bool => $entries !== []);
    }
}
