/**
 * ==========================================
 * Sesión y autenticación
 * ==========================================
 */

import Storage from "./storage.js";

import { APP } from "./constants.js";

/**
 * Guarda el token y el usuario autenticado.
 * @param {Object} usuario
 * @param {string} token
 */
export function saveSession(usuario, token) {

    Storage.set(APP.TOKEN_STORAGE_KEY, token);

    Storage.set(APP.SESSION_STORAGE_KEY, usuario);

}

/**
 * Devuelve el token guardado, o null si no hay sesión.
 * @returns {string|null}
 */
export function getToken() {

    return Storage.get(APP.TOKEN_STORAGE_KEY);

}

/**
 * Devuelve el usuario autenticado guardado, o null.
 * @returns {Object|null}
 */
export function getUser() {

    return Storage.get(APP.SESSION_STORAGE_KEY);

}

/**
 * @returns {boolean}
 */
export function isAuthenticated() {

    return Boolean(getToken());

}

/**
 * Borra la sesión guardada (logout local).
 */
export function clearSession() {

    Storage.remove(APP.TOKEN_STORAGE_KEY);

    Storage.remove(APP.SESSION_STORAGE_KEY);

}

/**
 * ¿El usuario logueado tiene alguno de estos roles?
 * @param  {...string} rolesPermitidos
 * @returns {boolean}
 */
export function tieneRol(...rolesPermitidos) {

    const usuario = getUser();

    return rolesPermitidos.includes(usuario?.rol?.nombre);

}

/**
 * ¿El usuario logueado puede crear/editar/eliminar
 * en los módulos operativos (Vallas, Reservas, Contratos, Clientes)?
 * @returns {boolean}
 */
export function puedeEscribir() {

    return puedeVender();

}

/**
 * ¿Puede vender (crear reservas y contratos)? Administrador Sistema, Ejecutivo,
 * o administrador/dueño marcado como "también ejecutivo".
 * @returns {boolean}
 */
export function puedeVender() {

    return tieneRol("Administrador Sistema", "Ejecutivo")
        || (tieneRol("Administrador Empresa", "Dueño") && !!getUser()?.tambien_ejecutivo);

}

/**
 * ¿Puede modificar un contrato, reserva o entrada de espera cuyo ejecutivo tiene ese id?
 * El Administrador Sistema todo; quien vende, solo lo suyo.
 * @param {number|null|undefined} ejecutivoId
 * @returns {boolean}
 */
export function puedeGestionar(ejecutivoId) {

    if (tieneRol("Administrador Sistema")) {

        return true;

    }

    return puedeVender() && ejecutivoId !== null && ejecutivoId !== undefined && getUser()?.id === ejecutivoId;

}