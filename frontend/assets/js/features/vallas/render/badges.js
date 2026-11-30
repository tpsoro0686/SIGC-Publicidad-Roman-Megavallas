/**
 * ==========================================
 * Helper de badges de estado
 * ==========================================
 */

const CLASES_ESTADO = {

    Disponible: "sigc-badge--disponible",

    Reservada: "sigc-badge--reservada",

    Alquilada: "sigc-badge--valla-alquilada",

    Mantenimiento: "sigc-badge--mantenimiento",

    Inactiva: "sigc-badge--inactiva"

};

// Contador de clientes en lista de espera (si hay alguien esperando la valla)
export function badgeEspera(valla) {

    const total = Number(valla.en_espera) || 0;

    if (total < 1) {

        return "";

    }

    return `<span class="sigc-badge sigc-badge--espera" title="Clientes en lista de espera">${total} en espera</span>`;

}

export function badgeEstado(estado) {

    const clase = CLASES_ESTADO[estado] || "sigc-badge--mantenimiento";

    return `<span class="sigc-badge ${clase}">${estado}</span>`;

}