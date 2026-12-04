const crearTd = (contenido) => {
    const td = document.createElement("td");
    td.textContent = contenido ?? "";
    return td;
};

const crearTdBadge = (estado) => {
    const td = document.createElement("td");
    const span = document.createElement("span");
    span.className = `badge ${estado}`;
    span.textContent = estado;
    td.appendChild(span);
    return td;
};

const crearBoton = (texto, clase, onClick) => {
    const btn = document.createElement("button");
    btn.textContent = texto;
    if (clase) btn.className = clase;
    btn.style.marginRight = "4px";
    btn.addEventListener("click", onClick);
    return btn;
};

const limpiarTabla = (tabla, columnas, mensaje = "No hay registros disponibles") => {
    const tbody = tabla.getElementsByTagName("tbody")[0];
    tbody.innerHTML = `<tr><td colspan="${columnas}">${mensaje}</td></tr>`;
};