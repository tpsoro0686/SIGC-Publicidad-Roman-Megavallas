import http from "../../services/http.js";

import { getToken } from "../../core/auth.js";

import AppConfig from "../../core/config.js";

export const listarVallas = () => http.get("/vallas?per_page=500");

export const listarProvincias = () => http.get("/provincias");

export async function generarPdf(datos) {

    const respuesta = await fetch(`${AppConfig.api.baseUrl}/portafolio/pdf`, {

        method: "POST",

        headers: {

            "Content-Type": "application/json",

            "Accept": "application/pdf",

            Authorization: `Bearer ${getToken()}`

        },

        body: JSON.stringify(datos)

    });

    if (!respuesta.ok) {

        let mensaje = "No se pudo generar el portafolio.";

        try {

            const error = await respuesta.json();

            mensaje = error.message || mensaje;

        } catch (e) { /* sin detalle */ }

        throw new Error(mensaje);

    }

    return respuesta.blob();

}
