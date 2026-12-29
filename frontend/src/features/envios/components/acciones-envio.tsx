"use client"

import { Campo, Formulario, Opciones } from "@/components/common/formulario"
import { Card } from "@/components/ui/card"
import { TarjetaCobro } from "@/features/pagos/components/tarjeta-cobro"
import { TarjetaPago } from "@/features/pagos/components/tarjeta-pago"

import { asignarRepartidor, cambiarEstado, confirmarEntrega } from "../services/operacion-envio.service"
import type { Acciones, Envio } from "../types"
import { TarjetaUbicacion } from "./tarjeta-ubicacion"

type Props = { envio: Envio; acciones: Acciones; alCambiar: () => Promise<unknown> }

/** Muestra solo las acciones que la API autorizó para este usuario. */
export function AccionesEnvio({ envio: e, acciones: a, alCambiar }: Props) {
  return (
    <>
      {a.pagar && <TarjetaPago numero={e.numero} centavos={e.costo_centavos} />}
      {a.entregar && <Card><h2>Confirmar entrega</h2><Formulario boton="Confirmar entrega" alEnviar={async (d) => { await confirmarEntrega(e.numero, d); await alCambiar() }}>
        <Campo nombre="pin" etiqueta="PIN de quien recibe" inputMode="numeric" pattern="\d{6}" maxLength={6} autoComplete="off" ayuda="6 dígitos." required />
      </Formulario></Card>}
      {a.estados.length > 0 && <Card key={e.estado}><h2>Cambiar estado</h2><Formulario boton="Actualizar estado" alEnviar={async (d) => { await cambiarEstado(e.numero, d); await alCambiar() }}>
        <Opciones nombre="estado" etiqueta="Nuevo estado" required>{a.estados.map((s) => <option key={s.clave} value={s.clave}>{s.etiqueta}</option>)}</Opciones>
        <Campo nombre="nota" etiqueta="Nota" maxLength={500} />
      </Formulario></Card>}
      {a.repartidores && a.repartidores.length > 0 && <Card><h2>Repartidor</h2><Formulario boton="Asignar" alEnviar={async (d) => { await asignarRepartidor(e.numero, d); await alCambiar() }}>
        <Opciones nombre="repartidor_id" etiqueta="Asignar a" defaultValue={e.repartidor?.id ?? ""} required>
          <option value="" disabled>Elige un repartidor</option>{a.repartidores.map((r) => <option key={r.id} value={r.id}>{r.nombre}</option>)}
        </Opciones>
      </Formulario></Card>}
      {a.cobrar && <TarjetaCobro numero={e.numero} centavos={e.costo_centavos} alCobrar={alCambiar} />}
      {a.ubicar && <TarjetaUbicacion numero={e.numero} alActualizar={alCambiar} />}
    </>
  )
}
