# STAGE 1: Build stage

FROM node:20-alpine AS builder

# Tentukan working directory di dalam container
WORKDIR /app

# Salin package.json dan package-lock.json 
COPY package*.json ./

# Install semua depedencies
RUN npm ci --legacy-peer-deps

# Salin seluruh source code project frontend ke dalam container
COPY . .

# Build aplikasi Nuxt untuk production
RUN npm run build

# STAGE 2: Production runner stage

FROM node:20-alpine AS runner

# Tentukan working directory untuk runtime
WORKDIR /app

# Atur environtment variable default untuk production
ENV NODE_ENV=production
ENV PORT=3000
ENV HOST=0.0.0.0

# Salin hasil build (.output) dari stage builder
COPY --from=builder /app/.output ./.output

# Expose port yang digunakan Nuxt (defauld: 3000)
EXPOSE 3000

# Jalankan server Nuxt menggunakan Node.js
CMD ["node", ".output/server/index.mjs"]
