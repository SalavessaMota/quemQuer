{!! $heading !!}

@foreach ($lines as $line)
{!! $line !!}

@endforeach
{!! $actionText !!}: {!! $actionUrl !!}

Recebes este email porque tens conta no {!! $appName !!}.@if ($preferencesUrl) Para deixares de receber estes avisos, desliga-os no teu perfil: {!! $preferencesUrl !!}@else Este aviso é sempre enviado, porque diz respeito a uma doação tua.@endif
