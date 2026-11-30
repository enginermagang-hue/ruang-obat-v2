<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Basis controller API /api/v1: envelope sukses dan format paginasi seragam.
 * Error validasi otomatis Laravel: {message, errors}.
 */
abstract class ApiController extends Controller
{
    use AuthorizesRequests;

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<int, string>  $sortable
     * @return Builder<TModel>
     */
    protected function applySort(Builder $query, Request $request, array $sortable = ['id'], string $default = 'id'): Builder
    {
        $sort = (string) $request->query('sort', $default);
        $column = in_array($sort, $sortable, true) ? $sort : $default;
        $direction = strtolower((string) $request->query('direction', 'asc')) === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($column, $direction);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function ok(array $data, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function created(array $data): JsonResponse
    {
        return $this->ok($data, 201);
    }

    /**
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     */
    protected function paginated(LengthAwarePaginator $paginator): JsonResponse
    {
        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    protected function perPage(Request $request, int $default = 20, int $max = 100): int
    {
        $perPage = (int) $request->query('per_page', (string) $default);

        return max(1, min($perPage, $max));
    }
}
