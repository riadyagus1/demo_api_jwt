<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Resources\StockTransactionResource;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Traits\ApiResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    use ApiResponder;

    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        $totalItemTypes = Item::count();
        $totalPhysicalStock = (int) Item::sum('current_stock');

        $approvedInMonth = StockTransaction::query()
            ->approved()
            ->where('type', TransactionType::In)
            ->whereBetween('transaction_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->sum('quantity');

        $approvedOutMonth = StockTransaction::query()
            ->approved()
            ->where('type', TransactionType::Out)
            ->whereBetween('transaction_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->sum('quantity');

        $recentActivities = StockTransaction::query()
            ->with(['item.category', 'supplier', 'creator', 'approver'])
            ->latest('id')
            ->limit(10)
            ->get();

        $data = [
            'cards' => [
                'total_item_types' => $totalItemTypes,
                'total_physical_stock' => $totalPhysicalStock,
                'total_in_this_month' => (int) $approvedInMonth,
                'total_out_this_month' => (int) $approvedOutMonth,
                'month' => $startOfMonth->isoFormat('MMMM YYYY'),
            ],
            'recent_activities' => StockTransactionResource::collection($recentActivities),
        ];

        if ($user->isAdmin()) {
            $pending = StockTransaction::query()
                ->with(['item.category', 'supplier', 'creator'])
                ->where('status', TransactionStatus::Pending)
                ->latest('id')
                ->limit(20)
                ->get();

            $data['pending_queue'] = [
                'total' => StockTransaction::query()->where('status', TransactionStatus::Pending)->count(),
                'items' => StockTransactionResource::collection($pending),
            ];
        }

        return $this->successResponse($data, 'Ringkasan dashboard.');
    }
}
