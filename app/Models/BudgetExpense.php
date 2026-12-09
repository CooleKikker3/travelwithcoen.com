<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** An expense from the private budget tracker in the Android app (never shown on the website). */
#[Fillable(['uuid', 'date', 'amount', 'note'])]
class BudgetExpense extends Model
{
    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'decimal:2'];
    }
}
