<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReservasiController extends Controller
{
    public function index(Request $request)
    {
        $query = Reservasi::with(['layanan', 'stylist'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('kode', 'like', "%{$search}%")
                  ->orWhere('nama_pelanggan', 'like', "%{$search}%")
                  ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $reservasis = $query->paginate(10)->withQueryString();

        return view('admin.reservasi.index', compact('reservasis'));
    }

    public function updateStatus(Request $request, Reservasi $reservasi)
    {
        $request->validate([
            'status' => ['required', 'in:Menunggu,Dikonfirmasi,Selesai,Batal'],
        ]);

        $reservasi->update([
            'status' => $request->status,
        ]);

        return back()->with('success', 'Status reservasi ' . $reservasi->kode . ' berhasil diperbarui.');
    }

    public function updatePembayaran(Request $request, Reservasi $reservasi)
    {
        $request->validate([
            'status_pembayaran' => ['required', 'in:Belum Lunas,Menunggu Verifikasi,Lunas'],
        ]);

        $reservasi->update([
            'status_pembayaran' => $request->status_pembayaran,
        ]);

        return back()->with('success', 'Status pembayaran reservasi ' . $reservasi->kode . ' berhasil diperbarui.');
    }

    public function destroy(Reservasi $reservasi)
    {
        if ($reservasi->bukti_pembayaran && Storage::disk('public')->exists($reservasi->bukti_pembayaran)) {
            Storage::disk('public')->delete($reservasi->bukti_pembayaran);
        }

        $reservasi->delete();

        return back()->with('success', 'Data reservasi berhasil dihapus.');
    }
}
