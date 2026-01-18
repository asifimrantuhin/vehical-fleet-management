<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ErrorResource extends JsonResource
{
    protected $statusCode;
    protected $message;

    public function __construct($resource, $statusCode = 400, $message = 'An error occurred')
    {
        parent::__construct($resource);
        $this->statusCode = $statusCode;
        $this->message = $message;
    }

    public function toArray(Request $request): array
    {
        return [
            'success' => false,
            'message' => $this->message,
            'errors' => $this->resource,
            'status_code' => $this->statusCode,
        ];
    }

    public function withResponse(Request $request, $response): void
    {
        $response->setStatusCode($this->statusCode);
    }

    public static function make($errors, $statusCode = 400, $message = 'Validation failed'): static
    {
        return new static($errors, $statusCode, $message);
    }
}

