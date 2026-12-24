<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ExpenseType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseTypeController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $type = ExpenseType::query()->create(['name' => $this->name($request)]);
        ActivityLog::record('expense_type.create', $type->name);

        return $this->done('Expense type added.');
    }

    public function update(Request $request, ExpenseType $expenseType): RedirectResponse
    {
        $before = $expenseType->name;
        $expenseType->rename($this->name($request, $expenseType));
        ActivityLog::record('expense_type.rename', $expenseType->name, ['from' => $before]);

        return $this->done('Expense type renamed.');
    }

    public function destroy(ExpenseType $expenseType): RedirectResponse
    {
        $expenseType->delete();
        ActivityLog::record('expense_type.delete', $expenseType->name);

        return $this->done('Expense type removed. Old expenses keep it.');
    }

    private function name(Request $request, ?ExpenseType $current = null): string
    {
        return $request->validate(
            ['type_name' => ['required', 'string', 'max:40', Rule::unique('expense_types', 'name')->ignore($current)]],
            ['type_name.unique' => 'That expense type is already on the list.'],
            ['type_name' => 'type name'],
        )['type_name'];
    }

    /** Back to the same day, with the list still open. */
    private function done(string $message): RedirectResponse
    {
        return back()->with('success', $message)->with('types_open', true);
    }
}
