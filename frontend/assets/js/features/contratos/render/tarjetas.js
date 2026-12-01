import { badgeEstado } from "./badges.js";

import { agruparPorCliente, dinero } from "./grupos.js";

export function renderTarjetas(contratos) {

    const contenedor = document.getElementById("listaContratosMovil");

    contenedor.innerHTML = agruparPorCliente(contratos).map((grupo) => `

        <div class="sigc-valla-card" data-cliente="${grupo.clienteId}">

            <div class="sigc-valla-card__top">
                <span class="sigc-valla-card__codigo">${grupo.nombre}</span>
                ${badgeEstado(grupo.estado)}
            </div>

            <div class="sigc-valla-card__referencia">${grupo.codigo} &middot; ${grupo.lineas.length} ${grupo.lineas.length === 1 ? "valla" : "vallas"}</div>

            <div class="sigc-valla-card__meta">
                <span>${dinero(grupo.monto)}</span>
                <span>Vence: ${grupo.vence}</span>
            </div>

            <div class="mt-2">
                ${grupo.lineas.map((contrato) => `
                    <div class="sigc-linea d-flex justify-content-between border-top pt-1 mt-1 small" data-id="${contrato.id}">
                        <span>${contrato.valla.codigo} &middot; ${contrato.usuario ? contrato.usuario.nombre : "Sin asignar"}</span>
                        <span class="text-muted">${contrato.fecha_fin || "Indefinido"}</span>
                    </div>
                `).join("")}
            </div>

        </div>

    `).join("");

}
