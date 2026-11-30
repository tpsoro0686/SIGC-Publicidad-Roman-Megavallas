/**
 * ==========================================
 * Centro de avisos (la campanita del header)
 *
 * Se monta una sola vez por página (desde guard.js).
 * - Muestra un número rojo con los avisos sin leer.
 * - Al hacer clic abre una lista ordenada por urgencia.
 * - Cada aviso lleva a lo que hay que atender y puede
 *   traer acciones rápidas (Convertir, Liberar, Renovar).
 * - Se actualiza solo cada minuto.
 * ==========================================
 */

import http from "../../services/http.js";

import Toast from "../toast/toast.js";

import { confirmarAccion } from "../confirm/confirm.js";

const ESTILO_ID = "sigc-avisos-style";

const INTERVALO_MS = 60000;

const CSS = `
.sigc-bell { position: relative; }
.sigc-bell__badge {
    position: absolute; top: -3px; right: -3px;
    min-width: 19px; height: 19px; padding: 0 5px;
    border-radius: 10px; background: #C8102E; color: #fff;
    font-size: .68rem; font-weight: 700; line-height: 19px; text-align: center;
    border: 2px solid #fff;
}
.sigc-bell__badge[hidden] { display: none; }
.sigc-bell.is-pulse { animation: sigcBellPulse .9s ease 2; }
@keyframes sigcBellPulse { 0%,100% { transform: rotate(0); } 20% { transform: rotate(14deg); } 40% { transform: rotate(-12deg); } 60% { transform: rotate(8deg); } 80% { transform: rotate(-4deg); } }

.sigc-avisos {
    position: fixed; top: 64px; right: 16px; z-index: 1500;
    width: 400px; max-width: calc(100vw - 24px); max-height: calc(100vh - 84px);
    display: none; flex-direction: column;
    background: #fff; color: #23252B; border: 1px solid #E4E6EB; border-radius: 12px;
    box-shadow: 0 12px 40px rgba(0,0,0,.18); overflow: hidden;
}
.sigc-avisos.is-open { display: flex; }
.sigc-avisos__head {
    display: flex; align-items: center; justify-content: space-between; gap: 8px;
    padding: 12px 14px; border-bottom: 1px solid #E4E6EB;
}
.sigc-avisos__title { font-weight: 700; font-size: .98rem; }
.sigc-avisos__leer-todo { border: 0; background: none; color: #C8102E; font-size: .8rem; font-weight: 600; padding: 4px 6px; border-radius: 6px; }
.sigc-avisos__leer-todo:hover { background: #FDE9E9; }
.sigc-avisos__leer-todo:disabled { color: #9A9DAA; background: none; cursor: default; }
.sigc-avisos__list { overflow-y: auto; flex: 1 1 auto; }
.sigc-avisos__vacio { padding: 36px 16px; text-align: center; color: #7A7E8C; font-size: .9rem; }
.sigc-avisos__vacio strong { display: block; color: #23252B; margin-bottom: 4px; }
.sigc-aviso {
    position: relative; padding: 11px 14px 11px 18px; border-bottom: 1px solid #F0F1F4; cursor: pointer;
}
.sigc-aviso:last-child { border-bottom: 0; }
.sigc-aviso:hover { background: #F7F8FA; }
.sigc-aviso::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: #9A9DAA; }
.sigc-aviso--alta::before { background: #C8102E; }
.sigc-aviso--media::before { background: #C77700; }
.sigc-aviso__tag { font-size: .66rem; font-weight: 800; letter-spacing: .04em; }
.sigc-aviso--alta .sigc-aviso__tag { color: #C8102E; }
.sigc-aviso--media .sigc-aviso__tag { color: #C77700; }
.sigc-aviso--baja .sigc-aviso__tag { color: #7A7E8C; }
.sigc-aviso__titulo { font-size: .88rem; font-weight: 600; line-height: 1.3; }
.sigc-aviso__detalle { font-size: .78rem; color: #7A7E8C; margin-top: 2px; }
.sigc-aviso.is-leido .sigc-aviso__titulo { font-weight: 400; color: #5D6170; }
.sigc-aviso:not(.is-leido) .sigc-aviso__tag::after { content: " ●"; }
.sigc-aviso__acciones { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
.sigc-aviso__btn {
    border: 1px solid #E4E6EB; background: #fff; color: #23252B; text-decoration: none;
    font-size: .76rem; font-weight: 600; padding: 4px 10px; border-radius: 8px; cursor: pointer;
}
.sigc-aviso__btn:hover { background: #F4F5F7; color: #23252B; }
.sigc-aviso__btn--primario { background: #C8102E; border-color: #C8102E; color: #fff; }
.sigc-aviso__btn--primario:hover { background: #A30D25; color: #fff; }
.sigc-aviso__btn--peligro { color: #C8102E; border-color: #F2C3CA; }
.sigc-aviso__btn[disabled] { opacity: .6; cursor: default; }

[data-theme="dark"] .sigc-bell__badge { border-color: #1E2027; }
[data-theme="dark"] .sigc-avisos { background: #1E2027; color: #E7E8EC; border-color: #2A2C33; }
[data-theme="dark"] .sigc-avisos__head { border-color: #2A2C33; }
[data-theme="dark"] .sigc-avisos__vacio strong { color: #E7E8EC; }
[data-theme="dark"] .sigc-aviso { border-color: #2A2C33; }
[data-theme="dark"] .sigc-aviso:hover { background: #22242B; }
[data-theme="dark"] .sigc-aviso.is-leido .sigc-aviso__titulo { color: #9A9DAA; }
[data-theme="dark"] .sigc-aviso__btn { background: #22242B; border-color: #2A2C33; color: #E7E8EC; }
[data-theme="dark"] .sigc-avisos__detalle, [data-theme="dark"] .sigc-aviso__detalle { color: #9A9DAA; }

@media (max-width: 575.98px) {
    .sigc-avisos { top: 60px; right: 8px; left: 8px; width: auto; max-width: none; }
}
`;

const ETIQUETAS = { alta: "URGENTE", media: "PRONTO", baja: "INFORMACIÓN" };

let estado = { items: [], no_leidos: 0 };

let boton = null;

let panel = null;

let temporizador = null;

function esc(texto) {

    return String(texto ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

}

function inyectarEstilo() {

    if (document.getElementById(ESTILO_ID)) {

        return;

    }

    const style = document.createElement("style");

    style.id = ESTILO_ID;

    style.textContent = CSS;

    document.head.appendChild(style);

}

function pintarContador() {

    const badge = boton.querySelector(".sigc-bell__badge");

    badge.hidden = estado.no_leidos < 1;

    badge.textContent = estado.no_leidos > 99 ? "99+" : String(estado.no_leidos);

    boton.setAttribute("aria-label", estado.no_leidos > 0 ? `Avisos (${estado.no_leidos} sin leer)` : "Avisos");

    panel.querySelector("[data-leer-todo]").disabled = estado.no_leidos < 1;

}

function htmlAviso(aviso) {

    const acciones = (aviso.acciones || []).map((accion) => {

        if (accion.tipo === "liberar") {

            return `<button type="button" class="sigc-aviso__btn sigc-aviso__btn--peligro" data-accion="liberar" data-reserva="${esc(accion.reserva_id)}" data-clave="${esc(aviso.clave)}">${esc(accion.etiqueta)}</button>`;

        }

        return `<a class="sigc-aviso__btn sigc-aviso__btn--primario" href="${esc(accion.url)}" data-clave="${esc(aviso.clave)}" data-accion="enlace">${esc(accion.etiqueta)}</a>`;

    }).join("");

    return `
        <div class="sigc-aviso sigc-aviso--${esc(aviso.urgencia)} ${aviso.leido ? "is-leido" : ""}" data-clave="${esc(aviso.clave)}" data-url="${esc(aviso.url)}">
            <div class="sigc-aviso__tag">${ETIQUETAS[aviso.urgencia] || ""}</div>
            <div class="sigc-aviso__titulo">${esc(aviso.titulo)}</div>
            <div class="sigc-aviso__detalle">${esc(aviso.detalle)}</div>
            ${acciones ? `<div class="sigc-aviso__acciones">${acciones}</div>` : ""}
        </div>
    `;

}

function pintarLista() {

    const lista = panel.querySelector("[data-lista]");

    if (estado.items.length === 0) {

        lista.innerHTML = `<div class="sigc-avisos__vacio"><strong>Estás al día</strong>No hay nada pendiente por ahora.</div>`;

        return;

    }

    lista.innerHTML = estado.items.map(htmlAviso).join("");

}

function aplicar(datos) {

    const subio = datos.no_leidos > estado.no_leidos;

    estado = datos;

    pintarContador();

    pintarLista();

    if (subio && !panel.classList.contains("is-open")) {

        boton.classList.remove("is-pulse");

        void boton.offsetWidth;

        boton.classList.add("is-pulse");

    }

}

async function cargar() {

    try {

        aplicar(await http.get("/avisos"));

    }
    catch (error) {

        console.error(error);

    }

}

async function marcarLeidos(claves) {

    if (claves.length === 0) {

        return;

    }

    try {

        aplicar(await http.post("/avisos/leer", { claves }));

    }
    catch (error) {

        console.error(error);

    }

}

async function manejarLiberar(boton_, reservaId, clave) {

    const ok = await confirmarAccion({
        titulo: "Liberar valla",
        mensaje: "¿Cancelar esta reserva? La valla volverá a estar Disponible.",
        textoConfirmar: "Liberar",
        peligro: true
    });

    if (!ok) {

        return;

    }

    boton_.disabled = true;

    try {

        await http.request(`/reservas/${reservaId}/cancelar`, { method: "PATCH" });

        Toast.success("Reserva cancelada. La valla quedó disponible.");

        await cargar();

        // Si estamos en Reservas o Vallas, la página se refresca para mostrar el cambio
        if (/\/(reservas|vallas)\.html$|\/(reservas|vallas)\/[^/]*\.html$/.test(window.location.pathname)) {

            window.location.reload();

        }

    }
    catch (error) {

        console.error(error);

        boton_.disabled = false;

        Toast.error(error?.data?.message || "No se pudo cancelar la reserva.");

    }

}

function alAbrirCerrar(abrir) {

    panel.classList.toggle("is-open", abrir);

    boton.setAttribute("aria-expanded", String(abrir));

    if (abrir) {

        cargar();

    }

}

function registrarEventos() {

    boton.addEventListener("click", (evento) => {

        evento.stopPropagation();

        alAbrirCerrar(!panel.classList.contains("is-open"));

    });

    document.addEventListener("click", (evento) => {

        if (panel.classList.contains("is-open") && !panel.contains(evento.target) && !boton.contains(evento.target)) {

            alAbrirCerrar(false);

        }

    });

    document.addEventListener("keydown", (evento) => {

        if (evento.key === "Escape" && panel.classList.contains("is-open")) {

            alAbrirCerrar(false);

        }

    });

    panel.querySelector("[data-leer-todo]").addEventListener("click", async () => {

        try {

            aplicar(await http.post("/avisos/leer-todos", {}));

        }
        catch (error) {

            console.error(error);

        }

    });

    panel.addEventListener("click", (evento) => {

        const botonAccion = evento.target.closest("[data-accion]");

        const tarjeta = evento.target.closest(".sigc-aviso");

        if (!tarjeta) {

            return;

        }

        const clave = tarjeta.dataset.clave;

        if (botonAccion?.dataset.accion === "liberar") {

            manejarLiberar(botonAccion, botonAccion.dataset.reserva, clave);

            return;

        }

        if (botonAccion?.dataset.accion === "enlace") {

            // El enlace navega solo; antes se marca como leído (sin esperar).
            http.post("/avisos/leer", { claves: [clave] }).catch(() => {});

            return;

        }

        // Clic en el aviso: se marca como leído y se abre lo que hay que atender
        http.post("/avisos/leer", { claves: [clave] }).catch(() => {}).finally(() => {

            window.location.href = tarjeta.dataset.url;

        });

    });

    // Se actualiza solo (si la pestaña está a la vista)
    temporizador = window.setInterval(() => {

        if (!document.hidden) {

            cargar();

        }

    }, INTERVALO_MS);

    document.addEventListener("visibilitychange", () => {

        if (!document.hidden) {

            cargar();

        }

    });

}

export function inicializarAvisos() {

    boton = document.querySelector('.sigc-header__actions button[aria-label="Notificaciones"], .sigc-header__actions button[aria-label^="Avisos"]');

    if (!boton || document.getElementById("sigcAvisos")) {

        return;

    }

    inyectarEstilo();

    boton.classList.add("sigc-bell");

    boton.setAttribute("aria-haspopup", "true");

    boton.insertAdjacentHTML("beforeend", `<span class="sigc-bell__badge" hidden>0</span>`);

    panel = document.createElement("div");

    panel.id = "sigcAvisos";

    panel.className = "sigc-avisos";

    panel.innerHTML = `
        <div class="sigc-avisos__head">
            <span class="sigc-avisos__title">Avisos</span>
            <button type="button" class="sigc-avisos__leer-todo" data-leer-todo>Marcar todo como leído</button>
        </div>
        <div class="sigc-avisos__list" data-lista></div>
    `;

    document.body.appendChild(panel);

    registrarEventos();

    pintarContador();

    pintarLista();

    cargar();

}
