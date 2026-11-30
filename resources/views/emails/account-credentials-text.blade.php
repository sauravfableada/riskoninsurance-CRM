Hello {{ $userName }},

Your {{ $roleLabel }} account has been created on Riskon Insurance CRM.

Login Credentials:
- Name: {{ $userName }}
- Email: {{ $userEmail }}
- Phone: {{ $userPhone }}
- Temporary Password: {{ $plainPassword }}

Login to Riskon: {{ $loginUrl }}

Security Notice:
For your security, please change your temporary password immediately after your first login.

Need help? Contact support at {{ $supportEmail }}.

© {{ date('Y') }} Riskon Insurance. All rights reserved.
