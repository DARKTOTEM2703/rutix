"use client"

import { Campo, Opciones } from "@/components/common/formulario"
import { TarjetaAccion } from "@/components/common/tarjeta-accion"
import { iniciarPago, registrarCobro, registrarReembolso } from "@/features/pagos/services/pago.service"
import { pesos } from "@/lib/formato"

import { asignarRepartidor, cambiarEstado, confirmarEntrega, reenviarPin } from "../services/operacion-envio.service"
import type { Acciones, Envio } from "../types"
import { TarjetaUbicacion } from "./tarjeta-ubicacion"

type Props = { envio: Envio; acciones: Acciones; alCambiar: () => Promise<unknown> }

/** Muestra solo las acciones que la API autorizó para este usuario. */
export function AccionesEnvio({ envio: e, acciones: a, alCambiar }: Props) {
  const costo = pesos(e.costo_centavos)

  return (
    <>
      {a.pagar && <TarjetaAccion titulo="Pago" boton={`Pagar ${costo}`} enviar={async () => window.location.assign((await iniciarPago(e.numero)).url)} />}
      {a.entregar && (
        <TarjetaAccion titulo="Confirmar entrega" boton="Confirmar entrega" enviar={(d) => confirmarEntrega(e.numero, d)} alTerminar={alCambiar}>
          <Campo nombre="pin" etiqueta="PIN de quien recibe" inputMode="numeric" pattern="\d{6}" maxLength={6} autoComplete="off" ayuda="6 dígitos." required />
        </TarjetaAccion>
      )}
      {a.reenviar_pin && (
        <TarjetaAccion titulo="¿No llegó el PIN?" boton="Enviar otro PIN" enviar={() => reenviarPin(e.numero)} alTerminar={alCambiar}>
          <p>Se manda uno nuevo al correo de quien recibe y el anterior deja de servir.</p>
        </TarjetaAccion>
      )}
      {a.estados.length > 0 && (
        <TarjetaAccion key={e.estado} titulo="Cambiar estado" boton="Actualizar estado" enviar={(d) => cambiarEstado(e.numero, d)} alTerminar={alCambiar}>
          <Opciones nombre="estado" etiqueta="Nuevo estado" required>{a.estados.map((s) => <option key={s.clave} value={s.clave}>{s.etiqueta}</option>)}</Opciones>
          <Campo nombre="nota" etiqueta="Nota" maxLength={500} />
        </TarjetaAccion>
      )}
      {a.repartidores && a.repartidores.length > 0 && (
        <TarjetaAccion titulo="Repartidor" boton="Asignar" enviar={(d) => asignarRepartidor(e.numero, d)} alTerminar={alCambiar}>
          <Opciones nombre="repartidor_id" etiqueta="Asignar a" defaultValue={e.repartidor?.id ?? ""} required>
            <option value="" disabled>Elige un repartidor</option>{a.repartidores.map((r) => <option key={r.id} value={r.id}>{r.nombre}</option>)}
          </Opciones>
        </TarjetaAccion>
      )}
      {a.cobrar && (
        <TarjetaAccion titulo="Registrar cobro" boton={`Registrar ${costo}`} confirmar={`¿Confirmas que recibiste ${costo}?`} enviar={(d) => registrarCobro(e.numero, d)} alTerminar={alCambiar}>
          <Opciones nombre="metodo" etiqueta="Forma de pago" required><option value="efectivo">Efectivo</option><option value="transferencia">Transferencia</option></Opciones>
          <Campo nombre="referencia" etiqueta="Referencia" ayuda="Obligatoria para transferencias." maxLength={100} />
        </TarjetaAccion>
      )}
      {a.reembolsar && (
        <TarjetaAccion titulo="Reembolso pendiente" boton={`Registrar reembolso de ${costo}`} confirmar={`¿Ya devolviste ${costo}? Esto solo lo registra.`} enviar={(d) => registrarReembolso(e.numero, d)} alTerminar={alCambiar}>
          <p>El envío se canceló después de pagarse. Devuelve el dinero en Stripe o en caja y anótalo aquí.</p>
          <Campo nombre="referencia" etiqueta="Referencia del reembolso" maxLength={100} required />
        </TarjetaAccion>
      )}
      {a.ubicar && <TarjetaUbicacion numero={e.numero} alActualizar={alCambiar} />}
    </>
  )
}
