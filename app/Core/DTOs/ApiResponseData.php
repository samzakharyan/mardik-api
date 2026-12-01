<?php

declare(strict_types=1);

namespace App\Core\DTOs;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The single response envelope used by every API endpoint.
 *
 * @implements Arrayable<string, bool|string|JsonResource|array<string, int|list<string>>|null>
 */
final readonly class ApiResponseData implements Arrayable
{
    /**
     * @param  array<string, list<string>>|null  $errors
     */
    public function __construct(
        public bool $success,
        public string $message,
        public ?JsonResource $data = null,
        public ?array $errors = null,
        public ?PaginationMetaData $meta = null,
    ) {}

    /**
     * @return array{
     *     success: bool,
     *     message: string,
     *     data: JsonResource|null,
     *     errors: array<string, list<string>>|null,
     *     meta: array{current_page: int, per_page: int, total: int, last_page: int}|null
     * }
     */
    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'message' => $this->message,
            'data' => $this->data,
            'errors' => $this->errors,
            'meta' => $this->meta?->toArray(),
        ];
    }
}
