<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * A choice in the "For" list of the expense form. Expenses keep the name itself,
 * so removing a type never changes or hides what was already written down.
 */
class ExpenseType extends Model
{
    protected $fillable = ['name'];

    /** Renames the type on old expenses too, so its totals stay together. */
    public function rename(string $name): void
    {
        DB::transaction(function () use ($name) {
            Expense::query()->where('category', $this->name)->update(['category' => $name]);
            $this->update(['name' => $name]);
        });
    }
}
