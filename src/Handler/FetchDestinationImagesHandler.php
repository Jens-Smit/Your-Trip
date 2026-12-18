<?php

declare(strict_types=1);

namespace App\Handler;

use App\Message\FetchDestinationImagesMessage;
use App\Repository\DestinationRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class FetchDestinationImagesHandler
{
    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly \App\Media\DestinationImageService $imageService,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(FetchDestinationImagesMessage $message): void
    {
        /** @var \App\Entity\Destination|null $destination */
        $destination = $this->destinationRepository->find($message->destinationId);
        if ($destination === null) {
            $this->logger->info('FetchDestinationImagesMessage for unknown destination.', ['destinationId' => $message->destinationId]);

            return;
        }

        $this->imageService->decorate([$destination]);
    }
}
