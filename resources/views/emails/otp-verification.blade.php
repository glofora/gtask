<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>gTask Verification Code</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:16px;border:1px solid #e2e8f0;padding:32px;">
                    <tr>
                        <td>
                            <div style="display:inline-block;background:#4f46e5;color:#ffffff;font-weight:700;font-size:14px;padding:8px 14px;border-radius:10px;margin-bottom:20px;">
                                gTask
                            </div>

                            <h1 style="margin:0 0 12px;font-size:20px;font-weight:700;color:#0f172a;">
                                @if ($purpose === 'register')
                                    Verify your email address
                                @elseif ($purpose === 'password_reset')
                                    Reset your password
                                @else
                                    Confirm your sign in
                                @endif
                            </h1>

                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#475569;">
                                Hi {{ $recipientName }}, use the one-time verification code below to complete your
                                @if ($purpose === 'register')
                                    gTask registration.
                                @elseif ($purpose === 'password_reset')
                                    gTask password reset.
                                @else
                                    gTask sign in.
                                @endif
                            </p>

                            <div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:12px;padding:20px;text-align:center;margin:0 0 20px;">
                                <span style="font-size:32px;font-weight:800;letter-spacing:8px;color:#4f46e5;font-family:monospace;">
                                    {{ $code }}
                                </span>
                            </div>

                            <p style="margin:0 0 12px;font-size:13px;line-height:1.5;color:#64748b;">
                                This code expires in <strong>{{ $ttlMinutes }} minutes</strong> and can only be used once.
                            </p>

                            <p style="margin:0;font-size:12px;line-height:1.5;color:#94a3b8;">
                                If you did not request this code, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
