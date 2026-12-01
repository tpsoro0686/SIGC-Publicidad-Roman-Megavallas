/**
 * "Mi día": lo que el ejecutivo tiene que atender hoy (solo lo suyo).
 */

import * as api from "./api.js";

function t(texto) {

    const div = document.createElement("div");

    div.textContent = String(texto ?? "");

    return div.innerHTML;

}

function cuando(dias) {

    if (dias < 0) return { texto: `venció hace ${-dias} ${-dias === 1 ? "día" : "días"}`, clase: "text-bg-danger" };

    if (dias === 0) return { texto: "vence hoy", clase: "text-bg-danger" };

    if (dias === 1) return { texto: "vence mañana", clase: "text-bg-danger" };

    return { texto: `vence en ${dias} días`, clase: dias <= 7 ? "text-bg-warning" : "text-bg-secondary" };

}

function badge(dias) {

    const c = cuando(dias);

    return `<span class="badge ${c.clase}">${c.texto}</span>`;

}

function vacio(texto) {

    return `<p class="text-muted small mb-0">&#10003; ${texto}</p>`;

}

function tarjeta(titulo, cantidad, cuerpo) {

    return `

        <div class="col-lg-6">
            <div class="sigc-dashboard-card h-100">
                <h4>${titulo} <span class="badge text-bg-light border ms-1">${cantidad}</span></h4>
                <div style="max-height:260px;overflow-y:auto">${cuerpo}</div>
            </div>
        </div>

    `;

}

function renderRenovar(lista) {

    if (!lista.length) return vacio("No tienes contratos por vencer.");

    return lista.map((c) => {

        const urgente = c.vallas[0];

        return `
            <div class="border-bottom py-2">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <strong>${t(c.cliente)}</strong>
                        <div class="small text-muted">${c.vallas.length} ${c.vallas.length === 1 ? "valla" : "vallas"} por vencer · ${badge(c.dias)}</div>
                    </div>
                    <a class="btn btn-sm sigc-btn-primary flex-shrink-0" href="../contratos/contratos.html?renovar=${urgente.contrato_id}">Renovar</a>
                </div>
                <div class="small text-muted mt-1">
                    ${c.vallas.map((v) => `<a class="text-decoration-none" href="../contratos/contratos.html?ver=${v.contrato_id}">${t(v.valla)}</a> (${cuando(v.dias).texto})`).join(" · ")}
                </div>
            </div>`;

    }).join("");

}

function renderReservas(lista) {

    if (!lista.length) return vacio("No tienes reservas activas.");

    return lista.map((r) => `
        <div class="d-flex justify-content-between align-items-center gap-2 border-bottom py-2">
            <div>
                <strong>${t(r.valla)}</strong> · ${t(r.cliente)}
                <div class="small">${badge(r.dias)}</div>
            </div>
            <a class="btn btn-sm btn-outline-secondary flex-shrink-0" href="../reservas/reservas.html?convertir=${r.id}">Convertir</a>
        </div>`).join("");

}

function renderEspera(lista) {

    if (!lista.length) return vacio("Ninguna valla de tu lista de espera se ha liberado.");

    return lista.map((e) => `
        <div class="d-flex justify-content-between align-items-center gap-2 border-bottom py-2">
            <div><strong>${t(e.valla)}</strong> se liberó y quedó reservada para ${t(e.cliente)}</div>
            <a class="btn btn-sm btn-outline-secondary flex-shrink-0" href="../reservas/reservas.html?convertir=${e.reserva_id}">Convertir</a>
        </div>`).join("");

}

function renderSolicitudes(lista) {

    if (!lista.length) return vacio("No hay solicitudes nuevas.");

    return lista.map((s) => `
        <div class="d-flex justify-content-between align-items-center gap-2 border-bottom py-2">
            <div>
                <strong>${t(s.nombre)}</strong> <span class="text-muted small">${t(s.codigo)}</span>
                ${s.dias_sin_atender >= 1 ? `<div class="small text-danger">Lleva ${s.dias_sin_atender} ${s.dias_sin_atender === 1 ? "día" : "días"} sin atender</div>` : ""}
            </div>
            <a class="btn btn-sm btn-outline-secondary flex-shrink-0" href="../solicitudes/solicitudes.html?ver=${s.id}">Ver</a>
        </div>`).join("");

}

export async function cargarMiDia() {

    const seccion = document.getElementById("seccionMiDia");

    try {

        const d = await api.obtenerMiDia();

        const r = d.resumen;

        document.getElementById("miDiaResumen").innerHTML = [
            ["Mis clientes", r.clientes],
            ["Mis vallas", r.vallas],
            ["Mis reservas", r.reservas],
            ["Por renovar", r.por_renovar],
            ["Solicitudes nuevas", r.solicitudes]
        ].map(([etiqueta, valor]) => `<span class="badge text-bg-light border fs-6 fw-normal">${etiqueta}: <strong>${valor}</strong></span>`).join(" ");

        document.getElementById("miDiaTarjetas").innerHTML =
            tarjeta(`Contratos por renovar (próximos ${d.dias_aviso} días)`, r.por_renovar, renderRenovar(d.renovar))
            + tarjeta("Mis reservas", r.reservas, renderReservas(d.reservas))
            + tarjeta("Lista de espera: vallas liberadas", d.espera.length, renderEspera(d.espera))
            + tarjeta("Solicitudes nuevas del portal", r.solicitudes, renderSolicitudes(d.solicitudes));

        seccion.classList.remove("d-none");

    }

    catch (error) {

        console.error(error);

    }

}
