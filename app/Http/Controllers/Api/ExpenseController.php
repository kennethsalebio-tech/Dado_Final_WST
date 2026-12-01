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
use Knuckles\Scribe\Attributes\Group;

#[Group('Expenses', 'Record and review what an event has spent.')]
class ExpenseController extends Controller
{
    /**
     * List the expenses recorded for an event.
     */
    public function index(Event $event, SortQuery $sort): JsonResponse
    {
        $this->authorize('viewAny', [Expense::class, $event]);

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
        $this->authorize('create', [Expense::class, $event]);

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
        $this->authorize('update', [$expense, $event]);

        $expense->update($request->validated());
        $expense->load('user');

        return ApiResponse::success(new ExpenseResource($expense), 'Expense updated.');
    }

    /**
     * Remove an expense from the event.
     */
    public function destroy(Event $event, Expense $expense): JsonResponse
    {
        $this->authorize('delete', [$expense, $event]);

        $expense->delete();

        return ApiResponse::success(null, 'Expense deleted.');
    }

    /**
     * Show a single expense for an event.
     */
    public function show(Event $event, Expense $expense): JsonResponse
    {
        $this->authorize('view', [$expense, $event]);

        $expense->load('user');

        return ApiResponse::success(new ExpenseResource($expense), 'Expense retrieved.');
    }
}
