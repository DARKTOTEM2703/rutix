const LADO_MAXIMO = 1600

/**
 * Reduce una foto antes de subirla. Volver a dibujarla también elimina sus metadatos,
 * que suelen incluir la ubicación donde se tomó. Si el navegador no puede leerla,
 * se envía tal cual y el servidor decide.
 */
export async function reducirImagen(archivo: File): Promise<File> {
  try {
    const mapa = await createImageBitmap(archivo)
    const escala = Math.min(1, LADO_MAXIMO / Math.max(mapa.width, mapa.height))
    const lienzo = document.createElement("canvas")
    lienzo.width = Math.round(mapa.width * escala)
    lienzo.height = Math.round(mapa.height * escala)
    lienzo.getContext("2d")!.drawImage(mapa, 0, 0, lienzo.width, lienzo.height)
    mapa.close()
    const blob = await new Promise<Blob | null>((listo) => lienzo.toBlob(listo, "image/jpeg", 0.85))
    return blob ? new File([blob], "foto.jpg", { type: "image/jpeg" }) : archivo
  } catch {
    return archivo
  }
}
