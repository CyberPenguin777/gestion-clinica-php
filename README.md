# Gestión clínica en PHP

El personal de una clínica puede corregir el teléfono de un paciente o buscar a un especialista desde el navegador. En la instalación local, los formularios permiten editar los registros de MySQL sin escribir consultas SQL.

[Probar la aplicación](https://gestion-clinica-php.onrender.com/)

Tras un periodo de inactividad, Render puede tardar cerca de un minuto en iniciar la aplicación. Deja la pestaña abierta mientras carga.

La demo abre directamente con datos ficticios. Cada sesión conserva sus propios cambios. Usa «Restablecer datos de ejemplo» para empezar de nuevo y evita ingresar información real.

| Pacientes | Especialistas |
| :---: | :---: |
| [![Lista de pacientes](capturas/vista.png)](https://gestion-clinica-php.onrender.com/) | [![Directorio de especialistas](capturas/especialistas.png)](https://gestion-clinica-php.onrender.com/?vista=especialistas) |


## Configuración local

Usa MySQL en el puerto 3306 y una cuenta local de pruebas con permisos para la base `dbtest`. El programa lee las variables del proceso. Los valores de `.env.example` son una referencia y no se cargan automáticamente.

En macOS o Linux abre Bash en esta carpeta. Define las variables en la misma terminal donde iniciarás la aplicación. El servidor y el nombre de la base tienen valores predeterminados.

```bash
read -r -p "Usuario MySQL: " CLINICA_DB_USER
read -rs -p "Contraseña MySQL: " CLINICA_DB_PASSWORD
echo
export CLINICA_DB_USER CLINICA_DB_PASSWORD
export CLINICA_DB_HOST=localhost
export CLINICA_DB_NAME=dbtest
```

Instala PHP 8 con mysqli y crea la base con `CREATE DATABASE dbtest;` si aún no existe. El instalador solo funciona desde la terminal. Crea las tablas y establece la contraseña del usuario indicado. Si ya existe una cuenta inicial, escribe su mismo nombre para cambiar la contraseña. Elige una contraseña distinta de la de MySQL, de 12 a 72 bytes.

```bash
read -r -p "Usuario de la aplicación: " CLINICA_ADMIN_USER
read -rs -p "Nueva contraseña de la aplicación: " CLINICA_ADMIN_PASSWORD
echo
export CLINICA_ADMIN_USER CLINICA_ADMIN_PASSWORD
php setup_center_db.php
unset CLINICA_ADMIN_USER CLINICA_ADMIN_PASSWORD
```

Si el instalador confirma la operación, inicia `php -S 127.0.0.1:8000` y abre [el inicio de sesión](http://127.0.0.1:8000/login.php). Usa la cuenta de la aplicación. Cierra el servidor con Ctrl+C y cierra la terminal cuando termines.

## Edición de un registro

Registra un paciente ficticio, modifica su teléfono y vuelve a buscarlo. Comprueba que el cambio permanece al recargar.
