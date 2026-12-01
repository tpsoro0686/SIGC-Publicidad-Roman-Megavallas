import http from "../../services/http.js";

export function obtenerDashboard() {

    return http.get("/dashboard");

}

export function obtenerMiDia() {

    return http.get("/mi-dia");

}
