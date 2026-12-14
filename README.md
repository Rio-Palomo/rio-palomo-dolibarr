# 🌴 Río Palomo ERP

ERP basado en **Dolibarr** para la gestión de Río Palomo CT..

## 📋 Requisitos
- 🐳 Docker
- 🐙 Docker Compose
- 🔧 Git

## 🚀 Instalación

### 1. Clonar el repositorio 📥

```bash
git clone <URL_DEL_REPOSITORIO>
cd <NOMBRE_DEL_REPOSITORIO>
```

### 2. Crear `.env` 🔐

```bash
cp .env.example .env
```

Editar `.env`:

```env
MYSQL_ROOT_PASSWORD=tu_clave_root
MYSQL_PASSWORD=tu_clave_dolibarr
DOLI_ADMIN_PASSWORD=tu_clave_admin
```

### 3. Crear las imágenes y levantar el sistema 🐳

```bash
docker compose up -d --build
```

### 4. Acceder a Dolibarr 🌐

Abrir:

```text
http://localhost:8080
```

Usuario:

```text
rpadmin
```

Contraseña: la configurada en `.env`.

### ⏹️ Detener

```bash
docker compose down
```

### 🔄 Reiniciar

```bash
docker compose up -d
```
