/**
 * ==========================================
 * API de la Lista de espera
 * ==========================================
 */

import http from "../../services/http.js";

export function listar(filtros = {}) {

    const params = new URLSearchParams();

    if (filtros.estado) {

        params.set("estado", filtros.estado);

    }

    if (filtros.vallaId) {

        params.set("valla_id", filtros.vallaId);

    }

    if (filtros.soloMias) {

        params.set("solo_mias", "1");

    }

    const query = params.toString();

    return http.get(`/lista-espera${query ? `?${query}` : ""}`);

}

export function agregar(datos) {

    return http.post("/lista-espera", datos);

}

export function cancelar(id) {

    return http.request(`/lista-espera/${id}/cancelar`, {

        method: "PATCH"

    });

}
