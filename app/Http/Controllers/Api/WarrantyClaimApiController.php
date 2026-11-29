<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\WarrantyClaim;
use App\Support\MediaUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class WarrantyClaimApiController extends Controller
{
    /**
     * Resolusi Pelanggan B2B dari Sesi Login Sanctum atau Parameter Permintaan.
     */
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
            $customer = Customer::where('email', trim($email))->first();
            if ($customer) {
                return $customer;
            }
        }

        $phone = $request->input('phone') ?? $request->input('pic_phone') ?? $request->query('phone');
        if (filled($phone)) {
            $customer = Customer::where('phone', trim($phone))->first();
            if ($customer) {
                return $customer;
            }
        }

        $company = $request->input('company_name') ?? $request->input('company') ?? $request->query('company');
        if (filled($company)) {
            $customer = Customer::where('company', \App\Support\InputSanitizer::likeOperator(), '%' . trim($company) . '%')->first();
            if ($customer) {
                return $customer;
            }
        }

        return null;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $user = auth('sanctum')->user() ?? $request->user();
            $customer = $this->resolveCustomer($request);

            $claims = WarrantyClaim::when($user || $customer, function ($query) use ($user, $customer) {
                $query->where(function ($sub) use ($user, $customer) {
                    if ($user) {
                        $sub->where('user_id', $user->id);
                    }
                    if ($customer) {
                        $sub->orWhere('customer_id', $customer->id);
                    }
                });
            })->latest('id')->take(50)->get()->map(fn (WarrantyClaim $claim) => [
                'id' => (string) $claim->id,
                'order_id' => $claim->order_id ? (string) $claim->order_id : null,
                'claim_number' => $claim->claim_code,
                'serial_number' => $claim->serial_number,
                'machine_model' => $claim->machine_model ?? 'Mesin Industri MDI',
                'purchase_date' => $claim->purchase_date ?? '-',
                'damage_description' => $claim->damage_description,
                'photo_path' => $claim->mediaUrl(),
                'file_type' => $claim->file_type,
                'status' => $claim->status,
                'status_label' => $claim->statusLabel(),
                'verification_status' => $claim->verification_status,
                'warranty_status' => $claim->warranty_status,
                'scheduled_visit_date' => $claim->scheduled_visit_date?->format('d M Y'),
                'scheduled_visit_time' => $claim->scheduled_visit_time,
                'visit_address' => $claim->visit_address,
                'technician_name' => $claim->technician_name,
                'technician_phone' => $claim->technician_phone,
                'response_notes' => $claim->response_notes,
                'created_at' => $claim->created_at->format('d M Y H:i'),
            ])->values();

            return response()->json(['success' => true, 'data' => $claims]);
        } catch (Throwable $e) {
            Log::error('WarrantyClaimApiController@index error: ' . $e->getMessage(), ['user_id' => $request->user()?->id]);
            return response()->json(['success' => false, 'message' => 'Gagal memuat klaim garansi.'], 500);
        }
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => ['nullable', 'max:100'],
            'serial_number' => ['required', 'string', 'max:100'],
            'machine_model' => ['nullable', 'string', 'max:150'],
            'purchase_date' => ['nullable', 'string', 'max:50'],
            'damage_description' => ['required', 'string', 'max:2000'],
            'photo' => $request->hasFile('photo')
                ? ['nullable', 'file', 'mimes:jpg,jpeg,png,mp4', 'max:25600']
                : ['nullable', 'string'],
            'photo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,mp4', 'max:25600'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $photo = $request->file('photo') ?? $request->file('photo_file');
        if (($request->hasFile('photo') || $request->hasFile('photo_file')) && (!$photo || !$photo->isValid())) {
            return response()->json(['success' => false, 'message' => 'Unggahan bukti gagal diterima. Silakan unggah ulang.'], 422);
        }

        try {
            $user = auth('sanctum')->user() ?? $request->user();
            $customer = $this->resolveCustomer($request);

            // Jika user login via Sanctum, wajib memiliki data customer yang cocok.
            if ($user && !$customer) {
                return response()->json(['success' => false, 'message' => 'Data customer untuk akun ini tidak ditemukan.'], 422);
            }

            $query = Order::with('customer');
            if ($customer) {
                $query->where('customer_id', $customer->id);
            }

            if (filled($validated['order_id'] ?? null)) {
                is_numeric($validated['order_id'])
                    ? $query->whereKey((int) $validated['order_id'])
                    : $query->where('order_code', $validated['order_id']);
                $order = $query->first();
            } else {
                $order = (clone $query)->where('serial_number', $validated['serial_number'])->first();
                if (!$order) {
                    $order = $query->latest('id')->take(50)->get()->first(function (Order $candidate) use ($validated) {
                        return hash_equals((string) $candidate->serial_number, $validated['serial_number'])
                            || hash_equals('SN-' . $candidate->order_code, $validated['serial_number']);
                    });
                }
            }

            if (!$order) {
                return response()->json(['success' => false, 'message' => 'Pesanan atau nomor seri tidak cocok dengan akun customer.'], 422);
            }

            $matchesSerial = hash_equals((string) $order->serial_number, $validated['serial_number'])
                || (empty($order->getRawOriginal('serial_number')) && hash_equals('SN-' . $order->order_code, $validated['serial_number']));

            if (!$matchesSerial) {
                return response()->json(['success' => false, 'message' => 'Pesanan atau nomor seri tidak cocok dengan akun customer.'], 422);
            }

            if (!$customer) {
                $customer = $order->customer;
            }

            if (!$order->isWarrantyActive()) {
                return response()->json(['success' => false, 'message' => 'Masa garansi pesanan sudah berakhir.'], 422);
            }
            if (WarrantyClaim::where('order_id', $order->id)->whereIn('status', [
                WarrantyClaim::STATUS_DALAM_PENINJAUAN,
                WarrantyClaim::STATUS_DISETUJUI,
                WarrantyClaim::STATUS_KUNJUNGAN_DIJADWALKAN,
                WarrantyClaim::STATUS_TEKNISI_OTW,
                WarrantyClaim::STATUS_DALAM_PERBAIKAN,
            ])->exists()) {
                return response()->json(['success' => false, 'message' => 'Pesanan ini sudah memiliki klaim yang masih diproses.'], 422);
            }

            $media = $photo ? MediaUploader::store($photo, 'warranty') : $this->storeBase64Media($request->input('photo'));
            if ($photo && !$media) {
                return response()->json(['success' => false, 'message' => 'Bukti gagal disimpan. Silakan unggah ulang.'], 422);
            }

            do {
                $claimCode = 'CLM-' . date('Ymd') . '-' . strtoupper(Str::random(6));
            } while (WarrantyClaim::where('claim_code', $claimCode)->exists());

            $machineModel = $validated['machine_model'] ?? $order->items->first()?->name ?? 'Mesin Industri MDI';
            $purchaseDate = filled($validated['purchase_date'] ?? null)
                ? $validated['purchase_date']
                : $order->created_at->format('Y-m-d');

            $claim = WarrantyClaim::create([
                'user_id' => $user?->id,
                'customer_id' => $customer?->id,
                'order_id' => $order->id,
                'claim_code' => $claimCode,
                'serial_number' => $validated['serial_number'],
                'machine_model' => $machineModel,
                'purchase_date' => $purchaseDate,
                'damage_description' => $validated['damage_description'],
                'photo_path' => $media['path'] ?? null,
                'file_type' => $media['file_type'] ?? null,
                'status' => WarrantyClaim::STATUS_DALAM_PENINJAUAN,
                'verification_status' => WarrantyClaim::VERIFIKASI_MENUNGGU,
                'warranty_status' => 'dalam_garansi',
                'visit_address' => $validated['address'] ?? $order->delivery_address ?? $customer?->address,
                'response_notes' => 'Klaim berhasil diterima dan sedang menunggu verifikasi Tim Engineering.',
            ]);

            if ($user) {
                Cache::forget("api_warranty_claims_user_{$user->id}");
            }
            Cache::forget('admin_pending_warranties_count');
            Cache::forget('admin_warranties_stats');

            return response()->json([
                'success' => true,
                'message' => "Pengajuan klaim garansi untuk nomor seri {$claim->serial_number} berhasil dikirim.",
                'data' => [
                    'id' => (string) $claim->id,
                    'order_id' => (string) $claim->order_id,
                    'claim_number' => $claim->claim_code,
                    'serial_number' => $claim->serial_number,
                    'machine_model' => $claim->machine_model,
                    'purchase_date' => $claim->purchase_date,
                    'damage_description' => $claim->damage_description,
                    'photo_path' => $claim->mediaUrl(),
                    'file_type' => $claim->file_type,
                    'status' => $claim->status,
                    'status_label' => $claim->statusLabel(),
                    'verification_status' => $claim->verification_status,
                    'warranty_status' => $claim->warranty_status,
                    'created_at' => $claim->created_at->format('d M Y H:i'),
                ],
            ], 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            Log::error('WarrantyClaimApiController@store error: ' . $e->getMessage(), ['user_id' => $request->user()?->id]);
            return response()->json(['success' => false, 'message' => 'Gagal memproses klaim garansi. Silakan coba kembali.'], 500);
        }
    }

    /**
     * Simpan bukti foto/video jika dikirim sebagai Base64 data URI atau URL.
     * Upload ke Supabase Storage; fallback ke lokal jika Supabase tidak aktif.
     *
     * @return array{path: string, file_type: string}|null
     */
    private function storeBase64Media(?string $photoInput): ?array
    {
        if (empty($photoInput)) {
            return null;
        }

        // Sudah berupa URL Supabase / URL publik → pakai langsung
        if (Str::startsWith($photoInput, ['http://', 'https://'])) {
            $isVideo = Str::endsWith(strtolower($photoInput), ['.mp4', '.mov', '.webm', '.avi']);
            return [
                'path'      => $photoInput,
                'file_type' => $isVideo ? 'video' : 'image',
            ];
        }

        if (!Str::startsWith($photoInput, ['data:image/', 'data:video/']) || !str_contains($photoInput, ',')) {
            return null;
        }

        if (Str::startsWith($photoInput, 'data:image/svg')) {
            throw new \InvalidArgumentException('Format SVG/XML tidak diizinkan! Harap unggah foto (JPG/PNG) atau video (MP4).');
        }

        [, $encoded] = explode(',', $photoInput, 2);
        $decoded = base64_decode($encoded, true);
        if ($decoded === false || $decoded === '') {
            throw new \InvalidArgumentException('Format berkas bukti tidak valid.');
        }

        if (strlen($decoded) > MediaUploader::MAX_BYTES) {
            throw new \InvalidArgumentException('Ukuran file melebihi batas maksimal 25 MB.');
        }

        // ── Magic Bytes Validation ───────────────────────────────────────────
        $header = substr($decoded, 0, 512);
        if (stripos($header, '<svg') !== false || stripos($header, '<?xml') !== false) {
            throw new \InvalidArgumentException('Format SVG/XML tidak diizinkan! Harap unggah foto (JPG/PNG) atau video (MP4).');
        }

        $isJpeg = strncmp($header, "\xFF\xD8\xFF", 3) === 0;
        $isPng  = strncmp($header, "\x89PNG\r\n\x1a\n", 8) === 0;
        $isMp4  = strlen($header) >= 12 && substr($header, 4, 4) === 'ftyp';

        if (!$isJpeg && !$isPng && !$isMp4) {
            throw new \InvalidArgumentException('Konten berkas tidak valid atau dimanipulasi. Harap unggah JPG, PNG, atau MP4 asli.');
        }

        $ext      = $isMp4 ? 'mp4' : ($isPng ? 'png' : 'jpg');
        $mimeType = $isMp4 ? 'video/mp4' : ($isPng ? 'image/png' : 'image/jpeg');
        $fileType = $isMp4 ? 'video' : 'image';
        $filename = 'bukti_kerusakan_' . time() . '_' . Str::lower(Str::random(6)) . '.' . $ext;

        // ── Upload ke Supabase Storage ───────────────────────────────────────
        $supabase = app(\App\Services\SupabaseStorageService::class);
        if ($supabase->isConfigured()) {
            $url = $supabase->uploadRaw($decoded, $filename, $mimeType, 'warranty');
            if ($url) {
                return ['path' => $url, 'file_type' => $fileType];
            }
        }

        // ── Fallback lokal ────────────────────────────────────────────────────
        $localDir = public_path('uploads/warranty');
        if (!file_exists($localDir)) {
            @mkdir($localDir, 0755, true);
        }
        file_put_contents($localDir . DIRECTORY_SEPARATOR . $filename, $decoded);

        return [
            'path'      => asset('uploads/warranty/' . $filename),
            'file_type' => $fileType,
        ];
    }
}
