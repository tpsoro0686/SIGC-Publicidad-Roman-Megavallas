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

    if (dias < 0) return { texto: `venció hace ${-dias} ${-dias === 1 ? "día" : "días"}`, clase: "sigc-pill--rojo" };

    if (dias === 0) return { texto: "vence hoy", clase: "sigc-pill--rojo" };

    if (dias === 1) return { texto: "vence mañana", clase: "sigc-pill--rojo" };

    return { texto: `vence en ${dias} días`, clase: dias <= 7 ? "sigc-pill--ambar" : "sigc-pill--gris" };

}

function badge(dias) {

    const c = cuando(dias);

    return `<span class="sigc-pill ${c.clase}">${c.texto}</span>`;

}

function vacio(texto) {

    return `<div class="sigc-midia-ok"><i data-lucide="check-circle-2"></i><span>${texto}</span></div>`;

}

function panel(icono, color, titulo, cantidad, alerta, cuerpo) {

    return `

        <div class="col-lg-6">
            <div class="sigc-midia-panel">
                <h4 class="sigc-midia-panel__titulo">
                    <span class="sigc-midia-chip__icon sigc-stat-card__icon--${color}"><i data-lucide="${icono}"></i></span>
                    ${titulo}
                    <span class="sigc-midia-panel__cant ${alerta && cantidad > 0 ? "is-alerta" : ""}">${cantidad}</span>
                </h4>
                <div class="sigc-midia-lista">${cuerpo}</div>
            </div>
        </div>

    `;

}

function chip(icono, color, etiqueta, valor, alerta = false) {

    return `

        <div class="sigc-midia-chip ${alerta && valor > 0 ? "is-alerta" : ""}">
            <span class="sigc-midia-chip__icon sigc-stat-card__icon--${color}"><i data-lucide="${icono}"></i></span>
            <div>
                <div class="sigc-midia-chip__label">${etiqueta}</div>
                <div class="sigc-midia-chip__valor">${valor}</div>
            </div>
        </div>

    `;

}

function renderRenovar(lista) {

    if (!lista.length) return vacio("No tienes contratos por vencer.");

    return lista.map((c) => {

        const urgente = c.vallas[0];

        return `
            <div class="sigc-midia-fila">
                <div>
                    <strong>${t(c.cliente)}</strong> ${badge(c.dias)}
                    <div class="sigc-midia-fila__sub">
                        ${c.vallas.length} ${c.vallas.length === 1 ? "valla" : "vallas"}:
                        ${c.vallas.map((v) => `<a class="text-decoration-none" href="../contratos/contratos.html?ver=${v.contrato_id}">${t(v.valla)}</a> (${cuando(v.dias).texto})`).join(" · ")}
                    </div>
                </div>
                <a class="btn btn-sm sigc-btn-primary flex-shrink-0" href="../contratos/contratos.html?renovar=${urgente.contrato_id}">Renovar</a>
            </div>`;

    }).join("");

}

function renderReservas(lista) {

    if (!lista.length) return vacio("No tienes reservas activas.");

    return lista.map((r) => `
        <div class="sigc-midia-fila">
            <div>
                <strong>${t(r.valla)}</strong> · ${t(r.cliente)}
                <div class="sigc-midia-fila__sub">${badge(r.dias)}</div>
            </div>
            <a class="btn btn-sm btn-outline-secondary flex-shrink-0" href="../reservas/reservas.html?convertir=${r.id}">Convertir</a>
        </div>`).join("");

}

function renderEspera(lista) {

    if (!lista.length) return vacio("Ninguna valla de tu lista de espera se ha liberado.");

    return lista.map((e) => `
        <div class="sigc-midia-fila">
            <div><strong>${t(e.valla)}</strong> se liberó y quedó reservada para ${t(e.cliente)}</div>
            <a class="btn btn-sm btn-outline-secondary flex-shrink-0" href="../reservas/reservas.html?convertir=${e.reserva_id}">Convertir</a>
        </div>`).join("");

}

function renderSolicitudes(lista) {

    if (!lista.length) return vacio("No hay solicitudes nuevas.");

    return lista.map((s) => `
        <div class="sigc-midia-fila">
            <div>
                <strong>${t(s.nombre)}</strong> <span class="text-muted small">${t(s.codigo)}</span>
                ${s.dias_sin_atender >= 1 ? `<div class="sigc-midia-fila__sub" style="color:var(--sigc-red)">Lleva ${s.dias_sin_atender} ${s.dias_sin_atender === 1 ? "día" : "días"} sin atender</div>` : ""}
            </div>
            <a class="btn btn-sm btn-outline-secondary flex-shrink-0" href="../solicitudes/solicitudes.html?ver=${s.id}">Ver</a>
        </div>`).join("");

}

export async function cargarMiDia() {

    const seccion = document.getElementById("seccionMiDia");

    try {

        const d = await api.obtenerMiDia();

        const r = d.resumen;

        const fecha = new Date().toLocaleDateString("es-CR", { weekday: "long", day: "numeric", month: "long" });

        document.getElementById("miDiaFecha").textContent = fecha.charAt(0).toUpperCase() + fecha.slice(1);

        document.getElementById("miDiaResumen").innerHTML =
            chip("users", "blue", "Mis clientes", r.clientes)
            + chip("monitor", "rose", "Mis vallas", r.vallas)
            + chip("calendar-clock", "amber", "Mis reservas", r.reservas)
            + chip("repeat", "amber", "Por renovar", r.por_renovar, true)
            + chip("inbox", "green", "Solicitudes nuevas", r.solicitudes, true);

        document.getElementById("miDiaTarjetas").innerHTML =
            panel("repeat", "amber", `Contratos por renovar <span class="text-muted fw-normal small">(próximos ${d.dias_aviso} días)</span>`, r.por_renovar, true, renderRenovar(d.renovar))
            + panel("calendar-clock", "blue", "Mis reservas", r.reservas, false, renderReservas(d.reservas))
            + panel("hourglass", "green", "Lista de espera: vallas liberadas", d.espera.length, true, renderEspera(d.espera))
            + panel("inbox", "rose", "Solicitudes nuevas del portal", r.solicitudes, true, renderSolicitudes(d.solicitudes));

        seccion.classList.remove("d-none");

        window.lucide?.createIcons();

    }

    catch (error) {

        console.error(error);

    }

}
