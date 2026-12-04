verificarSesion();

const userStored = JSON.parse(localStorage.getItem("usuario") || "{}");
document.getElementById("user-label").textContent = userStored.nombre ? `Hola, ${userStored.nombre}` : "";
document.getElementById("logout-btn").addEventListener("click", cerrarSesion);

// Navegación por pestañas
document.querySelectorAll("#main-nav button").forEach((btn) => {
    btn.addEventListener("click", () => {
        document.querySelectorAll("#main-nav button").forEach((b) => b.classList.remove("active"));
        document.querySelectorAll(".module-section").forEach((s) => s.classList.remove("active"));
        btn.classList.add("active");
        document.getElementById(btn.dataset.section).classList.add("active");
        recargarModuloActivo(btn.dataset.section);
    });
});

// Modal genérico para cambio de estado
let accionModalEstado = null;
const estadoModal = document.getElementById("estado-modal");
const selectNuevoEstado = document.getElementById("select-nuevo-estado");

const abrirModalEstado = (titulo, opciones, onConfirm) => {
    document.getElementById("titulo-estado-modal").textContent = titulo;
    selectNuevoEstado.innerHTML = opciones.map((op) => `<option value="${op}">${op}</option>`).join("");
    accionModalEstado = onConfirm;
    estadoModal.classList.remove("close");
};

document.getElementById("cancelar-estado-btn").addEventListener("click", () => estadoModal.classList.add("close"));
document.getElementById("guardar-estado-btn").addEventListener("click", async () => {
    if (accionModalEstado) {
        await accionModalEstado(selectNuevoEstado.value);
        estadoModal.classList.add("close");
    }
});

// ==================== CONDUCTORES ====================
const panelConductor = document.getElementById("panel-conductor");
const formConductor = document.getElementById("form-conductor");

const cargarConductores = async () => {
    const tabla = document.getElementById("tabla-conductores");
    const filtros = {
        documento: document.getElementById("filtro-cond-doc").value,
        licencia: document.getElementById("filtro-cond-lic").value,
        estado: document.getElementById("filtro-cond-est").value,
    };
    try {
        const lista = await ApiService.listarConductores(filtros);
        if (!lista.length) return limpiarTabla(tabla, 8);
        const tbody = tabla.getElementsByTagName("tbody")[0];
        tbody.innerHTML = "";
        lista.forEach((c) => {
            const tr = document.createElement("tr");
            tr.appendChild(crearTd(c.id));
            tr.appendChild(crearTd(`${c.nombres} ${c.apellidos}`));
            tr.appendChild(crearTd(c.documento));
            tr.appendChild(crearTd(c.telefono));
            tr.appendChild(crearTd(`${c.numero_licencia} (${c.categoria_licencia})`));
            tr.appendChild(crearTd(c.fecha_vencimiento_licencia));
            tr.appendChild(crearTdBadge(c.estado));

            const tdAcc = crearTd("");
            tdAcc.appendChild(crearBoton("Editar", "", () => {
                document.getElementById("titulo-form-conductor").textContent = "Editar Conductor";
                Object.keys(c).forEach((k) => { if (formConductor[k]) formConductor[k].value = c[k]; });
                panelConductor.classList.remove("close");
            }));
            tdAcc.appendChild(crearBoton("Estado", "", () => {
                abrirModalEstado(`Estado de ${c.nombres}`, ["disponible", "inactivo"], async (nuevo) => {
                    try {
                        await ApiService.estadoConductor(c.id, nuevo);
                        mostrarMensaje("Estado actualizado");
                        cargarConductores();
                    } catch (e) { mostrarMensaje(e.message, true); }
                });
            }));
            tr.appendChild(tdAcc);
            tbody.appendChild(tr);
        });
    } catch (e) { mostrarMensaje(e.message, true); }
};

document.getElementById("btn-filtrar-cond").addEventListener("click", cargarConductores);
document.getElementById("btn-limpiar-cond").addEventListener("click", () => {
    document.getElementById("filtro-cond-doc").value = "";
    document.getElementById("filtro-cond-lic").value = "";
    document.getElementById("filtro-cond-est").value = "";
    cargarConductores();
});
document.getElementById("btn-nuevo-conductor").addEventListener("click", () => {
    formConductor.reset();
    formConductor["id"].value = "";
    document.getElementById("titulo-form-conductor").textContent = "Nuevo Conductor";
    panelConductor.classList.remove("close");
});
formConductor.addEventListener("reset", () => panelConductor.classList.add("close"));
formConductor.addEventListener("submit", async (e) => {
    e.preventDefault();
    const id = formConductor["id"].value;
    const datos = Object.fromEntries(new FormData(formConductor).entries());
    delete datos.id;
    try {
        await ApiService.guardarConductor(datos, id || null);
        mostrarMensaje("Conductor guardado correctamente");
        formConductor.reset();
        cargarConductores();
    } catch (err) { mostrarMensaje(err.message, true); }
});

// ==================== VEHÍCULOS ====================
const panelVehiculo = document.getElementById("panel-vehiculo");
const formVehiculo = document.getElementById("form-vehiculo");

const cargarVehiculos = async () => {
    const tabla = document.getElementById("tabla-vehiculos");
    const filtros = {
        placa: document.getElementById("filtro-veh-placa").value,
        tipo: document.getElementById("filtro-veh-tipo").value,
        estado: document.getElementById("filtro-veh-est").value,
    };
    try {
        const lista = await ApiService.listarVehiculos(filtros);
        if (!lista.length) return limpiarTabla(tabla, 7);
        const tbody = tabla.getElementsByTagName("tbody")[0];
        tbody.innerHTML = "";
        lista.forEach((v) => {
            const tr = document.createElement("tr");
            tr.appendChild(crearTd(v.id));
            tr.appendChild(crearTd(v.placa));
            tr.appendChild(crearTd(v.tipo_vehiculo));
            tr.appendChild(crearTd(v.capacidad_carga));
            tr.appendChild(crearTd(`${v.marca} - ${v.modelo}`));
            tr.appendChild(crearTdBadge(v.estado));

            const tdAcc = crearTd("");
            tdAcc.appendChild(crearBoton("Editar", "", () => {
                document.getElementById("titulo-form-vehiculo").textContent = "Editar Vehículo";
                Object.keys(v).forEach((k) => { if (formVehiculo[k]) formVehiculo[k].value = v[k]; });
                panelVehiculo.classList.remove("close");
            }));
            tdAcc.appendChild(crearBoton("Estado", "", () => {
                abrirModalEstado(`Estado de ${v.placa}`, ["disponible", "mantenimiento", "inactivo"], async (nuevo) => {
                    try {
                        await ApiService.estadoVehiculo(v.id, nuevo);
                        mostrarMensaje("Estado actualizado");
                        cargarVehiculos();
                    } catch (e) { mostrarMensaje(e.message, true); }
                });
            }));
            tr.appendChild(tdAcc);
            tbody.appendChild(tr);
        });
    } catch (e) { mostrarMensaje(e.message, true); }
};

document.getElementById("btn-filtrar-veh").addEventListener("click", cargarVehiculos);
document.getElementById("btn-limpiar-veh").addEventListener("click", () => {
    document.getElementById("filtro-veh-placa").value = "";
    document.getElementById("filtro-veh-tipo").value = "";
    document.getElementById("filtro-veh-est").value = "";
    cargarVehiculos();
});
document.getElementById("btn-nuevo-vehiculo").addEventListener("click", () => {
    formVehiculo.reset();
    formVehiculo["id"].value = "";
    document.getElementById("titulo-form-vehiculo").textContent = "Nuevo Vehículo";
    panelVehiculo.classList.remove("close");
});
formVehiculo.addEventListener("reset", () => panelVehiculo.classList.add("close"));
formVehiculo.addEventListener("submit", async (e) => {
    e.preventDefault();
    const id = formVehiculo["id"].value;
    const datos = Object.fromEntries(new FormData(formVehiculo).entries());
    delete datos.id;
    try {
        await ApiService.guardarVehiculo(datos, id || null);
        mostrarMensaje("Vehículo guardado correctamente");
        formVehiculo.reset();
        cargarVehiculos();
    } catch (err) { mostrarMensaje(err.message, true); }
});

// ==================== RUTAS ====================
const panelRuta = document.getElementById("panel-ruta");
const formRuta = document.getElementById("form-ruta");

const cargarRutas = async () => {
    const tabla = document.getElementById("tabla-rutas");
    const filtros = { ciudad: document.getElementById("filtro-ruta-ciudad").value };
    try {
        const lista = await ApiService.listarRutas(filtros);
       if (!lista.length) return limpiarTabla(tabla, 6);
        const tbody = tabla.getElementsByTagName("tbody")[0];
        tbody.innerHTML = "";
        lista.forEach((r) => {
            const tr = document.createElement("tr");
            tr.appendChild(crearTd(r.id));
            tr.appendChild(crearTd(r.ciudad_origen));
            tr.appendChild(crearTd(r.ciudad_destino));
            tr.appendChild(crearTd(`${r.distancia} km`));
            tr.appendChild(crearTd(r.tiempo_estimado));

            const tdAcc = crearTd("");
            tdAcc.appendChild(crearBoton("Mapa", "primary", () => mostrarRutaEnMapa(r)));
            tdAcc.appendChild(crearBoton("Editar", "", () => {
                document.getElementById("titulo-form-ruta").textContent = "Editar Ruta";
                Object.keys(r).forEach((k) => { if (formRuta[k]) formRuta[k].value = r[k] ?? ""; });
                panelRuta.classList.remove("close");
            }));
            tr.appendChild(tdAcc);
            tbody.appendChild(tr);
        });
        inicializarMapa();
    } catch (e) { mostrarMensaje(e.message, true); }
};

document.getElementById("btn-filtrar-ruta").addEventListener("click", cargarRutas);
document.getElementById("btn-limpiar-ruta").addEventListener("click", () => {
    document.getElementById("filtro-ruta-ciudad").value = "";
    cargarRutas();
});
document.getElementById("btn-nueva-ruta").addEventListener("click", () => {
    formRuta.reset();
    formRuta["id"].value = "";
    document.getElementById("titulo-form-ruta").textContent = "Nueva Ruta";
    panelRuta.classList.remove("close");
});
formRuta.addEventListener("reset", () => panelRuta.classList.add("close"));
formRuta.addEventListener("submit", async (e) => {
    e.preventDefault();
    const id = formRuta["id"].value;
    const datos = Object.fromEntries(new FormData(formRuta).entries());
    delete datos.id;
    try {
        await ApiService.guardarRuta(datos, id || null);
        mostrarMensaje("Ruta guardada correctamente");
        formRuta.reset();
        cargarRutas();
    } catch (err) { mostrarMensaje(err.message, true); }
});

// ==================== PROGRAMACIÓN Y REPROGRAMACIÓN DE VIAJES ====================
const panelProgramacion = document.getElementById("panel-programacion");
const formProgramacion = document.getElementById("form-programacion");

const cargarSelectoresProgramacion = async (viajeActual = null) => {
    const [conductores, vehiculos, rutas] = await Promise.all([
        ApiService.listarConductores(),
        ApiService.listarVehiculos(),
        ApiService.listarRutas(),
    ]);

    const dispCond = conductores.filter((c) => c.estado === "disponible" || (viajeActual && Number(c.id) === Number(viajeActual.conductor_id)));
    const dispVeh = vehiculos.filter((v) => v.estado === "disponible" || (viajeActual && Number(v.id) === Number(viajeActual.vehiculo_id)));

    document.getElementById("select-prog-conductor").innerHTML = dispCond.length
        ? dispCond.map((c) => `<option value="${c.id}">${c.nombres} ${c.apellidos} (${c.documento})</option>`).join("")
        : `<option value="">Sin conductores disponibles</option>`;

    document.getElementById("select-prog-vehiculo").innerHTML = dispVeh.length
        ? dispVeh.map((v) => `<option value="${v.id}">${v.placa} - ${v.marca} (${v.tipo_vehiculo})</option>`).join("")
        : `<option value="">Sin vehículos disponibles</option>`;

    document.getElementById("select-prog-ruta").innerHTML = rutas.length
        ? rutas.map((r) => `<option value="${r.id}">${r.ciudad_origen} → ${r.ciudad_destino} (${r.distancia} km)</option>`).join("")
        : `<option value="">Sin rutas registradas</option>`;
};

const cargarProgramaciones = async () => {
    const tabla = document.getElementById("tabla-programaciones");
    const filtros = {
        conductor_id: document.getElementById("filtro-prog-cond").value,
        vehiculo_id: document.getElementById("filtro-prog-veh").value,
        fecha: document.getElementById("filtro-prog-fecha").value,
        estado: document.getElementById("filtro-prog-est").value,
    };
    try {
        const lista = await ApiService.listarProgramaciones(filtros);
        if (!lista.length) return limpiarTabla(tabla, 8);
        const tbody = tabla.getElementsByTagName("tbody")[0];
        tbody.innerHTML = "";
        lista.forEach((p) => {
            const tr = document.createElement("tr");
            tr.appendChild(crearTd(p.id));
            tr.appendChild(crearTd(p.ruta ? `${p.ruta.ciudad_origen} → ${p.ruta.ciudad_destino}` : `Ruta #${p.ruta_id}`));
            tr.appendChild(crearTd(p.conductor_id));
            tr.appendChild(crearTd(p.vehiculo_id));
            tr.appendChild(crearTd(`${p.fecha_salida} ${p.hora_salida}`));
            tr.appendChild(crearTd(p.fecha_estimada_llegada));
            tr.appendChild(crearTdBadge(p.estado));

            const tdAcc = crearTd("");
            if (!["finalizado", "cancelado"].includes(p.estado)) {
                tdAcc.appendChild(crearBoton("Reprogramar", "", async () => {
                    try {
                        await cargarSelectoresProgramacion(p);
                        document.getElementById("titulo-form-programacion").textContent = `Reprogramar Viaje #${p.id}`;
                        document.getElementById("campo-prog-ruta").style.display = "none";
                        formProgramacion["id"].value = p.id;
                        formProgramacion["conductor_id"].value = p.conductor_id;
                        formProgramacion["vehiculo_id"].value = p.vehiculo_id;
                        formProgramacion["fecha_salida"].value = p.fecha_salida;
                        formProgramacion["hora_salida"].value = p.hora_salida;
                        formProgramacion["fecha_estimada_llegada"].value = p.fecha_estimada_llegada;
                        formProgramacion["observaciones"].value = p.observaciones || "";
                        panelProgramacion.classList.remove("close");
                    } catch (e) { mostrarMensaje(e.message, true); }
                }));
            }
            tdAcc.appendChild(crearBoton("Estado", "", () => {
                abrirModalEstado(`Viaje #${p.id}`, ["programado", "en_transito", "retrasado", "finalizado", "cancelado"], async (nuevo) => {
                    try {
                        await ApiService.estadoProgramacion(p.id, nuevo);
                        mostrarMensaje("Estado del viaje actualizado");
                        cargarProgramaciones();
                    } catch (e) { mostrarMensaje(e.message, true); }
                });
            }));
            tr.appendChild(tdAcc);
            tbody.appendChild(tr);
        });
    } catch (e) { mostrarMensaje(e.message, true); }
};

document.getElementById("btn-filtrar-prog").addEventListener("click", cargarProgramaciones);
document.getElementById("btn-limpiar-prog").addEventListener("click", () => {
    document.getElementById("filtro-prog-cond").value = "";
    document.getElementById("filtro-prog-veh").value = "";
    document.getElementById("filtro-prog-fecha").value = "";
    document.getElementById("filtro-prog-est").value = "";
    cargarProgramaciones();
});

document.getElementById("btn-nueva-programacion").addEventListener("click", async () => {
    try {
        await cargarSelectoresProgramacion();
        formProgramacion.reset();
        formProgramacion["id"].value = "";
        document.getElementById("titulo-form-programacion").textContent = "Programar Viaje";
        document.getElementById("campo-prog-ruta").style.display = "block";
        panelProgramacion.classList.remove("close");
    } catch (e) { mostrarMensaje(e.message, true); }
});

formProgramacion.addEventListener("reset", () => panelProgramacion.classList.add("close"));
formProgramacion.addEventListener("submit", async (e) => {
    e.preventDefault();
    const id = formProgramacion["id"].value;
    const datos = Object.fromEntries(new FormData(formProgramacion).entries());
    delete datos.id;
    if (id) delete datos.ruta_id;
    try {
        await ApiService.guardarProgramacion(datos, id || null);
        mostrarMensaje(id ? "Viaje reprogramado correctamente" : "Viaje programado; recursos en ruta");
        formProgramacion.reset();
        cargarProgramaciones();
    } catch (err) { mostrarMensaje(err.message, true); }
});

// ==================== SEGUIMIENTOS ====================
const panelSeguimiento = document.getElementById("panel-seguimiento");
const formSeguimiento = document.getElementById("form-seguimiento");
const filtroSegViaje = document.getElementById("filtro-seg-viaje");

const cargarSeguimientos = async () => {
    const tabla = document.getElementById("tabla-seguimientos");
    try {
        const programaciones = await ApiService.listarProgramaciones();
        const valorActual = filtroSegViaje.value;
        filtroSegViaje.innerHTML = `<option value="">-- Todos los viajes --</option>` +
            programaciones.map((p) => `<option value="${p.id}">Viaje #${p.id} (${p.estado})</option>`).join("");
        filtroSegViaje.value = valorActual;

        const lista = await ApiService.listarSeguimientos(filtroSegViaje.value);
        if (!lista.length) return limpiarTabla(tabla, 6);
        const tbody = tabla.getElementsByTagName("tbody")[0];
        tbody.innerHTML = "";
        lista.forEach((s) => {
            const tr = document.createElement("tr");
            tr.appendChild(crearTd(s.id));
            tr.appendChild(crearTd(`Viaje #${s.programacion_viaje_id}`));
            tr.appendChild(crearTd(s.fecha));
            tr.appendChild(crearTd(s.hora));
            tr.appendChild(crearTdBadge(s.estado));
            tr.appendChild(crearTd(s.novedad || "-"));
            tbody.appendChild(tr);
        });
    } catch (e) { mostrarMensaje(e.message, true); }
};

filtroSegViaje.addEventListener("change", cargarSeguimientos);

document.getElementById("btn-nuevo-seguimiento").addEventListener("click", async () => {
    try {
        const programaciones = await ApiService.listarProgramaciones();
        const activos = programaciones.filter((p) => !["finalizado", "cancelado"].includes(p.estado));
        document.getElementById("select-seg-viaje").innerHTML = activos.length
            ? activos.map((p) => `<option value="${p.id}">Viaje #${p.id} - ${p.ruta ? `${p.ruta.ciudad_origen} → ${p.ruta.ciudad_destino}` : ""} (${p.estado})</option>`).join("")
            : `<option value="">No hay viajes activos</option>`;

        formSeguimiento.reset();
        panelSeguimiento.classList.remove("close");
    } catch (e) { mostrarMensaje(e.message, true); }
});

formSeguimiento.addEventListener("reset", () => panelSeguimiento.classList.add("close"));
formSeguimiento.addEventListener("submit", async (e) => {
    e.preventDefault();
    const datos = Object.fromEntries(new FormData(formSeguimiento).entries());
    try {
        await ApiService.crearSeguimiento(datos);
        mostrarMensaje("Seguimiento registrado correctamente");
        formSeguimiento.reset();
        cargarSeguimientos();
    } catch (err) { mostrarMensaje(err.message, true); }
});

// Carga inicial
const recargarModuloActivo = (seccion) => {
    if (seccion === "sec-conductores") cargarConductores();
    if (seccion === "sec-vehiculos") cargarVehiculos();
    if (seccion === "sec-rutas") cargarRutas();
    if (seccion === "sec-programaciones") cargarProgramaciones();
    if (seccion === "sec-seguimientos") cargarSeguimientos();
};

cargarConductores();

// ==================== TARJETAS KPI ====================
const actualizarKPIs = async () => {
    try {
        const [conds, vehs, rutas, progs] = await Promise.all([
            ApiService.listarConductores(),
            ApiService.listarVehiculos(),
            ApiService.listarRutas(),
            ApiService.listarProgramaciones(),
        ]);
        document.getElementById("kpi-conductores").textContent = conds.filter((c) => c.estado === "disponible").length;
        document.getElementById("kpi-vehiculos").textContent = vehs.filter((v) => v.estado === "disponible").length;
        document.getElementById("kpi-rutas").textContent = rutas.length;
        document.getElementById("kpi-viajes").textContent = progs.filter((p) => ["programado", "en_transito", "retrasado"].includes(p.estado)).length;
    } catch (_) {}
};
actualizarKPIs();

// ==================== MAPA INTERACTIVO (LEAFLET) ====================
let mapaLeaflet = null;
let capaRuta = null;

const inicializarMapa = () => {
    if (!mapaLeaflet && document.getElementById("mapa-rutas")) {
        mapaLeaflet = L.map("mapa-rutas").setView([4.5709, -74.2973], 6); // Centrado en Colombia
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            attribution: "&copy; OpenStreetMap contributors",
        }).addTo(mapaLeaflet);
        capaRuta = L.layerGroup().addTo(mapaLeaflet);
    }
    if (mapaLeaflet) {
        setTimeout(() => mapaLeaflet.invalidateSize(), 200);
    }
};

const buscarCoordenadasCiudad = async (ciudad) => {
    const resp = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(ciudad + ", Colombia")}`);
    const data = await resp.json();
    if (!data || !data.length) throw new Error(`No se encontró ubicación para ${ciudad}`);
    return [parseFloat(data[0].lat), parseFloat(data[0].lon)];
};

const mostrarRutaEnMapa = async (ruta) => {
    inicializarMapa();
    const titulo = document.getElementById("mapa-titulo");
    titulo.textContent = `Trazando: ${ruta.ciudad_origen} → ${ruta.ciudad_destino}...`;
    try {
        const [coordOrigen, coordDestino] = await Promise.all([
            buscarCoordenadasCiudad(ruta.ciudad_origen),
            buscarCoordenadasCiudad(ruta.ciudad_destino),
        ]);
        capaRuta.clearLayers();
        L.marker(coordOrigen).addTo(capaRuta).bindPopup(`<b>Origen:</b> ${ruta.ciudad_origen}`).openPopup();
        L.marker(coordDestino).addTo(capaRuta).bindPopup(`<b>Destino:</b> ${ruta.ciudad_destino}`);
        const linea = L.polyline([coordOrigen, coordDestino], { color: "#0284c7", weight: 4, dashArray: "8, 6" }).addTo(capaRuta);
        mapaLeaflet.fitBounds(linea.getBounds(), { padding: [40, 40] });
        titulo.textContent = `${ruta.ciudad_origen} → ${ruta.ciudad_destino} (${ruta.distancia} km · ${ruta.tiempo_estimado})`;
    } catch (err) {
        titulo.textContent = `No se pudo ubicar la ruta en el mapa`;
        mostrarMensaje(err.message, true);
    }
};