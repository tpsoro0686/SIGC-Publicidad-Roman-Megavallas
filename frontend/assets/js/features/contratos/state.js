const contratosState = {

    contratos: [],

    resumen: null,

    expandidos: new Set(),

    filtros: {

        busqueda: "",

        estado: "",

        ejecutivo: "",

        soloMios: false

    }

};

export default contratosState;