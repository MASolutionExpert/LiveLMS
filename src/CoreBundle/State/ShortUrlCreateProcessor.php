<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use InvalidArgumentException;
use LiveLMS\CoreBundle\ApiResource\ShortUrl\ShortUrlItem;
use LiveLMS\CoreBundle\ApiResource\ShortUrl\ShortUrlWriteInput;
use LiveLMS\CoreBundle\Service\ShortUrlService;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

use const DATE_ATOM;

/** @implements ProcessorInterface<ShortUrlWriteInput, ShortUrlItem> */
final readonly class ShortUrlCreateProcessor implements ProcessorInterface
{
    public function __construct(
        private ShortUrlService $service
    ) {}

    public function process($data, Operation $operation, array $uriVariables = [], array $context = []): ShortUrlItem
    {
        if (!$data instanceof ShortUrlWriteInput) {
            throw new BadRequestHttpException('Invalid short URL input.');
        }

        try {
            $created = $this->service->create($data->url, $data->expiresInSeconds);
        } catch (InvalidArgumentException $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }

        $item = new ShortUrlItem();
        $item->code = $created['link']->getCode();
        $item->shortUrl = $created['url'];
        $item->createdAt = $created['link']->getCreatedAt()->format(DATE_ATOM);
        $item->expiresAt = $created['link']->getExpiresAt()?->format(DATE_ATOM);

        return $item;
    }
}
