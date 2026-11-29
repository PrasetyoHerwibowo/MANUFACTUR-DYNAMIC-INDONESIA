<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class CustomerAddressApiController extends Controller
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
     * GET /api/addresses
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $customer = $this->resolveCustomer($request);
            if (! $customer) {
                return response()->json(['success' => true, 'data' => []]);
            }

            $addresses = $customer->addresses()->orderByDesc('is_default')->latest('id')->get();

            // Auto-seed dari customers.address bila daftar alamat masih kosong
            if ($addresses->isEmpty() && filled($customer->address) && trim($customer->address) !== '-') {
                $seeded = CustomerAddress::create([
                    'customer_id' => $customer->id,
                    'label' => 'Alamat Utama',
                    'address' => trim($customer->address),
                    'is_default' => true,
                ]);
                $addresses = collect([$seeded]);
            }

            return response()->json([
                'success' => true,
                'data' => $addresses->map(fn (CustomerAddress $a) => [
                    'id' => (string) $a->id,
                    'label' => $a->label,
                    'address' => $a->address,
                    'is_default' => (bool) $a->is_default,
                ])->values(),
            ]);
        } catch (Throwable $e) {
            Log::error('CustomerAddressApiController@index error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal memuat daftar alamat.'], 500);
        }
    }

    /**
     * POST /api/addresses
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address' => ['required', 'string', 'min:5', 'max:255', 'regex:' . \App\Support\InputSanitizer::ADDRESS_REGEX],
            'label' => ['nullable', 'string', 'max:100', 'regex:' . \App\Support\InputSanitizer::STRICT_TEXT_REGEX],
            'is_default' => ['nullable', 'boolean'],
            'email' => ['nullable', 'string', 'max:150'],
        ], [
            'address.max' => 'Alamat lengkap maksimal 255 karakter.',
            'address.regex' => 'Alamat hanya boleh berisi huruf, angka, dan tanda baca standar.',
        ]);

        try {
            $customer = $this->resolveCustomer($request);
            if (! $customer) {
                return response()->json(['success' => false, 'message' => 'Data customer tidak ditemukan.'], 404);
            }

            $cleanAddress = strip_tags(trim($validated['address']));
            $cleanLabel = filled($validated['label'] ?? null)
                ? strip_tags(trim((string) $validated['label']))
                : 'Alamat Baru';
            $isDefault = (bool) ($validated['is_default'] ?? false) || $customer->addresses()->count() === 0;

            $saved = DB::transaction(function () use ($customer, $cleanLabel, $cleanAddress, $isDefault) {
                if ($isDefault) {
                    $customer->addresses()->update(['is_default' => false]);
                    $customer->update(['address' => $cleanAddress]);
                }

                return $customer->addresses()->create([
                    'label' => $cleanLabel,
                    'address' => $cleanAddress,
                    'is_default' => $isDefault,
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Alamat berhasil disimpan.',
                'data' => [
                    'id' => (string) $saved->id,
                    'label' => $saved->label,
                    'address' => $saved->address,
                    'is_default' => (bool) $saved->is_default,
                ],
            ], 201);
        } catch (Throwable $e) {
            Log::error('CustomerAddressApiController@store error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal menyimpan alamat baru.'], 500);
        }
    }
}
