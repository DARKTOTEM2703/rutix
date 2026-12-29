export type Aviso = { id: string; numero: string | null; estado: string | null; leida: boolean; fecha: string }

export type Avisos = { sin_leer: number; avisos: Aviso[] }
