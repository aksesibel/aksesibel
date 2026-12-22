<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;

trait DeletesReferencedResources
{
    protected function deleteReferencedResource(
        Model $resource,
        callable $isReferenced,
        string $inUseMessage,
    ): ?RedirectResponse {
        if ($isReferenced()) {
            return back()->with('error', $inUseMessage);
        }

        try {
            $resource->delete();
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1451
                && ! str_contains($exception->getMessage(), 'FOREIGN KEY constraint failed')) {
                throw $exception;
            }

            return back()->with('error', $inUseMessage);
        }

        return null;
    }
}
