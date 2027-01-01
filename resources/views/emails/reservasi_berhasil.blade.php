<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tiket Reservasi Noona Salon</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #fdf6f6; padding: 24px; color: #3d1c28;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 16px; border: 1px solid #f2d7df; overflow: hidden;">
        <div style="background-color: #6b1d35; color: #ffffff; padding: 20px; text-align: center;">
            <h1 style="margin: 0; font-size: 22px;">Noona Salon</h1>
            <p style="margin: 4px 0 0; font-size: 12px; opacity: 0.9;">Korean & Modern Hair Studio</p>
        </div>

        <div style="padding: 24px;">
            <p style="margin-top: 0;">Halo <strong>{{ $reservasi->nama_pelanggan }}</strong>,</p>
            <p style="font-size: 14px; line-height: 1.6;">
                Terima kasih telah melakukan reservasi di <strong>Noona Salon</strong>. Berikut detail tiket kunjungan Anda:
            </p>

            <div style="background: #fdf6f6; border: 1px dashed #d698aa; border-radius: 12px; padding: 16px; margin: 20px 0;">
                <p style="margin: 0 0 8px; font-size: 12px; color: #7d5a66;">KODE RESERVASI</p>
                <p style="margin: 0 0 16px; font-size: 22px; font-weight: bold; color: #6b1d35; letter-spacing: 1px;">
                    {{ $reservasi->kode }}
                </p>

                <table style="width: 100%; font-size: 13px; border-collapse: collapse;">
                    <tr>
                        <td style="padding: 4px 0; color: #7d5a66;">Layanan</td>
                        <td style="padding: 4px 0; text-align: right; font-weight: bold;">{{ $reservasi->layanan->nama ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 4px 0; color: #7d5a66;">Stylist</td>
                        <td style="padding: 4px 0; text-align: right; font-weight: bold;">{{ $reservasi->stylist->nama ?? 'Bebas / Tersedia' }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 4px 0; color: #7d5a66;">Tanggal</td>
                        <td style="padding: 4px 0; text-align: right; font-weight: bold;">{{ \Carbon\Carbon::parse($reservasi->tanggal)->format('d M Y') }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 4px 0; color: #7d5a66;">Jam</td>
                        <td style="padding: 4px 0; text-align: right; font-weight: bold;">
                            {{ substr($reservasi->jam_mulai, 0, 5) }} – {{ substr($reservasi->jam_selesai, 0, 5) }} WIB
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 4px 0; color: #7d5a66;">Total Estimasi</td>
                        <td style="padding: 4px 0; text-align: right; font-weight: bold; color: #6b1d35;">
                            Rp {{ number_format($reservasi->layanan->harga ?? 0, 0, ',', '.') }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 4px 0; color: #7d5a66;">Status</td>
                        <td style="padding: 4px 0; text-align: right; font-weight: bold;">{{ $reservasi->status }}</td>
                    </tr>
                </table>
            </div>

            <p style="font-size: 13px; color: #666; line-height: 1.5;">
                Mohon hadir 10 menit sebelum jadwal dimulai. Jika ada kendala atau ingin mengganti jadwal, silakan hubungi admin melalui tombol WhatsApp di halaman detail reservasi.
            </p>
        </div>

        <div style="background: #faf0f3; text-align: center; padding: 12px; font-size: 11px; color: #7d5a66;">
            © {{ date('Y') }} Noona Salon. Email ini dikirim otomatis, mohon tidak membalas.
        </div>
    </div>
</body>
</html>