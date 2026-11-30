/**
 * Lee un parámetro numérico de la dirección (por ejemplo ?convertir=12) y lo
 * quita de la barra para que al recargar la página no se repita la acción.
 * Se usa con los enlaces de la campanita de avisos.
 */
export function tomarParametroUrl(nombre) {

    const valor = new URLSearchParams(window.location.search).get(nombre);

    if (!valor) {

        return null;

    }

    window.history.replaceState(null, "", window.location.pathname);

    const numero = Number(valor);

    return Number.isInteger(numero) && numero > 0 ? numero : null;

}
