<?php

namespace App\Http\Controllers;

use App\Mail\ReservasiBerhasilMail;
use App\Models\Layanan;
use App\Models\Reservasi;
use App\Models\Stylist;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReservasiController extends Controller
{
    /**
     * Membatalkan reservasi secara otomatis jika melewati batas 24 jam
     * dan masih berstatus 'Menunggu' dengan pembayaran 'Belum Lunas'.
     */
    private function autoCancelExpired(): void
    {
        Reservasi::where('status', 'Menunggu')
            ->where('status_pembayaran', 'Belum Lunas')
            ->where('created_at', '<=', Carbon::now()->subHours(24))
            ->update([
                'status' => 'Batal',
            ]);
    }

    public function create(Request $request)
    {
        $this->autoCancelExpired();

        $layanans = Layanan::with('kategori')->get();
        $stylists = Stylist::all();
        $selectedLayananId = $request->query('layanan_id');

        return view('reservasi.create', compact('layanans', 'stylists', 'selectedLayananId'));
    }

    /**
     * Endpoint API untuk mengecek ketersediaan slot jam secara real-time.
     */
    public function cekSlot(Request $request)
    {
        $this->autoCancelExpired();

        $tanggal = $request->query('tanggal');
        $stylistId = $request->query('stylist_id');
        $layananId = $request->query('layanan_id');

        if (!$tanggal) {
            return response()->json(['terisi' => []]);
        }

        // Ambil durasi layanan (default 60 menit jika belum dipilih)
        $durasi = 60;
        if ($layananId) {
            $layanan = Layanan::find($layananId);
            $durasi = $layanan?->durasi_menit ?? 60;
        }

        // Daftar slot jam operasional yang bisa dipilih (09:00 - 19:00)
        $daftarSlot = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00'];
        $jamTutup = Carbon::parse($tanggal . ' 20:00');
        $now = Carbon::now();

        // Ambil semua reservasi aktif pada tanggal tersebut
        $query = Reservasi::whereDate('tanggal', $tanggal)
            ->where('status', '!=', 'Batal');

        if (!empty($stylistId)) {
            $query->where('stylist_id', $stylistId);
        }

        $reservasis = $query->get(['jam_mulai', 'jam_selesai']);

        $jamTerisi = [];

        foreach ($daftarSlot as $slot) {
            $waktuMulai = Carbon::parse($tanggal . ' ' . $slot);
            $waktuSelesai = $waktuMulai->copy()->addMinutes($durasi);

            // 1. Jika hari ini dan jam sudah lewat, tandai tidak tersedia
            if ($waktuMulai->isToday() && $waktuMulai->lte($now)) {
                $jamTerisi[] = $slot;
                continue;
            }

            // 2. Jika melewati jam tutup salon (20:00 WIB), tandai tidak tersedia
            if ($waktuSelesai->gt($jamTutup)) {
                $jamTerisi[] = $slot;
                continue;
            }

            $mulaiStr = $waktuMulai->format('H:i:s');
            $selesaiStr = $waktuSelesai->format('H:i:s');

            // 3. Cek bentrok dengan reservasi yang sudah ada (hanya jika stylist dipilih)
            if (!empty($stylistId)) {
                foreach ($reservasis as $res) {
                    $resMulai = Carbon::parse($tanggal . ' ' . $res->jam_mulai)->format('H:i:s');
                    $resSelesai = Carbon::parse($tanggal . ' ' . $res->jam_selesai)->format('H:i:s');

                    if ($resMulai < $selesaiStr && $resSelesai > $mulaiStr) {
                        $jamTerisi[] = $slot;
                        break;
                    }
                }
            }
        }

        return response()->json([
            'terisi' => array_values(array_unique($jamTerisi)),
        ]);
    }

    public function store(Request $request)
    {
        $this->autoCancelExpired();

        $validated = $request->validate([
            'layanan_id' => ['required', 'exists:layanan,id'],
            'stylist_id' => ['nullable', 'exists:stylist,id'],
            'nama_pelanggan' => ['nullable', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required'],
            'catatan' => ['nullable', 'string'],
        ]);

        $user = Auth::user();
        $layanan = Layanan::findOrFail($validated['layanan_id']);
        $durasi = $layanan->durasi_menit ?? 60;

        // 1. Validasi jam operasional salon (09:00 - 20:00 WIB)
        $jamBuka = Carbon::parse($validated['tanggal'] . ' 09:00');
        $jamTutup = Carbon::parse($validated['tanggal'] . ' 20:00');
        $waktuMulai = Carbon::parse($validated['tanggal'] . ' ' . $validated['jam_mulai']);
        $waktuSelesai = $waktuMulai->copy()->addMinutes($durasi);

        if ($waktuMulai->lt($jamBuka) || $waktuSelesai->gt($jamTutup)) {
            return back()
                ->withInput()
                ->withErrors([
                    'jam_mulai' => 'Jam reservasi dan estimasi durasi layanan harus berada dalam jam operasional salon (09:00 – 20:00 WIB).',
                ]);
        }

        $jamMulaiStr = $waktuMulai->format('H:i:s');
        $jamSelesaiStr = $waktuSelesai->format('H:i:s');

        // 2. Validasi Anti Bentrok Jadwal (Anti Double-Booking) untuk Stylist yang dipilih
        if (!empty($validated['stylist_id'])) {
            $jadwalBentrok = Reservasi::where('stylist_id', $validated['stylist_id'])
                ->whereDate('tanggal', $validated['tanggal'])
                ->where('status', '!=', 'Batal')
                ->where(function ($query) use ($jamMulaiStr, $jamSelesaiStr) {
                    $query->where('jam_mulai', '<', $jamSelesaiStr)
                          ->where('jam_selesai', '>', $jamMulaiStr);
                })
                ->exists();

            if ($jadwalBentrok) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'jam_mulai' => 'Maaf, jadwal stylist pada tanggal dan rentang jam tersebut sudah terisi. Silakan pilih jam atau stylist lain.',
                    ]);
            }
        }

        $kode = 'NS-' . strtoupper(Str::random(6));

        $reservasi = Reservasi::create([
            'kode' => $kode,
            'user_id' => $user?->id,
            'layanan_id' => $validated['layanan_id'],
            'stylist_id' => $validated['stylist_id'] ?? null,
            'nama_pelanggan' => $request->input('nama_pelanggan') ?? $request->input('nama_pemesan') ?? $request->input('nama') ?? $user?->nama ?? $user?->name ?? 'Pelanggan',
            'no_hp' => $request->input('no_hp') ?? $request->input('telepon') ?? $user?->no_hp ?? '-',
            'tanggal' => $validated['tanggal'],
            'jam_mulai' => $waktuMulai->format('H:i'),
            'jam_selesai' => $waktuSelesai->format('H:i'),
            'catatan' => $validated['catatan'] ?? null,
            'status' => 'Menunggu',
            'metode_pembayaran' => 'Bayar di Salon',
            'status_pembayaran' => 'Belum Lunas',
        ]);

        // Kirim email tiket reservasi ke akun user yang sedang login
        if ($user && $user->email) {
            $reservasi->load(['layanan', 'stylist']);
            try {
                Mail::to($user->email)->send(new ReservasiBerhasilMail($reservasi));
            } catch (\Exception $e) {
                // Biarkan reservasi tetap sukses walau email gagal terkirim
            }
        }

        return redirect()->route('reservasi.show', $reservasi->kode)
            ->with('success', 'Reservasi berhasil dibuat!');
    }

    public function cek(Request $request)
    {
        $this->autoCancelExpired();

        $reservasi = null;

        if ($request->filled('kode')) {
            $kode = strtoupper(trim($request->query('kode')));
            $reservasi = Reservasi::with(['layanan', 'stylist'])
                ->where('kode', $kode)
                ->first();
        }

        return view('reservasi.cek', compact('reservasi'));
    }

    public function show($kode)
    {
        $this->autoCancelExpired();

        $reservasi = Reservasi::with(['layanan', 'stylist'])
            ->where('kode', $kode)
            ->firstOrFail();

        return view('reservasi.show', compact('reservasi'));
    }

    public function uploadPembayaran(Request $request, $kode)
    {
        $this->autoCancelExpired();

        $reservasi = Reservasi::where('kode', $kode)->firstOrFail();

        if ($reservasi->status === 'Batal') {
            return back()->with('error', 'Reservasi ini telah dibatalkan secara otomatis karena melewati batas waktu 24 jam. Silakan buat reservasi baru.');
        }

        if ($request->metode_pembayaran === 'QRIS' && $reservasi->created_at->copy()->addHours(24)->isPast()) {
            return back()->withErrors([
                'metode_pembayaran' => 'Batas waktu pembayaran QRIS (24 jam) telah berakhir. Silakan buat reservasi baru.',
            ]);
        }

        $request->validate([
            'metode_pembayaran' => ['required', 'in:Bayar di Salon,Transfer Bank,QRIS'],
            'bukti_pembayaran' => ['required_unless:metode_pembayaran,Bayar di Salon', 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'bukti_pembayaran.required_unless' => 'Silakan unggah bukti transfer/QRIS (JPG/PNG maks 2MB).',
        ]);

        $data = [
            'metode_pembayaran' => $request->metode_pembayaran,
        ];

        if ($request->hasFile('bukti_pembayaran')) {
            if ($reservasi->bukti_pembayaran && Storage::disk('public')->exists($reservasi->bukti_pembayaran)) {
                Storage::disk('public')->delete($reservasi->bukti_pembayaran);
            }

            $data['bukti_pembayaran'] = $request->file('bukti_pembayaran')->store('bukti-pembayaran', 'public');

            // Verifikasi otomatis instan khusus QRIS, sedangkan Transfer Bank menunggu verifikasi admin
            if ($request->metode_pembayaran === 'QRIS') {
                $data['status_pembayaran'] = 'Lunas';
                if ($reservasi->status === 'Menunggu') {
                    $data['status'] = 'Dikonfirmasi';
                }
            } else {
                $data['status_pembayaran'] = 'Menunggu Verifikasi';
            }
        } else {
            $data['status_pembayaran'] = 'Belum Lunas';
        }

        $reservasi->update($data);

        $pesanSukses = $request->metode_pembayaran === 'QRIS'
            ? 'Pembayaran QRIS berhasil diverifikasi otomatis! Status reservasi Anda kini Dikonfirmasi & Lunas.'
            : 'Konfirmasi pembayaran berhasil disimpan!';

        return back()->with('success', $pesanSukses);
    }

    public function riwayat()
    {
        $this->autoCancelExpired();

        $reservasis = Reservasi::with(['layanan', 'stylist'])
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('reservasi.riwayat', compact('reservasis'));
    }

    public function batal($kode)
    {
        $reservasi = Reservasi::where('kode', $kode)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if ($reservasi->status === 'Menunggu') {
            $reservasi->update(['status' => 'Batal']);
            return back()->with('success', 'Reservasi berhasil dibatalkan.');
        }

        return back()->with('error', 'Reservasi tidak dapat dibatalkan.');
    }
}