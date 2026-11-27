# Banco Digital de Proyectos de Residencia Profesional · API

API REST del **Banco Digital de Proyectos de Residencia Profesional** del **Instituto Tecnológico de Salina Cruz (ITSAL)**, desarrollada para la Problemática #1 del **DISRUPTIC Hackathon 2026**.

Centraliza el registro, la consulta, la postulación, la revisión, la aprobación, la asignación y el seguimiento de los proyectos de residencia profesional, tanto internos (docentes) como externos (empresas y organismos).

La aplicación web que consume esta API está en el repositorio [Frondend-BancoResidencias](https://github.com/JoseDav26/Frondend-BancoResidencias).

---

## Funciones principales

- **Registro de proyectos** con el formato institucional: objetivo, planteamiento, justificación, alcances, limitaciones, actividades y resultados esperados.
- **Folio único** por proyecto (por ejemplo `BPR-2027-1-0001`).
- **Flujos de revisión diferenciados:**
  - Internos: docente → publicación → revisión académica → aprobación → asignación → canalización a Vinculación.
  - Externos: empresa → Vinculación → División de Estudios Profesionales → publicación.
- **Historial** de cada cambio de estado, con responsable, observaciones y fecha de reunión de academia.
- **Proyectos para varias carreras** y de 1 a 5 alumnos.
- **Filtro obligatorio por carrera** aplicado en el servidor: alumnos y docentes ven solo su carrera; la jefatura, las suyas.
- **Postulación en línea**, proyectos guardados y **recomendaciones** con porcentaje de afinidad y sus razones.
- **Ficha en PDF** con código **QR** de verificación pública.
- **Notificaciones** por correo en cada cambio de estado.
- **Indicadores y reportes** en Excel y PDF.
- **Asignación sugerida** de alumnos a proyectos y **análisis de tendencias** con proyección del siguiente periodo.
- **Agente de IA** que responde preguntas en lenguaje natural con los datos que el usuario puede ver (Groq gratuito, Ollama local o Claude).
- **Inicio de sesión con Microsoft** (Outlook o Microsoft 365) para todos los roles, excepto el administrador.

## Roles

| Rol | Qué puede hacer |
|---|---|
| Administrador | Todo: personal, docentes, alumnos, empresas, proyectos y reportes |
| Alumno | Ver proyectos abiertos de su carrera, guardarlos, recibir recomendaciones y postularse |
| Docente | Registrar y corregir sus proyectos internos |
| Empresa externa | Registrar sus proyectos externos y enviarlos a Vinculación |
| Gestión Tecnológica y Vinculación | Registrar empresas, revisar proyectos externos y recibir los canalizados |
| División de Estudios Profesionales | Validar los proyectos externos |
| Jefatura de carrera | Revisar, aprobar, asignar asesor y alumnos y canalizar los proyectos de sus carreras |

## Tecnologías

- PHP 8.3 y Laravel 13
- MySQL 8 o MariaDB 10.6+
- Laravel Sanctum (tokens de acceso)
- Laravel Socialite con el proveedor de Microsoft
- dompdf y endroid/qr-code (PDF y QR)

---

## Instalación

### Requisitos
PHP 8.3 o superior con las extensiones `gd`, `mbstring`, `pdo_mysql` y `zip`; Composer 2; MySQL o MariaDB (por ejemplo, con XAMPP).

### Pasos

```bash
git clone https://github.com/JoseDav26/Backend-BancoResidencias.git
cd Backend-BancoResidencias
composer install
cp .env.example .env        # En PowerShell: Copy-Item .env.example .env
php artisan key:generate
```

Cree la base de datos:

```sql
CREATE DATABASE banco_residencias CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Configure el archivo `.env` (vea la sección siguiente) y cargue las tablas con los datos de prueba:

```bash
php artisan migrate:fresh --seed
php artisan serve
```

La API queda en `http://127.0.0.1:8000/api`. Para comprobarla, abra `http://127.0.0.1:8000/api/catalogos`.

### Variables del archivo `.env`

```ini
APP_URL=http://127.0.0.1:8000
APP_LOCALE=es

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=banco_residencias
DB_USERNAME=root
DB_PASSWORD=

MAIL_MAILER=log

# Dirección de la aplicación web (CORS, regreso de Microsoft y código QR)
FRONTEND_URL=http://localhost:4200
CORREO_VINCULACION=vinculacion@salinacruz.tecnm.mx

# Inicio de sesión con Microsoft
MICROSOFT_CLIENT_ID=
MICROSOFT_CLIENT_SECRET=
MICROSOFT_REDIRECT_URI=http://127.0.0.1:8000/api/auth/microsoft/callback
MICROSOFT_TENANT_ID=common

# Solo en desarrollo
LOGIN_CON_CONTRASENA=true
MICROSOFT_SIMULADO=true

# Agente de IA: groq (gratuito), ollama (local) o anthropic
IA_PROVEEDOR=groq
IA_API_KEY=
IA_MODELO=llama-3.3-70b-versatile
```

- `LOGIN_CON_CONTRASENA=true` permite entrar con contraseña a todas las cuentas de prueba. En producción va en `false` y solo el administrador usa contraseña.
- `MICROSOFT_SIMULADO=true` reemplaza a Microsoft por una página de prueba que solo pide el correo. Funciona únicamente con `APP_ENV=local`.
- El archivo `.env` contiene claves secretas y **no se sube al repositorio**.

---

## Cuentas de prueba

Contraseña de todas las cuentas: la definida en `database/seeders/UsuarioSeeder.php` (constante `CLAVE`).

| Rol | Correo |
|---|---|
| Administrador | admin@salinacruz.tecnm.mx |
| Vinculación | vinculacion@salinacruz.tecnm.mx |
| División de Estudios | division.estudios@salinacruz.tecnm.mx |
| Jefatura ITIC | sistemas@salinacruz.tecnm.mx |
| Jefatura IELC e IMEC | electrica.mecanica@salinacruz.tecnm.mx |
| Docente | susana.rn@salinacruz.tecnm.mx |
| Empresa | sistemas@puertosalinacruz.com.mx |
| Alumno | L231020133@salinacruz.tecnm.mx |

Los datos de prueba no deben cargarse en un servidor de producción: las notificaciones se enviarían a esos correos.

## Rutas principales

| Método y ruta | Uso |
|---|---|
| `POST /api/auth/login` | Inicio de sesión con contraseña (administrador) |
| `GET /api/auth/microsoft` | Inicio de sesión con Microsoft |
| `GET /api/catalogos` | Listas desplegables (público) |
| `GET /api/proyecto` | Banco de proyectos, filtrado por rol y carrera |
| `POST /api/proyecto/{id}/transicion` | Cambio de estado |
| `POST /api/proyecto/{id}/asignacion` | Asignación de asesor y alumnos |
| `POST /api/proyecto/{id}/postulacion` | Postulación del alumno |
| `GET /api/proyecto/{id}/pdf` | Ficha institucional en PDF |
| `GET /api/verificar/{token}` | Verificación pública del código QR |
| `GET /api/reporte/indicadores` | Indicadores |
| `GET /api/asignacion/sugerida` | Propuesta de asignación |
| `GET /api/reporte/tendencias` | Tendencias y proyección |
| `POST /api/agente/chat` | Agente de IA |

Todas las respuestas tienen la forma `{ "message", "statusCode", "error", "data" }`.

## Estructura

```
app/
├── Http/Controllers   controladores de la API
├── Http/Requests      validación de formularios
├── Http/Resources     forma de las respuestas JSON
├── Http/Responses     ApiResponse
├── Models             modelos y reglas de visibilidad
└── Services           permisos, notificaciones, recomendador, PDF,
                       asignación inteligente, tendencias y agente de IA
database/
├── migrations
└── seeders            datos de prueba del ITSAL
routes/api.php
```

---

Proyecto desarrollado para el **DISRUPTIC Hackathon 2026** · Instituto Tecnológico de Salina Cruz · Tecnológico Nacional de México.
