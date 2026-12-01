<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Queries\SortQuery;
use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Http\Responses\ApiResponse;
use App\Models\Event;
use App\Models\Expense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
     * Record an expense for the event.
     */
    public function store(StoreExpenseRequest $request, Event $event): JsonResponse
    {
        $this->ensureOwnedBy($event, $request);

        $expense = $event->expenses()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        $expense->load('user');

        return ApiResponse::success(new ExpenseResource($expense), 'Expense recorded.', 201);
    }

    /**
     * Replace an expense's mutable fields.
     */
    public function update(UpdateExpenseRequest $request, Event $event, Expense $expense): JsonResponse
    {
        $this->ensureOwnedBy($event, $request);

        $expense->update($request->validated());
        $expense->load('user');

        return ApiResponse::success(new ExpenseResource($expense), 'Expense updated.');
    }

    /**
     * Remove an expense from the event.
     */
    public function destroy(Request $request, Event $event, Expense $expense): JsonResponse
    {
        $this->ensureOwnedBy($event, $request);

        $expense->delete();

        return ApiResponse::success(null, 'Expense deleted.');
    }

    /**
     * Show a single expense for an event.
     */
    public function show(Event $event, Expense $expense): JsonResponse
    {
        $expense->load('user');

        return ApiResponse::success(new ExpenseResource($expense), 'Expense retrieved.');
    }

    private function ensureOwnedBy(Event $event, Request $request): void
    {
        abort_unless($event->user_id === $request->user()->id, 403);
    }
}
