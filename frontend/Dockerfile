FROM node:24-alpine AS compilar
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
# La API corre en el mismo servicio (ver docs/desplegar-google-cloud.md). Se fija al compilar.
ENV EMPAQUETAR=1 BACKEND_URL=http://127.0.0.1:8000
RUN npm run build

FROM node:24-alpine
WORKDIR /app
ENV NODE_ENV=production HOSTNAME=0.0.0.0 PORT=3000
COPY --from=compilar /app/.next/standalone ./
COPY --from=compilar /app/.next/static ./.next/static
COPY --from=compilar /app/public ./public
# Aquí guarda Next.js las imágenes que optimiza.
RUN mkdir -p .next/cache && chown node .next/cache
USER node
CMD ["node", "server.js"]
