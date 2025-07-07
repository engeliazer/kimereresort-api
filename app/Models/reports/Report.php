<?php

namespace App\Models\reports;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    use HasFactory;

    public static function calculateNumericColumnTotals($report): array
    {
        $numericColumnTotals = [];

        foreach ($report as $row) {
            foreach ($row as $columnName => $columnValue) {
                if (str_contains(strtolower($columnName), 'amount') && is_numeric($columnValue)) {
                    $numericColumnTotals[$columnName] = $numericColumnTotals[$columnName] ?? 0;
                    $numericColumnTotals[$columnName] += (float)$columnValue;
                }
            }
        }

        return $numericColumnTotals;
    }
}
