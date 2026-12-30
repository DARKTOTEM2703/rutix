export type Marca = { nombre: string; logo: string | null; seguro: number; urgente: number; configurable: boolean }

export type Tarifas = { base: number; por_km: number; por_kg: number; seguro: number; urgente: number; factores: Record<string, number> }

export type Ajustes = { nombre: string; correo: string | null; logo: string | null; tarifas: Tarifas }
