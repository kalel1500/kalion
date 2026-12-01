# Menú (`KalionMenu`): flujo interno

Documentación para desarrolladores del paquete. Explica qué pasa en cada petición de Laravel desde que la aplicación define el menú hasta que se pinta el HTML. Para el uso desde una aplicación, ver el `README.md`.

## Piezas

Todo vive en `src/Features/Components`:

| Pieza           | Archivo                                                                                                     | Vida             | Responsabilidad                                                                                                                                                          |
|-----------------|-------------------------------------------------------------------------------------------------------------|------------------|--------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `KalionMenu`    | `Infrastructure/KalionMenu.php`                                                                             | estática         | API pública. Solo crea objetos y delega en `MenuRegistry`. No guarda estado.                                                                                             |
| `MenuRegistry`  | `Infrastructure/Menu/MenuRegistry.php`                                                                      | singleton        | Guarda lo registrado (closure de `define()`, `data()` y `visibility()`) y construye la definición o la carga de la caché.                                                |
| `MenuResolver`  | `Infrastructure/Menu/MenuResolver.php`                                                                      | una por petición | Aplica la visibilidad, los datos dinámicos, las URLs, las traducciones y el estado activo.                                                                               |
| `DefaultMenu`   | `Infrastructure/Menu/DefaultMenu.php`                                                                       | estática         | Menú y datos de ejemplo cuando la app no llama a `define()`.                                                                                                             |
| Clases del menú | `Domain/Objects/DataObjects/Menu/*`                                                                         | por petición     | `MenuDefinition`, `Navbar`, `NavbarItem`, `NavbarDropdown`, `NavbarDropdownItem`, `Sidebar`, `SidebarItem` y `UserInfo`. Los elementos con enlace heredan de `MenuLink`. |
| Comandos        | `Infrastructure/Support/Console/Commands/MenuCache.php` y `MenuClear.php`                                   | —                | `kalion:menu-cache` y `kalion:menu-clear`.                                                                                                                               |
| Componentes     | `resources/views/components/navbar/full.blade.php`, `sidebar/full.blade.php`, `sidebar/item-auto.blade.php` | —                | Leen el menú resuelto con `kalion()->menu()`.                                                                                                                            |

Registro en `KalionServiceProvider`:

* `MenuRegistry` como singleton con la ruta de la caché (`bootstrap/cache/kalion-menu.php`).
* Los comandos y `optimizes(...)` (solo si existe el método, Laravel 11.27+).
* `kalion()->menu()` (en `Core/Infrastructure/Kalion.php`) crea el `MenuResolver` la primera vez y lo guarda en la instancia de `Kalion`, que es `scoped`. Por eso hay **un resolver por petición**.

## Idea principal: definición vs. resolución

Cada objeto del menú tiene dos tipos de propiedades:

* **Definición** (parámetros del constructor): lo que escribe el desarrollador en `define()` (`code`, `text`, `route`, `url`, `method`, `counterFrom`...). Es lo único que se cachea.
* **Resueltas** (propiedades públicas fuera del constructor, por ejemplo `$href`, `$active`, `$counter`, `$open`, `$userInfo` o `$searchAction`): las rellena `MenuResolver` en cada petición. Dependen de la petición (ruta actual, usuario, idioma, BD...) y por eso **nunca** se cachean.

Por la misma razón, `data()` y `visibility()` están separadas de `define()`: son closures (no se pueden serializar) y su resultado cambia en cada petición. En la definición solo se guarda la key del dato (`counterFrom: 'getMessageCounter'`) o el `code` del elemento.

## Flujo de una petición

### 1. Boot de los providers (registro, sin construir nada)

```
App\Providers\MenuServiceProvider::boot()
 ├─ KalionMenu::define(Closure)   → MenuRegistry::$definition = Closure   (no se ejecuta todavía)
 ├─ KalionMenu::data([...])       → MenuRegistry::$data (valida que sean callables y mergea)
 └─ KalionMenu::visibility([...]) → MenuRegistry::$visibility (bool o callable, mergea)
```

* La closure de `define()` **no se ejecuta aquí**. Así, las peticiones que no pintan el layout (API, AJAX, colas...) no pagan el coste de construir el menú.
* `data()` y `visibility()` se pueden llamar varias veces (desde varios providers): se mergean y la última key gana.
* El provider del paquete arranca antes que los de la app, pero da igual: el menú por defecto no se registra con `define()`, es solo el fallback de `MenuRegistry::build()`.

### 2. Primer acceso al menú (normalmente al pintar el layout)

El primer consumidor suele ser `kalion()->layout()->sidebarCollapsed()` (si `sidebar_state_per_page` está activo, para saber si colapsar el sidebar) o los componentes `<x-kal::navbar.full/>` / `<x-kal::sidebar.full/>`. Todos llaman a:

```
kalion()->menu()                  → MenuResolver (se crea una vez por petición)
   ->navbar() / ->sidebar()       → memoizado: la segunda llamada devuelve el mismo objeto
        └─ definition()           → memoizado: MenuRegistry::load()
```

`MenuRegistry::load()` devuelve **una instancia nueva** de `MenuDefinition`:

```
¿existe bootstrap/cache/kalion-menu.php?
 ├─ sí → require del archivo (unserialize con allowed_classes restringido)
 └─ no → build()
          ├─ $building = new MenuDefinition()
          ├─ ejecuta la closure de define() (o DefaultMenu::define() si no hay)
          │    ├─ KalionMenu::navbarItem(...), sidebarItem(...)... → solo crean objetos (y validan: route+url, method, style...)
          │    ├─ KalionMenu::navbar(...)  → MenuRegistry::setNavbar()  → $building->navbar
          │    └─ KalionMenu::sidebar(...) → MenuRegistry::setSidebar() → $building->sidebar
          └─ devuelve $building y lo vuelve a poner a null (finally)
```

* `navbar()` y `sidebar()` fuera de `define()` lanzan `LogicException` (no hay `$building`). Los `define()` anidados también.
* `$building`, `setNavbar()` y `setSidebar()` son **estáticos** a propósito: `optimize` ejecuta `config:cache` y `route:cache` antes de `kalion:menu-cache`, y esos comandos arrancan una aplicación nueva que sustituye la instancia global del contenedor. A partir de ahí, `app(MenuRegistry::class)` dentro de la closure devolvería otro registry (sin `$building`), así que `KalionMenu::navbar()`/`sidebar()` no pueden depender de `app()`.
* Que la instancia sea nueva en cada petición es importante: el resolver **muta** esos objetos (rellena `$href`, filtra `items`...). Como el singleton `MenuRegistry` no guarda la definición construida, no hay fugas entre peticiones (Octane incluido).

### 3. Resolución (`MenuResolver`)

Se hace por separado para el navbar y el sidebar, y solo la parte que se pide.

**Común a todos los enlaces** (`resolveLink()`):

1. Traduce `text` y `tooltip` con `__()`. Si `__()` devuelve un array (porque el texto coincide con el nombre de un archivo de traducciones), se deja el texto original.
2. Calcula `$href` y `$active`:
   * `url` → `url($url)` y activo si coincide con `url()->current()`.
   * `route` → `safe_route($route, '#', $routeParams)` (`#` si la ruta no existe) y activo con `Route::currentMatches()` (macro del paquete).
   * Ninguno → `$href = '#'` e inactivo.

**Visibilidad** (`isVisible()`): antes de resolver cada elemento se busca su regla por `getCode()` (`code` o slug de `text`). Sin regla → visible. Si es un callable, recibe el elemento. Los elementos ocultos se descartan sin resolverse (no se llama a sus datos).

**Navbar** (`resolveNavbar()`):

```
searchAction = safe_route(searchRoute, '#')
por cada item visible:
 ├─ resolveLink(item)
 ├─ si es el usuario → userInfo
 │    ├─ userInfoFrom → callData() → UserInfo | array | null
 │    └─ sin userInfoFrom → usuario de Kalion (user()) si kalion.auth.enabled
 └─ si tiene dropdown → resolveNavbarDropdown()
      ├─ header traducido
      ├─ items estáticos visibles (resolveLink)
      ├─ + items de itemsFrom (callData con el NavbarItem padre; acepta NavbarDropdownItem o arrays;
      │    NO se traducen porque vienen de datos, p. ej. notificaciones)
      ├─ removeUselessSeparators()
      └─ footer (resolveLink)
```

**Sidebar** (`resolveSidebar()` → `resolveSidebarItems()`, recursivo, para `items` y `footer`):

```
por cada item visible:
 ├─ separador → se añade tal cual
 ├─ si tiene dropdownItems → se resuelven primero los hijos (recursivo)
 │    ├─ si no queda ningún hijo visible → se descarta el padre
 │    └─ open = algún hijo activo o abierto (por eso los hijos van primero)
 ├─ resolveLink(item)
 ├─ shortText = trans(shortText) ?? text
 └─ counterFrom → counter = (int) callData(...)
al final: removeUselessSeparators() (al inicio, al final y consecutivos)
```

`Sidebar::activeItem()` / `SidebarItem::activeItem()` buscan recursivamente el elemento activo. Lo usa `LayoutResolver::sidebarCollapsed()` para leer su `collapseSidebar`.

**Datos dinámicos** (`callData()`): busca la key en `MenuRegistry::getData()`. Si la app no ha llamado a `define()`, también busca en `DefaultMenu::data()` (los datos del menú de ejemplo). Una key no registrada lanza `InvalidArgumentException`: es mejor fallar que pintar un menú incompleto sin avisar.

### 4. Pintado (Blade)

Los componentes solo leen propiedades ya resueltas, sin lógica de negocio ni imports:

```blade
@php($sidebar = kalion()->menu()->sidebar())
@foreach($sidebar->items as $item)
    <x-kal::sidebar.item-auto :item="$item" level="0"/>
@endforeach
```

* `navbar/full` → `navbar.item`, `navbar.dropdown`, `navbar.dropdown.link`...
* `sidebar/full` → `sidebar.item-auto` (recursivo) → `sidebar.item`. Footer → `sidebar.footer.item` / `sidebar.footer.subitem`.
* Los enlaces con un `method` distinto de `GET` se pintan como `<form method="POST">` + `@csrf` (+ `@method` si no es `POST`) con un `<button>`. Para no repetir este HTML, `sidebar.item`, `sidebar.footer.*` y los estilos `list`/`square` de `navbar.dropdown.link` usan el componente interno `_internal/menu-link`. El estilo normal de `navbar.dropdown.link` mantiene su markup propio (el que ya tenía el logout).

Como el resolver memoiza, aunque el layout y los componentes pidan el sidebar varias veces en la misma petición, se resuelve una sola vez (y los callbacks de `data()` también se ejecutan una sola vez).

## Caché

```
php artisan kalion:menu-cache   (o optimize)
 └─ MenuRegistry::cache()
      ├─ clearCache()
      ├─ build()  → ejecuta define() en la consola (sin petición: no usar __(), auth()... dentro de define())
      ├─ escribe <?php return unserialize('...', ['allowed_classes' => [...]]);
      └─ hace require del archivo para comprobarlo (si falla, lo borra y lanza LogicException)

php artisan kalion:menu-clear   (o optimize:clear)
 └─ MenuRegistry::clearCache()
```

* Con caché, `load()` hace `require` y la closure de `define()` no se ejecuta.
* Solo se serializa la definición (strings, bools, arrays y las clases del menú). Por eso la definición no puede contener closures y los textos se traducen al resolver, no al definir.
* `allowed_classes` limita las clases que se pueden instanciar al deserializar. Si se añade una clase nueva al árbol del menú, hay que añadirla a `MenuRegistry::CACHEABLE_CLASSES`.

## Estado y Octane

| Objeto | Vida | Estado |
|--------|------|--------|
| `MenuRegistry` | singleton (worker) | Solo lo registrado en el boot (closures y reglas). Nunca la definición construida ni nada resuelto (el `$building` estático solo existe durante `build()` y vuelve a `null` en el `finally`). |
| `Kalion` | scoped | Guarda el `MenuResolver` de la petición. |
| `MenuResolver` | por petición | La definición cargada y el navbar/sidebar resueltos. |
| Objetos del menú | por petición | Se crean en cada `load()` (build o `require`) y el resolver los muta. |

## Añadir una opción nueva a un elemento

1. Añadir la propiedad a la clase en `Domain/Objects/DataObjects/Menu`: en el constructor si es de definición, o como propiedad pública fuera del constructor si es resuelta.
2. Añadir el parámetro al método correspondiente de `KalionMenu`.
3. Si es resuelta, calcularla en `MenuResolver`.
4. Usarla en el componente Blade.
5. Si es una clase nueva, añadirla a `MenuRegistry::CACHEABLE_CLASSES`.
6. Añadir tests en `tests/Feature/KalionMenuTest.php`.
