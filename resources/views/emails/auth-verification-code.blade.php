<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lem3alam verification code</title>
</head>
<body style="margin:0;padding:24px;background:#f8fafc;font-family:Arial,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;overflow:hidden;">
        <tr>
            <td style="padding:32px;background:linear-gradient(135deg,#0e355a 0%,#11999e 100%);color:#ffffff;">
                <p style="margin:0 0 8px;font-size:12px;letter-spacing:0.18em;text-transform:uppercase;opacity:0.8;">Lem3alam</p>
                <h1 style="margin:0;font-size:28px;line-height:1.2;">Verification Code</h1>
            </td>
        </tr>
        <tr>
            <td style="padding:32px;">
                <p style="margin:0 0 16px;font-size:16px;line-height:1.7;">
                    Use the following verification code to complete your registration. This code expires in {{ $ttlMinutes }} minutes.
                </p>
                <div style="margin:24px 0;padding:18px 20px;border-radius:16px;background:#eff6ff;border:1px solid #bfdbfe;text-align:center;">
                    <span style="display:inline-block;font-size:34px;letter-spacing:0.35em;font-weight:700;color:#0e355a;">{{ $code }}</span>
                </div>
                <p style="margin:0;font-size:14px;line-height:1.7;color:#475569;">
                    If you did not request this code, you can safely ignore this email.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
