"use client"

import { Banknote, CreditCard, KeyRound, Mail, RefreshCcw, RotateCcw, Truck } from "lucide-react"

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
      {a.pagar && (
        <TarjetaAccion
          titulo="Pago en línea"
          icono={<CreditCard aria-hidden="true" className="size-4" />}
          boton={`Pagar ${costo} con tarjeta`}
          enviar={async () => window.location.assign((await iniciarPago(e.numero)).url)}
        >
          <p className="text-xs text-muted-foreground">Procesado de forma segura mediante Stripe Checkout.</p>
        </TarjetaAccion>
      )}
      {a.entregar && (
        <TarjetaAccion
          titulo="Confirmar entrega"
          icono={<KeyRound aria-hidden="true" className="size-4" />}
          boton="Validar PIN y entregar"
          enviar={(d) => confirmarEntrega(e.numero, d)}
          alTerminar={alCambiar}
        >
          <Campo
            nombre="pin"
            etiqueta="PIN de quien recibe"
            placeholder="000000"
            inputMode="numeric"
            pattern="\d{6}"
            maxLength={6}
            autoComplete="off"
            className="text-center font-mono text-lg tracking-widest"
            ayuda="Solicita los 6 dígitos al destinatario."
            required
          />
        </TarjetaAccion>
      )}
      {a.reenviar_pin && (
        <TarjetaAccion
          titulo="¿No llegó el PIN?"
          icono={<Mail aria-hidden="true" className="size-4" />}
          boton="Generar y enviar nuevo PIN"
          enviar={() => reenviarPin(e.numero)}
          alTerminar={alCambiar}
        >
          <p className="text-xs text-muted-foreground">Se envía un nuevo código al correo de quien recibe y el anterior queda invalidado.</p>
        </TarjetaAccion>
      )}
      {a.estados.length > 0 && (
        <TarjetaAccion
          key={e.estado}
          titulo="Cambiar estado"
          icono={<RefreshCcw aria-hidden="true" className="size-4" />}
          boton="Actualizar estado"
          enviar={(d) => cambiarEstado(e.numero, d)}
          alTerminar={alCambiar}
        >
          <Opciones nombre="estado" etiqueta="Nuevo estado" required>
            {a.estados.map((s) => <option key={s.clave} value={s.clave}>{s.etiqueta}</option>)}
          </Opciones>
          <Campo nombre="nota" etiqueta="Nota opcional" placeholder="Observaciones del cambio…" maxLength={500} />
        </TarjetaAccion>
      )}
      {a.repartidores && a.repartidores.length > 0 && (
        <TarjetaAccion
          titulo="Asignar repartidor"
          icono={<Truck aria-hidden="true" className="size-4" />}
          boton="Guardar asignación"
          enviar={(d) => asignarRepartidor(e.numero, d)}
          alTerminar={alCambiar}
        >
          <Opciones nombre="repartidor_id" etiqueta="Repartidor" defaultValue={e.repartidor?.id ?? ""} required>
            <option value="" disabled>Elige un repartidor</option>
            {a.repartidores.map((r) => <option key={r.id} value={r.id}>{r.nombre}</option>)}
          </Opciones>
        </TarjetaAccion>
      )}
      {a.cobrar && (
        <TarjetaAccion
          titulo="Registrar cobro en caja"
          icono={<Banknote aria-hidden="true" className="size-4" />}
          boton={`Confirmar cobro de ${costo}`}
          confirmar={`¿Confirmas que recibiste ${costo}?`}
          enviar={(d) => registrarCobro(e.numero, d)}
          alTerminar={alCambiar}
        >
          <Opciones nombre="metodo" etiqueta="Forma de pago" required>
            <option value="efectivo">Efectivo</option>
            <option value="transferencia">Transferencia</option>
          </Opciones>
          <Campo nombre="referencia" etiqueta="Referencia" ayuda="Obligatoria para transferencias." maxLength={100} />
        </TarjetaAccion>
      )}
      {a.reembolsar && (
        <TarjetaAccion
          titulo="Reembolso pendiente"
          icono={<RotateCcw aria-hidden="true" className="size-4" />}
          boton={`Registrar reembolso de ${costo}`}
          confirmar={`¿Ya devolviste ${costo}? Esto solo lo registra.`}
          enviar={(d) => registrarReembolso(e.numero, d)}
          alTerminar={alCambiar}
        >
          <p className="text-xs text-muted-foreground">El envío se canceló después de pagarse. Devuelve el dinero en Stripe o en caja y registra el folio aquí.</p>
          <Campo nombre="referencia" etiqueta="Referencia del reembolso" maxLength={100} required />
        </TarjetaAccion>
      )}
      {a.ubicar && <TarjetaUbicacion numero={e.numero} alActualizar={alCambiar} />}
    </>
  )
}
