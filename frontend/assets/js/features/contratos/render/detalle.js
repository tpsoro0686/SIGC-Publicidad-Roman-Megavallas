/**
 * ==========================================
 * Render del panel de detalle de un contrato
 * ==========================================
 */

import { badgeEstado } from "./badges.js";

export function renderDetalle(contrato, puedeAsignar = false, puedeGestionarContrato = true) {

    const contenedor = document.getElementById("detalleContratoBody");

    contenedor.innerHTML = `

        <div class="sigc-detalle-top">
            <div>
                <div class="sigc-detalle-codigo">${contrato.codigo}</div>
                <div class="sigc-detalle-provincia">${contrato.valla.codigo} &middot; ${contrato.valla.referencia}</div>
            </div>
            ${badgeEstado(contrato.estado)}
        </div>

        <div class="sigc-detalle-seccion">
            <h4>Información del contrato</h4>
            <dl class="sigc-detalle-lista">
                <dt>Cliente</dt>
                <dd>${contrato.cliente.nombre}</dd>
                ${contrato.cliente.contacto_nombre ? `<dt>Contacto</dt><dd>${contrato.cliente.contacto_nombre}${contrato.cliente.contacto_telefono ? ` · ${contrato.cliente.contacto_telefono}` : ""}</dd>` : ""}
                <dt>Ejecutivo</dt>
                <dd>${contrato.usuario ? contrato.usuario.nombre : "Sin asignar"}</dd>
                <dt>Monto total</dt>
                <dd>$${Number(contrato.monto_usd).toLocaleString("en-US", { minimumFractionDigits: 2 })}</dd>
                <dt>Monto mensual</dt>
                <dd>$${Number(contrato.monto_mensual).toLocaleString("en-US", { minimumFractionDigits: 2 })}</dd>
                <dt>Plazo</dt>
                <dd>${contrato.plazo_meses ? `${contrato.plazo_meses} meses` : "Indefinido"}</dd>
                <dt>Vigencia</dt>
                <dd>${contrato.fecha_inicio || "-"} &rarr; ${contrato.fecha_fin || "Indefinido"}</dd>
            </dl>
        </div>

        <div class="sigc-detalle-seccion d-flex gap-2 flex-wrap">

            ${contrato.estado === "Activo" && puedeGestionarContrato ? `
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnFinalizarContrato" data-id="${contrato.id}">Finalizar antes</button>
            ` : ""}

            ${puedeAsignar ? `
                <button type="button" class="btn btn-outline-primary btn-sm" id="btnAsignarEjecutivo" data-id="${contrato.id}">${contrato.usuario ? "Cambiar ejecutivo" : "Asignar ejecutivo"}</button>
            ` : ""}

            ${puedeGestionarContrato ? `<button type="button" class="btn sigc-btn-success btn-sm" id="btnRenovarContrato" data-id="${contrato.id}">Renovar</button>` : ""}

            ${contrato.puede_eliminarse && puedeGestionarContrato ? `
                <button type="button" class="btn btn-outline-danger btn-sm" id="btnEliminarContrato" data-id="${contrato.id}">Eliminar</button>
            ` : ""}

        </div>

    `;

}