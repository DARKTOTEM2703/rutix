import { ChatAsistente } from "./chat-asistente"

const preguntas = [
  ["¿Cómo registro un envío?", "Crea tu cuenta, confirma tu correo y entra a «Nuevo envío». Con «Calcular costo» ves el precio antes de confirmar."],
  ["¿Cómo se calcula el costo?", "Depende de la distancia, el peso y el tipo de paquete. El seguro suma 5% del valor declarado y lo urgente cuesta 25% más."],
  ["¿Cómo pago?", "Con tarjeta desde el detalle del envío. También puedes pagar en efectivo o por transferencia con nuestro personal."],
  ["¿Dónde va mi paquete?", "Escribe tu número de rastreo en la página de inicio. No necesitas una cuenta."],
  ["¿Qué es el PIN de entrega?", "Son 6 dígitos que llegan al correo de quien recibe cuando el paquete sale a entrega. Dáselo al repartidor solo cuando tengas el paquete en tus manos."],
  ["No me llegó el PIN", "Revisa el correo no deseado y confirma que el correo de quien recibe esté bien escrito. Si no aparece, el repartidor puede registrar un intento fallido; al volver a salir se genera otro PIN."],
  ["¿Cómo me registro como repartidor?", "Elige «Repartir» al crear tu cuenta y completa tu expediente con fotos y licencia vigente. Un administrador lo revisa antes de activarte."],
  ["Olvidé mi contraseña", "En la pantalla de entrar, usa «Olvidé mi contraseña». Te enviamos un enlace al correo."],
]

export function Ayuda() {
  return (
    <div className="grid items-start gap-10 lg:grid-cols-2">
      <section aria-labelledby="ayuda">
        <h1 id="ayuda" className="mb-6">Ayuda</h1>
        <div className="divide-y rounded-lg border bg-card">{preguntas.map(([pregunta, respuesta]) => (
          <details key={pregunta} className="group">
            <summary className="flex min-h-12 cursor-pointer items-center justify-between gap-4 px-4 py-3 font-medium">
              {pregunta}<span aria-hidden="true" className="text-xl group-open:rotate-45">+</span>
            </summary>
            <p className="max-w-prose px-4 pb-4 text-muted-foreground">{respuesta}</p>
          </details>
        ))}</div>
      </section>
      <ChatAsistente />
    </div>
  )
}
