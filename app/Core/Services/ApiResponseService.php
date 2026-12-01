<?php

declare(strict_types=1);

namespace App\Core\Services;

use App\Core\Contracts\ApiResponseServiceInterface;
use App\Core\DTOs\ApiResponseData;
use App\Core\DTOs\PaginationMetaData;
use App\Core\Enums\ResponseMessage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Symfony\Component\HttpFoundation\Response;

final readonly class ApiResponseService implements ApiResponseServiceInterface
{
    public function __construct(
        private ResponseFactory $responseFactory,
        private Translator $translator,
    ) {}

    public function success(
        ?JsonResource $data = null,
        ResponseMessage $message = ResponseMessage::Success,
        int $status = Response::HTTP_OK,
    ): JsonResponse {
        return $this->send(
            new ApiResponseData(
                success: true,
                message: $this->translate($message),
                data: $data,
            ),
            $status,
        );
    }

    public function created(
        ?JsonResource $data = null,
        ResponseMessage $message = ResponseMessage::Created,
    ): JsonResponse {
        return $this->success($data, $message, Response::HTTP_CREATED);
    }

    public function paginated(
        LengthAwarePaginator $paginator,
        string $resourceClass,
        ResponseMessage $message = ResponseMessage::Success,
    ): JsonResponse {
        return $this->send(
            new ApiResponseData(
                success: true,
                message: $this->translate($message),
                data: $resourceClass::collection($paginator->items()),
                meta: PaginationMetaData::fromPaginator($paginator),
            ),
            Response::HTTP_OK,
        );
    }

    public function error(
        ResponseMessage $message,
        int $status,
        ?array $errors = null,
    ): JsonResponse {
        return $this->send(
            new ApiResponseData(
                success: false,
                message: $this->translate($message),
                errors: $errors,
            ),
            $status,
        );
    }

    private function send(ApiResponseData $payload, int $status): JsonResponse
    {
        return $this->responseFactory->json($payload->toArray(), $status);
    }

    private function translate(ResponseMessage $message): string
    {
        $key = $message->translationKey();
        $translated = $this->translator->get($key);

        return is_string($translated) ? $translated : $key;
    }
}
