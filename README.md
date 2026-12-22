<p align="center">
  <img src="public/img/logo_snd_readme.png" alt="Secretaría Nacional de Deportes - Paraguay" width="380">
</p>

# InfraDesk v2.2.1 — Sistema de Gestión IT (SGDI)

Plataforma web para la gestión interna del Departamento de Informática: mesa de ayuda por tickets, control de bienes y movimientos (planilla FC 11), informes de servicio técnico y auditoría de cambios.

## Módulos principales

- **Tickets de soporte**
  - Portal público para funcionarios (sin inicio de sesión): creación de solicitudes, búsqueda opcional por cédula, consulta de historial y seguimiento por número de ticket.
  - Panel técnico con estados (*Pendiente*, *Asignado*, *Cerrado*), creación manual, asignación y cierre de tickets, estadísticas mensuales, avisos, recordatorios y mensajes predeterminados.
- **Bienes IT (FC 11)**
  - Gestión de ítems, categorías, dependencias y funcionarios, con ingreso de stock y dashboard estadístico.
  - Registro de movimientos (*préstamo*, *transferencia*, *baja*) con soporte de devoluciones y anulaciones (sin edición ni eliminación directa).
  - Exportación en Excel de la **Planilla FC 11** y de informes de movimientos de insumos a partir de plantillas en `resources/plantillas/`.
- **Informes técnicos**
  - Registro de informes de servicio técnico vinculados opcionalmente a un ticket.
  - Catálogos de problemas y soluciones comunes agrupados por tipo de problema.
  - Exportación de informes a **PDF** (A4).
- **Administración y auditoría**
  - Gestión de usuarios y roles con control de acceso por permisos (`Gate`).
  - Descarga del historial de cambios en formato **JSON** por rango de fechas (máximo 3 meses).

## Roles

| Rol | Alcance principal |
| --- | --- |
| **Administrador IT** | Acceso total, gestión de usuarios, catálogos, historial y bajas/anulaciones (cierra solo tickets asignados a sí mismo). |
| **Supervisor IT** | Consulta de bienes, funcionarios, tickets e informes; creación de bienes, movimientos, tickets e informes. |
| **Director/Jefe de Área** | Consulta de bienes, movimientos y funcionarios. |
| **Técnico Tercerizado** | Operación y cierre de tickets propios, gestión de avisos/recordatorios/plantillas y creación/edición de informes. |
| **Funcionario** | Sin acceso al panel interno; utiliza el portal público de tickets. |

## Stack tecnológico

- **Backend:** PHP `^8.2`, Laravel `^12.0`
- **Frontend:** Blade, Tailwind CSS `^4.0`, Vite `^7.0`, Tom Select `^2.6`
- **Documentos:** `barryvdh/laravel-dompdf` (PDF), `phpoffice/phpspreadsheet` (Excel `.xls`/`.xlsx`)
- **Base de datos:** SQLite por defecto (compatible con MySQL/MariaDB)

## Requisitos

- PHP 8.2+ con extensiones estándar de Laravel (y `gd`/`zip`/`mbstring` para PDF y Excel)
- Composer
- Node.js y npm

## Instalación rápida

```bash
git clone <url-del-repositorio>
cd sistema_gestion_it

# Instala dependencias, crea .env, genera APP_KEY, migra la BD y compila assets
composer run setup

# Carga datos iniciales (roles, estados, dependencias, categorías, catálogos y usuario inicial)
php artisan db:seed
```

Para desarrollo (levanta servidor, cola, logs con Pail y Vite en paralelo):

```bash
composer run dev
```

Si prefieres ejecutarlo paso a paso, recuerda correr `npm run build` tras cambios en frontend cuando no uses el servidor de Vite.

> **Nota:** `database/seeders/UserSeeder.php` crea un usuario administrador inicial para pruebas. Cambia o elimina esas credenciales antes de desplegar en producción.

## Configuración relevante (`.env`)

| Variable | Por defecto | Descripción |
| --- | --- | --- |
| `DB_CONNECTION` | `sqlite` | Motor de base de datos (`sqlite`, `mysql`, etc.). |
| `TICKETS_USAR_CEDULA` | `false` | Habilita la búsqueda de funcionarios por número de cédula en el formulario público de tickets. |
| `SUPPORT_EMAIL` | `soporte@ejemplo.com` | Correo de contacto de soporte (`config/soporte.php`). |

La zona horaria del sistema está configurada en `America/Asuncion` (`config/app.php`).

## Pruebas y estilo de código

```bash
# Ejecutar pruebas
composer test

# Formatear código PHP con Laravel Pint
vendor/bin/pint
```

## Rutas principales

- `/` — Página de inicio con acceso a los módulos.
- `/tickets/crear` — Formulario público de tickets para funcionarios.
- `/tickets/mis-tickets` — Consulta pública de tickets del funcionario.
- `/login` — Inicio de sesión para el personal técnico y administrativo.
- `/dashboard` — Panel de Bienes IT.
- `/tickets` — Panel de Tickets IT.
- `/informes` — Gestión de informes técnicos.

## Licencia

Distribuido bajo la licencia [MIT](https://opensource.org/licenses/MIT).
