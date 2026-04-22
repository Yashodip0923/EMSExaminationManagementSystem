<x-mail::message>
# Security Verification Required

A recent action on your account requires Multi-Factor Authentication (MFA) to proceed.

Please use the following 6-digit security code to authenticate:

<div style="background-color: #f3f4f6; color: #1f2937; padding: 20px; font-size: 32px; font-weight: bold; text-align: center; letter-spacing: 8px; border-radius: 8px; margin: 30px 0;">
{{ $code }}
</div>

This code will expire in 10 minutes. If you did not request this verification, please secure your account immediately.

Thanks,<br>
{{ config('app.name') }} Security Team
</x-mail::message>
