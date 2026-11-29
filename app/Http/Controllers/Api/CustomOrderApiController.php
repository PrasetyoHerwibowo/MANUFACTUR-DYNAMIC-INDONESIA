<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomOrder;
use App\Models\Customer;
use App\Models\Machine;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\SupabaseStorageService;
use App\Support\Reference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class CustomOrderApiController extends Controller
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

    private function formatCustomOrder(CustomOrder $co): array
    {
        return [
            'id' => (string) $co->id,
            'rfq_code' => $co->rfq_code,
            'machine_id' => $co->machine_id ? (string) $co->machine_id : null,
            'machine_name' => $co->machine_name,
            'image_url' => $co->machine?->primaryImageUrl(),
            'desired_capacity' => $co->desired_capacity,
            'desired_dimension' => $co->desired_dimension ?? '',
            'power_source' => $co->power_source,
            'quantity' => (int) $co->quantity,
            'delivery_address' => $co->delivery_address ?? ($co->customer?->address ?? ''),
            'notes' => $co->notes ?? '',
            'attachment_url' => $co->attachment_path,
            'quoted_price' => $co->quoted_price !== null ? (float) $co->quoted_price : null,
            'admin_notes' => $co->admin_notes,
            'status' => $co->status,
            'status_label' => $co->statusLabel(),
            'order_id' => $co->order_id ? (string) $co->order_id : null,
            'order_code' => $co->order?->order_code,
            'company_name' => $co->customer?->company ?? 'Mitra Pelanggan',
            'contact_person' => $co->customer?->name ?? ($co->user?->name ?? 'Pelanggan'),
            'phone' => $co->customer?->phone ?? ($co->user?->phone ?? ''),
            'email' => $co->customer?->email ?? ($co->user?->email ?? ''),
            'created_at' => $co->created_at->format('d M Y'),
        ];
    }

    /**
     * GET /api/custom-orders
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = auth('sanctum')->user() ?? $request->user();
            $customer = $this->resolveCustomer($request);

            $items = CustomOrder::with(['customer', 'user', 'order', 'machine.images'])
                ->when($user || $customer, function ($q) use ($user, $customer) {
                    $q->where(function ($sub) use ($user, $customer) {
                        if ($user) {
                            $sub->where('user_id', $user->id);
                        }
                        if ($customer) {
                            $sub->orWhere('customer_id', $customer->id);
                        }
                    });
                })
                ->latest('id')
                ->take(50)
                ->get()
                ->map(fn (CustomOrder $co) => $this->formatCustomOrder($co))
                ->values();

            return response()->json([
                'success' => true,
                'data' => $items,
            ]);
        } catch (Throwable $e) {
            Log::error('CustomOrderApiController@index error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal memuat daftar custom order.'], 500);
        }
    }

    /**
     * POST /api/custom-orders
     * Customer hanya mengisi spek (tanpa budget). Harga ditetapkan 100% oleh Admin.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'machine_id' => ['nullable'],
            'machine_name' => ['required', 'string', 'max:150'],
            'desired_capacity' => ['required', 'string', 'max:150'],
            'desired_dimension' => ['nullable', 'string', 'max:200'],
            'power_source' => ['required', 'string', 'max:100'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'string'],
            'email' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'contact_name' => ['nullable', 'string', 'max:150'],
        ]);

        try {
            $user = auth('sanctum')->user() ?? $request->user();
            $customer = $this->resolveCustomer($request);

            if (! $customer && filled($validated['email'] ?? null)) {
                $customer = Customer::create([
                    'customer_code' => 'CUST-' . strtoupper(substr(uniqid(), -6)),
                    'name' => $validated['contact_name'] ?? ($user?->name ?? 'Pelanggan'),
                    'email' => strtolower(trim((string) $validated['email'])),
                    'phone' => $validated['phone'] ?? ($user?->phone ?? null),
                    'company' => $validated['company_name'] ?? 'Mitra Pelanggan',
                    'address' => $validated['delivery_address'] ?? '-',
                ]);
            }

            $machineId = null;
            if (! empty($validated['machine_id']) && is_numeric($validated['machine_id'])) {
                $machineId = Machine::whereKey((int) $validated['machine_id'])->value('id');
            }

            $rfqCode = 'RFQ-' . date('Ymd') . '-' . strtoupper(Str::random(4));
            $attachmentUrl = $this->storeAttachment($validated['attachment'] ?? null, $rfqCode);

            $co = CustomOrder::create([
                'rfq_code' => $rfqCode,
                'user_id' => $user?->id,
                'customer_id' => $customer?->id,
                'machine_id' => $machineId,
                'machine_name' => strip_tags(trim($validated['machine_name'])),
                'desired_capacity' => strip_tags(trim($validated['desired_capacity'])),
                'desired_dimension' => filled($validated['desired_dimension'] ?? null)
                    ? strip_tags(trim((string) $validated['desired_dimension']))
                    : null,
                'power_source' => strip_tags(trim($validated['power_source'])),
                'quantity' => (int) ($validated['quantity'] ?? 1),
                'delivery_address' => filled($validated['delivery_address'] ?? null)
                    ? strip_tags(trim((string) $validated['delivery_address']))
                    : ($customer?->address ?? null),
                'notes' => filled($validated['notes'] ?? null)
                    ? strip_tags(trim((string) $validated['notes']))
                    : null,
                'attachment_path' => $attachmentUrl,
                'status' => CustomOrder::STATUS_PENDING,
            ]);

            $co->load(['customer', 'user', 'order']);

            return response()->json([
                'success' => true,
                'message' => 'Pengajuan Custom Order berhasil dikirim! Tim admin akan menghitung harga penawaran untuk Anda.',
                'data' => $this->formatCustomOrder($co),
            ], 201);
        } catch (Throwable $e) {
            Log::error('CustomOrderApiController@store error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal mengirim pengajuan custom order.'], 500);
        }
    }

    /**
     * POST /api/custom-orders/{id}/accept
     * Customer menyetujui harga penawaran admin -> otomatis membuat Order (is_custom = true) untuk pembayaran DP 50%.
     */
    public function accept(Request $request, string $id): JsonResponse
    {
        try {
            $co = CustomOrder::with(['customer', 'machine'])
                ->where(fn ($q) => $q->where('id', is_numeric($id) ? (int) $id : 0)->orWhere('rfq_code', $id))
                ->first();

            if (! $co) {
                return response()->json(['success' => false, 'message' => 'Pengajuan custom order tidak ditemukan.'], 404);
            }

            if ($co->status === CustomOrder::STATUS_ACCEPTED && $co->order_id) {
                return response()->json([
                    'success' => true,
                    'message' => 'Penawaran sudah disetujui sebelumnya.',
                    'data' => [
                        'custom_order' => $this->formatCustomOrder($co->load('order')),
                        'order_id' => (string) $co->order_id,
                        'order_code' => $co->order?->order_code,
                    ],
                ]);
            }

            if ($co->status !== CustomOrder::STATUS_QUOTED || ! $co->quoted_price || (float) $co->quoted_price <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Penawaran harga dari admin belum tersedia untuk disetujui.',
                ], 422);
            }

            $customer = $co->customer ?? $this->resolveCustomer($request);
            if (! $customer) {
                return response()->json(['success' => false, 'message' => 'Data pelanggan tidak ditemukan.'], 422);
            }

            $bankMethod = trim((string) $request->input('bank_method', 'BCA Corporate (088-2930-112)'));
            if ($bankMethod === '') {
                $bankMethod = 'BCA Corporate (088-2930-112)';
            }
            $rawDpProof = $request->input('dp_proof');
            $dpProofUrl = filled($rawDpProof)
                ? $this->storeAttachment((string) $rawDpProof, $co->rfq_code . '-dp')
                : null;

            $order = DB::transaction(function () use ($co, $customer, $bankMethod, $dpProofUrl) {
                $orderCode = Reference::make(Reference::ORDER, Order::class, 'order_code');
                $serialNumber = 'SN-' . date('Y') . '-CUSTOM-' . strtoupper(Str::random(4));
                $totalAmount = (float) $co->quoted_price;
                $dpAmount = round($totalAmount * 0.5, 2);
                $pelunasanAmount = round($totalAmount - $dpAmount, 2);
                $qty = max(1, (int) $co->quantity);
                $unitPrice = round($totalAmount / $qty, 2);

                $specLines = [
                    '[CUSTOM ORDER ' . $co->rfq_code . ']',
                    'Kapasitas: ' . $co->desired_capacity,
                    'Ukuran/Dimensi: ' . ($co->desired_dimension ?: '-'),
                    'Sumber Daya: ' . $co->power_source,
                ];
                if (filled($co->notes)) {
                    $specLines[] = 'Catatan Customer: ' . $co->notes;
                }
                if (filled($co->admin_notes)) {
                    $specLines[] = 'Catatan Teknis Admin: ' . $co->admin_notes;
                }

                $order = Order::create([
                    'customer_id' => $customer->id,
                    'order_code' => $orderCode,
                    'is_custom' => true,
                    'custom_order_id' => $co->id,
                    'serial_number' => $serialNumber,
                    'total_amount' => $totalAmount,
                    'dp_amount' => $dpAmount,
                    'pelunasan_amount' => $pelunasanAmount,
                    'status' => Order::STATUS_MENUNGGU_PEMBAYARAN,
                    'production_status' => Order::STAGE_VERIFIKASI_DP,
                    'dp_proof' => $dpProofUrl,
                    'delivery_address' => $co->delivery_address ?: ($customer->address ?: '-'),
                    'custom_notes' => implode("\n", $specLines),
                    'payment_deadline' => now()->addHours(Order::PAYMENT_WINDOW_HOURS),
                ]);

                OrderItem::create([
                    'order_id' => $order->id,
                    'machine_id' => $co->machine_id,
                    'name' => $co->machine_name . ' (Custom)',
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $totalAmount,
                ]);

                if ($dpProofUrl) {
                    $order->payments()->create([
                        'payment_code' => Reference::make(Reference::PAYMENT, \App\Models\Payment::class, 'payment_code'),
                        'attempt' => 1,
                        'method' => \App\Models\Payment::METHOD_TRANSFER_BANK,
                        'amount' => $dpAmount,
                        'status' => \App\Models\Payment::STATUS_MENUNGGU,
                        'expires_at' => now()->addHours(Order::PAYMENT_WINDOW_HOURS),
                        'proof' => $dpProofUrl,
                        'notes' => 'Pembayaran Uang Muka DP 50% via ' . $bankMethod . ' untuk Custom Order ' . $orderCode,
                    ]);
                }

                $co->update([
                    'status' => CustomOrder::STATUS_ACCEPTED,
                    'order_id' => $order->id,
                ]);

                return $order;
            });

            $co->refresh()->load(['customer', 'user', 'order']);

            return response()->json([
                'success' => true,
                'message' => 'Penawaran disetujui! Pesanan Custom Order berhasil dibuat. Silakan lanjutkan pembayaran DP 50%.',
                'data' => [
                    'custom_order' => $this->formatCustomOrder($co),
                    'order_id' => (string) $order->id,
                    'order_code' => $order->order_code,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('CustomOrderApiController@accept error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal memproses persetujuan penawaran.'], 500);
        }
    }

    /**
     * POST /api/custom-orders/{id}/reject
     * Customer menolak harga penawaran admin.
     */
    public function reject(Request $request, string $id): JsonResponse
    {
        try {
            $co = CustomOrder::where(fn ($q) => $q->where('id', is_numeric($id) ? (int) $id : 0)->orWhere('rfq_code', $id))
                ->first();

            if (! $co) {
                return response()->json(['success' => false, 'message' => 'Pengajuan custom order tidak ditemukan.'], 404);
            }

            if ($co->status === CustomOrder::STATUS_ACCEPTED) {
                return response()->json(['success' => false, 'message' => 'Penawaran yang sudah disetujui tidak dapat ditolak.'], 422);
            }

            $reason = strip_tags(trim((string) $request->input('reason', '')));
            $notes = $co->admin_notes;
            if ($reason !== '') {
                $notes = trim(($notes ? $notes . "\n" : '') . '[Ditolak Customer]: ' . $reason);
            }

            $co->update([
                'status' => CustomOrder::STATUS_REJECTED,
                'admin_notes' => $notes,
            ]);

            $co->refresh()->load(['customer', 'user', 'order']);

            return response()->json([
                'success' => true,
                'message' => 'Penawaran custom order telah ditolak.',
                'data' => $this->formatCustomOrder($co),
            ]);
        } catch (Throwable $e) {
            Log::error('CustomOrderApiController@reject error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal menolak penawaran.'], 500);
        }
    }

    private function storeAttachment(?string $raw, string $rfqCode): ?string
    {
        if (! filled($raw)) {
            return null;
        }
        if (Str::startsWith($raw, ['http://', 'https://'])) {
            return $raw;
        }
        if (! str_contains($raw, ';base64,')) {
            return null;
        }

        try {
            [$meta, $data] = explode(',', $raw, 2);
            $binary = base64_decode($data, true);
            if ($binary === false || strlen($binary) === 0 || strlen($binary) > 5 * 1024 * 1024) {
                return null;
            }
            $header = substr($binary, 0, 512);
            if (stripos($header, '<svg') !== false || stripos($header, '<?xml') !== false) {
                return null;
            }

            $isJpeg = strncmp($header, "\xFF\xD8\xFF", 3) === 0;
            $isPng = strncmp($header, "\x89PNG\r\n\x1a\n", 8) === 0;
            $isPdf = strncmp($header, '%PDF-', 5) === 0;
            if (! $isJpeg && ! $isPng && ! $isPdf) {
                return null;
            }

            $ext = $isPdf ? 'pdf' : ($isPng ? 'png' : 'jpg');
            $mime = $isPdf ? 'application/pdf' : ($isPng ? 'image/png' : 'image/jpeg');
            $filename = Str::slug($rfqCode) . '_' . time() . '.' . $ext;

            /** @var SupabaseStorageService $storage */
            $storage = app(SupabaseStorageService::class);
            if ($storage->isConfigured()) {
                $url = $storage->uploadRaw($binary, $filename, $mime, 'custom-orders');
                if ($url) {
                    return $url;
                }
            }
        } catch (Throwable $e) {
            Log::warning('CustomOrderApiController storeAttachment error: ' . $e->getMessage());
        }

        return null;
    }
}
