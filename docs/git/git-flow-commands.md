# 🚀 Flujo completo de trabajo en Git (sin GitFlow)

## 1️⃣ Iniciar el desarrollo en develop

```shell
git checkout develop                  # Ir a la rama develop
git pull origin develop (git pull)    # Asegurar que este actualizado
git checkout -b feature-x             # Crear y cambiar una rama de feature (opcional si es un cambio grande)
```

### Realizar los cambios en el código y guardar en GIT

```shell
git add .                             # Agregar cambios al area de staging
git commit -m "Mensaje"               # Confirmar el commit
git push origin feature-x (git push)  # Subir la rama feature-x (opcional)
```

### Si trabajaste en una rama feature-x, ahora la fusionamos en develop:

```shell
git checkout develop                  # Volver a develop
git pull origin develop               # Asegurar que está actualizado
git merge feature-x                   # Fusionar la rama feature en develop (--no-ff)
git push origin develop (git push)    # Subir develop actualizado
git branch -d feature-x               # Eliminar la rama local feature-x
git push origin --delete feature-x    # (Opcional) Eliminar la rama remota
```

## 2️⃣ Merge de develop en master y creación del tag

```shell
git checkout master                   # Ir a la rama master
git pull origin master (git pull)     # Asegurar que está actualizada
git merge develop                     # Fusionar develop en master (dejar mensaje "Merge brange 'develop'") (--no-ff)
git push origin master                # Subir los cambios a master

git tag -a v1.0.1 -m "Release v1.0.1" # Crear el tag de la nueva versión
git push origin master --tags         # Subir el tag a GitHub
```

## 3️⃣ Mantener develop igual que master

```shell
git checkout develop                  # Volver a develop
git merge master                      # Alinear develop con master (--ff-only)
git push origin develop               # Subir develop actualizado
```

-------------

# 🚀 Flujo completo cuando desarrollas en master

## 1️⃣ Iniciar y commitear el desarrollo en master

```shell
git checkout master                   # Ir a la rama master
git pull origin master                # Asegurar que está actualizada
```

### Realiza los cambios en el código y luego guárdalos en Git:

```shell
git add .                                             # Agregar los cambios al área de staging
git commit -m "Pequeña mejora directamente en master" # Confirmar el commit
git push origin master                                # Subir los cambios a master
```

## 2️⃣ Crear el tag en master

```shell
git tag -a v1.0.2 -m "Release v1.0.2" # Crear el tag de la nueva versión
git push origin master --tags         # Subir el tag a GitHub
```

## 3️⃣ Mantener develop igual que master

```shell
git checkout develop                  # Cambiar a develop
git merge master                      # Alinear develop con master (--ff-only)
git push origin develop               # Subir develop actualizado
```

-------------

# 🚀 Como igualar develop tras realizar un "git push --force" en master

```shell
git checkout develop                  # Cambiar a la rama develop
git fetch origin                      # Descargar la rama remota
git reset --hard master               # Hacer que develop sea igual que master
git push origin develop --force       # Forzar la actualización en remoto
```

-------------

# Diferencias entre `--no-ff` y `--ff-only`

## 🔷 `--no-ff` (No Fast Forward)

Significa:
Siempre crear un commit de merge, aunque podría hacerse fast-forward.

### ➕ Ventajas:

* Mantiene el “historial de ramas” para auditar cambios.
* Queda claro qué commits pertenecen a cada feature.
* Útil para equipos grandes y revisiones estrictas.

### ➖ Desventajas:

* Crea commits extra.
* La historia se vuelve más “ramificada”.


## 🔷 `--ff-only` (Fast Forward Only)

Significa:
Solo hace el merge si puede “avanzar” el puntero sin crear un merge commit.
Si las ramas divergen → falla.

### ➕ Ventajas:

* Historial lineal y limpio.
* No hay commits de merge innecesarios.

### ➖ Desventajas:

* No quedan rastros de las ramas de feature.
* Si un hotfix o commit divergente aparece en master → ya no funciona.

-------------

# 🚀 Actualizar una rama secundaria con `git rebase` (Historial lineal)

Rebase mueve tus commits locales por encima de los últimos cambios de la rama base (`develop` o `master`), como si hubieras empezado a trabajar hoy mismo sobre la última versión.

```shell
git checkout feature-x                       # Ir a tu rama de trabajo (ej. docs o feature-x)
git rebase develop                           # Colocar tus commits encima de los últimos cambios de develop
git push --force-with-lease origin feature-x # Subir la rama actualizada (solo si ya la habías subido antes)
```

## 📌 ¿En qué casos usar `rebase`?

* **Para traer cambios de `develop` a tu rama (`feature-x` o `docs`):** Evita que se creen commits automáticos de *"Merge branch 'develop' into..."* cuando ambas ramas tienen commits nuevos.
* **Para dejar tu rama lista antes de fusionarla:** Permite que, al volver a `develop` y hacer `git merge feature-x`, el merge sea limpio y directo (*Fast-Forward*).
* **Para limpiar o reorganizar commits locales (`git rebase -i`):** Sirve para borrar, unir o editar commits antes de mezclarlos en la rama principal.

## ⚠️ Regla de oro (Cuándo NO usarlo)

* **Nunca hagas rebase de ramas públicas compartidas** (`master` o `develop`) si otras personas están trabajando sobre ellas, porque reescribe los hashes de los commits. Úsalo siempre en tus ramas propias (`feature-x`, `docs`, etc.).

-------------

# 🚀 Fusionar una rama en un único commit con `git merge --squash`

Si hiciste muchos commits pequeños o de prueba en una rama (ej. `feature-x`) y quieres que al pasar a `develop` queden agrupados en **un solo commit limpio**:

```shell
git checkout develop                      # Volver a develop
git pull origin develop                   # Asegurar que está actualizado
git merge --squash feature-x              # Traer todos los cambios de feature-x al staging sin hacer commit
git commit -m "feature-x: cambio feature" # Crear el único commit agrupado en develop
git push origin develop                   # Subir develop actualizado
git branch -D feature-x                   # Eliminar la rama local (-D mayúscula porque no hubo merge tradicional)
git push origin --delete feature-x        # (Opcional) Eliminar la rama remota
```

## 📌 ¿En qué casos usar `--squash`?

* **Ramas con muchos commits intermedios o de "WIP" (Work In Progress):** Ideal para documentación o tareas largas donde hiciste decenas de guardados parciales que no aportan valor al historial principal.
* **Historial limpio en `develop`:** Mantiene cada funcionalidad o actualización representada por un único commit claro y fácil de revertir si hace falta.
