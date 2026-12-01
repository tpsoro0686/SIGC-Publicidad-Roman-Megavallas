/**
 * Un contrato por cliente: agrupa las líneas (una por valla) de cada cliente.
 */

export function agruparPorCliente(contratos) {

    const grupos = new Map();

    contratos.forEach((contrato) => {

        const clave = contrato.cliente.id;

        if (!grupos.has(clave)) {

            grupos.set(clave, {

                clienteId: clave,

                nombre: contrato.cliente.nombre,

                codigo: contrato.contrato_cliente?.codigo ?? "-",

                lineas: []

            });

        }

        grupos.get(clave).lineas.push(contrato);

    });

    return [...grupos.values()].map((grupo) => {

        const activas = grupo.lineas.filter((l) => l.estado === "Activo");

        const fechas = activas.filter((l) => l.fecha_fin).map((l) => l.fecha_fin).sort();

        const ejecutivos = [...new Set(grupo.lineas.map((l) => l.usuario?.nombre ?? "Sin asignar"))];

        return {

            ...grupo,

            activas: activas.length,

            estado: activas.length > 0 ? "Activo" : "Finalizado",

            vence: fechas.length ? fechas[0] : (activas.length ? "Indefinido" : "-"),

            monto: activas.reduce((suma, l) => suma + Number(l.monto_usd), 0),

            ejecutivos

        };

    }).sort((a, b) => a.nombre.localeCompare(b.nombre));

}

export function textoEjecutivos(grupo) {

    if (grupo.ejecutivos.length === 1) {

        return grupo.ejecutivos[0] === "Sin asignar" ? '<span class="text-muted">Sin asignar</span>' : grupo.ejecutivos[0];

    }

    return `${grupo.ejecutivos.length} ejecutivos`;

}

export function dinero(valor) {

    return `$${Number(valor).toLocaleString("en-US", { minimumFractionDigits: 2 })}`;

}
