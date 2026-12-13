<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>gTask Team Invitation</title>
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
                                You're invited to gTask
                            </h1>

                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#475569;">
                                Hi {{ $invitedName }}, <strong>{{ $invitedBy->name }}</strong> invited you to collaborate in gTask with the
                                <strong style="text-transform:capitalize;">{{ $invitedRole }}</strong> role.
                            </p>

                            @if (count($workspaceNames) > 0)
                                <p style="margin:0 0 16px;font-size:13px;line-height:1.6;color:#475569;">
                                    <strong>Assigned workspaces:</strong> {{ implode(', ', $workspaceNames) }}
                                </p>
                            @endif

                            <p style="margin:0 0 24px;font-size:14px;line-height:1.6;color:#475569;">
                                Accept your invitation using <strong>Google Sign-In</strong> or by setting your password for <strong>{{ $invitedEmail }}</strong>.
                            </p>

                            <a href="{{ $acceptUrl ?? route('login') }}" style="display:inline-block;background:#4f46e5;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;padding:12px 20px;border-radius:10px;">
                                Accept Invitation
                            </a>

                            <p style="margin:20px 0 0;font-size:12px;line-height:1.5;color:#94a3b8;">
                                This invitation link expires in 7 days.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
