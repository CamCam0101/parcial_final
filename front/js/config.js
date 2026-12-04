const API_URLS = {
    auth: "http://127.0.0.1:8081",
    conductores: "http://127.0.0.1:8082/conductores",
    vehiculos: "http://127.0.0.1:8083/vehiculos",
    rutas: "http://127.0.0.1:8084/rutas",
    programaciones: "http://127.0.0.1:8084/programaciones",
    seguimientos: "http://127.0.0.1:8085/seguimientos",
};

const getToken = () => localStorage.getItem("token");

const authHeaders = () => ({
    "Content-Type": "application/json",
    "Authorization": "Bearer " + getToken(),
});

const mostrarMensaje = (texto, esError = false) => {
    const msgContent = document.getElementById("msg-content");
    if (!msgContent) return;
    msgContent.getElementsByTagName("p")[0].textContent = texto;
    msgContent.classList.toggle("error", esError);
    msgContent.classList.remove("hidden");
    setTimeout(() => {
        msgContent.classList.add("hidden");
    }, 3000);
};

// Extrae mensajes de error claros del backend (tanto { error } como { errores: [...] })
const extraerError = (data, fallback = "Ocurrió un error en la operación") => {
    if (!data) return fallback;
    if (data.error) return data.error;
    if (Array.isArray(data.errores)) return data.errores.join(" | ");
    return fallback;
};