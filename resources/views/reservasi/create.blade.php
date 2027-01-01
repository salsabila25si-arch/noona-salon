@extends('layouts.app')

@section('title', 'Reservasi Jadwal - Noona Salon')

@section('content')
<div class="max-w-2xl mx-auto px-4 py-12">
    <div class="bg-white p-8 md:p-10 rounded-3xl shadow-sm border border-noona-blush">
        {{-- HEADER FORM --}}
        <div class="text-center border-b border-dashed border-gray-200 pb-6 mb-7">
            <span class="inline-block px-3.5 py-1 rounded-full bg-noona-blush/50 text-[11px] font-bold uppercase tracking-widest text-noona-rose">
                Member Exclusive Booking
            </span>
            <h1 class="font-serif text-3xl font-bold text-noona-dark mt-2.5">Reservasi Jadwal</h1>
            <p class="text-xs text-noona-muted mt-1.5">
                Pilih layanan, stylist, tanggal, dan slot jam kunjungan Anda (Jam Operasional: 09:00 – 20:00 WIB).
            </p>
        </div>

        {{-- KOTAK ALERT VALIDASI ERROR KHAS LARAVEL --}}
        @if ($errors->any())
            <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
                <p class="font-bold flex items-center gap-1.5">
                    <span>⚠️</span> Reservasi belum dapat diproses:
                </p>
                <ul class="list-disc list-inside space-y-0.5 pl-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('reservasi.store') }}" method="POST" class="space-y-6">
            @csrf

            {{-- PILIH LAYANAN --}}
            <div>
                <label for="layanan_id" class="block text-xs font-bold uppercase tracking-wider text-noona-dark mb-2">
                    1. Pilih Layanan Perawatan
                </label>
                <select id="layanan_id" name="layanan_id" required
                    class="w-full rounded-2xl border-noona-blush bg-noona-cream/40 px-4 py-3 text-sm font-medium text-noona-dark focus:border-noona-rose focus:ring-noona-rose">
                    @foreach($layanans as $layanan)
                        <option value="{{ $layanan->id }}"
                            data-nama="{{ $layanan->nama }}"
                            data-harga="{{ $layanan->harga }}"
                            data-durasi="{{ $layanan->durasi_menit ?? 60 }}"
                            {{ (old('layanan_id', $selectedLayananId) == $layanan->id) ? 'selected' : '' }}>
                            {{ $layanan->nama }} — Rp {{ number_format($layanan->harga, 0, ',', '.') }} ({{ $layanan->durasi_menit ?? 60 }} mnt)
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- PILIH STYLIST --}}
            <div>
                <label for="stylist_id" class="block text-xs font-bold uppercase tracking-wider text-noona-dark mb-2">
                    2. Pilih Stylist
                </label>
                <select id="stylist_id" name="stylist_id"
                    class="w-full rounded-2xl border-noona-blush bg-noona-cream/40 px-4 py-3 text-sm font-medium text-noona-dark focus:border-noona-rose focus:ring-noona-rose">
                    <option value="" data-nama="Bebas / Stylist Tersedia">Bebas / Stylist Tersedia</option>
                    @foreach($stylists as $stylist)
                        <option value="{{ $stylist->id }}"
                            data-nama="{{ $stylist->nama }}"
                            {{ old('stylist_id') == $stylist->id ? 'selected' : '' }}>
                            {{ $stylist->nama }} {{ $stylist->spesialisasi ? '(' . $stylist->spesialisasi . ')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- DATA PEMESAN (AUTO-FILL PROFIL MEMBER) --}}
            <div class="p-4 rounded-2xl bg-noona-cream/60 border border-noona-blush/80 space-y-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-noona-dark">
                        3. Data Pemesan
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                        ✓ Terisi Otomatis dari Akun
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="nama_pelanggan" class="block text-xs font-semibold text-noona-muted mb-1">Nama Lengkap</label>
                        <input id="nama_pelanggan" type="text" name="nama_pelanggan"
                            value="{{ old('nama_pelanggan', Auth::user()->nama ?? Auth::user()->name ?? '') }}" required
                            class="w-full rounded-xl border-noona-blush bg-white px-3.5 py-2.5 text-sm font-medium text-noona-dark focus:border-noona-rose focus:ring-noona-rose">
                    </div>
                    <div>
                        <label for="no_hp" class="block text-xs font-semibold text-noona-muted mb-1">Nomor HP / WhatsApp</label>
                        <input id="no_hp" type="text" name="no_hp"
                            value="{{ old('no_hp', Auth::user()->no_hp ?? '') }}" required
                            class="w-full rounded-xl border-noona-blush bg-white px-3.5 py-2.5 text-sm font-medium text-noona-dark focus:border-noona-rose focus:ring-noona-rose">
                    </div>
                </div>
            </div>

            {{-- TANGGAL KUNJUNGAN --}}
            <div>
                <label for="tanggal" class="block text-xs font-bold uppercase tracking-wider text-noona-dark mb-2">
                    4. Tanggal Kunjungan
                </label>
                <input id="tanggal" type="date" name="tanggal"
                    min="{{ date('Y-m-d') }}"
                    value="{{ old('tanggal', date('Y-m-d')) }}" required
                    class="w-full rounded-2xl border-noona-blush bg-noona-cream/40 px-4 py-3 text-sm font-medium text-noona-dark focus:border-noona-rose focus:ring-noona-rose">
            </div>

            {{-- SLOT JAM MULAI INTERAKTIF (09:00 - 19:00 WIB) --}}
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-noona-dark">
                        5. Pilih Slot Jam Mulai (WIB)
                    </label>
                    <span class="text-[11px] font-semibold text-noona-rose">Buka 09:00 – 20:00 WIB</span>
                </div>

                @php
                    $slots = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00'];
                    $selectedSlot = old('jam_mulai', '10:00');
                @endphp

                <div class="grid grid-cols-3 sm:grid-cols-4 gap-2.5">
                    @foreach($slots as $slot)
                        <label class="slot-label cursor-pointer">
                            <input type="radio" name="jam_mulai" value="{{ $slot }}"
                                class="peer sr-only slot-radio"
                                {{ $selectedSlot === $slot ? 'checked' : '' }} required>
                            <div class="slot-box py-2.5 px-3 rounded-xl border border-noona-blush bg-noona-cream/30 text-center text-sm font-bold text-noona-dark transition
                                peer-checked:bg-noona-rose peer-checked:text-white peer-checked:border-noona-rose peer-checked:shadow-sm
                                hover:bg-noona-blush/40"
                                data-slot="{{ $slot }}">
                                {{ $slot }}
                            </div>
                        </label>
                    @endforeach
                </div>

                <p id="info-slot" class="text-[11px] text-noona-muted mt-2.5">
                    Mengecek ketersediaan slot jam...
                </p>
            </div>

            {{-- CATATAN TAMBAHAN --}}
            <div>
                <label for="catatan" class="block text-xs font-bold uppercase tracking-wider text-noona-dark mb-2">
                    6. Catatan untuk Stylist <span class="font-normal text-noona-muted">(Opsional)</span>
                </label>
                <textarea id="catatan" name="catatan" rows="2"
                    placeholder="Contoh: Ingin potongan layer sebahu, atau alergi produk tertentu..."
                    class="w-full rounded-2xl border-noona-blush bg-noona-cream/40 px-4 py-3 text-sm text-noona-dark focus:border-noona-rose focus:ring-noona-rose">{{ old('catatan') }}</textarea>
            </div>

            {{-- KARTU RINGKASAN ESTIMASI OTOMATIS --}}
            <div class="p-5 rounded-2xl bg-noona-blush/35 border border-noona-blush flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <p id="summary-layanan" class="font-bold text-sm text-noona-dark">Potong Rambut</p>
                    <p id="summary-waktu" class="text-xs text-noona-muted mt-0.5">Estimasi selesai: 10:45 WIB • Stylist: Bebas</p>
                </div>
                <div class="sm:text-right">
                    <span class="text-[11px] uppercase tracking-wider font-semibold text-noona-muted block">Total Estimasi</span>
                    <span id="summary-harga" class="font-serif text-xl font-bold text-noona-rose">Rp 60.000</span>
                </div>
            </div>

            {{-- TOMBOL SUBMIT --}}
            <button type="submit" id="btn-submit"
                class="w-full py-3.5 px-6 rounded-2xl bg-noona-rose hover:opacity-95 text-white font-bold text-sm tracking-wide transition shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                Konfirmasi & Buat Reservasi →
            </button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const layananSelect = document.getElementById('layanan_id');
    const stylistSelect = document.getElementById('stylist_id');
    const tanggalInput = document.getElementById('tanggal');
    const slotRadios = document.querySelectorAll('.slot-radio');
    const infoSlot = document.getElementById('info-slot');
    const btnSubmit = document.getElementById('btn-submit');

    const summaryLayanan = document.getElementById('summary-layanan');
    const summaryWaktu = document.getElementById('summary-waktu');
    const summaryHarga = document.getElementById('summary-harga');

    function formatRupiah(angka) {
        return 'Rp ' + Number(angka).toLocaleString('id-ID');
    }

    function hitungJamSelesai(jamMulai, durasiMenit) {
        const [jam, menit] = jamMulai.split(':').map(Number);
        const totalMenit = (jam * 60) + menit + Number(durasiMenit);
        const jamAkhir = Math.floor(totalMenit / 60) % 24;
        const menitAkhir = totalMenit % 60;
        return String(jamAkhir).padStart(2, '0') + ':' + String(menitAkhir).padStart(2, '0');
    }

    function updateSummary() {
        if (!layananSelect) return;
        const selectedLayanan = layananSelect.options[layananSelect.selectedIndex];
        const namaLayanan = selectedLayanan.getAttribute('data-nama') || '';
        const harga = selectedLayanan.getAttribute('data-harga') || 0;
        const durasi = selectedLayanan.getAttribute('data-durasi') || 60;

        let namaStylist = 'Bebas';
        if (stylistSelect) {
            const selectedStylist = stylistSelect.options[stylistSelect.selectedIndex];
            namaStylist = selectedStylist.getAttribute('data-nama') || 'Bebas';
        }

        let jamMulai = null;
        slotRadios.forEach(radio => {
            if (radio.checked && !radio.disabled) {
                jamMulai = radio.value;
            }
        });

        if (summaryLayanan) summaryLayanan.textContent = namaLayanan + ' (' + durasi + ' menit)';
        if (summaryHarga) summaryHarga.textContent = formatRupiah(harga);

        if (jamMulai) {
            const jamSelesai = hitungJamSelesai(jamMulai, durasi);
            if (summaryWaktu) summaryWaktu.textContent = 'Jadwal: ' + jamMulai + ' – ' + jamSelesai + ' WIB • Stylist: ' + namaStylist;
            if (btnSubmit) btnSubmit.disabled = false;
        } else {
            if (summaryWaktu) summaryWaktu.textContent = 'Tidak ada slot jam tersedia pada tanggal ini • Stylist: ' + namaStylist;
            if (btnSubmit) btnSubmit.disabled = true;
        }
    }

    async function cekKetersediaanSlot() {
        const tanggal = tanggalInput ? tanggalInput.value : '';
        const stylistId = stylistSelect ? stylistSelect.value : '';
        const layananId = layananSelect ? layananSelect.value : '';

        if (!tanggal) return;

        if (infoSlot) {
            infoSlot.textContent = 'Mengecek ketersediaan slot jam...';
            infoSlot.className = 'text-[11px] text-noona-muted mt-2.5';
        }

        try {
            const params = new URLSearchParams({
                tanggal: tanggal,
                stylist_id: stylistId,
                layanan_id: layananId
            });

            const response = await fetch(`{{ route('reservasi.cek-slot') }}?${params.toString()}`);
            const data = await response.json();
            const jamTerisi = data.terisi || [];

            let adaSlotTerpilih = false;
            let slotTersediaPertama = null;
            let jumlahTersedia = 0;

            slotRadios.forEach(radio => {
                const label = radio.closest('.slot-label');
                const box = label.querySelector('.slot-box');
                const slot = box.getAttribute('data-slot');

                if (jamTerisi.includes(slot)) {
                    radio.disabled = true;
                    radio.checked = false;
                    label.classList.remove('cursor-pointer');
                    label.classList.add('cursor-not-allowed');
                    box.classList.remove('hover:bg-noona-blush/40', 'bg-noona-cream/30', 'text-noona-dark');
                    box.classList.add('bg-gray-100', 'text-gray-400', 'border-gray-200', 'line-through');
                    box.innerHTML = `${slot}<span class="block text-[9px] font-semibold no-underline">Penuh</span>`;
                } else {
                    jumlahTersedia++;
                    radio.disabled = false;
                    label.classList.remove('cursor-not-allowed');
                    label.classList.add('cursor-pointer');
                    box.classList.remove('bg-gray-100', 'text-gray-400', 'border-gray-200', 'line-through');
                    box.classList.add('hover:bg-noona-blush/40', 'bg-noona-cream/30', 'text-noona-dark');
                    box.textContent = slot;

                    if (!slotTersediaPertama) slotTersediaPertama = radio;
                    if (radio.checked) adaSlotTerpilih = true;
                }
            });

            // Jika slot yang sebelumnya dipilih ternyata penuh, otomatis pilih slot tersedia pertama
            if (!adaSlotTerpilih && slotTersediaPertama) {
                slotTersediaPertama.checked = true;
            }

            if (infoSlot) {
                if (jumlahTersedia === 0) {
                    infoSlot.textContent = 'Semua slot pada tanggal ini sudah penuh atau sudah lewat. Silakan pilih tanggal atau stylist lain.';
                    infoSlot.className = 'text-[11px] font-semibold text-red-600 mt-2.5';
                } else if (jamTerisi.length > 0) {
                    infoSlot.textContent = `${jumlahTersedia} slot tersedia (${jamTerisi.length} slot penuh / tidak tersedia).`;
                    infoSlot.className = 'text-[11px] text-noona-muted mt-2.5';
                } else {
                    infoSlot.textContent = 'Semua slot jam tersedia!';
                    infoSlot.className = 'text-[11px] font-semibold text-emerald-700 mt-2.5';
                }
            }
        } catch (error) {
            if (infoSlot) {
                infoSlot.textContent = 'Gagal memuat ketersediaan jam. Pastikan koneksi aktif lalu coba lagi.';
                infoSlot.className = 'text-[11px] text-red-600 mt-2.5';
            }
        }

        updateSummary();
    }

    if (layananSelect) layananSelect.addEventListener('change', cekKetersediaanSlot);
    if (stylistSelect) stylistSelect.addEventListener('change', cekKetersediaanSlot);
    if (tanggalInput) tanggalInput.addEventListener('change', cekKetersediaanSlot);
    slotRadios.forEach(radio => radio.addEventListener('change', updateSummary));

    // Jalankan pengecekan slot pertama kali saat halaman dibuka
    cekKetersediaanSlot();
});
</script>
@endsection