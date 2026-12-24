<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aktivasi Akun Perguruan Tinggi - ADUSA</title>
</head>
<body style="margin:0;padding:0;background-color:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f3f4f6;padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb;">
                    <tr>
                        <td style="background-color:#1e3a8a;padding:24px 32px;text-align:center;">
                            <h1 style="margin:0;color:#ffffff;font-size:22px;letter-spacing:0.5px;">ADUSA</h1>
                            <p style="margin:6px 0 0;color:#dbeafe;font-size:13px;">Aktivasi Akun Perguruan Tinggi</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 16px;font-size:15px;">Halo, <strong>{{ $admin->name }}</strong>,</p>
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#374151;">
                                Terima kasih telah mendaftarkan perguruan tinggi <strong>{{ $tenant->name }}</strong> di ADUSA.
                                Untuk mengaktifkan akun admin tenant Anda, silakan klik tombol di bawah ini:
                            </p>

                            <table width="100%" cellpadding="0" cellspacing="0" style="margin:24px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $activationUrl }}" style="display:inline-block;background-color:#2563eb;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:12px 28px;border-radius:8px;">
                                            Aktivasi Akun &amp; Tenant
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <div style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;margin-bottom:20px;">
                                <p style="margin:0 0 8px;font-size:13px;color:#475569;"><strong>Detail Pendaftaran:</strong></p>
                                <p style="margin:0 0 4px;font-size:13px;color:#334155;">Perguruan Tinggi: <strong>{{ $tenant->name }}</strong></p>
                                <p style="margin:0 0 4px;font-size:13px;color:#334155;">Username Admin: <strong>{{ $admin->username }}</strong></p>
                                <p style="margin:0;font-size:13px;color:#334155;">Kode Gabung Mahasiswa: <strong style="font-family:monospace;">{{ $tenant->join_code }}</strong></p>
                            </div>

                            <p style="margin:0 0 12px;font-size:12px;color:#6b7280;line-height:1.5;">
                                Link aktivasi ini berlaku selama <strong>24 jam</strong>. Jika tombol di atas tidak berfungsi, salin dan buka tautan berikut di browser Anda:
                            </p>
                            <p style="margin:0;font-size:12px;word-break:break-all;color:#2563eb;">
                                {{ $activationUrl }}
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f9fafb;padding:16px 32px;text-align:center;border-top:1px solid #e5e7eb;">
                            <p style="margin:0;font-size:12px;color:#9ca3af;">
                                Email ini dikirim otomatis oleh sistem ADUSA. Jika Anda tidak merasa mendaftar, abaikan email ini.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
