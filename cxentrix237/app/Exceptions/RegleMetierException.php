<?php

namespace App\Exceptions;

use DomainException;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Opération refusée par une règle de gestion (évaluation figée, transition impossible…).
 * Rendue en 409 avec un message en français et, au besoin, la liste des points bloquants.
 */
class RegleMetierException extends DomainException implements ShouldntReport
{
    /**
     * @param  list<string>  $details
     */
    public function __construct(string $message, public readonly array $details = [])
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json(array_filter([
            'message' => $this->getMessage(),
            'details' => $this->details,
        ]), Response::HTTP_CONFLICT);
    }
}
