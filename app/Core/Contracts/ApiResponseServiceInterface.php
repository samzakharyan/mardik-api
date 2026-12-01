<?php

declare(strict_types=1);

namespace App\Core\Contracts;

use App\Core\Enums\ResponseMessage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Symfony\Component\HttpFoundation\Response;

interface ApiResponseServiceInterface
{
    public function success(
        ?JsonResource $data = null,
        ResponseMessage $message = ResponseMessage::Success,
        int $status = Response::HTTP_OK,
    ): JsonResponse;

    public function created(
        ?JsonResource $data = null,
        ResponseMessage $message = ResponseMessage::Created,
    ): JsonResponse;

    /**
     * @param  LengthAwarePaginator<array-key, object|array<array-key, scalar|null>>  $paginator
     * @param  class-string<JsonResource>  $resourceClass
     */
    public function paginated(
        LengthAwarePaginator $paginator,
        string $resourceClass,
        ResponseMessage $message = ResponseMessage::Success,
    ): JsonResponse;

    /**
     * @param  array<string, list<string>>|null  $errors
     */
    public function error(
        ResponseMessage $message,
        int $status,
        ?array $errors = null,
    ): JsonResponse;
}
