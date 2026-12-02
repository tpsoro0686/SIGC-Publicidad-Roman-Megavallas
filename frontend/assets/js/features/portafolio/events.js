import * as api from "./api.js";

const el = (id) => document.getElementById(id);

const estado = {

    vallas: [],

    seleccionadas: new Set()

};

function escapar(texto) {

    const div = document.createElement("div");

    div.textContent = texto ?? "";

    return div.innerHTML;

}

function lista(respuesta) {

    return Array.isArray(respuesta) ? respuesta : (respuesta?.data ?? []);

}

function estadosMarcados() {

    return [...document.querySelectorAll("#estDisponible, #estReservada, #estAlquilada, #estMantenimiento")]

        .filter((c) => c.checked).map((c) => c.value);

}

function vallasVisibles() {

    const estados = estadosMarcados();

    const texto = el("filtroBusqueda").value.trim().toLowerCase();

    const provincia = el("filtroProvincia").value;

    return estado.vallas.filter((v) => {

        if (estados.length && !estados.includes(v.estado)) return false;

        if (provincia && String(v.provincia?.id ?? "") !== provincia) return false;

        if (texto && !`${v.codigo} ${v.referencia ?? ""}`.toLowerCase().includes(texto)) return false;

        return true;

    });

}

function pintarLista() {

    const visibles = vallasVisibles();

    el("listaVallasPortafolio").innerHTML = visibles.length

        ? visibles.map((v) => `
            <label class="sigc-portafolio-fila">
                <input type="checkbox" class="form-check-input mt-0" data-valla="${v.id}" ${estado.seleccionadas.has(v.id) ? "checked" : ""}>
                <span class="flex-grow-1"><strong>${escapar(v.codigo)}</strong> <small>${escapar(v.referencia)}</small></span>
                <span class="badge text-bg-light">${escapar(v.estado)}</span>
            </label>`).join("")

        : `<div class="p-3 text-muted text-center">No hay vallas con esos filtros.</div>`;

    actualizarTexto();

}

function actualizarTexto() {

    const n = estado.seleccionadas.size;

    el("textoSeleccion").textContent = n

        ? `${n} valla${n === 1 ? "" : "s"} elegida${n === 1 ? "" : "s"}`

        : "Si no eliges ninguna, se incluyen todas las que se ven";

}

function mostrarError(mensaje) {

    const caja = el("errorPortafolio");

    caja.textContent = mensaje || "";

    caja.classList.toggle("d-none", !mensaje);

}

async function generar() {

    mostrarError("");

    const version = document.querySelector("input[name=version]:checked").value;

    const ids = estado.seleccionadas.size ? [...estado.seleccionadas] : vallasVisibles().map((v) => v.id);

    if (!ids.length) {

        mostrarError("No hay vallas para incluir.");

        return;

    }

    const boton = el("btnGenerarPortafolio");

    boton.disabled = true;

    el("textoGenerando").textContent = "Generando el PDF, puede tardar un momento...";

    try {

        const blob = await api.generarPdf({

            ids,

            version,

            preparado_para: el("campoPara").value,

            titulo: el("campoTitulo").value,

            subtitulo: el("campoSubtitulo").value,

            orden: el("campoOrden").value,

            mostrar_precios: el("opPrecios").checked,

            mostrar_disponibilidad: el("opDisponibilidad").checked,

            mostrar_coordenadas: el("opCoordenadas").checked

        });

        const url = URL.createObjectURL(blob);

        const a = document.createElement("a");

        a.href = url;

        a.download = `Portafolio-${new Date().toISOString().slice(0, 10)}${version === "interna" ? "" : "-" + version}.pdf`;

        document.body.appendChild(a);

        a.click();

        a.remove();

        setTimeout(() => URL.revokeObjectURL(url), 10000);

        el("textoGenerando").textContent = "Listo, se descargó el PDF.";

    } catch (error) {

        mostrarError(error.message);

        el("textoGenerando").textContent = "";

    } finally {

        boton.disabled = false;

    }

}

export async function registerEvents() {

    if (window.lucide) window.lucide.createIcons();

    try {

        const [vallas, provincias] = await Promise.all([api.listarVallas(), api.listarProvincias()]);

        estado.vallas = lista(vallas);

        el("filtroProvincia").insertAdjacentHTML("beforeend", lista(provincias).map((p) =>

            `<option value="${p.id}">${escapar(p.nombre)}</option>`).join(""));

    } catch (e) {

        mostrarError("No se pudieron cargar las vallas.");

    }

    pintarLista();

    document.querySelectorAll("#estDisponible, #estReservada, #estAlquilada, #estMantenimiento, #filtroProvincia")

        .forEach((c) => c.addEventListener("change", pintarLista));

    el("filtroBusqueda").addEventListener("input", pintarLista);

    el("listaVallasPortafolio").addEventListener("change", (e) => {

        const id = Number(e.target.dataset.valla);

        if (!id) return;

        e.target.checked ? estado.seleccionadas.add(id) : estado.seleccionadas.delete(id);

        actualizarTexto();

    });

    el("btnMarcarTodas").addEventListener("click", () => {

        vallasVisibles().forEach((v) => estado.seleccionadas.add(v.id));

        pintarLista();

    });

    el("btnDesmarcar").addEventListener("click", () => {

        estado.seleccionadas.clear();

        pintarLista();

    });

    el("btnGenerarPortafolio").addEventListener("click", generar);

}
