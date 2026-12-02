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

            /** Notifikasi operasional layanan purna jual (1 query gabungan agar hemat round-trip) */
            $pendingRow = \Illuminate\Support\Facades\DB::selectOne(
                "SELECT
                    (SELECT COUNT(*) FROM service_bookings WHERE status = ?) AS pending_services,
                    (SELECT COUNT(*) FROM warranty_claims WHERE status = ?) AS pending_warranties",
                [ServiceBooking::STATUS_MENUNGGU, WarrantyClaim::STATUS_DALAM_PENINJAUAN]
            );
            $pendingServices = (int) ($pendingRow->pending_services ?? 0);
            $pendingWarranties = (int) ($pendingRow->pending_warranties ?? 0);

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
     * Snapshot ringan real-time (1 single SQL query agar sangat cepat ke Supabase/MySQL).
     */
    public function realtimePulse(): JsonResponse
    {
        $row = \Illuminate\Support\Facades\DB::selectOne(
            "SELECT
                (SELECT COUNT(*) FROM orders) AS orders_total,
                (SELECT COALESCE(MAX(id), '') FROM orders) AS orders_max_id,
                (SELECT MAX(updated_at) FROM orders) AS orders_max_updated,
                (SELECT COUNT(*) FROM orders WHERE status = ?) AS orders_pending,
                (SELECT COUNT(*) FROM custom_orders) AS custom_total,
                (SELECT COALESCE(MAX(id), '') FROM custom_orders) AS custom_max_id,
                (SELECT MAX(updated_at) FROM custom_orders) AS custom_max_updated,
                (SELECT COUNT(*) FROM custom_orders WHERE status = ?) AS custom_pending,
                (SELECT COUNT(*) FROM service_bookings) AS services_total,
                (SELECT COALESCE(MAX(id), '') FROM service_bookings) AS services_max_id,
                (SELECT MAX(updated_at) FROM service_bookings) AS services_max_updated,
                (SELECT COUNT(*) FROM service_bookings WHERE status IN (?, ?)) AS services_pending,
                (SELECT COUNT(*) FROM warranty_claims) AS warranties_total,
                (SELECT COALESCE(MAX(id), '') FROM warranty_claims) AS warranties_max_id,
                (SELECT MAX(updated_at) FROM warranty_claims) AS warranties_max_updated,
                (SELECT COUNT(*) FROM warranty_claims WHERE status = ?) AS warranties_pending,
                (SELECT COUNT(*) FROM customers) AS customers_total,
                (SELECT COALESCE(MAX(id), '') FROM customers) AS customers_max_id,
                (SELECT MAX(updated_at) FROM customers) AS customers_max_updated,
                (SELECT COUNT(*) FROM service_schedules) AS schedules_total,
                (SELECT MAX(updated_at) FROM service_schedules) AS schedules_max_updated",
            [
                Order::STATUS_MENUNGGU_PEMBAYARAN,
                CustomOrder::STATUS_PENDING,
                ServiceBooking::STATUS_PENDING,
                ServiceBooking::STATUS_MENUNGGU,
                WarrantyClaim::STATUS_DALAM_PENINJAUAN,
            ]
        );

        $pendingOrders = (int) ($row->orders_pending ?? 0);
        $pendingCustom = (int) ($row->custom_pending ?? 0);
        $pendingServices = (int) ($row->services_pending ?? 0);
        $pendingWarranties = (int) ($row->warranties_pending ?? 0);

        $state = [
            'orders' => [
                'total' => (int) ($row->orders_total ?? 0),
                'max_id' => (string) ($row->orders_max_id ?? ''),
                'max_updated' => (string) ($row->orders_max_updated ?? ''),
                'pending' => $pendingOrders,
            ],
            'custom_orders' => [
                'total' => (int) ($row->custom_total ?? 0),
                'max_id' => (string) ($row->custom_max_id ?? ''),
                'max_updated' => (string) ($row->custom_max_updated ?? ''),
                'pending' => $pendingCustom,
            ],
            'services' => [
                'total' => (int) ($row->services_total ?? 0),
                'max_id' => (string) ($row->services_max_id ?? ''),
                'max_updated' => (string) ($row->services_max_updated ?? ''),
                'pending' => $pendingServices,
            ],
            'warranties' => [
                'total' => (int) ($row->warranties_total ?? 0),
                'max_id' => (string) ($row->warranties_max_id ?? ''),
                'max_updated' => (string) ($row->warranties_max_updated ?? ''),
                'pending' => $pendingWarranties,
            ],
            'customers' => [
                'total' => (int) ($row->customers_total ?? 0),
                'max_id' => (string) ($row->customers_max_id ?? ''),
                'max_updated' => (string) ($row->customers_max_updated ?? ''),
            ],
            'service_schedules' => [
                'total' => (int) ($row->schedules_total ?? 0),
                'max_updated' => (string) ($row->schedules_max_updated ?? ''),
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
