const loginForm = document.getElementById("login-form");

if (loginForm) {
    // Si ya tiene token guardado, ir directo al dashboard
    if (getToken()) {
        window.location.href = "dashboard.html";
    }

    loginForm.addEventListener("submit", async (e) => {
        e.preventDefault();
        const usuario = loginForm["usuario"].value.trim();
        const password = loginForm["password"].value;

        try {
            const resp = await fetch(`${API_URLS.auth}/login`, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ usuario, password }),
            });
            const data = await resp.json();

            if (resp.ok && data.token) {
                localStorage.setItem("token", data.token);
                localStorage.setItem("usuario", JSON.stringify(data.usuario));
                window.location.href = "dashboard.html";
            } else {
                mostrarMensaje(extraerError(data, "Credenciales inválidas"), true);
            }
        } catch (err) {
            console.error(err);
            mostrarMensaje("No se pudo conectar con ms-auth (8081)", true);
        }
    });
}

const verificarSesion = async () => {
    const token = getToken();
    if (!token) {
        window.location.href = "index.html";
        return;
    }
    try {
        const resp = await fetch(`${API_URLS.auth}/validar`, {
            headers: { Authorization: "Bearer " + token },
        });
        if (!resp.ok) {
            localStorage.removeItem("token");
            localStorage.removeItem("usuario");
            window.location.href = "index.html";
        }
    } catch (err) {
        console.error(err);
    }
};

const cerrarSesion = async () => {
    try {
        await fetch(`${API_URLS.auth}/logout`, {
            method: "POST",
            headers: { Authorization: "Bearer " + getToken() },
        });
    } finally {
        localStorage.removeItem("token");
        localStorage.removeItem("usuario");
        window.location.href = "index.html";
    }
};