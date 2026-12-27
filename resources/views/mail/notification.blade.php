<!DOCTYPE html>
<html lang="pt-PT" xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="x-apple-disable-message-reformatting">
<title>{{ $heading }}</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f8f1;">
<div style="display:none; font-size:1px; mso-line-height-rule:exactly; line-height:1px; max-height:0; max-width:0; opacity:0; overflow:hidden; mso-hide:all;">{{ $lines[0] ?? $heading }}</div>
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#f4f8f1; mso-table-lspace:0pt; mso-table-rspace:0pt;">
<tr>
<td align="center" style="padding-top:32px; padding-right:16px; padding-bottom:32px; padding-left:16px;">
<!--[if mso]><table role="presentation" cellpadding="0" cellspacing="0" border="0" width="600" align="center"><tr><td><![endif]-->
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="width:100%; max-width:600px; background-color:#ffffff; mso-table-lspace:0pt; mso-table-rspace:0pt;">
<tr>
<td style="padding-top:28px; padding-right:32px; padding-bottom:0; padding-left:32px; font-family:Arial, Helvetica, sans-serif; font-size:18px; mso-line-height-rule:exactly; line-height:24px; font-weight:bold; color:#3a5234;">{{ $appName }}</td>
</tr>
<tr>
<td style="padding-top:20px; padding-right:32px; padding-bottom:0; padding-left:32px; font-family:Arial, Helvetica, sans-serif; font-size:24px; mso-line-height-rule:exactly; line-height:30px; font-weight:bold; color:#1d261b;">{{ $heading }}</td>
</tr>
@foreach ($lines as $line)
<tr>
<td style="padding-top:16px; padding-right:32px; padding-bottom:0; padding-left:32px; font-family:Arial, Helvetica, sans-serif; font-size:16px; mso-line-height-rule:exactly; line-height:24px; color:#3b4339;">{{ $line }}</td>
</tr>
@endforeach
<tr>
<td style="padding-top:28px; padding-right:32px; padding-bottom:0; padding-left:32px;">
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="mso-table-lspace:0pt; mso-table-rspace:0pt;">
<tr>
<td align="center" bgcolor="#47663f" style="background-color:#47663f; border-radius:24px; padding-top:13px; padding-right:28px; padding-bottom:13px; padding-left:28px; mso-padding-alt:13px 28px 13px 28px;">
<a href="{{ $actionUrl }}" style="font-family:Arial, Helvetica, sans-serif; font-size:16px; mso-line-height-rule:exactly; line-height:20px; font-weight:bold; color:#ffffff; text-decoration:none;">{{ $actionText }}</a>
</td>
</tr>
</table>
</td>
</tr>
<tr>
<td style="padding-top:28px; padding-right:32px; padding-bottom:28px; padding-left:32px; font-family:Arial, Helvetica, sans-serif; font-size:13px; mso-line-height-rule:exactly; line-height:20px; color:#5f665c;">Recebes este email porque tens conta no {{ $appName }}.@if ($preferencesUrl) Se não quiseres receber estes avisos, <a href="{{ $preferencesUrl }}" style="color:#47663f; text-decoration:underline;">desliga-os no teu perfil</a>.@else Este aviso é sempre enviado, porque diz respeito a uma doação tua.@endif</td>
</tr>
</table>
<!--[if mso]></td></tr></table><![endif]-->
</td>
</tr>
</table>
</body>
</html>
