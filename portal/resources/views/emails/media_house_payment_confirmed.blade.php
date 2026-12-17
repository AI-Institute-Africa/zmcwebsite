<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Registration payment confirmed</title>
</head>
<body style="margin:0; padding:0; background:#f1f5f9;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9; padding:24px 0;">
    <tr>
      <td align="center">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px; width:100%; background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; overflow:hidden; font-family:Arial, sans-serif; color:#0f172a;">
          <tr>
            <td style="background:#14532d; color:#ffffff; padding:20px 24px;">
              <div style="font-size:18px; font-weight:bold;">Zimbabwe Media Commission</div>
              <div style="font-size:12px; color:#d1fae5;">Registration payment confirmed</div>
            </td>
          </tr>
          <tr>
            <td style="padding:24px;">
              <h1 style="font-size:18px; margin:0 0 12px;">Payment received</h1>
              <p style="margin:0 0 12px; line-height:1.6;">Dear {{ $contactName }},</p>
              <p style="margin:0 0 12px; line-height:1.6;">
                We confirm receipt of the registration fee for your media house application
                (Reference: <strong>{{ $application->reference }}</strong>@if($application->receipt_number), Receipt: <strong>{{ $application->receipt_number }}</strong>@endif).
              </p>
              <p style="margin:0 0 12px; line-height:1.6;">
                Your application has moved to production. Once the registration certificate is generated,
                a soft copy (PDF) will be emailed to this address. You can also collect the printed certificate
                at the ZMC offices.
              </p>
              <p style="margin:0 0 12px; line-height:1.6;">
                Keep your reference number for any follow-up.
              </p>
              <p style="margin:0; line-height:1.6;">
                Zimbabwe Media Commission<br>
                {{ config('organization.head_office_address') }}<br>
                {{ config('organization.public_email') }} · {{ config('organization.public_phone') }}
              </p>
            </td>
          </tr>
          <tr>
            <td style="background:#f8fafc; padding:14px 24px; font-size:11px; color:#64748b;">
              This is an automated message from the ZMC portal.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
