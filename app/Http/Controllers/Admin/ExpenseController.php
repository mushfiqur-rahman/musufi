<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\ExpenseType;
use App\Services\Reports;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Expenses one day at a time, with that day's total and the totals of its month. */
class ExpenseController extends Controller
{
    public function index(Request $request, Reports $reports): View
    {
        $filters = $request->validate([
            'day' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'edit' => ['nullable', 'integer'],
        ]);
        $editing = isset($filters['edit']) ? Expense::query()->findOrFail($filters['edit']) : null;
        $day = CarbonImmutable::parse($editing?->spent_on ?? $filters['day'] ?? 'today')->startOfDay();
        $expenses = Expense::query()->onDay($day)->with('user:id,name')->orderBy('id')->get();

        return view('admin.expenses', [
            'day' => $day,
            'expenses' => $expenses,
            'byCategory' => $expenses->groupBy('category')->map->sum('amount')->sortDesc(),
            'month' => $reports->expensesPerDay($day->startOfMonth(), $day->endOfMonth()),
            'editing' => $editing,
            'types' => ExpenseType::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        (new Expense($data))->forceFill(['user_id' => $request->user()->id])->save();
        ActivityLog::record('expense.create', $data['category'], ['day' => $data['spent_on'], 'amount' => (int) $data['amount']]);

        return $this->toDay($data['spent_on'], 'Expense added.');
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $data = $this->validated($request, $expense);
        $before = $expense->amount;
        $expense->update($data);
        ActivityLog::record('expense.update', $data['category'], ['day' => $data['spent_on'], 'from' => $before, 'to' => (int) $data['amount']]);

        return $this->toDay($data['spent_on'], 'Expense saved.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();
        $day = $expense->spent_on->toDateString();
        ActivityLog::record('expense.delete', $expense->category, ['day' => $day, 'amount' => $expense->amount]);

        return $this->toDay($day, 'Expense deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Expense $current = null): array
    {
        // An expense may keep a type that was since removed from the list.
        $types = ExpenseType::query()->pluck('name')->push($current?->category)->filter();

        return $request->validate([
            'spent_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'category' => ['required', 'string', Rule::in($types)],
            'amount' => ['required', 'integer', 'min:1', 'max:10000000'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
    }

    private function toDay(string $day, string $message): RedirectResponse
    {
        return redirect()->route('admin.expenses.index', ['day' => $day])->with('success', $message);
    }
}
