@extends('layouts.app')

@section('title', 'Detail Reservasi - Noona Salon')

@section('content')
<div class="max-w-xl mx-auto px-4 py-12">
    <div class="bg-white p-8 rounded-3xl shadow-sm border border-noona-blush">
        <div class="text-center border-b border-dashed border-gray-200 pb-6">
            <span class="text-xs font-bold uppercase tracking-widest text-noona-rose">Bukti Reservasi</span>
            <h1 class="font-serif text-3xl font-bold text-noona-dark mt-2">{{ $reservasi->kode }}</h1>
            <p class="text-xs text-noona-muted mt-1">Simpan kode ini untuk mengecek status reservasi Anda</p>

            <div class="mt-4 flex flex-wrap justify-center gap-2">
                @php
                    $badgeColor = match($reservasi->status) {
                        'Menunggu' => 'bg-amber-100 text-amber-800',
                        'Dikonfirmasi' => 'bg-blue-100 text-blue-800',
                        'Selesai' => 'bg-emerald-100 text-emerald-800',
                        'Batal' => 'bg-red-100 text-red-800',
                        default => 'bg-gray-100 text-gray-800',
                    };

                    $payBadgeColor = match($reservasi->status_pembayaran ?? 'Belum Lunas') {
                        'Lunas' => 'bg-emerald-100 text-emerald-800',
                        'Menunggu Verifikasi' => 'bg-amber-100 text-amber-800',
                        default => 'bg-rose-100 text-noona-rose',
                    };

                    // Nomor WhatsApp Admin (format 628...)
                    $waAdmin = '6282384784764';
                    $pesanWa = "Halo Admin Noona Salon, saya ingin konfirmasi reservasi:\n\n"
                        . "• Kode Booking: *{$reservasi->kode}*\n"
                        . "• Nama: {$reservasi->nama_pelanggan}\n"
                        . "• Layanan: {$reservasi->layanan->nama}\n"
                        . "• Stylist: " . ($reservasi->stylist->nama ?? 'Bebas / Tersedia') . "\n"
                        . "• Jadwal: " . \Carbon\Carbon::parse($reservasi->tanggal)->translatedFormat('d F Y') . " (" . substr($reservasi->jam_mulai, 0, 5) . " WIB)\n"
                        . "• Metode Bayar: " . ($reservasi->metode_pembayaran ?? 'Bayar di Salon') . "\n"
                        . "• Status Bayar: " . ($reservasi->status_pembayaran ?? 'Belum Lunas') . "\n\n"
                        . "Mohon dicek ya, terima kasih!";
                    $waUrl = "https://api.whatsapp.com/send?phone={$waAdmin}&text=" . rawurlencode($pesanWa);
                @endphp
                <span class="px-4 py-1.5 rounded-full text-xs font-bold {{ $badgeColor }}">
                    Status: {{ $reservasi->status }}
                </span>
                <span class="px-4 py-1.5 rounded-full text-xs font-bold {{ $payBadgeColor }}">
                    Pembayaran: {{ $reservasi->status_pembayaran ?? 'Belum Lunas' }}
                </span>
            </div>
        </div>

        <div class="py-6 space-y-3.5 text-sm">
            <div class="flex justify-between">
                <span class="text-noona-muted">Nama Pelanggan</span>
                <span class="font-semibold text-noona-dark">{{ $reservasi->nama_pelanggan }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-noona-muted">No. HP</span>
                <span class="font-semibold text-noona-dark">{{ $reservasi->no_hp }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-noona-muted">Layanan</span>
                <span class="font-semibold text-noona-dark">{{ $reservasi->layanan->nama }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-noona-muted">Stylist</span>
                <span class="font-semibold text-noona-dark">{{ $reservasi->stylist->nama ?? 'Bebas / Tersedia' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-noona-muted">Tanggal</span>
                <span class="font-semibold text-noona-dark">{{ \Carbon\Carbon::parse($reservasi->tanggal)->translatedFormat('d F Y') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-noona-muted">Waktu</span>
                <span class="font-semibold text-noona-dark">{{ substr($reservasi->jam_mulai, 0, 5) }} – {{ substr($reservasi->jam_selesai, 0, 5) }} WIB</span>
            </div>
            <div class="flex justify-between">
                <span class="text-noona-muted">Metode Pembayaran</span>
                <span class="font-semibold text-noona-dark">{{ $reservasi->metode_pembayaran ?? 'Bayar di Salon' }}</span>
            </div>
            <div class="flex justify-between border-t border-gray-100 pt-3">
                <span class="text-noona-muted">Total Biaya</span>
                <span class="font-bold text-base text-noona-rose">Rp {{ number_format($reservasi->layanan->harga, 0, ',', '.') }}</span>
            </div>
            @if($reservasi->catatan)
                <div class="pt-2">
                    <span class="text-noona-muted block mb-1">Catatan:</span>
                    <p class="bg-noona-cream p-3 rounded-xl text-xs text-noona-dark">{{ $reservasi->catatan }}</p>
                </div>
            @endif
        </div>

        {{-- SEKSI PEMBAYARAN & UPLOAD BUKTI --}}
        <div class="no-print border-t border-dashed border-gray-200 pt-6 pb-4">
            <h2 class="font-serif text-lg font-bold text-noona-dark">Konfirmasi Pembayaran</h2>
            <p class="text-xs text-noona-muted mt-0.5">Pilih pembayaran langsung di salon atau transfer/QRIS dengan melampirkan bukti bayar.</p>

            @if($reservasi->bukti_pembayaran)
                <div class="mt-4 bg-noona-cream p-4 rounded-2xl">
                    <p class="text-xs font-semibold text-noona-dark mb-2">Bukti Pembayaran Terunggah ({{ $reservasi->metode_pembayaran }}):</p>
                    <a href="{{ asset('storage/' . $reservasi->bukti_pembayaran) }}" target="_blank" class="inline-block">
                        <img src="{{ asset('storage/' . $reservasi->bukti_pembayaran) }}" alt="Bukti Pembayaran" class="h-40 rounded-xl border border-noona-blush object-cover hover:opacity-90 transition">
                    </a>
                    <p class="text-[11px] text-noona-muted mt-1">Klik gambar untuk memperbesar</p>
                </div>
            @endif

            @if(($reservasi->status_pembayaran ?? 'Belum Lunas') !== 'Lunas' && $reservasi->status !== 'Batal')
                <form action="{{ route('reservasi.pembayaran', $reservasi->kode) }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-noona-dark mb-1.5">Metode Pembayaran</label>
                        <select id="metode_pembayaran" name="metode_pembayaran" class="w-full rounded-xl border-noona-blush bg-noona-cream/40 text-sm text-noona-dark focus:border-noona-rose focus:ring-noona-rose">
                            <option value="Bayar di Salon" {{ ($reservasi->metode_pembayaran ?? '') === 'Bayar di Salon' ? 'selected' : '' }}>Bayar di Salon (Cash / Debit di Kasir)</option>
                            <option value="Transfer Bank" {{ ($reservasi->metode_pembayaran ?? '') === 'Transfer Bank' ? 'selected' : '' }}>Transfer Bank (BCA)</option>
                            <option value="QRIS" {{ ($reservasi->metode_pembayaran ?? '') === 'QRIS' ? 'selected' : '' }}>QRIS Noona Salon</option>
                        </select>
                        @error('metode_pembayaran')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- KOTAK TRANSFER BANK & TOMBOL SALIN REKENING --}}
                    <div id="transfer-box" class="hidden p-4 bg-noona-cream/70 border border-noona-blush rounded-2xl">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold text-noona-muted">Bank BCA • a.n. Noona Salon</p>
                                <p id="no-rekening" class="font-mono text-base font-bold text-noona-dark tracking-wide mt-0.5">1234567890</p>
                                <p class="text-xs text-noona-muted mt-1">
                                    Nominal: <span class="font-bold text-noona-rose">Rp {{ number_format($reservasi->layanan->harga, 0, ',', '.') }}</span>
                                </p>
                            </div>
                            <button type="button" id="btn-copy-rek" class="px-3.5 py-2 rounded-xl bg-white border border-noona-blush text-xs font-semibold text-noona-rose hover:bg-noona-blush/40 transition shadow-sm shrink-0">
                                Salin No. Rek
                            </button>
                        </div>
                    </div>

                    {{-- KOTAK QRIS, COUNTDOWN 24 JAM & TOMBOL UNDUH QRIS --}}
                    <div id="qris-box" class="hidden p-5 bg-noona-cream/70 border border-noona-blush rounded-2xl text-center">
                        <p class="text-sm font-bold text-noona-dark">Scan Kode QRIS Noona Salon</p>
                        <p class="text-xs text-noona-muted mt-0.5 mb-3">
                            Total Bayar: <span class="font-bold text-noona-rose">Rp {{ number_format($reservasi->layanan->harga, 0, ',', '.') }}</span>
                        </p>

                        <div class="inline-block px-4 py-1.5 mb-4 rounded-full bg-noona-rose text-white font-mono text-xs font-bold tracking-wider">
                            Batas Waktu: <span id="qris-countdown">24:00:00</span>
                        </div>

                        <div class="flex flex-col items-center">
                            <img src="/images/qris-noona.jpg"
                                 alt="QRIS Noona Salon"
                                 class="w-56 h-56 object-contain bg-white p-2.5 rounded-2xl border border-noona-blush shadow-sm">

                            <a href="/images/qris-noona.jpg"
                               download="QRIS-Noona-Salon.jpg"
                               class="mt-3 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-noona-blush text-xs font-semibold text-noona-rose hover:bg-noona-blush/40 transition shadow-sm">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3" />
                                </svg>
                                Unduh Kode QRIS
                            </a>
                        </div>

                        <p class="text-[11px] text-noona-muted mt-3">
                            Selesaikan pembayaran dalam 24 jam sejak reservasi dibuat, lalu unggah bukti bayar di bawah ini.
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-noona-dark mb-1.5">
                            Unggah Bukti Transfer / QRIS <span class="font-normal text-noona-muted">(Wajib jika non-tunai, JPG/PNG maks 2MB)</span>
                        </label>
                        <input id="input-bukti-bayar" type="file" name="bukti_pembayaran" accept="image/jpeg,image/png,image/jpg,image/webp" class="w-full text-xs text-noona-muted file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-noona-blush file:text-noona-rose hover:file:opacity-90 cursor-pointer">
                        
                        <p id="file-error-msg" class="hidden text-xs text-red-600 mt-1.5"></p>

                        {{-- KOTAK PREVIEW BUKTI PEMBAYARAN SEBELUM UPLOAD --}}
                        <div id="preview-container" class="hidden mt-3 p-3.5 bg-noona-cream/60 border border-noona-blush rounded-2xl">
                            <div class="flex items-center justify-between mb-2">
                                <span id="preview-filename" class="text-xs font-semibold text-noona-dark truncate max-w-[240px]">Pratinjau Bukti Bayar</span>
                                <button type="button" id="btn-remove-preview" class="text-xs font-semibold text-red-600 hover:underline">
                                    Hapus File
                                </button>
                            </div>
                            <img id="preview-image" src="#" alt="Pratinjau Bukti Pembayaran" class="max-h-56 w-auto mx-auto rounded-xl border border-noona-blush object-contain bg-white">
                        </div>

                        @error('bukti_pembayaran')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <button id="btn-submit-pembayaran" type="submit" class="w-full py-2.5 px-4 rounded-xl bg-noona-rose hover:opacity-95 text-white font-semibold text-sm transition shadow-sm">
                        Simpan Konfirmasi Pembayaran
                    </button>
                </form>
            @endif

            {{-- TOMBOL KONFIRMASI WHATSAPP ADMIN --}}
            @if($reservasi->status !== 'Batal')
                <div class="mt-4">
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
                       class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm transition shadow-sm flex items-center justify-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 fill-current" viewBox="0 0 24 24">
                            <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824z"/>
                        </svg>
                        Konfirmasi via WhatsApp Admin
                    </a>
                </div>
            @endif
        </div>

        <div class="no-print pt-4 border-t border-gray-100 flex flex-wrap justify-between items-center gap-3">
            <a href="{{ route('home') }}" class="text-sm font-medium text-noona-muted hover:text-noona-dark">← Kembali ke Beranda</a>

            <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-noona-cream border border-noona-blush text-xs font-bold text-noona-dark hover:bg-noona-blush/50 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-noona-rose" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                Cetak / Simpan Struk
            </button>

            <a href="{{ route('reservasi.cek') }}" class="text-sm font-semibold text-noona-rose hover:underline">Cek Kode Lain</a>
        </div>
    </div>
</div>

<style>
@media print {
    nav, footer, .no-print {
        display: none !important;
    }
    body {
        background: #ffffff !important;
    }
    .shadow-sm {
        box-shadow: none !important;
        border: 1px solid #e5e7eb !important;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const metodeSelect = document.getElementById('metode_pembayaran');
    const qrisBox = document.getElementById('qris-box');
    const transferBox = document.getElementById('transfer-box');
    const countdownEl = document.getElementById('qris-countdown');
    const submitBtn = document.getElementById('btn-submit-pembayaran');
    const copyRekBtn = document.getElementById('btn-copy-rek');
    const noRekEl = document.getElementById('no-rekening');

    const fileInput = document.getElementById('input-bukti-bayar');
    const previewContainer = document.getElementById('preview-container');
    const previewImage = document.getElementById('preview-image');
    const previewFilename = document.getElementById('preview-filename');
    const removePreviewBtn = document.getElementById('btn-remove-preview');
    const fileErrorMsg = document.getElementById('file-error-msg');

    const createdAt = new Date("{{ $reservasi->created_at->toIso8601String() }}").getTime();
    const deadline = createdAt + (24 * 60 * 60 * 1000);

    function togglePaymentBoxes() {
        if (!metodeSelect) return;
        const val = metodeSelect.value;

        if (qrisBox) {
            qrisBox.classList.toggle('hidden', val !== 'QRIS');
        }
        if (transferBox) {
            transferBox.classList.toggle('hidden', val !== 'Transfer Bank');
        }
        updateCountdown();
    }

    function updateCountdown() {
        if (!countdownEl) return;
        const now = new Date().getTime();
        const distance = deadline - now;
        const isQris = metodeSelect && metodeSelect.value === 'QRIS';

        if (distance <= 0) {
            countdownEl.textContent = "WAKTU HABIS (EXPIRED)";
            if (submitBtn) {
                if (isQris) {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
                } else {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            }
            return;
        }

        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        }

        const hours = Math.floor(distance / (1000 * 60 * 60));
        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((distance % (1000 * 60)) / 1000);

        countdownEl.textContent =
            String(hours).padStart(2, '0') + ":" +
            String(minutes).padStart(2, '0') + ":" +
            String(seconds).padStart(2, '0');
    }

    if (copyRekBtn && noRekEl) {
        copyRekBtn.addEventListener('click', function () {
            const rekText = noRekEl.textContent.trim();
            navigator.clipboard.writeText(rekText).then(() => {
                const originalText = copyRekBtn.textContent;
                copyRekBtn.textContent = 'Tersalin ✓';
                copyRekBtn.classList.add('bg-emerald-50', 'text-emerald-700', 'border-emerald-200');
                setTimeout(() => {
                    copyRekBtn.textContent = originalText;
                    copyRekBtn.classList.remove('bg-emerald-50', 'text-emerald-700', 'border-emerald-200');
                }, 2000);
            });
        });
    }

    if (fileInput && previewContainer && previewImage) {
        fileInput.addEventListener('change', function () {
            if (fileErrorMsg) {
                fileErrorMsg.classList.add('hidden');
                fileErrorMsg.textContent = '';
            }

            const file = this.files[0];
            if (!file) {
                previewContainer.classList.add('hidden');
                previewImage.src = '#';
                return;
            }

            const maxSize = 2 * 1024 * 1024;
            if (file.size > maxSize) {
                if (fileErrorMsg) {
                    fileErrorMsg.textContent = 'Ukuran gambar terlalu besar (maksimal 2MB). Silakan pilih file lain.';
                    fileErrorMsg.classList.remove('hidden');
                }
                this.value = '';
                previewContainer.classList.add('hidden');
                previewImage.src = '#';
                return;
            }

            const reader = new FileReader();
            reader.onload = function (e) {
                previewImage.src = e.target.result;
                if (previewFilename) {
                    previewFilename.textContent = file.name;
                }
                previewContainer.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        });

        if (removePreviewBtn) {
            removePreviewBtn.addEventListener('click', function () {
                fileInput.value = '';
                previewImage.src = '#';
                previewContainer.classList.add('hidden');
                if (fileErrorMsg) {
                    fileErrorMsg.classList.add('hidden');
                }
            });
        }
    }

    if (metodeSelect) {
        metodeSelect.addEventListener('change', togglePaymentBoxes);
        togglePaymentBoxes();
    }

    setInterval(updateCountdown, 1000);
});
</script>
@endsection