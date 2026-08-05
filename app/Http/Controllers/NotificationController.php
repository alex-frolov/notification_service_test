<?php

namespace App\Http\Controllers;

use App\Enums\Channel;
use App\Enums\Status;
use App\Http\Requests\BatchNotificationRequest;
use App\UseCases\Notification\GetJobStatusUseCase;
use App\UseCases\Notification\GetSubscriberNotificationsUseCase;
use App\UseCases\Notification\SendBatchNotificationUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Notification Service API'
)]
#[OA\Server(
    url: 'http://localhost/api',
    description: 'Local Development Server'
)]
class NotificationController extends Controller
{
    public function __construct(
        private readonly SendBatchNotificationUseCase $sendBatchNotification,
        private readonly GetSubscriberNotificationsUseCase $getSubscriberNotifications,
        private readonly GetJobStatusUseCase $getJobStatus,
    ) {}

    #[OA\Post(
        path: '/v1/notifications/batch',
        summary: 'Отправка пакетных уведомлений',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'recipients', description: 'ID подписчиков ', type: 'array', items: new OA\Items(type: 'integer')),
                    new OA\Property(property: 'channel', description: 'Какой канал использовать для отправки уведомления', type: 'string', enum: Channel::class),
                    new OA\Property(property: 'message', description: 'Текст сообщения', type: 'string'),
                    new OA\Property(property: 'priority', description: 'Приоритет уведомления (1-10), по умолчанию 2, 10 - для неотложных)', type: 'integer', nullable: true),
                    new OA\Property(property: 'transactional', description: 'Флаг транзакционности (если true, приоритет будет 10 независимо от указанного)', type: 'boolean', nullable: true),
                ]
            )
        ),
        tags: ['Notifications'],
        responses: [
            new OA\Response(
                response: 202,
                description: 'Accepted',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'jobId', description: 'ID первой задачи в очереди, если была успешно поставлена', type: 'integer', nullable: true),
                        new OA\Property(property: 'enqueued', description: 'Количество поставленных в очередь уведомлений', type: 'integer'),
                    ]
                )
            ),
        ]
    )]
    public function batch(BatchNotificationRequest $request): JsonResponse
    {
        $result = $this->sendBatchNotification->execute($request->validated());

        return response()->json([
            'jobId' => $result['jobIds'][0] ?? null,
            'enqueued' => $result['enqueued'],
        ], 202);
    }

    #[OA\Get(
        path: '/v1/notifications/{subscriber_id}',
        summary: 'Получить уведомления подписчика',
        tags: ['Notifications'],
        parameters: [
            new OA\Parameter(
                name: 'subscriber_id',
                description: 'ID подписчика',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
            new OA\Parameter(
                name: 'page',
                description: 'Номер страницы для пагинации',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 1)
            ),
            new OA\Parameter(
                name: 'per_page',
                description: 'Количество уведомлений на странице для пагинации',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 15)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Success',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'subscriberId', description: 'ID подписчика', type: 'integer'),
                        new OA\Property(
                            property: 'notifications',
                            type: 'array',
                            items: new OA\Items(
                                properties: [
                                    new OA\Property(property: 'id', description: 'ID уведомления', type: 'integer'),
                                    new OA\Property(property: 'channel', description: 'Канал уведомления', type: 'string', enum: Channel::class),
                                    new OA\Property(property: 'message', description: 'Текст сообщения', type: 'string'),
                                    new OA\Property(property: 'recipient_id', description: 'ID получателя', type: 'integer'),
                                    new OA\Property(property: 'status', description: 'Статус уведомления', type: 'string', enum: Status::class),
                                    new OA\Property(property: 'priority', description: 'Приоритет уведомления', type: 'integer'),
                                    new OA\Property(property: 'created_at', description: 'Дата создания', type: 'string', format: 'date-time'),
                                    new OA\Property(property: 'updated_at', description: 'Дата обновления', type: 'string', format: 'date-time'),
                                ],
                                type: 'object'
                            )
                        ),
                        new OA\Property(property: 'current_page', description: 'Номер текущей страницы', type: 'integer'),
                        new OA\Property(property: 'per_page', description: 'Количество уведомлений на странице', type: 'integer'),
                        new OA\Property(property: 'total', description: 'Общее количество уведомлений', type: 'integer'),
                    ]

                )
            ),
        ]
    )]
    public function subscriberNotifications(int $subscriber_id, Request $request): JsonResponse
    {
        $page = (int) $request->query('page', 1);
        $perPage = (int) $request->query('per_page', 15);

        $result = $this->getSubscriberNotifications->execute($subscriber_id, $page, $perPage);

        return response()->json($result);
    }

    #[OA\Get(
        path: '/v1/jobs/{job_id}',
        summary: 'Получить статус задачи',
        tags: ['Jobs'],
        parameters: [
            new OA\Parameter(
                name: 'job_id',
                description: 'ID задачи в очереди',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Статус задачи',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'jobId', description: 'ID задачи в очереди', type: 'integer'),
                        new OA\Property(property: 'status', description: 'Статус задачи', type: 'string', enum: Status::class),
                    ]
                )

            ),
            new OA\Response(
                response: 404,
                description: 'Job not found',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', description: 'Задача не найдена', type: 'string'),
                    ]
                )
            ),
        ]
    )]
    public function jobStatus(int $job_id): JsonResponse
    {
        $result = $this->getJobStatus->execute($job_id);

        if ($result === null) {
            return response()->json(['message' => 'Job not found'], 404);
        }

        return response()->json($result);
    }
}
