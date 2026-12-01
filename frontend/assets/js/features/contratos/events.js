/**
 * ==========================================
 * Eventos del módulo Contratos
 * ==========================================
 */

import { tomarParametroUrl } from "../../core/helpers/url.js";

import contratosState from "./state.js";

import * as api from "./api.js";

import { renderTabla } from "./render/tabla.js";

import { renderTarjetas } from "./render/tarjetas.js";

import { renderDetalle } from "./render/detalle.js";

import { showError } from "./render/messages.js";

import { tieneRol, puedeEscribir, puedeGestionar, puedeVender, getUser } from "../../core/auth.js";

import { confirmarAccion } from "../../components/confirm/confirm.js";

import { montarDatosCliente, leerDatosCliente, mensajeDeError } from "../../components/cliente-datos/cliente-datos.js";

let contratoRenovandoId = null;

let contratoAsignandoId = null;

function puedeAsignarEjecutivo() {

    return tieneRol("Administrador Sistema", "Administrador Empresa");

}

async function cargarEjecutivosParaFiltro() {

    if (!tieneRol("Administrador Sistema", "Administrador Empresa", "Dueño")) {

        document.getElementById("filtroEjecutivo").classList.add("d-none");

        return;

    }

    try {

        const ejecutivos = await api.listarEjecutivos();

        const filtro = document.getElementById("filtroEjecutivo");

        ejecutivos.forEach((e) => filtro.insertAdjacentHTML("beforeend", `<option value="${e.id}">${e.nombre}</option>`));

        contratosState.ejecutivos = ejecutivos;

    }

    catch (error) {

        console.error(error);

    }

}

async function abrirAsignar(id) {

    contratoAsignandoId = id;

    const contrato = contratosState.contratos.find((c) => c.id === id) || await api.obtener(id);

    if (!contratosState.ejecutivos) {

        contratosState.ejecutivos = await api.listarEjecutivos();

    }

    const campo = document.getElementById("campoAsignarEjecutivo");

    campo.innerHTML = `<option value="">Elige un ejecutivo...</option>` + contratosState.ejecutivos
        .map((e) => `<option value="${e.id}" ${contrato.usuario && contrato.usuario.id === e.id ? "selected" : ""}>${e.nombre}</option>`)
        .join("");

    const delCliente = contratosState.contratos.filter((c) => c.cliente.id === contrato.cliente.id).length || 1;

    document.getElementById("textoAsignarEjecutivo").textContent = `Contrato ${contrato.codigo} · ${contrato.cliente.nombre}`;

    document.getElementById("etiquetaAsignarTodos").textContent = `Aplicar a todos los contratos de ${contrato.cliente.nombre} (${delCliente})`;

    document.getElementById("campoAsignarTodos").checked = delCliente > 1;

    document.getElementById("formAsignarEjecutivoError").classList.add("d-none");

    new bootstrap.Modal(document.getElementById("modalAsignarEjecutivo")).show();

}

async function manejarSubmitAsignar(evento) {

    evento.preventDefault();

    const errorBox = document.getElementById("formAsignarEjecutivoError");

    errorBox.classList.add("d-none");

    try {

        const respuesta = await api.asignarEjecutivo(contratoAsignandoId, {
            usuario_id: Number(document.getElementById("campoAsignarEjecutivo").value),
            todos_del_cliente: document.getElementById("campoAsignarTodos").checked
        });

        bootstrap.Modal.getInstance(document.getElementById("modalAsignarEjecutivo")).hide();

        mostrarMensajeExito(`${respuesta.cambiados} contrato(s)`);

        await cargarContratos();

        abrirDetalle(contratoAsignandoId);

    }

    catch (error) {

        console.error(error);

        errorBox.textContent = mensajeDeError(error, "No se pudo asignar el ejecutivo.");

        errorBox.classList.remove("d-none");

    }

}

function mostrarMensajeExito(texto) {

    const mensaje = document.createElement("div");

    mensaje.className = "sigc-mensaje-exito";

    mensaje.innerHTML = `

        <div class="sigc-mensaje-exito__icon">&#10003;</div>

        <div class="sigc-mensaje-exito__codigo">${texto}</div>

        <div class="sigc-mensaje-exito__sub">actualizado exitosamente</div>

    `;

    document.body.appendChild(mensaje);

    setTimeout(() => {

        mensaje.classList.add("hide");

        setTimeout(() => mensaje.remove(), 200);

    }, 1800);

}

function aplicarFiltroLocal(contratos) {

    const termino = contratosState.filtros.busqueda.trim().toLowerCase();

    const ejecutivo = contratosState.filtros.ejecutivo;

    if (contratosState.filtros.soloMios) {

        contratos = contratos.filter((contrato) => contrato.usuario && contrato.usuario.id === getUser()?.id);

    }

    if (ejecutivo === "sin") {

        contratos = contratos.filter((contrato) => !contrato.usuario);

    }
    else if (ejecutivo) {

        contratos = contratos.filter((contrato) => contrato.usuario && String(contrato.usuario.id) === ejecutivo);

    }

    if (!termino) {

        return contratos;

    }

    return contratos.filter((contrato) => {

        return contrato.codigo.toLowerCase().includes(termino)

            || contrato.cliente.nombre.toLowerCase().includes(termino)

            || contrato.valla.codigo.toLowerCase().includes(termino);

    });

}

function renderizarListado() {

    const contratosFiltrados = aplicarFiltroLocal(contratosState.contratos);

    const buscando = contratosState.filtros.busqueda.trim() !== "";

    renderTabla(contratosFiltrados, contratosState.expandidos, buscando);

    renderTarjetas(contratosFiltrados);

    // Total visible: contratos (uno por cliente) y vallas
    const clientes = new Set(contratosFiltrados.map((c) => c.cliente.id)).size;

    document.getElementById("totalContratos").textContent = `${clientes} ${clientes === 1 ? "contrato" : "contratos"} (uno por cliente) · ${contratosFiltrados.length} ${contratosFiltrados.length === 1 ? "valla" : "vallas"}`;

    document.getElementById("sigcEmptyState").classList.toggle("d-none", contratosFiltrados.length > 0);

    lucide.createIcons();

}

function renderizarResumen() {

    if (!contratosState.resumen) {

        return;

    }

    Object.entries(contratosState.resumen).forEach(([clave, valor]) => {

        const el = document.querySelector(`[data-stat="${clave}"]`);

        if (el) {

            el.textContent = clave === "monto_activo"
                ? `$${Number(valor).toLocaleString("en-US", { minimumFractionDigits: 2 })}`
                : valor;

        }

    });

}

async function cargarContratos() {

    try {

        const respuesta = await api.listar({ estado: contratosState.filtros.estado });

        contratosState.contratos = respuesta.data ?? respuesta;

        renderizarListado();

    }

    catch (error) {

        console.error(error);

        showError("No se pudieron cargar los contratos.");

    }

}

async function cargarResumen() {

    try {

        contratosState.resumen = await api.obtenerResumen();

        renderizarResumen();

    }

    catch (error) {

        console.error(error);

    }

}

async function abrirDetalle(id) {

    try {

        const contrato = await api.obtener(id);

        renderDetalle(contrato, puedeAsignarEjecutivo(), puedeGestionar(contrato.usuario?.id));

        document.getElementById("panelDetalleContrato").classList.add("is-open");

        document.getElementById("sigcContratosLayout").classList.add("has-detalle");

        lucide.createIcons();

    }

    catch (error) {

        console.error(error);

        showError("No se pudo cargar el detalle del contrato.");

    }

}

function cerrarDetalle() {

    document.getElementById("panelDetalleContrato").classList.remove("is-open");

    document.getElementById("sigcContratosLayout").classList.remove("has-detalle");

}

async function manejarFinalizar(id) {

    const confirmar = await confirmarAccion({
        titulo: "Finalizar contrato",
        mensaje: "¿Finalizar este contrato antes de tiempo? La valla quedará Disponible.",
        textoConfirmar: "Finalizar"
    });

    if (!confirmar) {

        return;

    }

    try {

        await api.finalizar(id);

        mostrarMensajeExito("Contrato finalizado");

        await cargarContratos();

        cargarResumen();

        abrirDetalle(id);

    }

    catch (error) {

        console.error(error);

        showError(error?.data?.message || "No se pudo finalizar el contrato.");

    }

}

function abrirRenovar(id) {

    contratoRenovandoId = id;

    document.getElementById("formRenovarContratoError").classList.add("d-none");

    const modal = new bootstrap.Modal(document.getElementById("modalRenovarContrato"));

    modal.show();

}

async function manejarSubmitRenovar(evento) {

    evento.preventDefault();

    const errorBox = document.getElementById("formRenovarContratoError");

    errorBox.classList.add("d-none");

    const datos = {

        plazo_meses: Number(document.getElementById("campoRenovarPlazo").value),

        fecha_inicio: document.getElementById("campoRenovarFechaInicio").value,

        monto_usd: document.getElementById("campoRenovarMonto").value || null

    };

    try {

        await api.renovar(contratoRenovandoId, datos);

        bootstrap.Modal.getInstance(document.getElementById("modalRenovarContrato")).hide();

        mostrarMensajeExito("Contrato renovado");

        await cargarContratos();

        cargarResumen();

        abrirDetalle(contratoRenovandoId);

    }

    catch (error) {

        console.error(error);

        errorBox.textContent = error?.data?.message || "No se pudo renovar el contrato.";

        errorBox.classList.remove("d-none");

    }

}

async function manejarEliminar(id) {

    const confirmar = await confirmarAccion({
        titulo: "Eliminar contrato",
        mensaje: "¿Eliminar este contrato? Esta acción no se puede deshacer.",
        textoConfirmar: "Eliminar"
    });

    if (!confirmar) {

        return;

    }

    try {

        await api.eliminar(id);

        mostrarMensajeExito("Contrato eliminado");

        cerrarDetalle();

        await cargarContratos();

        cargarResumen();

    }

    catch (error) {

        console.error(error);

        showError(error?.data?.message || "No se pudo eliminar el contrato.");

    }

}

function registrarClicksListado() {

    function manejarClick(evento) {

        const linea = evento.target.closest("tr[data-id]") || evento.target.closest(".sigc-linea[data-id]");

        if (linea) {

            abrirDetalle(Number(linea.dataset.id));

            return;

        }

        // Clic en el cliente: se abren o se cierran sus vallas
        const grupo = evento.target.closest("tr.sigc-grupo");

        if (grupo) {

            const id = Number(grupo.dataset.cliente);

            if (contratosState.expandidos.has(id)) {

                contratosState.expandidos.delete(id);

            } else {

                contratosState.expandidos.add(id);

            }

            renderizarListado();

        }

    }

    document.getElementById("tablaContratosBody").addEventListener("click", manejarClick);

    document.getElementById("listaContratosMovil").addEventListener("click", manejarClick);

}

function registrarClicksDetalle() {

    document.getElementById("detalleContratoBody").addEventListener("click", (evento) => {

        const botonFinalizar = evento.target.closest("#btnFinalizarContrato");

        const botonRenovar = evento.target.closest("#btnRenovarContrato");

        const botonEliminar = evento.target.closest("#btnEliminarContrato");

        const botonAsignar = evento.target.closest("#btnAsignarEjecutivo");

        if (botonAsignar) {

            abrirAsignar(Number(botonAsignar.dataset.id));

        }

        if (botonFinalizar) {

            manejarFinalizar(Number(botonFinalizar.dataset.id));

        }

        if (botonRenovar) {

            abrirRenovar(Number(botonRenovar.dataset.id));

        }

        if (botonEliminar) {

            manejarEliminar(Number(botonEliminar.dataset.id));

        }

    });

}

function registrarFiltros() {

    let temporizador = null;

    document.getElementById("filtroBusqueda").addEventListener("input", (evento) => {

        contratosState.filtros.busqueda = evento.target.value;

        clearTimeout(temporizador);

        temporizador = setTimeout(renderizarListado, 250);

    });

    const botonSoloMios = document.getElementById("btnSoloMios");

    // El ejecutivo ya ve solo lo suyo; el botón es para quien ve todo y también vende
    if (!puedeVender() || tieneRol("Ejecutivo")) {

        botonSoloMios.classList.add("d-none");

    }

    botonSoloMios.addEventListener("click", () => {

        contratosState.filtros.soloMios = !contratosState.filtros.soloMios;

        botonSoloMios.classList.toggle("active", contratosState.filtros.soloMios);

        renderizarListado();

    });

    document.getElementById("filtroEjecutivo").addEventListener("change", (evento) => {

        contratosState.filtros.ejecutivo = evento.target.value;

        renderizarListado();

    });

    document.getElementById("filtroEstado").addEventListener("change", (evento) => {

        contratosState.filtros.estado = evento.target.value;

        cargarContratos();

    });

}

function registrarCierreDetalle() {

    document.getElementById("btnCerrarDetalle").addEventListener("click", cerrarDetalle);

    document.getElementById("btnCerrarDetalleDesktop").addEventListener("click", cerrarDetalle);

}

function registrarSidebar() {

    const sidebar = document.getElementById("sigcSidebar");

    const overlay = document.getElementById("sigcOverlay");

    document.getElementById("btnMenu").addEventListener("click", () => {

        sidebar.classList.add("is-open");

        overlay.classList.add("is-open");

    });

    overlay.addEventListener("click", () => {

        sidebar.classList.remove("is-open");

        overlay.classList.remove("is-open");

    });

}

async function cargarVallasDisponibles() {

    try {

        const respuesta = await api.listarVallasDisponibles();

        const vallas = respuesta.data ?? respuesta;

        const select = document.getElementById("campoContratoValla");

        select.innerHTML = `<option value="" disabled selected>Seleccioná una valla disponible</option>`
            + vallas.map((valla) => `<option value="${valla.id}">${valla.codigo} — ${valla.referencia}</option>`).join("");

    }

    catch (error) {

        console.error(error);

        showError("No se pudieron cargar las vallas disponibles.");

    }

}

async function manejarSubmitNuevoContrato(evento) {

    evento.preventDefault();

    const errorBox = document.getElementById("formNuevoContratoError");

    errorBox.classList.add("d-none");

    const datos = {

        valla_id: Number(document.getElementById("campoContratoValla").value),

        cliente_nombre: document.getElementById("campoContratoCliente").value.trim(),

        fecha_inicio: document.getElementById("campoContratoFechaInicio").value,

        plazo_meses: Number(document.getElementById("campoContratoPlazo").value),

        monto_usd: Number(document.getElementById("campoContratoMonto").value),

        cliente: leerDatosCliente("contrato")

    };

    try {

        const contratoCreado = await api.crear(datos);

        bootstrap.Modal.getInstance(document.getElementById("modalNuevoContrato")).hide();

        mostrarMensajeExito(`Contrato ${contratoCreado.codigo} creado`);

        document.getElementById("formNuevoContrato").reset();

        await cargarContratos();

        cargarResumen();

    }

    catch (error) {

        console.error(error);

        errorBox.textContent = mensajeDeError(error, "No se pudo crear el contrato.");

        errorBox.classList.remove("d-none");

    }

}

function registrarFormularioNuevoContrato() {

    document.getElementById("btnNuevoContrato").addEventListener("click", () => {

        cargarVallasDisponibles();

        montarDatosCliente("contratoClienteDatos", "contrato");

        const modal = new bootstrap.Modal(document.getElementById("modalNuevoContrato"));

        modal.show();

    });

    document.getElementById("formNuevoContrato").addEventListener("submit", manejarSubmitNuevoContrato);

}

function registrarFormularioRenovar() {

    document.getElementById("formRenovarContrato").addEventListener("submit", manejarSubmitRenovar);

    document.getElementById("formAsignarEjecutivo").addEventListener("submit", manejarSubmitAsignar);

}

export function registerEvents() {

    if (!tieneRol("Administrador Sistema", "Administrador Empresa", "Ejecutivo", "Dueño", "Contable")) {

        document.getElementById("sigcContent").innerHTML = `

            <div class="sigc-empty-state">
                <i data-lucide="lock"></i>
                <p>No tenés permisos para acceder a este módulo. Contactá a un administrador.</p>
            </div>

        `;

        lucide.createIcons();

        return;

    }

    registrarClicksListado();

    registrarClicksDetalle();

    registrarFiltros();

    registrarCierreDetalle();

    registrarSidebar();

    registrarFormularioRenovar();

    registrarFormularioNuevoContrato();

    cargarEjecutivosParaFiltro();

    cargarResumen();

    cargarContratos().then(() => {

        const renovarId = tomarParametroUrl("renovar");

        const verId = tomarParametroUrl("ver");

        if (renovarId) {

            abrirRenovar(renovarId);

        }
        else if (verId) {

            abrirDetalle(verId);

        }

    });

}