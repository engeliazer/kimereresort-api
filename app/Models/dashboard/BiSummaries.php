<?php

namespace App\Models\dashboard;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BiSummaries extends Model
{
    use HasFactory;

    public mixed $name;
    public mixed $description;
    public mixed $created_by;
    public mixed $updated_by;

    protected $fillable = ['name', 'description', 'created_by', 'updated_by'];
    protected $primaryKey = 'id';

    public static function getTotalExpenses($from_date, $to_date, $storeId): Collection
    {
        return DB::table('utility_details')
            ->join('utilities', 'utility_details.utility_id', '=', 'utilities.id')
            ->join('utility_types', 'utility_types.id', '=', 'utilities.utility_id')
            ->where('utilities.status', '=', 'APPROVED')
            ->whereBetween(DB::raw('DATE_FORMAT(utility_details.expense_date, "%Y-%m-%d")'), [$from_date, $to_date])
            ->select('utility_types.name as category', DB::raw('ROUND(COALESCE(SUM(utility_details.amount), 0), 2) as amount'))
            ->groupBy('utility_types.name')
            ->get();
    }

    public static function getTotalProfit($from_date, $to_date, $storeId)
    {
        return DB::table('vw_sales_by_category')
//            ->where('store_id', $storeId)
            ->select(DB::raw('sum(profit) as profit'))
            ->where(function ($query) use ($from_date, $to_date) {
                $query->whereBetween(DB::raw('DATE(created_at)'), [$from_date, $to_date])->orWhereNull('created_at');
            })->value(DB::raw('sum(profit) as profit'));
    }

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
