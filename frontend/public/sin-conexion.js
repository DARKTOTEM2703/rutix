document.getElementById("reintentar").addEventListener("click", () => location.reload())

try {
  // La guarda «Mi ruta» y se borra al cerrar sesión.
  const ruta = JSON.parse(localStorage.getItem("rutix:ruta") ?? "null")
  if (ruta?.paradas?.length && Date.now() - new Date(ruta.fecha) < 24 * 60 * 60 * 1000) {
    document.getElementById("fecha").textContent = `Guardada: ${new Date(ruta.fecha).toLocaleString("es-MX")}`
    document.getElementById("paradas").append(...ruta.paradas.map((p, i) => {
      const li = document.createElement("li")
      const destino = document.createElement("strong")
      destino.textContent = `${i + 1}. ${p.destino}`
      const datos = document.createElement("div")
      datos.textContent = `${p.nombre}, ${p.numero}`
      const llamar = document.createElement("a")
      llamar.href = `tel:${p.telefono}`
      llamar.textContent = `Llamar al ${p.telefono}`
      li.append(destino, datos, llamar)
      return li
    }))
    document.getElementById("ruta").hidden = false
  }
} catch { /* sin ruta guardada */ }
