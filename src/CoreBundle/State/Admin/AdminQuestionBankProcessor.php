<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\State\Admin;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use LiveLMS\CoreBundle\ApiResource\Admin\AdminQuestionBank;
use LiveLMS\CoreBundle\Service\Admin\AdminQuestionBankManager;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * @implements ProcessorInterface<AdminQuestionBank, AdminQuestionBank>
 */
final readonly class AdminQuestionBankProcessor implements ProcessorInterface
{
    public function __construct(
        private AdminQuestionBankManager $manager,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): AdminQuestionBank
    {
        if (!$data instanceof AdminQuestionBank) {
            throw new BadRequestHttpException('Invalid question bank action payload.');
        }

        if ('delete' !== $data->action) {
            throw new BadRequestHttpException('Unsupported question bank action.');
        }

        $questionId = (int) ($data->questionId ?? 0);
        $this->manager->deleteQuestion($questionId);

        $response = new AdminQuestionBank();
        $response->success = true;
        $response->message = 'Deleted';
        $response->questionId = $questionId;

        return $response;
    }
}
