/**
 * ==========================================
 * Lista de espera (pestaña dentro de Reservas)
 * ==========================================
 */

import * as api from "../lista-espera/api.js";

import { showError } from "./render/messages.js";

import Toast from "../../components/toast/toast.js";

import { tieneRol, puedeGestionar } from "../../core/auth.js";

import { mensajeDeError } from "../../components/cliente-datos/cliente-datos.js";

import { confirmarAccion } from "../../components/confirm/confirm.js";

const estado = {

    entradas: [],

    filtros: { busqueda: "", estado: "En espera", soloMias: false },

    cargada: false

};

const CLASES_ESTADO = {

    "En espera": "sigc-badge--disponible",

    Atendida: "sigc-badge--alquilada",

    Cancelada: "sigc-badge--inactiva"

};

function escapar(texto) {

    return String(texto ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

}

function fecha(iso) {

    return iso ? iso.split("-").reverse().join("/") : "—";

}

function badge(entrada) {

    const clase = CLASES_ESTADO[entrada.estado] || "sigc-badge--mantenimiento";

    return `<span class="sigc-badge ${clase}">${escapar(entrada.estado)}</span>`;

}

function textoFila(entrada) {

    return entrada.estado === "En espera" ? `#${entrada.posicion}` : "—";

}

function textoLibre(entrada) {

    if (entrada.estado !== "En espera") {

        return entrada.atendida_en ? `Reservada el ${fecha(entrada.atendida_en)}` : "—";

    }

    return entrada.valla.libre_desde ? fecha(entrada.valla.libre_desde) : "Sin fecha";

}

function filtradas() {

    const termino = estado.filtros.busqueda.trim().toLowerCase();

    if (!termino) {

        return estado.entradas;

    }

    return estado.entradas.filter((e) => [e.valla.codigo, e.valla.referencia, e.cliente.nombre, e.usuario.nombre]

        .some((t) => String(t).toLowerCase().includes(termino)));

}

function botonQuitar(entrada) {

    if (entrada.estado !== "En espera" || !puedeGestionar(entrada.usuario?.id)) {

        return "";

    }

    return `<button type="button" class="btn btn-sm btn-outline-secondary" data-quitar-espera="${entrada.id}">Quitar</button>`;

}

function render() {

    const lista = filtradas();

    document.getElementById("tablaEsperaBody").innerHTML = lista.map((e) => `
        <tr>
            <td>
                <strong>${escapar(e.valla.codigo)}</strong>
                <div class="text-muted small">${escapar(e.valla.referencia)}</div>
            </td>
            <td>${textoFila(e)}</td>
            <td>
                ${escapar(e.cliente.nombre)}
                ${e.nota ? `<div class="text-muted small">${escapar(e.nota)}</div>` : ""}
            </td>
            <td>
                <div>${escapar(e.cliente.telefono)}</div>
                <div class="text-muted small">${escapar(e.cliente.correo)}</div>
            </td>
            <td>${escapar(e.usuario.nombre)}</td>
            <td>
                ${textoLibre(e)}
                ${e.aviso_previo_en && e.estado === "En espera" ? `<div class="text-muted small">Aviso enviado el ${fecha(e.aviso_previo_en)}</div>` : ""}
            </td>
            <td>${badge(e)}</td>
            <td class="text-end">${botonQuitar(e)}</td>
        </tr>
    `).join("");

    document.getElementById("listaEsperaMovil").innerHTML = lista.map((e) => `
        <div class="sigc-valla-card">
            <div class="d-flex justify-content-between align-items-start">
                <strong>${escapar(e.valla.codigo)} <span class="text-muted small">${textoFila(e)}</span></strong>
                ${badge(e)}
            </div>
            <div class="sigc-valla-card__referencia">${escapar(e.cliente.nombre)}</div>
            <div class="sigc-valla-card__meta">
                <span>${escapar(e.cliente.telefono)}</span>
                <span>${escapar(e.usuario.nombre)}</span>
            </div>
            <div class="sigc-valla-card__meta">
                <span>Libre desde: ${textoLibre(e)}</span>
            </div>
            ${botonQuitar(e) ? `<div class="mt-2">${botonQuitar(e).replace("btn-sm", "btn-sm w-100")}</div>` : ""}
        </div>
    `).join("");

    document.getElementById("esperaEmptyState").classList.toggle("d-none", lista.length > 0);

    lucide.createIcons();

}

async function cargar() {

    try {

        estado.entradas = await api.listar({ estado: estado.filtros.estado, soloMias: estado.filtros.soloMias });

        estado.cargada = true;

        render();

    }

    catch (error) {

        console.error(error);

        showError("No se pudo cargar la lista de espera.");

    }

}

async function quitar(id) {

    const confirmar = await confirmarAccion({

        titulo: "Quitar de la lista de espera",

        mensaje: "¿Quitar a este cliente de la lista de espera? Ya no se le reservará la valla cuando se libere.",

        textoConfirmar: "Quitar"

    });

    if (!confirmar) {

        return;

    }

    try {

        await api.cancelar(id);

        Toast.success("Cliente quitado de la lista de espera");

        await cargar();

    }

    catch (error) {

        console.error(error);

        showError(mensajeDeError(error, "No se pudo quitar de la lista."));

    }

}

function mostrarSeccion(nombre) {

    document.querySelectorAll(".sigc-tab-seccion").forEach((b) => b.classList.toggle("is-active", b.dataset.seccion === nombre));

    document.getElementById("seccionReservas").classList.toggle("d-none", nombre !== "reservas");

    document.getElementById("seccionEspera").classList.toggle("d-none", nombre !== "espera");

    if (nombre === "espera") {

        cargar();

    }

}

export function registrarListaEspera() {

    document.querySelectorAll(".sigc-tab-seccion").forEach((boton) => {

        boton.addEventListener("click", () => mostrarSeccion(boton.dataset.seccion));

    });

    document.getElementById("filtroEsperaBusqueda").addEventListener("input", (evento) => {

        estado.filtros.busqueda = evento.target.value;

        render();

    });

    document.getElementById("filtroEsperaEstado").addEventListener("change", (evento) => {

        estado.filtros.estado = evento.target.value;

        cargar();

    });

    document.querySelectorAll(".sigc-tab-espera").forEach((boton) => {

        boton.addEventListener("click", () => {

            document.querySelectorAll(".sigc-tab-espera").forEach((b) => b.classList.remove("is-active"));

            boton.classList.add("is-active");

            estado.filtros.soloMias = boton.dataset.vistaEspera === "mias";

            cargar();

        });

    });

    document.getElementById("seccionEspera").addEventListener("click", (evento) => {

        const boton = evento.target.closest("[data-quitar-espera]");

        if (boton) {

            quitar(Number(boton.dataset.quitarEspera));

        }

    });

}
