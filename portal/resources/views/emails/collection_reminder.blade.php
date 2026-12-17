<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Ready for collection</title>
</head>
<body style="margin:0; padding:0; background:#f1f5f9;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9; padding:24px 0;">
    <tr>
      <td align="center">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px; width:100%; background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; overflow:hidden; font-family:Arial, sans-serif; color:#0f172a;">
          <tr>
            <td style="background:#14532d; color:#ffffff; padding:20px 24px;">
              <div style="font-size:18px; font-weight:bold;">Zimbabwe Media Commission</div>
              <div style="font-size:12px; color:#d1fae5;">Collection notice</div>
            </td>
          </tr>
          <tr>
            <td style="padding:24px;">
              <h1 style="font-size:18px; margin:0 0 12px;">Your {{ $documentType }} is ready for collection</h1>
              <p style="margin:0 0 12px; line-height:1.6;">Dear {{ $user->name }},</p>
              <p style="margin:0 0 12px; line-height:1.6;">
                Your {{ $documentType }} (No: <strong>{{ $number ?: 'N/A' }}</strong>) is ready for collection at the ZMC offices.
              </p>
              @if($hasDigitalId)
                <p style="margin:0 0 12px; line-height:1.6;">
                  Your <strong>Digital ID</strong> is attached to this email as a PDF (front and back).
                  Please bring a valid ID when collecting.
                </p>
              @else
                <p style="margin:0 0 12px; line-height:1.6;">Please bring a valid ID for verification when collecting.</p>
              @endif
              <p style="margin:0 0 4px;"><strong>ZMC Head Office</strong></p>
              <p style="margin:0 0 12px; line-height:1.6;">{{ config('organization.head_office_address') }}</p>
              <p style="margin:0; line-height:1.6; color:#475569;">
                Contact us: {{ config('organization.public_email') }} · {{ config('organization.public_phone') }}
              </p>
            </td>
          </tr>
          <tr>
            <td style="background:#f8fafc; padding:14px 24px; font-size:11px; color:#64748b;">
              {{ config('app.name') }} · This is an automated message from the ZMC portal.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
