import { badgeEstado } from "./badges.js";

import { agruparPorCliente, textoEjecutivos, dinero } from "./grupos.js";

export function renderTabla(contratos, expandidos = new Set(), expandirTodo = false) {

    const tbody = document.getElementById("tablaContratosBody");

    tbody.innerHTML = agruparPorCliente(contratos).map((grupo) => {

        const abierto = expandirTodo || expandidos.has(grupo.clienteId);

        const encabezado = `

            <tr class="sigc-grupo" data-cliente="${grupo.clienteId}" style="cursor:pointer">

                <td><strong>${grupo.codigo}</strong></td>

                <td>${grupo.lineas.length} ${grupo.lineas.length === 1 ? "valla" : "vallas"}</td>

                <td><strong>${grupo.nombre}</strong></td>

                <td>${dinero(grupo.monto)}</td>

                <td>${grupo.vence}</td>

                <td>${textoEjecutivos(grupo)}</td>

                <td>${badgeEstado(grupo.estado)}</td>

                <td class="text-end">
                    <i data-lucide="${abierto ? "chevron-down" : "chevron-right"}" class="text-muted"></i>
                </td>

            </tr>

        `;

        const lineas = grupo.lineas.map((contrato) => `

            <tr class="sigc-linea ${abierto ? "" : "d-none"}" data-id="${contrato.id}" data-grupo="${grupo.clienteId}">

                <td class="ps-4 text-muted">${contrato.codigo}</td>

                <td>${contrato.valla.codigo}</td>

                <td class="text-muted">${contrato.valla.referencia ?? ""}</td>

                <td>${dinero(contrato.monto_usd)}</td>

                <td>${contrato.fecha_fin || "Indefinido"}</td>

                <td>${contrato.usuario ? contrato.usuario.nombre : '<span class="text-muted">Sin asignar</span>'}</td>

                <td>${badgeEstado(contrato.estado)}</td>

                <td class="text-end">
                    <i data-lucide="chevron-right" class="text-muted"></i>
                </td>

            </tr>

        `).join("");

        return encabezado + lineas;

    }).join("");

}
