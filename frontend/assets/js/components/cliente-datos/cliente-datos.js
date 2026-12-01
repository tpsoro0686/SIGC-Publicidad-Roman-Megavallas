/**
 * ==========================================
 * Componente: datos del cliente para contratos
 * Todo contrato debe llevar la información
 * completa del cliente. Este bloque se monta
 * dentro de cualquier formulario de contrato.
 *
 * Uso:
 *   montarDatosCliente("contenedorId", "prefijo", cliente);   // cliente es opcional (para precargar)
 *   const datos = leerDatosCliente("prefijo");                // { cedula, telefono, correo, direccion }
 * ==========================================
 */

function escaparAtributo(texto) {

    return String(texto ?? "")
        .replace(/&/g, "&amp;")
        .replace(/"/g, "&quot;")
        .replace(/</g, "&lt;");

}

function escaparTexto(texto) {

    const div = document.createElement("div");

    div.textContent = String(texto ?? "");

    return div.innerHTML;

}

export function montarDatosCliente(contenedorId, prefijo, cliente = null) {

    const contenedor = document.getElementById(contenedorId);

    if (!contenedor) {

        return;

    }

    contenedor.innerHTML = `

        <div class="border rounded p-3 mb-3">

            <div class="fw-bold small mb-3">Datos del cliente${cliente?.nombre ? ` · ${escaparTexto(cliente.nombre)}` : ""}</div>

            <div class="mb-3 d-flex gap-3">
                <div class="form-check">
                    <input type="radio" class="form-check-input" id="${prefijo}ViaDirecto" name="${prefijo}Via" value="directo" ${cliente?.via_agencia ? "" : "checked"}>
                    <label class="form-check-label" for="${prefijo}ViaDirecto">Directo</label>
                </div>
                <div class="form-check">
                    <input type="radio" class="form-check-input" id="${prefijo}ViaAgencia" name="${prefijo}Via" value="agencia" ${cliente?.via_agencia ? "checked" : ""}>
                    <label class="form-check-label" for="${prefijo}ViaAgencia">Con agencia</label>
                </div>
            </div>

            <div id="${prefijo}BloqueDirecto">

            <div class="mb-3">
                <label for="${prefijo}Cedula" class="form-label">Cédula</label>

                <div class="mb-2 d-flex gap-3">
                    <div class="form-check">
                        <input type="radio" class="form-check-input" id="${prefijo}TipoFisica" name="${prefijo}TipoCedula" value="fisica" checked>
                        <label class="form-check-label" for="${prefijo}TipoFisica">Física</label>
                    </div>
                    <div class="form-check">
                        <input type="radio" class="form-check-input" id="${prefijo}TipoJuridica" name="${prefijo}TipoCedula" value="juridica">
                        <label class="form-check-label" for="${prefijo}TipoJuridica">Jurídica</label>
                    </div>
                </div>

                <input type="text" id="${prefijo}Cedula" class="form-control" placeholder="Ej. 1-2222-3333" maxlength="30" required value="${escaparAtributo(cliente?.cedula)}">
            </div>

            <div class="mb-3">
                <label for="${prefijo}Telefono" class="form-label">Teléfono</label>
                <input type="text" id="${prefijo}Telefono" class="form-control" maxlength="30" required value="${escaparAtributo(cliente?.telefono)}">
            </div>

            <div class="mb-3">
                <label for="${prefijo}Correo" class="form-label">Correo</label>
                <input type="email" id="${prefijo}Correo" class="form-control" maxlength="150" required value="${escaparAtributo(cliente?.correo)}">
            </div>

            <div class="mb-0">
                <label for="${prefijo}Direccion" class="form-label">Dirección</label>
                <input type="text" id="${prefijo}Direccion" class="form-control" maxlength="255" required value="${escaparAtributo(cliente?.direccion)}">
            </div>

            </div>

            <div id="${prefijo}BloqueAgencia" class="d-none">

                <div class="small text-muted mb-3">Con agencia se usan los datos de la agencia, no los del cliente.</div>

                <div class="mb-3">
                    <label for="${prefijo}AgenciaNombre" class="form-label">Nombre de la agencia</label>
                    <input type="text" id="${prefijo}AgenciaNombre" class="form-control" maxlength="150" value="${escaparAtributo(cliente?.agencia_nombre)}">
                </div>

                <div class="mb-3">
                    <label for="${prefijo}AgenciaCedula" class="form-label">Cédula de la agencia</label>
                    <input type="text" id="${prefijo}AgenciaCedula" class="form-control" maxlength="30" placeholder="Ej. 3-101-123456" value="${escaparAtributo(cliente?.agencia_cedula)}">
                </div>

                <div class="mb-3">
                    <label for="${prefijo}AgenciaTelefono" class="form-label">Teléfono de la agencia</label>
                    <input type="text" id="${prefijo}AgenciaTelefono" class="form-control" maxlength="30" value="${escaparAtributo(cliente?.agencia_telefono)}">
                </div>

                <div class="mb-3">
                    <label for="${prefijo}AgenciaCorreo" class="form-label">Correo de la agencia</label>
                    <input type="email" id="${prefijo}AgenciaCorreo" class="form-control" maxlength="150" value="${escaparAtributo(cliente?.agencia_correo)}">
                </div>

                <div class="mb-0">
                    <label for="${prefijo}AgenciaDireccion" class="form-label">Dirección de la agencia</label>
                    <input type="text" id="${prefijo}AgenciaDireccion" class="form-control" maxlength="255" value="${escaparAtributo(cliente?.agencia_direccion)}">
                </div>

            </div>

        </div>

    `;

    const aplicarVia = () => {

        const agencia = document.getElementById(`${prefijo}ViaAgencia`).checked;

        document.getElementById(`${prefijo}BloqueDirecto`).classList.toggle("d-none", agencia);

        document.getElementById(`${prefijo}BloqueAgencia`).classList.toggle("d-none", !agencia);

        ["Cedula", "Telefono", "Correo", "Direccion"].forEach((c) => { document.getElementById(`${prefijo}${c}`).required = !agencia; });

        ["Nombre", "Cedula", "Telefono", "Correo", "Direccion"].forEach((c) => { document.getElementById(`${prefijo}Agencia${c}`).required = agencia; });

    };

    contenedor.querySelectorAll(`input[name="${prefijo}Via"]`).forEach((radio) => radio.addEventListener("change", aplicarVia));

    aplicarVia();

    contenedor.querySelectorAll(`input[name="${prefijo}TipoCedula"]`).forEach((radio) => {

        radio.addEventListener("change", () => {

            document.getElementById(`${prefijo}Cedula`).placeholder = radio.value === "juridica"
                ? "Ej. 3-101-123456"
                : "Ej. 1-2222-3333";

        });

    });

}

export function leerDatosCliente(prefijo) {

    const valor = (sufijo) => document.getElementById(`${prefijo}${sufijo}`)?.value.trim() ?? "";

    const agencia = document.getElementById(`${prefijo}ViaAgencia`)?.checked ?? false;

    if (agencia) {

        return {

            via_agencia: true,

            agencia_nombre: valor("AgenciaNombre"),

            agencia_cedula: valor("AgenciaCedula"),

            agencia_telefono: valor("AgenciaTelefono"),

            agencia_correo: valor("AgenciaCorreo"),

            agencia_direccion: valor("AgenciaDireccion")

        };

    }

    return {

        via_agencia: false,

        cedula: valor("Cedula"),

        telefono: valor("Telefono"),

        correo: valor("Correo"),

        direccion: valor("Direccion")

    };

}

/**
 * Devuelve el primer mensaje de error de validación del servidor,
 * o el mensaje general si no hay detalle.
 */
export function mensajeDeError(error, porDefecto) {

    const errores = error?.data?.errors;

    if (errores) {

        const todos = Object.values(errores).flat().join(" ");

        if (todos) {

            return todos;

        }

    }

    return error?.data?.message || error?.message || porDefecto;

}
