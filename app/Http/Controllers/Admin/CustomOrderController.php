<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CustomOrderController extends Controller
{
    public function index(Request $request): View
    {
        $query = CustomOrder::with(['customer', 'order'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $kw = '%' . trim((string) $request->q) . '%';
                $q->where(function ($sub) use ($kw) {
                    $sub->where('rfq_code', 'like', $kw)
                        ->orWhere('machine_name', 'like', $kw)
                        ->orWhere('desired_capacity', 'like', $kw)
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $kw)->orWhere('company', 'like', $kw));
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id');

        $customOrders = $query->paginate(15)->withQueryString();

        $stats = [
            'total' => CustomOrder::count(),
            'pending' => CustomOrder::where('status', CustomOrder::STATUS_PENDING)->count(),
            'quoted' => CustomOrder::where('status', CustomOrder::STATUS_QUOTED)->count(),
            'accepted' => CustomOrder::where('status', CustomOrder::STATUS_ACCEPTED)->count(),
        ];

        return view('admin.custom_orders.index', [
            'customOrders' => $customOrders,
            'stats' => $stats,
            'statusLabels' => CustomOrder::statusLabels(),
        ]);
    }

    public function show(CustomOrder $customOrder): View
    {
        $customOrder->load(['customer', 'user', 'machine', 'order']);

        return view('admin.custom_orders.show', [
            'customOrder' => $customOrder,
            'statusLabels' => CustomOrder::statusLabels(),
        ]);
    }

    /**
     * Admin menetapkan harga penawaran final untuk Custom Order.
     */
    public function quote(Request $request, CustomOrder $customOrder): RedirectResponse
    {
        if ($customOrder->status === CustomOrder::STATUS_ACCEPTED) {
            return back()->with('error', 'Custom order yang sudah disetujui dan menjadi PO tidak dapat diubah.');
        }

        $validated = $request->validate([
            'quoted_price' => ['required', 'regex:' . \App\Support\InputSanitizer::DIGITS_REGEX, 'numeric', 'min:100000'],
            'admin_notes' => ['nullable', 'string', 'max:2000', 'regex:' . \App\Support\InputSanitizer::STRICT_TEXT_REGEX],
        ], [
            'quoted_price.required' => 'Harga penawaran wajib diisi.',
            'quoted_price.regex' => 'Harga penawaran hanya boleh berisi angka (tanpa titik atau koma).',
            'quoted_price.numeric' => 'Harga penawaran harus berupa angka.',
            'quoted_price.min' => 'Harga penawaran minimal Rp100.000.',
            'admin_notes.regex' => 'Catatan teknis hanya boleh berisi huruf, angka, dan tanda baca standar.',
        ]);

        $customOrder->update([
            'quoted_price' => $validated['quoted_price'],
            'admin_notes' => $validated['admin_notes'] ?? null,
            'status' => CustomOrder::STATUS_QUOTED,
        ]);

        return redirect()
            ->route('admin.custom_orders.show', $customOrder)
            ->with('status', 'Harga penawaran Rp ' . number_format((float) $validated['quoted_price'], 0, ',', '.') . ' berhasil dikirim ke customer.');
    }

    /**
     * Admin menolak pengajuan Custom Order.
     */
    public function reject(Request $request, CustomOrder $customOrder): RedirectResponse
    {
        if ($customOrder->status === CustomOrder::STATUS_ACCEPTED) {
            return back()->with('error', 'Custom order yang sudah disetujui tidak dapat ditolak.');
        }

        $validated = $request->validate([
            'admin_notes' => ['required', 'string', 'max:2000'],
        ], [
            'admin_notes.required' => 'Alasan penolakan wajib diisi agar customer memahami kendalanya.',
        ]);

        $customOrder->update([
            'admin_notes' => $validated['admin_notes'],
            'status' => CustomOrder::STATUS_REJECTED,
        ]);

        return redirect()
            ->route('admin.custom_orders.show', $customOrder)
            ->with('status', 'Pengajuan custom order telah ditolak.');
    }

    public function destroy(CustomOrder $customOrder): RedirectResponse
    {
        $customOrder->delete();

        return redirect()
            ->route('admin.custom_orders.index')
            ->with('status', 'Arsip pengajuan custom order berhasil dihapus.');
    }
}
