# Years Apart — React + Vite dev server (local development only).
# Production builds the SPA inside api/Dockerfile (frontend_builder stage).
FROM node:26-alpine

ARG UID=1000
ARG GID=1000

WORKDIR /app

# Pre-create node_modules owned by the runtime user so the named volume
# mounted over it is writable for `npm install`.
RUN mkdir -p /app/node_modules /tmp/.npm \
    && chown -R "${UID}:${GID}" /app /tmp/.npm

ENV npm_config_cache=/tmp/.npm

EXPOSE 5173

CMD ["npm", "run", "dev"]
