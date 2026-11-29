<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyProfile;
use App\Support\ImageUploader;
use App\Support\Site;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CompanyProfileController extends Controller
{
    /**
     * Form edit profil perusahaan.
     */
    public function edit(): View
    {
        $profile = Site::company();

        return view('admin.profile.edit', compact('profile'));
    }

    /**
     * Perbarui profil perusahaan (termasuk logo & foto).
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'regex:' . \App\Support\InputSanitizer::STRICT_TEXT_REGEX],
            'tagline' => ['nullable', 'string', 'max:250', 'regex:' . \App\Support\InputSanitizer::STRICT_TEXT_REGEX],
            'about' => ['nullable', 'string', 'max:20000'],
            'vision' => ['nullable', 'string', 'max:5000'],
            'mission' => ['nullable', 'string', 'max:5000'],
            'address' => ['nullable', 'string', 'max:255', 'regex:' . \App\Support\InputSanitizer::ADDRESS_REGEX],
            'city' => ['nullable', 'string', 'max:120', 'regex:' . \App\Support\InputSanitizer::ADDRESS_REGEX],
            'phone' => ['nullable', 'string', 'max:20', 'regex:' . \App\Support\InputSanitizer::PHONE_REGEX],
            'whatsapp' => ['nullable', 'string', 'max:20', 'regex:' . \App\Support\InputSanitizer::PHONE_REGEX],
            'email' => ['nullable', 'string', 'email', 'max:150', 'regex:' . \App\Support\InputSanitizer::EMAIL_REGEX],
            'website' => ['nullable', 'string', 'max:150'],
            'founded_year' => ['nullable', 'string', 'max:10', 'regex:/^[0-9]+$/'],
            'employees' => ['nullable', 'string', 'max:60', 'regex:' . \App\Support\InputSanitizer::STRICT_TEXT_REGEX],
            'export_countries' => ['nullable', 'string', 'max:150', 'regex:' . \App\Support\InputSanitizer::STRICT_TEXT_REGEX],
            'map_embed' => ['nullable', 'string', 'max:5000'],
            'facebook' => ['nullable', 'string', 'max:200'],
            'instagram' => ['nullable', 'string', 'max:200'],
            'linkedin' => ['nullable', 'string', 'max:200'],
            'youtube' => ['nullable', 'string', 'max:200'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'hero_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'about_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
        ], [
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka (tanpa +, -, atau spasi).',
            'whatsapp.regex' => 'Nomor WhatsApp hanya boleh berisi angka (tanpa +, -, atau spasi).',
            'address.regex' => 'Alamat hanya boleh berisi huruf, angka, dan tanda baca standar.',
            'address.max' => 'Alamat maksimal 255 karakter.',
            'logo.mimes' => 'Logo harus berupa gambar JPG, PNG, atau WEBP asli (SVG dilarang).',
        ]);

        $uploadedNew = [];
        try {
            $profile = CompanyProfile::query()->first() ?? new CompanyProfile();

            foreach (['logo' => 'profile', 'hero_image' => 'profile', 'about_image' => 'profile'] as $field => $folder) {
                if ($request->hasFile($field)) {
                    $newUrl = ImageUploader::store($request->file($field), $folder);
                    $uploadedNew[$field] = [
                        'new' => $newUrl,
                        'old' => $profile->{$field},
                    ];
                    $validated[$field] = $newUrl;
                }
            }

            $profile->fill($validated)->save();
            Site::flush();

            // Hapus gambar lama hanya setelah simpan ke DB berhasil
            foreach ($uploadedNew as $field => $data) {
                if ($data['old'] && $data['old'] !== $data['new']) {
                    ImageUploader::delete($data['old']);
                }
            }

            return redirect()
                ->route('admin.profile.edit')
                ->with('success', 'Profil perusahaan berhasil diperbarui.');
        } catch (\Throwable $e) {
            // Hapus gambar baru jika penyimpanan gagal
            foreach ($uploadedNew as $field => $data) {
                if ($data['new']) {
                    ImageUploader::delete($data['new']);
                }
            }
            \Illuminate\Support\Facades\Log::error('CompanyProfileController@update error: ' . $e->getMessage());

            return back()
                ->withInput()
                ->with('error', 'Gagal memperbarui profil perusahaan: '.$e->getMessage());
        }
    }
}
