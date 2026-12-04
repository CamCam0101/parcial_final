const requestJson = async (url, opciones = {}) => {
    const resp = await fetch(url, {
        ...opciones,
        headers: {
            ...authHeaders(),
            ...(opciones.headers || {}),
        },
    });
    const text = await resp.text();
    const data = text ? JSON.parse(text) : null;
    if (!resp.ok) {
        throw new Error(extraerError(data, `Error HTTP ${resp.status}`));
    }
    return data;
};

const buildQuery = (filtros = {}) => {
    const params = new URLSearchParams();
    Object.entries(filtros).forEach(([k, v]) => {
        if (v !== undefined && v !== null && String(v).trim() !== "") {
            params.append(k, String(v).trim());
        }
    });
    const qs = params.toString();
    return qs ? `?${qs}` : "";
};

const ApiService = {
    // Conductores
    listarConductores: (filtros = {}) =>
        requestJson(`${API_URLS.conductores}${buildQuery(filtros)}`),
    guardarConductor: (datos, id = null) =>
        requestJson(id ? `${API_URLS.conductores}/${id}` : API_URLS.conductores, {
            method: id ? "PUT" : "POST",
            body: JSON.stringify(datos),
        }),
    estadoConductor: (id, estado) =>
        requestJson(`${API_URLS.conductores}/${id}/estado`, {
            method: "PATCH",
            body: JSON.stringify({ estado }),
        }),

    // Vehículos
    listarVehiculos: (filtros = {}) =>
        requestJson(`${API_URLS.vehiculos}${buildQuery(filtros)}`),
    guardarVehiculo: (datos, id = null) =>
        requestJson(id ? `${API_URLS.vehiculos}/${id}` : API_URLS.vehiculos, {
            method: id ? "PUT" : "POST",
            body: JSON.stringify(datos),
        }),
    estadoVehiculo: (id, estado) =>
        requestJson(`${API_URLS.vehiculos}/${id}/estado`, {
            method: "PATCH",
            body: JSON.stringify({ estado }),
        }),

    // Rutas
    listarRutas: (filtros = {}) =>
        requestJson(`${API_URLS.rutas}${buildQuery(filtros)}`),
    guardarRuta: (datos, id = null) =>
        requestJson(id ? `${API_URLS.rutas}/${id}` : API_URLS.rutas, {
            method: id ? "PUT" : "POST",
            body: JSON.stringify(datos),
        }),

    // Programaciones de viajes
    listarProgramaciones: (filtros = {}) =>
        requestJson(`${API_URLS.programaciones}${buildQuery(filtros)}`),
    guardarProgramacion: (datos, id = null) =>
        requestJson(id ? `${API_URLS.programaciones}/${id}` : API_URLS.programaciones, {
            method: id ? "PUT" : "POST",
            body: JSON.stringify(datos),
        }),
    estadoProgramacion: (id, estado) =>
        requestJson(`${API_URLS.programaciones}/${id}/estado`, {
            method: "PATCH",
            body: JSON.stringify({ estado }),
        }),

    // Seguimientos
    listarSeguimientos: (viajeId = "") =>
        requestJson(`${API_URLS.seguimientos}${viajeId ? `?programacion_viaje_id=${viajeId}` : ""}`),
    crearSeguimiento: (datos) =>
        requestJson(API_URLS.seguimientos, {
            method: "POST",
            body: JSON.stringify(datos),
        }),
};