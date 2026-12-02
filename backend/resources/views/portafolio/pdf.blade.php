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
    .caja { position: absolute; border: 1.2pt solid #d71920; border-radius: 12pt; background: #fff; }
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
    <div class="abs" style="left:60pt;top:250pt;width:840pt;color:#fff;font-size:38pt;font-weight:bold;">{{ $titulo }}</div>
    <div class="abs" style="left:60pt;top:310pt;width:840pt;color:#fff;font-size:20pt;">{{ $subtitulo }}</div>
    @if ($agencia)
        <div class="abs" style="left:60pt;top:350pt;width:840pt;color:#fff;font-size:14pt;">Preparado para: {{ $agencia }}</div>
    @endif
    <div class="abs" style="left:60pt;top:470pt;width:840pt;color:#fff;font-size:11pt;">{{ count($laminas) }} {{ count($laminas) === 1 ? 'valla' : 'vallas' }} · Precios en dólares</div>
</div>

@foreach ($laminas as $l)
<div class="lamina">

    {{-- Código --}}
    <div class="abs" style="left:18pt;top:14pt;border:1pt solid #d71920;border-radius:4pt;padding:2pt 8pt;font-size:9pt;font-weight:bold;">COD &nbsp;<span style="color:#d71920;">{{ $l['codigo'] }}</span></div>

    {{-- Logo --}}
    <img src="{{ $logo }}" class="abs" style="left:60pt;top:46pt;width:210pt;height:99pt;">

    {{-- Ubicación --}}
    <div class="caja" style="left:18pt;top:158pt;width:270pt;height:{{ $l['coordenadas'] ? '66' : '104' }}pt;padding:8pt 10pt;text-align:center;">
        <div class="etq">UBICACIÓN:</div>
        <div class="txt" style="margin-top:3pt;">{{ \Illuminate\Support\Str::limit($l['ubicacion'], 150) }}</div>
    </div>

    {{-- Geolocalización --}}
    @if ($l['coordenadas'])
    <div class="caja" style="left:18pt;top:250pt;width:270pt;height:62pt;padding:8pt 10pt;text-align:center;">
        <div class="etq">GEOLOCALIZACIÓN:</div>
        <div class="txt" style="margin-top:4pt;font-weight:bold;">{{ $l['coordenadas'] }}</div>
    </div>
    @endif

    {{-- Medidas --}}
    <div class="caja" style="left:18pt;top:{{ $l['coordenadas'] ? '338' : '290' }}pt;width:270pt;height:28pt;padding:12pt 10pt;text-align:center;">
        <span class="etq" style="font-size:15pt;">MEDIDAS:</span> <span class="txt">{{ $l['medidas'] }}</span>
    </div>

    {{-- Disponibilidad --}}
    @if ($l['disponibilidad'])
    <div class="abs rojo" style="left:18pt;top:410pt;width:270pt;height:16pt;border-radius:10pt;padding:12pt 10pt;font-size:10.5pt;font-weight:bold;text-align:center;">{{ $l['disponibilidad'] }}</div>
    @endif

    {{-- Nombre --}}
    <div class="abs rojo" style="left:330pt;top:16pt;width:592pt;height:20pt;border-radius:10pt;padding:9pt 10pt;font-size:17pt;font-weight:bold;text-align:center;">{{ \Illuminate\Support\Str::limit($l['nombre'], 60) }}</div>

    {{-- Foto --}}
    <div class="abs" style="left:326pt;top:64pt;width:620pt;height:350pt;border:3pt solid #e6e6e6;border-radius:14pt;background:#f1f1f1;padding:5pt;">
        @if ($l['foto'])
            <img src="{{ $l['foto'] }}" style="width:610pt;height:340pt;border-radius:10pt;">
        @else
            <div style="width:610pt;height:340pt;padding-top:150pt;text-align:center;color:#999;font-size:16pt;">Foto pendiente</div>
        @endif
    </div>

    {{-- Datos inferiores --}}
    <div class="abs" style="left:326pt;top:432pt;width:173pt;height:16pt;border:1pt solid #d71920;border-radius:5pt;padding:9pt 8pt;font-size:9.5pt;text-align:center;">
        Vehículos diarios: <b>{{ $l['vehiculos'] ?? 'Consultar' }}</b>
    </div>
    @if ($l['renta'] !== null)
    <div class="abs" style="left:508pt;top:432pt;width:178pt;height:16pt;border:1pt solid #d71920;border-radius:5pt;padding:9pt 8pt;font-size:9.5pt;text-align:center;">
        Renta mensual: <b style="color:#d71920;">{{ $l['renta'] }}</b>
    </div>
    <div class="abs" style="left:696pt;top:432pt;width:240pt;height:16pt;border:1pt solid #d71920;border-radius:5pt;padding:9pt 6pt;font-size:9pt;text-align:center;">
        Impresión e instalación: <b style="color:#d71920;">{{ $l['instalacion'] }}</b>
    </div>
    @endif

    <div class="abs" style="left:18pt;top:508pt;width:924pt;font-size:8pt;color:#999;text-align:right;">Publicidad Román · Megavallas</div>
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
