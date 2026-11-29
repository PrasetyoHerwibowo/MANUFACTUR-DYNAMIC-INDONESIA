<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CustomOrder;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ServiceBooking;
use App\Models\WarrantyClaim;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function index(): View
    {
        try {
            $now = Carbon::now();
            $startMonth = $now->copy()->startOfMonth()->subMonths(5);

            $monthNames = [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
                9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
            ];

            $buckets = [];
            for ($i = 0; $i < 6; $i++) {
                $m = $startMonth->copy()->addMonths($i);
                $key = $m->format('Y-m');
                $buckets[$key] = [
                    'label' => $monthNames[(int) $m->format('n')] . ' ' . $m->format('Y'),
                    'revenue' => 0.0,
                    'orders' => 0,
                ];
            }

            $validOrders = Order::query()
                ->whereNotIn('status', [Order::STATUS_DIBATALKAN, Order::STATUS_GAGAL])
                ->where('created_at', '>=', $startMonth)
                ->get(['total_amount', 'status', 'created_at']);

            foreach ($validOrders as $order) {
                $key = $order->created_at?->format('Y-m');
                if ($key && isset($buckets[$key])) {
                    $buckets[$key]['revenue'] += (float) $order->total_amount;
                    $buckets[$key]['orders']++;
                }
            }

            $salesChart = [
                'labels' => array_values(array_map(fn ($b) => $b['label'], $buckets)),
                'revenues' => array_values(array_map(fn ($b) => round($b['revenue'], 0), $buckets)),
                'orders' => array_values(array_map(fn ($b) => $b['orders'], $buckets)),
            ];

            $currentKey = $now->format('Y-m');
            $salesSummary = [
                'total_revenue' => array_sum($salesChart['revenues']),
                'this_month_revenue' => $buckets[$currentKey]['revenue'] ?? 0,
                'total_orders' => array_sum($salesChart['orders']),
                'paid_orders' => $validOrders->where('status', Order::STATUS_LUNAS)->count(),
            ];

            /** Distribusi model mesin per jenis mesin untuk grafik donat. */
            $categoryChart = Cache::remember('admin_dashboard_category_chart', 300, function () {
                return Category::query()
                    ->withCount('machines')
                    ->orderByDesc('machines_count')
                    ->orderBy('name')
                    ->take(6)
                    ->get();
            });

            /** Notifikasi operasional layanan purna jual (live query tanpa cache) */
            $pendingServices = ServiceBooking::where('status', ServiceBooking::STATUS_MENUNGGU)->count();
            $pendingWarranties = WarrantyClaim::where('status', WarrantyClaim::STATUS_DALAM_PENINJAUAN)->count();

            return view('admin.dashboard', compact(
                'salesChart',
                'salesSummary',
                'categoryChart',
                'pendingServices',
                'pendingWarranties',
            ));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('DashboardController@index error: ' . $e->getMessage());

            $salesChart = ['labels' => [], 'revenues' => [], 'orders' => []];
            $salesSummary = [
                'total_revenue' => 0,
                'this_month_revenue' => 0,
                'total_orders' => 0,
                'paid_orders' => 0,
            ];
            $categoryChart = collect();
            $pendingServices = 0;
            $pendingWarranties = 0;

            return view('admin.dashboard', compact(
                'salesChart',
                'salesSummary',
                'categoryChart',
                'pendingServices',
                'pendingWarranties',
            ))->with('error', 'Gagal memuat sebagian ringkasan data dashboard.');
        }
    }

    /**
     * GET /admin/realtime-pulse
     * Snapshot ringan real-time untuk sinkronisasi otomatis dashboard admin tanpa refresh manual.
     */
    public function realtimePulse(): JsonResponse
    {
        $ordersAgg = Order::query()
            ->selectRaw('COUNT(*) as total, COALESCE(MAX(id), 0) as max_id, MAX(updated_at) as max_updated')
            ->first();
        $pendingOrders = Order::where('status', Order::STATUS_MENUNGGU_PEMBAYARAN)->count();

        $customAgg = CustomOrder::query()
            ->selectRaw('COUNT(*) as total, COALESCE(MAX(id), 0) as max_id, MAX(updated_at) as max_updated')
            ->first();
        $pendingCustom = CustomOrder::where('status', CustomOrder::STATUS_MENUNGGU_PENAWARAN)->count();

        $serviceAgg = ServiceBooking::query()
            ->selectRaw('COUNT(*) as total, COALESCE(MAX(id), 0) as max_id, MAX(updated_at) as max_updated')
            ->first();
        $pendingServices = ServiceBooking::where('status', ServiceBooking::STATUS_MENUNGGU)->count();

        $warrantyAgg = WarrantyClaim::query()
            ->selectRaw('COUNT(*) as total, COALESCE(MAX(id), 0) as max_id, MAX(updated_at) as max_updated')
            ->first();
        $pendingWarranties = WarrantyClaim::where('status', WarrantyClaim::STATUS_DALAM_PENINJAUAN)->count();

        $customerAgg = Customer::query()
            ->selectRaw('COUNT(*) as total, COALESCE(MAX(id), 0) as max_id, MAX(updated_at) as max_updated')
            ->first();

        $scheduleAgg = \App\Models\ServiceSchedule::query()
            ->selectRaw('COUNT(*) as total, MAX(updated_at) as max_updated')
            ->first();

        $state = [
            'orders' => [
                'total' => (int) ($ordersAgg->total ?? 0),
                'max_id' => (int) ($ordersAgg->max_id ?? 0),
                'max_updated' => (string) ($ordersAgg->max_updated ?? ''),
                'pending' => $pendingOrders,
            ],
            'custom_orders' => [
                'total' => (int) ($customAgg->total ?? 0),
                'max_id' => (int) ($customAgg->max_id ?? 0),
                'max_updated' => (string) ($customAgg->max_updated ?? ''),
                'pending' => $pendingCustom,
            ],
            'services' => [
                'total' => (int) ($serviceAgg->total ?? 0),
                'max_id' => (int) ($serviceAgg->max_id ?? 0),
                'max_updated' => (string) ($serviceAgg->max_updated ?? ''),
                'pending' => $pendingServices,
            ],
            'warranties' => [
                'total' => (int) ($warrantyAgg->total ?? 0),
                'max_id' => (int) ($warrantyAgg->max_id ?? 0),
                'max_updated' => (string) ($warrantyAgg->max_updated ?? ''),
                'pending' => $pendingWarranties,
            ],
            'customers' => [
                'total' => (int) ($customerAgg->total ?? 0),
                'max_id' => (int) ($customerAgg->max_id ?? 0),
                'max_updated' => (string) ($customerAgg->max_updated ?? ''),
            ],
            'service_schedules' => [
                'total' => (int) ($scheduleAgg->total ?? 0),
                'max_updated' => (string) ($scheduleAgg->max_updated ?? ''),
            ],
        ];

        return response()->json([
            'signature' => md5(json_encode($state)),
            'state' => $state,
            'badges' => [
                'admin.orders.index' => $pendingOrders,
                'admin.custom_orders.index' => $pendingCustom,
                'admin.services.index' => $pendingServices,
                'admin.warranties.index' => $pendingWarranties,
            ],
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
