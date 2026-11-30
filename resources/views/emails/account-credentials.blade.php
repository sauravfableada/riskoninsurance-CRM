<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Riskon Insurance</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f1f5f9; padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="max-width:600px; width:100%; background-color:#ffffff; border-radius:12px; overflow:hidden; border:1px solid #e2e8f0;">
                    <!-- Header -->
                    <tr>
                        <td style="background-color:#0f172a; padding:26px 32px; text-align:left;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td>
                                        <span style="display:inline-block; font-size:20px; font-weight:700; color:#ffffff; letter-spacing:0.3px;">
                                            RISKON <span style="color:#f59e0b;">INSURANCE</span>
                                        </span>
                                        <div style="font-size:12px; color:#94a3b8; margin-top:4px;">
                                            CRM Account Onboarding
                                        </div>
                                    </td>
                                    <td align="right" valign="middle">
                                        <span style="display:inline-block; background-color:#1e293b; color:#f8fafc; border:1px solid #334155; font-size:12px; font-weight:600; padding:6px 12px; border-radius:999px;">
                                            {{ $roleLabel }}
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:32px;">
                            <h1 style="margin:0 0 12px 0; font-size:22px; font-weight:700; color:#0f172a;">
                                Hello {{ $userName }},
                            </h1>
                            <p style="margin:0 0 20px 0; font-size:15px; line-height:1.6; color:#334155;">
                                Your <strong>{{ $roleLabel }}</strong> account has been created on the <strong>Riskon Insurance CRM</strong>. Below are your login credentials to get started:
                            </p>

                            <!-- Credentials Table -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:24px;">
                                <tr>
                                    <td style="padding:14px 18px; border-bottom:1px solid #e2e8f0; width:36%; font-size:13px; font-weight:600; color:#64748b;">
                                        Full Name
                                    </td>
                                    <td style="padding:14px 18px; border-bottom:1px solid #e2e8f0; font-size:14px; font-weight:600; color:#0f172a;">
                                        {{ $userName }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:14px 18px; border-bottom:1px solid #e2e8f0; font-size:13px; font-weight:600; color:#64748b;">
                                        Email Address
                                    </td>
                                    <td style="padding:14px 18px; border-bottom:1px solid #e2e8f0; font-size:14px; color:#0f172a;">
                                        {{ $userEmail }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:14px 18px; border-bottom:1px solid #e2e8f0; font-size:13px; font-weight:600; color:#64748b;">
                                        Phone Number
                                    </td>
                                    <td style="padding:14px 18px; border-bottom:1px solid #e2e8f0; font-size:14px; color:#0f172a;">
                                        {{ $userPhone }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:14px 18px; font-size:13px; font-weight:600; color:#64748b;">
                                        Password
                                    </td>
                                    <td style="padding:14px 18px; font-size:14px; font-family:'Courier New', Courier, monospace; font-weight:700; color:#0f172a;">
                                        {{ $plainPassword }}
                                    </td>
                                </tr>
                            </table>

                            <!-- CTA Button -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px 0;">
                                <tr>
                                    <td align="right">
                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td align="center" style="border-radius:8px; background-color:#0f172a;">
                                                    <a href="{{ $loginUrl }}" target="_blank" style="display:inline-block; padding:13px 26px; font-size:14px; font-weight:600; color:#ffffff; text-decoration:none; border-radius:8px;">
                                                        Login to Riskon
                                                    </a>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- Security Note -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#fffbeb; border:1px solid #fde68a; border-radius:8px;">
                                <tr>
                                    <td style="padding:14px 16px; font-size:13px; line-height:1.5; color:#92400e;">
                                        <strong>Security Notice:</strong> For your account safety, please log in and change your password immediately from your profile settings. Never share your password with anyone.
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#f8fafc; padding:20px 32px; border-top:1px solid #e2e8f0; font-size:12px; line-height:1.6; color:#64748b;">
                            Need help signing in? Contact our support team at
                            <a href="mailto:{{ $supportEmail }}" style="color:#0f172a; font-weight:600; text-decoration:none;">{{ $supportEmail }}</a>.
                            <br>
                            &copy; {{ date('Y') }} Riskon Insurance. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
