# Guía de Despliegue y Actualización por Cliente con Git

## 1. Primera vez en tu PC principal (subir a GitHub)

1. Instala Git en Windows: https://git-scm.com/download/win
2. Crea un repositorio **privado** en GitHub (ej. `pos-pro-comercial`).
3. Abre la terminal en `c:\laragon\www\pos-system` y ejecuta:

```bash
git init
git add .
git commit -m "Version inicial POS Pro Comercial + DGII + Ordenes/Cocina"
git branch -M main
git remote add origin https://github.com/TU-USUARIO/pos-pro-comercial.git
git push -u origin main
```

---

## 2. Instalar en la PC de un cliente nuevo (`git clone`)

En la PC del cliente (con **Laragon** y **Git** instalados):

1. Abre una terminal en `C:\laragon\www\`
2. Si el cliente usa la versión estándar (`main`):
   ```bash
   git clone https://TOKEN@github.com/TU-USUARIO/pos-pro-comercial.git pos-system
   ```
   *(Recomendado: usa un Personal Access Token de GitHub con permiso solo de lectura `Contents: Read-only` en el repositorio para las PCs de clientes).*
3. Abre en el navegador: `http://localhost/pos-system/public/`
   La base de datos `pos_pro_db` y todas las tablas se crean solas automáticamente.
4. Si esa PC usa usuario/contraseña de MySQL diferentes a Laragon, copia `config/local.example.php` como `config/local.php` y edita ahí los datos (ese archivo nunca se sube ni choca con `git pull`).

---

## 3. Actualizar al cliente cuando hagas mejoras en tu PC

1. En tu PC, sube tus cambios a GitHub:
   ```bash
   git add .
   git commit -m "Descripcion del cambio"
   git push origin main
   ```
2. En la PC del cliente, haz doble clic en **`actualizar.bat`** (o ejecuta `git pull`) y recarga el navegador con `Ctrl + F5`.
   Sus ventas, productos, clientes y certificado `.pfx` (`storage/certs/`) permanecen intactos.

---

## 4. Clientes con diseño o funciones totalmente personalizadas (Ramas)

Cuando un cliente pida cambios exclusivos que no deben aplicarse a los demás:

1. En tu PC, crea una rama nueva desde `main`:
   ```bash
   git checkout -b cliente/pizzeria-ejemplo
   ```
2. Haz los cambios exclusivos para ese cliente y súbelos:
   ```bash
   git add .
   git commit -m "Personalizacion cliente Pizzeria Ejemplo"
   git push -u origin cliente/pizzeria-ejemplo
   ```
3. En la PC de ese cliente, clona directamente su rama:
   ```bash
   git clone -b cliente/pizzeria-ejemplo https://TOKEN@github.com/TU-USUARIO/pos-pro-comercial.git pos-system
   ```
4. Cuando hagas una mejora global en `main` (ej. un cambio de la DGII) y quieras pasarla a ese cliente:
   ```bash
   git checkout cliente/pizzeria-ejemplo
   git merge main
   git push origin cliente/pizzeria-ejemplo
   ```
   Luego en la PC de ese cliente solo ejecutan `actualizar.bat`.
