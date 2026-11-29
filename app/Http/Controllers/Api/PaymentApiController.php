<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaymentApiController extends Controller
{
    private function resolveCustomer(Request $request): ?Customer
    {
        $user = auth('sanctum')->user() ?? $request->user();
        if ($user && filled($user->email)) {
            $customer = Customer::where('email', $user->email)->first();
            if ($customer) {
                return $customer;
            }
        }

        $email = $request->input('email') ?? $request->query('email');
        if (filled($email)) {
            $customer = Customer::where('email', trim((string) $email))->first();
            if ($customer) {
                return $customer;
            }
        }

        $phone = $request->input('phone') ?? $request->query('phone');
        if (filled($phone)) {
            $customer = Customer::where('phone', trim((string) $phone))->first();
            if ($customer) {
                return $customer;
            }
        }

        return null;
    }

    /**
     * Ekstrak info rekening tujuan transfer dari catatan pembayaran.
     *
     * @return array{bank_account: string, bank_name: string, account_number: string, account_holder: string}
     */
    public static function extractBankInfo(?string $notes): array
    {
        $raw = (string) $notes;
        if (stripos($raw, 'mandiri') !== false || stripos($raw, '137-009') !== false) {
            return [
                'bank_account' => 'Mandiri (137-009-881-221)',
                'bank_name' => 'Bank Mandiri',
                'account_number' => '137-009-881-221',
                'account_holder' => 'PT Manufactur Dynamic Indonesia',
            ];
        }

        return [
            'bank_account' => 'BCA Corporate (088-2930-112)',
            'bank_name' => 'Bank BCA Corporate',
            'bank_name' => 'Bank BCA Corporate',
            'account_number' => '088-2930-112',
            'account_holder' => 'PT Manufactur Dynamic Indonesia',
        ];
    }

    /**
     * GET /api/payments
     * Menampilkan semua log transaksi dan pembayaran (DP & Pelunasan)
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $customer = $this->resolveCustomer($request);

            $query = Payment::with(['order.items', 'order.customer'])->latest('id');
            if ($customer) {
                $query->whereHas('order', fn ($q) => $q->where('customer_id', $customer->id));
            } else {
                $query->take(30);
            }

            $payments = $query->get()->map(function (Payment $p) {
                $isPelunasan = stripos((string) $p->notes, 'pelunasan') !== false;
                $bank = self::extractBankInfo($p->notes);

                return [
                    'id' => $p->id,
                    'order_id' => $p->order_id ? (string) $p->order_id : null,
                    'payment_code' => $p->payment_code,
                    'po_number' => $p->order?->order_code ?? '-',
                    'serial_number' => $p->order?->serial_number ?: ('SN-' . ($p->order?->order_code ?? '')),
                    'product_name' => $p->order?->items->first()?->name ?? 'Mesin Industri',
                    'company_name' => $p->order?->customer?->company ?? 'Mitra Pelanggan',
                    'type' => $isPelunasan ? 'pelunasan' : 'dp',
                    'label' => $isPelunasan ? 'Pelunasan Sisa 50%' : 'Uang Muka (DP 50%)',
                    'method' => $p->methodLabel(),
                    'bank_account' => $bank['bank_account'],
                    'bank_name' => $bank['bank_name'],
                    'account_number' => $bank['account_number'],
                    'account_holder' => $bank['account_holder'],
                    'amount' => (float) $p->amount,
                    'status' => $p->status,
                    'status_label' => $p->statusLabel(),
                    'is_success' => $p->status === Payment::STATUS_LUNAS,
                    'is_expired' => $p->isExpired(),
                    'expires_at' => $p->expires_at?->format('d M Y H:i'),
                    'paid_at' => $p->paid_at?->format('d M Y H:i'),
                    'proof' => $p->proof,
                    'notes' => $p->notes,
                    'created_at' => $p->created_at->format('d M Y H:i'),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $payments,
            ]);
        } catch (Throwable $e) {
            Log::error('PaymentApiController index error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat riwayat pembayaran transaksi.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}
