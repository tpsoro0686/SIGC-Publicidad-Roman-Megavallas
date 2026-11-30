<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
</head>
<body style="margin:0; padding:0; background:#F4F5F7; font-family: Arial, sans-serif; color:#23252B;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#F4F5F7; padding:24px 0;">
        <tr>
            <td align="center">
                <table width="520" cellpadding="0" cellspacing="0" style="background:#fff; border-radius:12px; overflow:hidden;">
                    <tr>
                        <td style="background:#E31E24; padding:18px 24px;">
                            <span style="color:#fff; font-weight:800; font-size:16px;">PUBLICIDAD ROMÁN MEGAVALLAS</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;">
                            <h2 style="margin:0 0 4px; font-size:18px;">Hola {{ $usuario->nombre }}, esto es lo que tienes pendiente hoy</h2>
                            <p style="color:#7A7E8C; font-size:13px; margin:0 0 20px;">
                                {{ now()->format('d/m/Y') }} · Lo más urgente va primero
                            </p>

                            <table width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">
                                @foreach ($avisos as $aviso)
                                    @php
                                        $color = match ($aviso['urgencia']) {
                                            'alta' => '#C8102E',
                                            'media' => '#C77700',
                                            default => '#7A7E8C',
                                        };
                                        $etiqueta = match ($aviso['urgencia']) {
                                            'alta' => 'URGENTE',
                                            'media' => 'PRONTO',
                                            default => 'INFORMACIÓN',
                                        };
                                    @endphp
                                    <tr>
                                        <td style="padding:10px 0; border-top:1px solid #ECEDF1;">
                                            <span style="font-size:11px; font-weight:700; color:{{ $color }};">{{ $etiqueta }}</span><br>
                                            <strong>{{ $aviso['titulo'] }}</strong><br>
                                            <span style="color:#7A7E8C; font-size:13px;">{{ $aviso['detalle'] }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </table>

                            <p style="margin:24px 0 0;">
                                <a href="{{ $urlSistema }}" style="background:#E31E24; color:#fff; padding:10px 18px; border-radius:8px; text-decoration:none; font-weight:700; font-size:14px;">Abrir el sistema</a>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
