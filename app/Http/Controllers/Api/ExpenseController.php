<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExpenseResource;
use App\Http\Responses\ApiResponse;
use App\Models\Event;
use App\Models\Expense;
use Illuminate\Http\JsonResponse;

class ExpenseController extends Controller
{
    /**
     * List the expenses recorded for an event.
     */
    public function index(Event $event): JsonResponse
    {
        $expenses = $event->expenses()
            ->with('user')
            ->orderByDesc('incurred_on')
            ->paginate(30);

        return ApiResponse::paginated(
            $expenses,
            ExpenseResource::collection($expenses->getCollection()),
            'Expenses retrieved.',
        );
    }

    /**
     * Show a single expense for an event.
     */
    public function show(Event $event, Expense $expense): JsonResponse
    {
        $expense->load('user');

        return ApiResponse::success(new ExpenseResource($expense), 'Expense retrieved.');
    }
}
