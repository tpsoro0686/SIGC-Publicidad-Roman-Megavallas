/**
 * ==========================================
 * Render del panel de detalle de una valla
 * (estilo "flyer" de Publicidad Román)
 * ==========================================
 */

import { badgeEstado } from "./badges.js";
import { esc } from "../../../core/helpers/html.js";
import { TIPOS_PRECIO, getTipoPrecio, rentaSegunTipo } from "../../../core/precios.js";

function formatearMoneda(monto) {

    if (monto === null || monto === undefined) {

        return "No definido";

    }

    return `$${Number(monto).toLocaleString("en-US", { minimumFractionDigits: 2 })}`;

}

function formatearFecha(fecha) {

    if (!fecha) {

        return "-";

    }

    return new Date(fecha).toLocaleDateString("es-CR");

}

function formatCoordenada(decimal) {

    if (decimal === null || decimal === undefined) {

        return "No definida";

    }

    return Number(decimal).toFixed(6);

}

// Valla cargada ya ocupada, todavía sin contrato/reserva en el sistema
function bloqueOcupacionInicial(valla) {

    if (valla.contrato_activo || valla.reserva_activa || (!valla.ocupada_hasta && !valla.ocupada_nota)) {

        return "";

    }

    return `

        <div class="sigc-detalle-seccion">
            <h4>Ocupación registrada</h4>
            <dl class="sigc-detalle-lista">
                ${valla.ocupada_nota ? `<dt>Nota</dt><dd>${esc(valla.ocupada_nota)}</dd>` : ""}
                ${valla.ocupada_hasta ? `<dt>Disponible desde</dt><dd>${formatearFecha(valla.ocupada_hasta)}</dd>` : ""}
            </dl>
            <p class="text-muted small mb-0">Dato de la carga inicial. Se reemplaza al crear el contrato o la reserva.</p>
        </div>

    `;

}

function bloqueReserva(reserva) {

    if (!reserva) {

        return "";

    }

    return `

        <div class="sigc-detalle-seccion">
            <h4>Reserva activa</h4>
            <dl class="sigc-detalle-lista">
                <dt>Ejecutivo</dt>
                <dd>${reserva.ejecutivo}</dd>
                <dt>Fecha de reserva</dt>
                <dd>${formatearFecha(reserva.fecha_reserva)}</dd>
                <dt>Vence</dt>
                <dd>${formatearFecha(reserva.fecha_vencimiento)}</dd>
            </dl>
        </div>

    `;

}

function bloqueContrato(contrato) {

    if (!contrato) {

        return "";

    }

    const indefinido = contrato.dias_restantes === null || contrato.dias_restantes === undefined;

    const vencido = !indefinido && contrato.dias_restantes < 0;

    const textoRestante = indefinido

        ? "Indefinido (sin fecha de término)"

        : vencido

            ? `Vencido hace ${Math.abs(contrato.dias_restantes)} día(s)`

            : `${contrato.dias_restantes} día(s) restantes`;

    return `

        <div class="sigc-detalle-seccion">
            <h4>Contrato activo</h4>
            <dl class="sigc-detalle-lista">
                <dt>Cliente</dt>
                <dd>${contrato.cliente}</dd>
                <dt>Ejecutivo</dt>
                <dd>${contrato.ejecutivo || "Sin asignar"}</dd>
                <dt>Monto</dt>
                <dd>${formatearMoneda(contrato.monto_usd)}${contrato.plazo_meses ? ` / ${contrato.plazo_meses} meses` : ""}</dd>
                <dt>Vigencia</dt>
                <dd>${formatearFecha(contrato.fecha_inicio)} &rarr; ${contrato.fecha_fin ? formatearFecha(contrato.fecha_fin) : "Indefinido"}</dd>
                <dt>Tiempo restante</dt>
                <dd class="${vencido ? "text-danger fw-bold" : ""}">${textoRestante}</dd>
            </dl>
        </div>

    `;

}

// Lista de espera: el contenido se llena aparte (se pide al servidor al abrir el detalle)
function bloqueListaEspera(valla) {

    if (!["Alquilada", "Reservada"].includes(valla.estado) && !valla.en_espera) {

        return "";

    }

    return `
        <div class="sigc-detalle-seccion">
            <h4>Lista de espera</h4>
            <div id="detalleListaEspera" class="small text-muted">Cargando...</div>
            ${["Alquilada", "Reservada"].includes(valla.estado) ? `
                <button type="button" class="btn btn-sm btn-outline-secondary mt-2" id="btnEsperaDetalle" data-espera-detalle="${valla.id}">
                    Agregar cliente a la lista de espera
                </button>
            ` : ""}
        </div>
    `;

}

function bloqueFoto(fotos) {

    const primera = fotos && fotos.length > 0 ? fotos[0] : null;

    if (primera) {

        return `<img class="sigc-flyer__foto" src="${primera.url}" alt="Foto de la valla">`;

    }

    return `
        <div class="sigc-flyer__foto sigc-flyer__foto--vacia">
            <i data-lucide="image-off"></i>
        </div>
    `;

}

// Pinta la lista de espera dentro del detalle (nombre, ejecutivo y fecha; sin datos de contacto)
export function renderListaEsperaDetalle(entradas) {

    const caja = document.getElementById("detalleListaEspera");

    if (!caja) {

        return;

    }

    if (!entradas.length) {

        caja.textContent = "Nadie en espera por esta valla.";

        return;

    }

    caja.classList.remove("text-muted");

    caja.innerHTML = `
        <ol class="ps-3 mb-0">
            ${entradas.map((e) => `
                <li class="mb-1">
                    <strong>${esc(e.cliente.nombre)}</strong>
                    <span class="text-muted">· Ejecutivo: ${esc(e.usuario.nombre)} · desde ${formatearFecha(e.creada_en)}</span>
                    ${e.nota ? `<div class="text-muted">${esc(e.nota)}</div>` : ""}
                </li>
            `).join("")}
        </ol>
    `;

}

export function renderDetalle(valla) {

    const contenedor = document.getElementById("detalleVallaBody");

    contenedor.innerHTML = `

        <div class="sigc-detalle-top">
            <div>
                <div class="sigc-detalle-codigo">${valla.codigo}</div>
                <div class="sigc-detalle-provincia">${valla.provincia?.nombre ?? "-"}</div>
            </div>
            ${badgeEstado(valla.estado)}
        </div>

        <div class="sigc-flyer">

            <div class="sigc-flyer__foto-wrap">

                <span class="sigc-flyer__cod">COD ${valla.codigo}</span>

                <div class="sigc-flyer__logo">
                    <i data-lucide="map-pin"></i>
                    <span>ROMÁN</span>
                </div>

                ${bloqueFoto(valla.fotos)}

            </div>

            <div class="sigc-flyer__titulo">${valla.referencia}</div>

            <div class="sigc-flyer__boxes">

                <div class="sigc-flyer__box">
                    <div class="sigc-flyer__box-label">Ubicación</div>
                    <div class="sigc-flyer__box-value">${valla.referencia}</div>
                </div>

                <div class="sigc-flyer__box">
                    <div class="sigc-flyer__box-label">Geolocalización</div>
                    <div class="sigc-flyer__box-value">Lat. ${formatCoordenada(valla.latitud)} &middot; Lon. ${formatCoordenada(valla.longitud)}</div>
                </div>

                <div class="sigc-flyer__box">
                    <div class="sigc-flyer__box-label">Medidas</div>
                    <div class="sigc-flyer__box-value">${valla.tamano ?? "No definidas"}</div>
                </div>

            </div>

            ${valla.disponible_el ? `
                <div class="sigc-flyer__disponible">Disponible el: ${formatearFecha(valla.disponible_el)}</div>
            ` : ""}

            ${valla.vehiculos_diarios ? `
                <div class="sigc-flyer__vehiculos">Vehículos diarios: <strong>${Number(valla.vehiculos_diarios).toLocaleString("es-CR")}</strong></div>
            ` : ""}

            <div class="sigc-flyer__precios">

                <div class="sigc-flyer__precio-box">
                    <div class="sigc-flyer__precio-label">Renta mensual &middot; ${TIPOS_PRECIO[getTipoPrecio()].nombre}</div>
                    <div class="sigc-flyer__precio-value">${formatearMoneda(rentaSegunTipo(valla.precio_normal))} <small>+ IVA</small></div>
                </div>

                <div class="sigc-flyer__precio-box">
                    <div class="sigc-flyer__precio-label">Impresión e instalación</div>
                    <div class="sigc-flyer__precio-value">${formatearMoneda(valla.precio_instalacion)}</div>
                </div>

            </div>

        </div>

        <div class="sigc-detalle-seccion">
            <h4>Información adicional</h4>
            <dl class="sigc-detalle-lista">
                <dt>Precio mínimo preaprobado</dt>
                <dd>${formatearMoneda(valla.precio_minimo)}</dd>
            </dl>
        </div>

        ${bloqueOcupacionInicial(valla)}

        ${bloqueReserva(valla.reserva_activa)}

        ${bloqueContrato(valla.contrato_activo)}

        ${bloqueListaEspera(valla)}

    `;

}