<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 0; size: 960pt 540pt; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #222; }
    .lamina { position: relative; width: 960pt; height: 540pt; overflow: hidden; page-break-after: always; background: #fff; }
    .lamina:last-child { page-break-after: auto; }
    .caja { position: absolute; border: 1.2pt solid #d71920; border-radius: 12pt; background: #fff5f5; }
    .rojo { background: #d71920; color: #fff; }
    .abs { position: absolute; }
    .titulo-rojo { font-size: 26pt; font-weight: bold; color: #d71920; }
    .etq { font-size: 17pt; font-weight: bold; color: #d71920; }
    .txt { font-size: 10.5pt; color: #222; }
    .peq { font-size: 9.5pt; color: #222; }
</style>
</head>
<body>

{{-- Portada --}}
<div class="lamina">
    <div class="abs" style="left:0;top:0;width:960pt;height:540pt;background:#d71920;"></div>
    <div class="abs" style="left:60pt;top:60pt;width:300pt;height:142pt;background:#fff;border-radius:14pt;padding:10pt;">
        <img src="{{ $logo }}" style="width:280pt;height:132pt;">
    </div>
    <div class="abs" style="left:60pt;top:236pt;width:120pt;height:4pt;background:#fff;"></div>
    <div class="abs" style="left:60pt;top:256pt;width:840pt;color:#fff;font-size:38pt;font-weight:bold;">{{ $titulo }}</div>
    <div class="abs" style="left:60pt;top:310pt;width:840pt;color:#fff;font-size:20pt;">{{ $subtitulo }}</div>
    @if ($agencia)
        <div class="abs" style="left:60pt;top:350pt;width:840pt;color:#fff;font-size:14pt;">Preparado para: {{ $agencia }}</div>
    @endif
    <div class="abs" style="left:60pt;top:470pt;width:840pt;color:#fff;font-size:11pt;">{{ count($laminas) }} {{ count($laminas) === 1 ? 'valla' : 'vallas' }} · Precios en dólares</div>
</div>

@foreach ($laminas as $l)
@php
    $conCoord = (bool) $l['coordenadas'];
    $mTop = $conCoord ? 318 : 326;
    $tTop = $mTop + 48;
    $dTop = $tTop + 72;
    $disp = $l['disponibilidad'] ? explode(':', $l['disponibilidad'], 2) : null;
@endphp
<div class="lamina">

    <img src="{{ $fondo }}" class="abs" style="left:0;top:0;width:960pt;height:540pt;">

    {{-- Código --}}
    <div class="abs" style="left:14pt;top:14pt;border:1pt solid #d71920;border-radius:3pt;padding:2pt 8pt;font-size:9pt;background:#fff;">COD: <b>{{ $l['codigo'] }}</b></div>

    {{-- Logo --}}
    <img src="{{ $logoLamina }}" class="abs" style="left:60pt;top:44pt;width:200pt;height:94pt;">

    {{-- Ubicación --}}
    <div class="caja" style="left:20pt;top:150pt;width:277pt;height:{{ $conCoord ? '60' : '148' }}pt;padding:8pt 10pt;text-align:center;">
        <div class="etq">UBICACIÓN:</div>
        <div class="txt" style="margin-top:3pt;">{{ \Illuminate\Support\Str::limit($l['ubicacion'], 150) }}</div>
    </div>

    {{-- Geolocalización --}}
    @if ($conCoord)
    <div class="caja" style="left:20pt;top:238pt;width:277pt;height:52pt;padding:8pt 10pt;text-align:center;">
        <div class="etq">GEOLOCALIZACIÓN:</div>
        <div class="txt" style="margin-top:4pt;font-weight:bold;">{{ $l['coordenadas'] }}</div>
    </div>
    @endif

    {{-- Medidas --}}
    <div class="caja" style="left:20pt;top:{{ $mTop }}pt;width:277pt;height:18pt;padding:7pt 10pt;text-align:center;">
        <span class="etq" style="font-size:15pt;">MEDIDAS:</span> <span class="txt">{{ $l['medidas'] }}</span>
    </div>

    {{-- Tabla de tráfico --}}
    <div class="abs rojo" style="left:20pt;top:{{ $tTop }}pt;width:200pt;height:16pt;padding:6pt 4pt;font-size:9pt;text-align:center;">Vehículos diarios</div>
    <div class="abs rojo" style="left:224pt;top:{{ $tTop }}pt;width:88pt;height:16pt;padding:6pt 4pt;font-size:9.5pt;font-weight:bold;text-align:center;">{{ $l['vehiculos'] ?? 'Consultar' }}</div>
    <div class="abs rojo" style="left:20pt;top:{{ $tTop + 30 }}pt;width:200pt;height:16pt;padding:6pt 4pt;font-size:9pt;text-align:center;">Vehículos al mes (aprox.)</div>
    <div class="abs rojo" style="left:224pt;top:{{ $tTop + 30 }}pt;width:88pt;height:16pt;padding:6pt 4pt;font-size:9.5pt;font-weight:bold;text-align:center;">{{ $l['vehiculos_mes'] ?? 'Consultar' }}</div>

    {{-- Disponibilidad --}}
    @if ($disp)
    <div class="abs" style="left:20pt;top:{{ $dTop }}pt;width:292pt;height:12pt;border:1pt solid #d71920;border-radius:3pt;background:#fff;padding:5pt 4pt;font-size:10pt;">
        <span style="color:#d71920;">{{ ucfirst(mb_strtolower(trim($disp[0]))) }}:</span> <b>{{ ucfirst(mb_strtolower(trim($disp[1] ?? ''))) }}</b>
    </div>
    @endif

    {{-- Nombre --}}
    <div class="abs rojo" style="left:450pt;top:28pt;width:470pt;height:18pt;border-radius:10pt;padding:10pt 10pt;font-size:17pt;font-weight:bold;text-align:center;">{{ \Illuminate\Support\Str::limit($l['nombre'], 60) }}</div>

    {{-- Foto --}}
    <div class="abs" style="left:392pt;top:76pt;width:532pt;height:344pt;border:3pt solid #fff;border-radius:18pt;background:#f1f1f1;padding:5pt;">
        @if ($l['foto'])
            <img src="{{ $l['foto'] }}" style="width:532pt;height:344pt;border-radius:14pt;">
        @else
            <div style="width:532pt;height:344pt;padding-top:150pt;text-align:center;color:#999;font-size:16pt;">Foto pendiente</div>
        @endif
    </div>

    {{-- Mapa de Costa Rica --}}
    <img src="{{ $mapa }}" class="abs" style="left:316pt;top:6pt;width:128pt;height:128pt;">

    {{-- Precios --}}
    @if ($l['renta'] !== null)
    <img src="{{ $etiqueta }}" class="abs" style="left:392pt;top:454pt;width:44pt;height:29pt;">
    <div class="abs" style="left:440pt;top:455pt;width:200pt;height:14pt;border:1pt solid #d71920;border-radius:3pt;background:#fff;padding:6pt 8pt;font-size:10.5pt;">
        <span style="color:#d71920;">Renta mensual:</span> <b>{{ $l['renta'] }}</b>
    </div>
    <div class="abs" style="left:668pt;top:455pt;width:228pt;height:14pt;border:1pt solid #d71920;border-radius:3pt;background:#fff;padding:6pt 8pt;font-size:10.5pt;">
        <span style="color:#d71920;">Impresión e instalación:</span> <b>{{ $l['instalacion'] }}</b>
    </div>
    @endif

    {{-- Pie --}}
    <div class="abs" style="left:18pt;top:508pt;width:500pt;font-size:8pt;color:#999;">Precios en dólares, más IVA · Sujetos a disponibilidad</div>
    <div class="abs" style="left:442pt;top:508pt;width:500pt;font-size:8pt;color:#999;text-align:right;">Publicidad Román · Megavallas &nbsp;&nbsp;|&nbsp;&nbsp; {{ $loop->iteration }} / {{ count($laminas) }}</div>
</div>
@endforeach

{{-- Contacto --}}
<div class="lamina">
    <div class="abs" style="left:0;top:0;width:960pt;height:540pt;background:#d71920;"></div>
    <div class="abs" style="left:60pt;top:60pt;width:300pt;height:142pt;background:#fff;border-radius:14pt;padding:10pt;">
        <img src="{{ $logo }}" style="width:280pt;height:132pt;">
    </div>
    <div class="abs" style="left:60pt;top:250pt;width:840pt;color:#fff;font-size:30pt;font-weight:bold;">Contáctenos</div>
    <div class="abs" style="left:60pt;top:310pt;width:840pt;color:#fff;font-size:18pt;">{{ $usuario->nombre }}</div>
    <div class="abs" style="left:60pt;top:345pt;width:840pt;color:#fff;font-size:14pt;">{{ $usuario->correo }}</div>
    <div class="abs" style="left:60pt;top:470pt;width:840pt;color:#fff;font-size:10pt;">Precios en dólares, más IVA. Sujetos a disponibilidad y a cambios sin previo aviso.</div>
</div>

</body>
</html>
