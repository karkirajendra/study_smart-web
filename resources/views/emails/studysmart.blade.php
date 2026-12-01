<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="x-apple-disable-message-reformatting">
<title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background:#eef2f7;font-family:Arial,Helvetica,sans-serif;color:#0f172a;-webkit-text-size-adjust:100%;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">{{ $preheader }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#eef2f7;">
  <tr>
    <td align="center" style="padding:32px 12px;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;background:#ffffff;border-radius:16px;overflow:hidden;">
        <tr>
          <td style="background:{{ $primary }};padding:26px 32px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
              <td style="vertical-align:middle;">
                <img src="{{ $logo }}" alt="{{ $siteName }}" height="38" style="display:block;border:0;outline:none;text-decoration:none;height:38px;width:auto;">
              </td>
            </tr></table>
          </td>
        </tr>
        <tr>
          <td style="padding:36px 32px 12px;font-size:16px;line-height:1.65;color:#1e293b;">
            {!! $body !!}
            @if ($signature !== '')
              <p style="margin:28px 0 0;color:#475569;">{!! nl2br(e($signature)) !!}</p>
            @endif
          </td>
        </tr>
        <tr>
          <td style="padding:24px 32px 32px;">
            <div style="border-top:1px solid #e2e8f0;padding-top:20px;font-size:12px;line-height:1.7;color:#64748b;">
              @if ($footerNote !== '')<div style="margin-bottom:10px;">{{ $footerNote }}</div>@endif
              @if ($contactEmail !== '' || $contactPhone !== '')
                <div>
                  @if ($contactEmail !== '')Contact: <a href="mailto:{{ $contactEmail }}" style="color:{{ $primary }};text-decoration:none;">{{ $contactEmail }}</a>@endif
                  @if ($contactPhone !== '')&nbsp;·&nbsp;{{ $contactPhone }}@endif
                </div>
              @endif
              @if (count($social))
                <div style="margin-top:10px;">
                  @foreach ($social as $label => $url)
                    <a href="{{ $url }}" style="color:{{ $primary }};text-decoration:none;margin-right:12px;">{{ $label }}</a>
                  @endforeach
                </div>
              @endif
              <div style="margin-top:12px;">© {{ $year }} {{ $siteName }}. {{ $tagline }}</div>
            </div>
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
</body>
</html>
