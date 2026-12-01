<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Queries\SortQuery;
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
    public function index(Event $event, SortQuery $sort): JsonResponse
    {
        $query = $event->expenses()->with('user');

        $sort->apply($query, [
            'category',
            'description',
            'amount',
            'incurred_on',
            'created_at',
        ], ['incurred_on' => 'desc']);

        $expenses = $query->paginate(30);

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
