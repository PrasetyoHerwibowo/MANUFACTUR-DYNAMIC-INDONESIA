<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CompanyProfile;
use App\Models\User;
use App\Support\Site;
use Illuminate\Http\JsonResponse;

class CompanyInfoApiController extends Controller
{
    public const DEFAULT_BANK_ACCOUNTS = [
        [
            'code' => 'BCA',
            'short_name' => 'BCA Corporate',
            'bank_name' => 'Bank BCA Corporate',
            'bank' => 'BCA Corporate',
            'account' => '088-2930-112',
            'account_number' => '088-2930-112',
            'holder' => 'PT Manufactur Dynamic Indonesia',
        ],
        [
            'code' => 'MANDIRI',
            'short_name' => 'Mandiri',
            'bank_name' => 'Bank Mandiri',
            'bank' => 'Mandiri',
            'account' => '137-009-881-221',
            'account_number' => '137-009-881-221',
            'holder' => 'PT Manufactur Dynamic Indonesia',
        ],
    ];

    /**
     * GET /api/company-info
     * Profil perusahaan yang selalu tersinkron dengan dashboard admin (/admin/akun).
     */
    public function show(): JsonResponse
    {
        $data = \Illuminate\Support\Facades\Cache::remember('api_company_info_v1', 600, function () {
            $company = Site::company();
            $adminPhone = User::query()
                ->where('role', User::ROLE_ADMIN)
                ->whereNotNull('phone')
                ->where('phone', '!=', '')
                ->value('phone');

            $phone = filled($adminPhone) ? $adminPhone : ($company->phone ?? '');
            $whatsapp = self::normalizeWhatsapp($phone ?: ($company->whatsapp ?? ''));

            $address = filled($company->address)
                ? $company->address
                : CompanyProfile::DEFAULT_ADDRESS;
            $city = filled($company->city)
                ? $company->city
                : CompanyProfile::DEFAULT_CITY;

            return [
                'name' => $company->name ?: CompanyProfile::DEFAULT_NAME,
                'address' => $address,
                'city' => $city,
                'phone' => $phone,
                'whatsapp' => $whatsapp,
                'email' => $company->email ?: 'info@manufacturdynamic.co.id',
                'bank_accounts' => self::DEFAULT_BANK_ACCOUNTS,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public static function normalizeWhatsapp(?string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $raw);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }
        return $digits;
    }
}
