<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="x-apple-disable-message-reformatting">
<title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background:#eef2ff;font-family:Inter,Segoe UI,Helvetica,Arial,sans-serif;color:#0f172a;-webkit-text-size-adjust:100%;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">{{ $preheader }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#eef2ff;">
  <tr>
    <td align="center" style="padding:36px 12px;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;background:#ffffff;border-radius:24px;overflow:hidden;">

        <!-- Gradient header with the logo -->
        <tr>
          <td style="background-color:{{ $primary }};background-image:linear-gradient(120deg,{{ $primary }} 0%,#7c3aed 55%,#06b6d4 100%);padding:28px 36px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
              <tr>
                <td style="vertical-align:middle;">
                  <img src="{{ $logo }}" alt="{{ $siteName }}" height="40" style="display:block;border:0;outline:none;height:40px;width:auto;">
                </td>
                <td align="right" style="vertical-align:middle;font-size:12px;letter-spacing:0.12em;text-transform:uppercase;color:#e0e7ff;font-weight:700;">Study · Plan · Pass</td>
              </tr>
            </table>
          </td>
        </tr>

        <!-- Hero: icon and headline -->
        <tr>
          <td align="center" style="padding:40px 36px 6px;">
            <img src="{{ $icon }}" alt="" width="72" height="72" style="display:block;margin:0 auto 18px;border:0;width:72px;height:72px;">
            <h1 style="margin:0;font-size:24px;line-height:1.3;font-weight:700;color:#0f172a;">{{ $subject }}</h1>
          </td>
        </tr>

        <!-- Body -->
        <tr>
          <td style="padding:22px 40px 8px;font-size:16px;line-height:1.7;color:#334155;">
            {!! $body !!}
            @if ($signature !== '')
              <p style="margin:26px 0 0;color:#475569;">{!! nl2br(e($signature)) !!}</p>
            @endif
          </td>
        </tr>

        <!-- Gradient rule -->
        <tr>
          <td style="padding:28px 40px 0;">
            <div style="height:4px;border-radius:4px;background-color:#7c3aed;background-image:linear-gradient(90deg,#2563eb,#7c3aed,#06b6d4);font-size:0;line-height:0;">&nbsp;</div>
          </td>
        </tr>

        <!-- Footer -->
        <tr>
          <td style="padding:26px 40px 30px;background:#f8fafc;font-size:13px;line-height:1.7;color:#64748b;">
            @if ($footerNote !== '')<div style="margin-bottom:12px;">{{ $footerNote }}</div>@endif
            @if ($contactEmail !== '' || $contactPhone !== '')
              <div style="margin-bottom:12px;">
                @if ($contactEmail !== '')<a href="mailto:{{ $contactEmail }}" style="color:{{ $primary }};font-weight:600;text-decoration:none;">{{ $contactEmail }}</a>@endif
                @if ($contactPhone !== '')&nbsp;&nbsp;·&nbsp;&nbsp;{{ $contactPhone }}@endif
              </div>
            @endif
            @if (count($social))
              <div style="margin-bottom:12px;">
                @foreach ($social as $label => $url)
                  <a href="{{ $url }}" style="display:inline-block;margin-right:14px;color:{{ $primary }};font-weight:600;text-decoration:none;">{{ $label }}</a>
                @endforeach
              </div>
            @endif
            <div style="padding-top:14px;border-top:1px solid #e2e8f0;font-size:12px;color:#94a3b8;">© {{ $year }} {{ $siteName }}. {{ $tagline }}</div>
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
</body>
</html>
