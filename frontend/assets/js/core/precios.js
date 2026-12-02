/**
 * ==========================================
 * Tipo de precio para mostrar las vallas
 * Venta interna: precio del sistema.
 * Agencia externa: renta + 25 %.
 * Agencia afiliada (convenio): renta + 30 %.
 * El porcentaje se suma solo a la renta mensual.
 * ==========================================
 */

export const TIPOS_PRECIO = {

    interna: { nombre: "Venta interna", porcentaje: 0 },

    externa: { nombre: "Agencia externa", porcentaje: 25 },

    afiliada: { nombre: "Agencia afiliada", porcentaje: 30 }

};

const CLAVE = "sigc_tipo_precio";

export function getTipoPrecio() {

    try {

        const guardado = localStorage.getItem(CLAVE);

        if (guardado && TIPOS_PRECIO[guardado]) {

            return guardado;

        }

    } catch (e) { /* sin almacenamiento */ }

    return "interna";

}

export function setTipoPrecio(tipo) {

    try {

        localStorage.setItem(CLAVE, tipo);

    } catch (e) { /* sin almacenamiento */ }

}

export function rentaSegunTipo(precioNormal, tipo = getTipoPrecio()) {

    if (precioNormal === null || precioNormal === undefined || precioNormal === "") {

        return null;

    }

    const porcentaje = TIPOS_PRECIO[tipo]?.porcentaje ?? 0;

    return Math.round(Number(precioNormal) * (1 + porcentaje / 100));

}

export function textoRenta(precioNormal, tipo = getTipoPrecio()) {

    const renta = rentaSegunTipo(precioNormal, tipo);

    return renta === null ? "Consultar" : `$${renta.toLocaleString("en-US")}`;

}
