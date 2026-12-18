<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class BookingConflictException extends Exception
{
    public function __construct(string $message = 'هذا الوقت محجوز بالفعل لدى مقدم الخدمة، اختر وقتاً آخر.')
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'errors' => ['starts_at' => [$this->getMessage()]],
        ], 409);
    }
}
