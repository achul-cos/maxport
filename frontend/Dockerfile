# syntax=docker/dockerfile:1
#
# Local development image for the Next.js app. Production is Vercel, which builds from
# git and ignores this file — there is deliberately no production stage here.
#
# The build context is the REPOSITORY ROOT, not this folder, because the app reads the AI
# Engineer's dataset from ../backend-ai at build/start time (scripts/sync-dataset.mjs):
#
#   docker build -f frontend/Dockerfile --target dev .      # from the repo root
#   docker compose up --build --watch                        # normally, via docker-compose.yml
#
# What is and isn't sent to the build is controlled by frontend/Dockerfile.dockerignore.
FROM node:24-slim AS dev

WORKDIR /app
ENV NEXT_TELEMETRY_DISABLED=1

# Dependencies first, so editing source doesn't reinstall them.
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci

COPY frontend/ ./

# Lands at /backend-ai/usb-c-cable-dataset, which is exactly where scripts/sync-dataset.mjs
# looks for it relative to /app (../backend-ai).
COPY backend-ai/usb-c-cable-dataset /backend-ai/usb-c-cable-dataset

EXPOSE 3000

# `predev` runs sync-dataset first. -H 0.0.0.0 so the published port is reachable from the host.
CMD ["npm", "run", "dev", "--", "-H", "0.0.0.0"]
