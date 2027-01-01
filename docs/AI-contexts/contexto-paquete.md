# kalel1500/kalion

Este es un paquete de Laravel llamado Kalion para facilitar el uso de la **Clean architecture** y el **DDD** en Laravel. Aunque con el tiempo he ido añadiendo más funcionalidades.

# Core

El paquete se divide en dos partes: **Core** y **Features**. La parte Core es la que contiene las clases base para crear un dominio limpio y desacoplado de Laravel ademas de varios helpers y utilidades.

## Objetos (Entities, ValueObjects, DTOs y Colecciones)

La base del paquete son las Entidades, ValueObjects, DTOs y Colecciones que se encuentran en el dominio, y que son independientes de Laravel (la única dependencia es que mis colecciones extienden de las de Laravel `Illuminate\Support\Collection`). Con estos objetos es más fácil crear un dominio limpio y desacoplado de Laravel (sobre todo de eloquent).

Para cada objeto hay una clase abstracta que implementa la lógica común de todos los objetos de ese tipo. Por ejemplo, `AbstractValueObject`, `AbstractEntity`, `AbstractDataTransferObject`, `AbstractCollectionBase`.

Todos los objetos del dominio tienen el método estático `from` que permite crear un objeto. Este método es *estricto* por lo que si una propiedad es `StringVo` y le pasamos un int, saltará una excepción. Todos tienen también `tryFrom`, que hace lo mismo pero devuelve `null` en vez de lanzar la excepción.

Las entidades, DTOs y colecciones también tienen el método `hydrate`. Este método es *flexible* por lo que si una propiedad es `StringVo` y le pasamos un int, lo convertirá a string y no saltará una excepción. Es el que se usa con datos "sin tipar" (una petición HTTP, el resultado de una query, un JSON...).

Los Value Objects en vez del método `hydrate` tienen el método `parse` que también es flexible y permite parsear un valor a un Value Object.

Las entidades y los DTOs comparten el trait `UsesReflection` (`Core/Domain/Support/Reflection`): usan la reflexión sobre los parámetros del constructor para saber de qué tipo es cada propiedad y crear los objetos (Value Objects, enums, DTOs, colecciones...) a partir de un array o de un string JSON. Con `from()` cada propiedad se crea con el `from()` de su tipo y con `hydrate()` con su `parse()`/`hydrate()` (y los tipos básicos se castean). También permite volver a convertir el objeto en array. Todos los objetos son `Arrayable` (`toArray()`) y también tienen `toBuildArray()`:

* `toArray()`: array para devolver al exterior (JSON, vistas...). Los Value Objects se convierten a su valor y las fechas se serializan según la configuración (ver "VOs de fechas"). Se puede volver a convertir en objeto con `hydrate()`.
* `toBuildArray()`: array en el formato que acepta `from()` (las fechas en su formato canónico y sin propiedades computadas ni dependencia de la configuración). Se puede volver a convertir en objeto con `from()`.

Los parámetros del constructor se pueden personalizar con los atributos `#[UseMethod('metodo')]` (método estático con el que se crea ese valor en vez del que se usaría por defecto), `#[BuildParams(...)]` (parámetros extra que se pasan a ese método) y `#[With(relations, isFull)]` (aplica el `with()` a una propiedad que sea una entidad o una colección de entidades; ver "Relaciones").

### Colecciones

Las colecciones sirven para `tipar` arrays de objetos: colección de entidades, colección de DTOs, colección de Value Objects.

Las colecciones extienden de la colección de Laravel `Illuminate\Support\Collection` por lo que tienen todos los métodos de las colecciones de Laravel. La diferencia es que algunos de ellos se modifican para adaptarse a tener un array de objetos y no arrays planos. Todos los closures reciben el objeto de la colección y no un array plano.

Hay una clase abstracta por cada tipo de item (todas extienden de `AbstractCollectionBase`): `AbstractCollectionEntity`, `AbstractCollectionDto` y `AbstractCollectionVo`. Además existe la clase `Collection` (la colección genérica del paquete, sin tipo de items, que también se puede crear con el helper `kcollect()`).

El tipo de los items se define con el atributo `#[CollectionOf(...)]` y se valida al crear la colección y en los métodos que añaden items:

```php
#[CollectionOf(PostEntity::class)]
class PostCollection extends AbstractCollectionEntity
{
}
```

Las colecciones tienen `from`, `hydrate` y `tryFrom` como el resto de objetos y también `toBuildArray()`. Según lo que haga cada método de Laravel, el resultado puede ser la misma colección tipada (si se conservan los items, como en `filter` o `sortBy`), una `Collection` genérica (si se generan valores nuevos, como en `map` o `pluck`) o una `Collection` de colecciones (en los métodos que agrupan, como `groupBy`).

Las colecciones de entidades (`AbstractCollectionEntity`) además tienen `with()` (para aplicar las relaciones a todas sus entidades, igual que en la entidad) y, si se crean a partir de una página de Laravel, guardan los datos de paginación (`isPaginate()` y `paginationData()`). También hay colecciones ya creadas para Value Objects (`CollectionIds`, `CollectionInts` y `CollectionStrings`).

Para mas detalle ver el archivo `AbstractCollectionBase.php` y los traits de la carpeta `Collections/Concerns`.

### Value Objects

Los Value Objects son objetos que representan un valor. Según la teoría de la **Clean architecture** se debería declarar uno para cada propiedad de cada entidad. Pero yo prefiero tener genéricos para cada tipo de dato (String, Int, Float, Bool, DateTime, etc.) para no tener que crear tantas clases iguales (la mayoría serán strings). En los pocos casos donde haya una lógica de negocio específica para un valor, entonces sí que creo un Value Object especifico para ese valor. En este paquete hay Value Objects genéricos para cada tipo de dato como StringVo, IntVo, etc. cada uno tiene su version nullable (StringNullVo, IntNullVo, etc.)

Los Value Objects genéricos están en `ValueObjects/Primitives`: `StringVo`, `IntVo`, `FloatVo`, `BoolVo`, `ArrayVo`, `JsonVo`, `DateVo`, `TimeVo`, `DateTimeVo`, `TimestampVo`, `IdVo`, `IdZeroVo` y `UnsignedIntVo` (cada uno con su versión `...NullVo`). Todos extienden de una clase abstracta de la carpeta `Abstracts` (que es la que tiene la lógica), así si necesitas un VO propio puedes extender de ella. En `ValueObjects/Parameters` hay enums de uso interno del paquete (`EnvVo`, `ThemeVo`...).

Los VOs tienen: 
* las constantes `CLASS_REQUIRED` y `CLASS_NULLABLE` y los métodos `toNull()` y `toNotNull()` que devuelven la clase correspondiente.
* la constante TYPE que indica el tipo primitivo del VO. El AbstractValueObject tiene el valor mixed y los VOs genéricos tienen el tipo correspondiente (string, int...). Esta constante se usa para validar los tipos de datos en el constructor (que internamente llama al `ensureIsValidValue`).
* El método `ensureIsValidValue` valida el nullable, el tipo y después llama al método protegido `validateValue`. Este es el hook que cada VO puede implementar para validar el valor.
* El constructor llama al `normalizeValue` antes de asignar el valor, que es otro hook que cada VO puede implementar para normalizar el valor antes de guardarlo en la propiedad `value`.
* El método estático `null` para crear un VO nulo (si es nullable)
* Los métodos `isNull` e `isNotNull` para comprobar si el VO es nulo o no.
* Los métodos `jsonSerialize` que devuelve directamente el $value y `__toString` que lo codifica a string con json_encode si es un array u objeto y si no lo castea a string.

Para más detalle ver la carpeta `src/Core/Domain/Objects/ValueObjects`

#### VOs de Ids (AbstractId)

`IdVo` es un entero con un valor mínimo (por defecto el de la configuración `kalion.minimum_value_for_id`, que es 1) y `IdZeroVo` permite el 0. Las entidades pueden tipar el id como `IdVo|IdNullVo` (por ejemplo para una entidad que todavía no se ha guardado): al ser un tipo unión, la reflexión usa el método `resolve()` para crear el `IdNullVo` si el valor es `null` y el `IdVo` si no.

#### VOs de fechas (AbstractDateTimeVo)

El constructor recibe `DateTimeInterface` y el `timezone` y guarda una instancia de `CarbonImmutable` en el `value` (siempre en el `timezone` indicado o, por defecto, en el de la aplicación). Los métodos de Carbon se pueden llamar directamente sobre el VO (`$vo->diffForHumans()`) y devuelven `null` si el VO es nulo. También tiene `now()`, `tz()`/`timezone()`, `utc()` y `local()` para convertir de zona horaria (devuelven un VO nuevo).

Tiene una propiedad estática `$formats` con los formatos permitidos (el primero es el canónico). Tiene dos formas de crearse:
* `from()`: estricto. Si recibe un string debe cumplir alguno de los `$formats` (si no lanza una excepción). No depende de la configuración. Se usa para leer datos guardados (por ejemplo de la base de datos).
* `parse()`: flexible. Acepta el formato de serialización configurado y, si no, cualquier valor que entienda `CarbonImmutable::parse()`. Se usa con `hydrate()` para fechas que vienen del front.

Para convertir a string también hay dos formas: `jsonSerialize()` (que usa el `toArray()`) devuelve el formato de serialización configurado y `toCanonicalString()` (que usa el `toBuildArray()`) devuelve el primer formato de `$formats`.

Cada tipo de fecha define sus `$formats` (el primero es el canónico): `DateVo` => `Y-m-d`, `TimeVo` => `H:i:s`, `DateTimeVo` => `Y-m-d H:i:s` y `TimestampVo` => `Y-m-d H:i:s.u` y `Y-m-d\TH:i:s.u\Z` (el de Eloquent, en UTC). Los formatos más habituales están en el enum `DateFormat`. Si un formato contiene el designador `\Z` (literal, escapado) se interpreta siempre en UTC.

##### Configuración de fechas

Hay tres configuraciones (en `config/kalion.php`, clave `dates`) que controlan cómo se **muestran y serializan** las fechas. No afectan a cómo se interpretan los datos guardados ni a cómo se guardan (eso usa siempre el formato canónico y el timezone de Laravel `app.timezone`, cuyo valor recomendado es `UTC`).

* `kalion.dates.local_timezone` (`KALION_DATES_LOCAL_TIMEZONE`): zona horaria en la que se presentan las fechas a los usuarios, por ejemplo `Europe/Madrid`. Es la que usa el método `local()` de los VOs y, si `serialize_to_local_tz` es `true`, la de la serialización. No modifica `app.timezone`. Por defecto (`null`) usa el `app.timezone` de Laravel.
* `kalion.dates.serialization_format` (`KALION_DATES_SERIALIZATION_FORMAT`): formato de PHP que devuelve `jsonSerialize()` y, por tanto, el `toArray()` de entidades, DTOs y colecciones (por ejemplo `d/m/Y H:i:s`). El `parse()` (y por tanto el `hydrate()`) siempre acepta este formato, así que un objeto se puede reconstruir a partir de su propio `toArray()` (si el formato omite campos, como `d/m/Y`, esos campos se pierden). No afecta a `from()`, `toBuildArray()` ni `toStorageArray()`, que usan el formato canónico. Por defecto (`null`) usa ISO-8601 como Carbon y Eloquent (`2026-03-29T02:30:00.000000Z`, o `2026-03-29T04:30:00.000000+02:00` si `serialize_to_local_tz` es `true`).
* `kalion.dates.serialize_to_local_tz` (`KALION_DATES_SERIALIZE_TO_LOCAL_TZ`): si es `true`, `jsonSerialize()` convierte la fecha a `local_timezone` antes de darle formato. Si es `false` (por defecto), el ISO-8601 sale en UTC y los formatos personalizados en `app.timezone` (como los casts de fechas de Eloquent). Los formatos con `\Z` salen siempre en UTC.

Ejemplo: con `app.timezone = UTC`, `local_timezone = Europe/Madrid` y `serialization_format = d/m/Y H:i`, la fecha `2026-03-29 02:30 UTC` se serializa como `29/03/2026 02:30` con `serialize_to_local_tz = false` y como `29/03/2026 04:30` con `true`.

En resumen: **canónico** (`from()` / `toBuildArray()` / `toStorageArray()`) es estricto y no depende de la configuración, y **serialización** (`parse()` / `toArray()` / `jsonSerialize()`) es el configurable, pensado para lo que se envía y recibe del front.

Para más detalle ver el archivo `AbstractDateTimeVo.php`

#### Enums

La mayoría de los Value Objects usarán las clases genéricas excepto los que representen un Enum. Para ellos se pueden usar los Enums nativos de PHP.
En este paquete hay varias interfaces y traits para los Enums:
Interfaces: `Identifiable`, `Labelable`, `ArrayableEnum`
Traits: `HasArray`, `HasFromOr`, `HasIds`, `HasLabels`, `Nullable`

Los más importantes son `Identifiable` y `Labelable` que permiten definir IDs y traducciones para los Enums y de esta forma no tener que consultar la base de datos cada vez. `HasIds` añade `getId()`, `fromId()` y `tryFromId()` y `HasLabels` añade `label()`. `HasArray` añade `toArray()` (devuelve los valores o, con `true`, los nombres de los casos).
Ejemplo de Enum con ID y traducción:

```php
enum PaymentMethodVo: string implements Identifiable, Labelable
{
    use HasIds, HasLabels;

    case card          = 'card';
    case paypal        = 'paypal';
    case bank_transfer = 'bank_transfer';
    case cash          = 'cash';
    case other         = 'other';

    public static function ids(): array
    {
        return [
            self::card->value          => 1,
            self::paypal->value        => 2,
            self::bank_transfer->value => 3,
            self::cash->value          => 4,
            self::other->value         => 5,
        ];
    }

    public static function labels(): array
    {
        return [
            self::card->value          => __('shop.order.val_card'),
            self::paypal->value        => __('shop.order.val_paypal'),
            self::bank_transfer->value => __('shop.order.val_bank_transfer'),
            self::cash->value          => __('shop.order.val_cash'),
            self::other->value         => __('shop.order.val_other'),
        ];
    }
}
```

El trait `HasFromOr` ofrece los métodos `fromOr()` y `tryFromOr()` para instanciar un Enum a partir de un valor y, si no es válido, devolver el valor por defecto indicado.

El trait `Nullable` tiene una constante con un valor de string que representa un valor nulo y los métodos `isNull` e `isNotNull`. Sirve mucho más de forma interna porque cuando la reflexión detecta un enum y que el valor recibido es `null`, lo convierte a ese valor nulo para poder instanciar el Enum. Ejemplo:

```php
enum MxWorktypeVo: string
{
    use Nullable;

    case null = self::NULL_VALUE;
    case CRIT = 'CRIT';
    case MAJ  = 'MAJ';
    case MED  = 'MED';
    case MIN  = 'MIN';
}
```
> Si una entidad tiene una propiedad de tipo `MxWorktypeVo` y le pasamos `null`, la reflexión lo convertirá a `MxWorktypeVo::null` (que por debajo tiene el valor `k_null`).

### Entidades y DTOs

Son clases que representan datos con varios valores. Normalmente, todas las propiedades suelen estar tipadas con los VOs (aunque no es obligatorio).

Las Entidades son objetos que representan una entidad del dominio. Es decir que para cada modelo de eloquent debería haber una entidad que lo represente.
Toda la lógica de negocio debería estar en las entidades y no en los modelos de eloquent. Los modelos de eloquent deberían ser solo para persistir y leer los datos en la base de datos. Cuanto más pegada a la entidad este la lógica mejor.

Las propiedades de la entidad son los parámetros del constructor (en los DTOs deben ser públicas y en las entidades pueden ser también privadas o protegidas). Además del `toArray()` y `toBuildArray()`, las entidades tienen:
* `toStorageArray()`: array para guardar la entidad en la base de datos (con las fechas en formato canónico). Por defecto quita `created_at`, `updated_at`, `deleted_at` y la clave primaria autoincremental. Se puede personalizar con las propiedades estáticas `$fillable`, `$primaryKey` e `$incrementing`.
* `toArrayWith()` y `toArrayWithout()`: igual que `toArray()` pero solo con los campos indicados o sin ellos.
* `updateProps()`: actualiza las propiedades de una entidad ya creada a partir de un array.
* `createFake()`: método para crear entidades de prueba (cada entidad lo implementa si lo necesita).

#### Relaciones (entidades)

Las entidades también tienen relaciones como en Laravel, pero en vez de devolver un modelo de eloquent devuelven otra entidad o una colección de entidades. Como el dominio esta desacoplado de la Infraestructura, las relaciones no hacen consultas a la base de datos. Las relaciones se definen tanto en el modelo como en la entidad. Al instanciar la entidad desde el repositorio, se le pasan los datos con las relaciones ya cargadas y se le indica a la entidad que relaciones tiene para que pueda reconstruirlas. Esto permite que las entidades estén completamente desacopladas de Laravel y Eloquent.

Las relaciones se definen con el atributo `RelationOf` que indica la clase de la entidad/coleccion relacionada. Esto permite reconstruir las entidades de las relaciones usando la reflexión. Dentro de cada método de relación se debe llamar al `$this->getRelation()` para que la entidad pueda acceder a la relación.

Ejemplo de una entidad:

```php
final class PostEntity extends AbstractEntity
{
    public function __construct(
        public readonly IdVo|IdNullVo   $id,
        public readonly StringVo        $title,
        public readonly StringVo        $content,
        public readonly StringVo        $slug,
        public readonly IdVo            $user_id,
        public readonly TimestampNullVo $created_at,
    )
    {
    }

    #[RelationOf(UserEntity::class)]
    public function user(): ?UserEntity
    {
        return $this->getRelation();
    }

    #[RelationOf(CommentCollection::class)]
    public function comments(): CommentCollection
    {
        return $this->getRelation();
    }

    #[RelationOf(TagCollection::class)]
    public function tags(): TagCollection
    {
        return $this->getRelation();
    }
}
```

Ejemplo de como se instancia una entidad/coleccion en un repositorio:

```php

    public function find(IdVo $id): PostEntity
    {
        $data = $this->model::query()->with('comments')->findOrFail($id);
        return PostEntity::from($data->toArray())->with('comments');
    }

    public function searchByTag(StringNullVo $tagCode): PostCollection
    {
        $data = $this->model::query()
            ->with('tags.type', 'user')
            ->where(function (Builder $query) use ($tagCode) {
                if ($tagCode->isNotNull()) {
                    $query->whereHas('tags', function (Builder $query) use ($tagCode) {
                        $query->where('code', 'LIKE', "%{$tagCode->value}%");
                    });
                }
            })
            ->get();
        return PostCollection::from($data->toArray())->with(['tags.type', 'user']);
    }

```

Como ves las entidades están completamente desacopladas de Laravel y Eloquent. Las relaciones deben estar en el dato de la query y el `->with()` de la entidad solo le indica que relaciones debe obtener del array y setearlas dentro de la entidad.

Si una relación indicada en el `with()` no está en los datos, se lanza una excepción. Si se necesita añadir datos a una entidad ya creada se puede usar `mergeRawData()` y volver a llamar al `with()`. Las relaciones cargadas se incluyen en el `toArray()` y `toBuildArray()` (en `snake_case`).

#### Propiedades computadas

Tanto las entidades como los DTOs pueden tener propiedades computadas que se definen con el atributo `Computed`. Estas propiedades no se guardan en la base de datos y no se pasan al constructor. Es decir, una entidad solo debería tener las propiedades que se guardan en la base de datos. Las propiedades que se calculen a partir de otras propiedades deberían ser computadas. Dentro de cada método computado se debe llamar al `$this->computed()` para solo se ejecute el cálculo una vez por cada propiedad.

Ejemplo de propiedad computada:

```php
class SystemEntity extends AbstractEntity
{
    public function __construct(
        public readonly IdVo|IdNullVo $id,
        public readonly StringVo      $code,
        public readonly StringNullVo  $description,
    )
    {
    }

    /*----------------------------------------------------------------------------------------------------------------*/
    /*----------------------------------------------------- Props ----------------------------------------------------*/

    #[Computed]
    public function fullLabel(): string
    {
        return $this->computed(fn () => $this->code->value . ($this->description->isNotNull()? ' - ' . $this->description->value : ''));
    }

    /*----------------------------------------------------------------------------------------------------------------*/
    /*--------------------------------------------------- Relations --------------------------------------------------*/

    #[RelationOf(EnvironmentCollection::class)]
    public function environments(): EnvironmentCollection
    {
        return $this->getRelation();
    }
}
```

Esta es muy simple, pero en otros casos es posible que una propiedad computada use las relaciones para calcular su valor.

Los métodos computados deben ser públicos y tener definido el tipo de retorno. Si el tipo de retorno es un VO, un enum o un objeto `Arrayable`, en el `toArray()` se convierte a su valor.

Si no se indica nada, las propiedades computadas de una entidad **no** se incluyen en el `toArray()` (salvo las que usen `AS_ATTRIBUTE`, ver más abajo). Este es el modo por defecto, que se puede cambiar con la configuración `kalion.entity_calculated_props_mode` (`s` => solo las `AS_ATTRIBUTE`, `f` => todas, o un contexto). Lo que se pase en el `with()` tiene prioridad sobre la configuración.

##### Flag `isFull` para cargar propiedades computadas

Como la entidad no hace consultas, si una propiedad computada usara una relación estaríamos obligados a pasar esa relación cada vez que se instanciara una entidad aunque no fuera necesaria ese caso. Para solucionar eso el método `with` (de la entidad y la colección) tiene el segundo parámetro `isFull`. Ejemplo:
```php
    PostCollection::from($data->toArray())->with(['tags.type', 'user'], isFull: true);
```
> En este ejemplo el `isFull: true` indica que cuando se llame al `toArray()` de la entidad se añaden las propiedades computadas.

En este punto verás que nos traemos las propiedades computadas de PostEntity, pero sus relaciones (tags y user) no las tienen. Para añadirlas se puede añadir el flag `:f` tras cada relación.
```php
    PostCollection::from($data->toArray())->with(['tags:f.type:f', 'user:f'], isFull: true);
```
> En este ejemplo se añadirán al `toArray()` las props computadas de `PostEntity`, `TagEntity`, `TagTypeEntity` y `UserEntity`.

##### Contextos para propiedades computadas

Ahora verás que hay otro problema y es que es posible que algunas propiedades computadas solo las necesitemos en una vista y no en otra. Para solucionar eso el atributo `#[Computed]` acepta un parámetro `context` (como un código identificativo), Después el `isFull` puede ser un string para indicar el contexto que queremos cargar.
```php

    #[Computed('forDashboard')]
    public function fullLabel(): string
    {
        return $this->computed(fn () => $this->code->value . ($this->description->isNotNull()? ' - ' . $this->description->value : ''));
    }

    PostCollection::from($data->toArray())->with(['tags:forDashboard.type:forDashboard', 'user:forDashboard'], isFull: 'forDashboard');
```
> En este ejemplo se tiene en cuenta que todas las entidades tienen propiedades computadas con el contexto `forDashboard` y solo se cargarán esas propiedades computadas.

También puede pasar que una propiedad computada no dependa de nada y quieras cargarla siempre en el `toArray`. Para ello puedes pasar el contexto `addAlways`. Para no tener que escribirlo existe la constante AS_ATTRIBUTE:

```php
   #[Computed(Computed::AS_ATTRIBUTE)]
    public function isLegacy(): bool
    {
        return $this->computed(fn() => $this->id->isLessThan(self::FIRST_NEW_ID));
    }
```
> De esta forma se añadirá siempre sin tener que pasar al parámetro `isFull` en el with (ni el flag si es una relación).

###### Cosas a tener en cuenta con los contextos

La propiedad computada puede recibir varios contextos si se le pasa un array. Por ejemplo `#[Computed(['forDashboard','forAdmin'])]`. En este caso la propiedad computada se añadirá al `toArray()` si se pasa el contexto `forDashboard` o el contexto `forAdmin` en el `isFull` del `with`.

Cuando se añade un contexto a una propiedad computada, esa propiedad solo se añadirá al `toArray()` si se pasa el contexto en el `isFull` del `with`. Si no se pasa el contexto, la propiedad computada no se añadirá al `toArray()` aunque se haya pasado el flag `isFull: true`. Si queremos que la propiedad computada se añada siempre al `toArray()` aunque tenga contextos, podemos usar el segundo parámetro `$addOnFull` del atributo `#[Computed]`. Por ejemplo `#[Computed(contexts: 'forDashboard', addOnFull: true)]`. En este caso la propiedad computada se añadirá al `toArray()` tanto si el `isFull` del `with` es `true` como si es `'forDashboard'`.

#### DTOs

Son más simples que las entidades: no tienen relaciones pero sí propiedades computadas (en los DTOs se incluyen siempre todas en el `toArray()`, no tienen contextos ni `isFull`). Son objetos que representan datos que se pasan entre capas de la aplicación. Normalmente se usan para no pasar arrays planos y tipar los datos que se pasan como parámetros. Por ejemplo, un DTO puede representar los datos que se reciben de una petición HTTP o los datos que se envían a una vista.

En algún caso complejo se puede necesitar desactivar la reflexion automática (que se llama en los métodos `hydrate` y `from`). Para ello se puede usar el atributo `#[DisableReflection]` en la clase del DTO. Al usarlo se debe implementar el método `props` para definir como se transforma el DTO a un array. Otra opción es habilitar la serialización JSON pasándole el parámetro `useJsonSerialization` al atributo: `#[DisableReflection(useJsonSerialization: true)]`.

El paquete trae algunos DTOs ya creados. Uno util para usar en una app es `ResultDto` que tiene las propiedades `success` y `message`. Otros son `HttpResponseDto`, `PaginationDataDto` (datos de paginación de una colección de entidades) y, para las tablas de Tabulator, `TabulatorFilterDto`, `TabulatorSortDto` y sus colecciones (`TabulatorFilterCollection` y `TabulatorSortCollection`).

#### Eventos de las entidades

Las entidades tienen el método protegido `record` para ir guardando eventos de dominio en la propiedad protegida `$domainEvents`. Se suele llamar desde la propia entidad cuando ocurre un evento de dominio. Por ejemplo, cuando se crea una entidad, se puede llamar a `record(new EntityCreated($this))` para guardar el evento de dominio. Ejemplo de eventos de la entidad `OrderEntity`:
```php
    public static function create(array $data): static
    {
        $order = OrderEntity::hydrate($data)->validate()->calculateTotals();

        $order->record(new ActivityLogged(
            action   : ActivityActionVo::orderCreated,
            customerId: $order->customer_id->value,
            modelId  : $order->id->value,
            oldValues: [],
            newValues: $order->toRawSnapshot(),
        ));

        return $order;
    }

    public function update(array $data): void
    {
        $oldSnapshot = $this->toRawSnapshot();
        $newSnapshot = $this->updateProps($data, true)->validate()->calculateTotals()->toRawSnapshot();

        $diff = $this->diffSnapshots($oldSnapshot, $newSnapshot);

        if ($diff->hasChanges()) {
            $this->record(new ActivityLogged(
                action   : ActivityActionVo::orderUpdated,
                customerId: $this->customer_id->value,
                modelId  : $this->id->value,
                oldValues: $diff->old,
                newValues: $diff->new,
            ));
        }
    }

    public function delete(): void
    {
        $this->record(new ActivityLogged(
            action   : ActivityActionVo::orderDeleted,
            customerId: $this->customer_id->value,
            modelId  : $this->id->value,
            oldValues: $this->toRawSnapshot(),
            newValues: [],
        ));
    }
```

Como ves la entidad también tiene el método protegido `diffSnapshots` para comparar dos snapshots y obtener las diferencias entre ellos (devuelve un `SnapshotDiff` con `old`, `new` y `hasChanges()`). En el ejemplo `toRawSnapshot()` no es un método del paquete, es un método propio de esa entidad de la aplicación que devuelve un array con sus valores.

También tienen el método `pullDomainEvents` para obtener los eventos de dominio y vaciar la propiedad `$domainEvents`. Ejemplo de uso en un repositorio:

```php
    public function store(OrderEntity $entity): OrderEntity
    {
        $model = $this->model::query()->create($entity->toStorageArray());

        /** @var \Src\Shared\Domain\Events\ActivityLogged $event */
        foreach ($entity->pullDomainEvents() as $event) {
            $event->setModelId($model->id);
            event($event);
        }

        $model->load(OrderEntity::getRelsForModifyResp());
        return OrderEntity::from($model->toArray())->with(OrderEntity::getRelsForModifyResp());
    }

    public function update(OrderEntity $entity): OrderEntity
    {
        $model = $this->model::query()->findOrFail($entity->id->value);
        $model->update($entity->toStorageArray());

        foreach ($entity->pullDomainEvents() as $event) {
            event($event);
        }

        $model = $model->refresh()->load(OrderEntity::getRelsForModifyResp());
        return OrderEntity::from($model->toArray())->with(OrderEntity::getRelsForModifyResp());
    }

    public function delete(OrderEntity $entity): void
    {
        $this->model::query()->findOrFail($entity->id->value)->delete();

        foreach ($entity->pullDomainEvents() as $event) {
            event($event);
        }
    }
```

## Excepciones

En mis apps siempre quiero devolver la misma estructura de respuesta, sobre todo cuando devuelvo un JSON para una API o una petición AJAX:

```php
['success' => false, 'message' => 'Mensaje del error', 'data' => [...]]
```

Para no tener que montar esta estructura a mano en cada `try/catch`, el paquete tiene un sistema de excepciones propio. La idea es que desde cualquier parte del código (sobre todo desde el dominio) se lance una excepción con el mensaje, el código HTTP y los datos que quieras devolver, y que sea el `ExceptionHandler` del paquete quien decida cómo responder (JSON, página de error o el trace de Laravel en local).

La responsabilidad está separada en dos capas:
* **Dominio**: las excepciones solo guardan sus datos (código HTTP, mensaje, `data`, `success` y `debugData`). No saben nada de cómo se van a mostrar.
* **Infraestructura**: cuando Laravel va a renderizar la excepción, el paquete construye la respuesta (traduce el título, decide si se muestra el mensaje real, añade el trace en modo debug, etc.).

### Excepciones base

Hay 4 clases base de las que extienden todas las demás. Hay 4 porque cada una extiende de una excepción distinta de PHP/Symfony para poder respetar la semántica de cada tipo de error:

* `KalionException` (extiende de `Exception`): para errores que se esperan y se deberían capturar.
* `KalionLogicException` (extiende de `LogicException`): para errores de programación o de lógica (algo que no debería pasar si el código está bien hecho).
* `KalionRuntimeException` (extiende de `RuntimeException`): para errores que solo se pueden detectar en tiempo de ejecución (un registro que no existe, un proceso que no está corriendo, etc.).
* `KalionHttpException` (extiende de `RuntimeException` e implementa `HttpExceptionInterface` de Symfony): para cortar la petición con un código HTTP concreto, como el `abort()` de Laravel. A diferencia de las otras, su primer parámetro es el código HTTP.

Para no repetir código, todas usan el trait `KalionExceptionBehavior` (que llama al constructor del padre y guarda los datos) e implementan la interfaz `KalionExceptionInterface`, que es la que usa el `ExceptionHandler` para reconocer las excepciones del paquete. El helper `is_kalion_exception($e)` comprueba justamente esto.

Todas aceptan estos parámetros en el constructor (todos opcionales y pensados para usarse con parámetros nombrados):
* `message`: el mensaje del error. Si no se pasa se usa la constante `MESSAGE`. Una excepción del paquete nunca puede tener el mensaje vacío (salta una excepción si pasa).
* `statusCode`: el código HTTP de la respuesta. Si no se pasa se usa la constante `STATUS_CODE` (por defecto `500`).
* `previous` y `code`: los mismos que las excepciones nativas de PHP.
* `data`: datos **públicos** que se devuelven en la clave `data` de la respuesta. Deben poder serializarse a JSON.
* `success`: valor de la clave `success` de la respuesta (por defecto `false`).
* `debugData`: datos **internos** para depurar (ver más abajo).
* `headers` (solo `KalionHttpException`): cabeceras que se añaden a la respuesta (por ejemplo `Retry-After`).

La forma habitual de crear una excepción propia es extender de una base y sobrescribir las constantes, y si hace falta, añadir métodos estáticos que construyan los mensajes (named constructors):

```php
class InvalidValueException extends KalionLogicException
{
    const STATUS_CODE = 400;
}

class EntityRelationException extends KalionLogicException
{
    public static function relationNotLoadedInEloquentResult(string $relation = '', string $entity = ''): static
    {
        return new static("The relation '{$relation}' was not loaded...");
    }
}

throw new InvalidValueException('El valor no es válido', data: ['field' => 'email']);
throw EntityRelationException::relationNotLoadedInEloquentResult('tags', PostEntity::class);
throw new KalionHttpException(429, 'Demasiados intentos', headers: ['Retry-After' => '60']);
```

### Excepciones que ya trae el paquete

El paquete trae varias excepciones genéricas listas para usar (cada una con su `STATUS_CODE`): `AppException`, `InvalidValueException`, `UnexpectedLogicException`, `RequiredDefinitionException`, `NeverCalledException`, `FeatureUnavailableException`, `ProcessException`, `UnexpectedApiResponseException`, `KalionReflectionException` y las de base de datos (`RecordNotFoundException`, `RecordAlreadyExistsException`, `DuplicatedRecordException`, `EntityRelationException`).

Y dos excepciones HTTP:
* `AbortException`: es la que lanza el helper `kabort()` / `kabort_if()`, la versión del `abort()` de Laravel que devuelve la estructura del paquete (con `data` y `success`). En modo debug muestra el trace en vez de la página de error.
* `UnauthorizedException`: la que se lanza cuando el usuario no tiene los roles o permisos necesarios (feature de Auth). Con las configuraciones `kalion.auth.display_role_in_exception` y `kalion.auth.display_permission_in_exception` se puede mostrar en el mensaje qué roles/permisos faltan.

### Constantes de las excepciones HTTP

`KalionHttpException` tiene dos constantes para controlar cómo se ve en el navegador:
* `SHOULD_RENDER_TRACE` (por defecto `false`): por defecto las excepciones HTTP muestran la página de error del paquete incluso en local (porque son errores "esperados", como un 403). Si se pone a `true` (como en `AbortException`), en modo debug se mostrará el trace de Laravel.
* `SHOW_LOGOUT_FORM` (por defecto `false`, en `UnauthorizedException` es `true`): muestra un botón de logout en la página de error. Así, si un usuario entra con una cuenta que no tiene permisos, puede cerrar sesión desde ahí. Solo funciona si también está activada la configuración `kalion.exceptions.http.show_logout_form`.

### `data` vs `debugData`

Una de las cosas que quería conseguir es poder adjuntar información para depurar sin que llegue nunca al usuario en producción:

* `data` es parte de la respuesta: el frontend lo recibe siempre.
* `debugData` es solo para el desarrollador. Puede contener cualquier cosa (objetos, arrays enormes, valores que no se pueden serializar...) porque al lanzar la excepción se convierte a texto con el `VarDumper` de Symfony (clase interna `DebugData`). Así queda guardado el estado de los valores en el momento del error. Solo se recoge cuando el modo debug está activo, y se muestra:
    * En la respuesta JSON, dentro de la clave `debug_data`.
    * En el trace HTML de Laravel, en un panel "Kalion debug data" que se añade al final de la página.
    * En los logs de Laravel, bajo la clave `kalion_debug` (mediante el método `context()` que Laravel llama al registrar la excepción).

```php
throw new InvalidValueException(
    message  : 'The Tabulator value must contain valid JSON.',
    previous : $exception,
    debugData: ['tabulator_value' => $value],
);
```

### ExceptionHandler

Es la clase que conecta todo esto con Laravel. Se registra una sola vez en el `bootstrap/app.php` de la app (el comando `kalion:install` ya lo añade):

```php
->withExceptions(function (Exceptions $exceptions): void {
    ExceptionHandler::handle($exceptions);
})
```

Lo que hace:
* **Decide cuándo responder con JSON**: cuando la petición lo espera (`expectsJson()`) o cuando la URL contiene un segmento `ajax` o `fetch` (por ejemplo `/ajax/posts`). Así no hace falta enviar la cabecera `Accept` en las peticiones AJAX.
* **Renderiza las excepciones del paquete**:
    * Si se espera JSON: devuelve la estructura `success`, `message`, `data` (y en modo debug además `exception`, `file`, `line`, `trace`, `previous` y `debug_data`).
    * Si no está en modo debug (o es una excepción HTTP con `SHOULD_RENDER_TRACE = false`): muestra la página de error del paquete (`kal::pages.exceptions.error`) con el título, el código y el mensaje.
    * Si está en modo debug: muestra el trace de Laravel con el panel de `debugData`.
* **Mejora el debug de algunas excepciones de Laravel** (se puede desactivar con los parámetros de `handle()`):
    * `ModelNotFoundException` (el `findOrFail()`): Laravel la convierte en un 404 y en local solo se ve la página de "Not Found". El paquete muestra el trace de la excepción original para saber qué modelo no se ha encontrado.
    * `HttpException` (el `abort()` de Laravel): Laravel siempre muestra su página de error aunque esté el debug activo. El paquete muestra el trace.
* **Unifica todas las respuestas JSON de error**: cualquier error que Laravel devuelva en JSON (validación, 404, 500...) se completa con las claves `success`, `message` y `data` para que el frontend siempre reciba la misma estructura.

En producción el mensaje real solo se muestra si la excepción está pensada para el usuario (excepciones del paquete y excepciones HTTP). En el resto de errores (por ejemplo un error de SQL) se muestra un mensaje genérico según el código HTTP ("Server Error", "Not Found", etc.) para no exponer información sensible.

### Devolver errores desde un `try/catch`

Si en un controlador quieres capturar la excepción tú mismo (por ejemplo para hacer algo antes de responder), tienes el helper `response_json_error($e)`, que devuelve el mismo JSON que generaría el `ExceptionHandler` para cualquier excepción (sea del paquete o no):

```php
public function store(Request $request): JsonResponse
{
    try {
        $tag = $this->createTagUseCase->__invoke($request->all());
        return response_json(true, 'Tag creado', $tag);
    } catch (Throwable $th) {
        return response_json_error($th);
    }
}
```

### Clases internas

Por debajo, la presentación de las excepciones está en `Infrastructure/Utilities/Exceptions`:
* `ExceptionContext`: reúne todo lo necesario para mostrar cualquier excepción (código, título traducido, mensaje, `data`, cabeceras, `debugData`, si se muestra el logout...). Se construye en el momento de renderizar y no al lanzar la excepción, para que los textos se traduzcan con el idioma de la respuesta y lanzar una excepción sea barato.
* `ExceptionRenderer`: genera las tres respuestas posibles (JSON, página de error y trace de debug). Lo usan tanto el `ExceptionHandler` como `response_json_error()`. Si los `data` no se pueden convertir a JSON, registra el error en el log y devuelve una respuesta de error genérica en vez de romper.

## Clases de soporte del dominio

En `Core/Domain/Support` hay clases de utilidad que se usan desde cualquier parte del dominio. Casi todas son de acceso estático (`Arr::...`, `Str::...`) y no necesitan instanciarse. Las carpetas `Internal` (utilidades de uso interno del paquete) y `Reflection` (soporte del trait `UsesReflection`) no forman parte de la API pública.

* `Arr`: utilidades para arrays que no tiene Laravel: diferencia profunda entre arrays (`diffAssocDeep`), reemplazar texto en las claves (`replaceInKeys`), filtrar emails válidos (`validEmails`), comprobar si un array solo contiene arrays (`containsOnlyArrays`) y transformar claves concretas solo si existen (`transformIfPresent`).
* `Str`: utilidades para strings: slug en camelCase (`slugCamel`, con caché), validar emails (`isValidEmail`), detectar HTML (`containsHtml`) y convertir HTML a texto plano (`htmlToText`). Es `Macroable`, así que se puede ampliar con macros.
* `DateHelper`: utilidades para fechas con Carbon: crear fechas desde un formato exacto, comparar fechas como instantes, combinar la fecha de una con la hora de otra (`mergeDateAndTime`), comprobar si un string cumple un formato, medir el tiempo de ejecución de un callback (`measure`) y obtener la zona horaria local de presentación (`localTimezone`, configurada en `kalion.dates.local_timezone`).
* `Random`: aleatoriedad. `chance()` devuelve `true` según una probabilidad y `weighted()` genera números enteros aleatorios con pesos (delega en la clase interna `Internal\WeightedGenerator`).
* `Type`: validación de tipos en tiempo de ejecución imitando los tipos nativos de PHP en modo estricto (`Type::is()`, `Type::ensure()`...). Lanza `TypeError` con el mismo formato que PHP.
* `Path`: normaliza rutas de archivos (`normalize`).
* `Os`: comprueba el sistema operativo (`isWindows`).
* `Utf8Normalizer`: convierte strings (o arrays) con una codificación inválida a UTF-8 válido, para poder, por ejemplo, convertirlos a JSON.

## KalionKernel

`KalionKernel` es la parte del paquete que funciona **sin Laravel** y a la que se accede desde cualquier sitio con el helper `kalion()`. Da acceso a:

* `config()`: devuelve un `KalionConfigReader`, que permite al dominio leer la configuración (`kalion.*` y algunas claves de `app.*`) con métodos tipados. Si existe el contenedor de Laravel lee la configuración real; si no, usa unos valores por defecto. Para los tests tiene `fake()` (sobrescribir claves) y `reset()`. También permite leer cualquier clave con `get()`.
* `trans()`: traduce un texto con el traductor de Laravel si existe y, si no, solo reemplaza los parámetros (`:name`, `:Name`, `:NAME`).
* `env()`, `isProd()`, `isLocal()`, `isPre()`, `isTesting()` y `isDebug()`: información del entorno de la aplicación.

La instancia se obtiene con `KalionKernel::instance()` (que es lo que llama `kalion()`):

* Si existe el contenedor de Laravel y el `KalionServiceProvider` está registrado, se resuelve la clase `Kalion` (en `Core/Infrastructure`), que **extiende** `KalionKernel`. El provider la registra como `scoped` (una instancia por petición) y le pone un alias a `KalionKernel`. Esta clase sí puede usar cosas de Laravel y añade métodos como `renderCss()`, `renderJs()`, `redirectGuestsTo()`, `redirectUsersTo()`, `userSettings()`, `layout()` y `menu()`.
* Si no hay Laravel (por ejemplo en tests unitarios de dominio), se usa una instancia propia de `KalionKernel`. Si en ese caso se llama a un método que solo existe en `Kalion`, lanza una `BadMethodCallException` explicando que necesita Laravel.

Con esto, el código de dominio puede usar `kalion()->config()`, `kalion()->trans()` o `kalion()->isProd()` sin depender de Laravel, y el código de infraestructura puede usar además todos los métodos de `Kalion`. `KalionKernel::flushState()` olvida la instancia usada sin Laravel (útil en tests).

## Helpers del dominio

En `Core/helpers_domain.php` hay funciones globales que no dependen de Laravel y se pueden usar desde cualquier capa:

* `kalion()`: devuelve la instancia de `KalionKernel` (o `Kalion` si hay Laravel). Se explica en el apartado de `KalionKernel`.
* `kabort($statusCode, $message, $data, $success, $previous)`: lanza una `AbortException` con el código HTTP y el mensaje indicados. Es el equivalente a `abort()` de Laravel pero desde el dominio, y el `ExceptionHandler` la renderiza como cualquier otra excepción del paquete.
* `kabort_if($condition, $code, $message, ...)`: igual que `kabort()` pero solo lanza la excepción si se cumple la condición.
* `is_kalion_exception($e)`: indica si un `Throwable` es una excepción del paquete (implementa `KalionExceptionInterface`).
* `kcollect($array)`: crea una `Collection` del paquete (no la de Laravel) a partir de un array. Es el equivalente a `collect()`.
* `enum_values($class)`: devuelve un array con los valores (`->value`) de todos los casos de un enum.

Además, el archivo define la constante `KALION_ENUM_NULL_VALUE` (`'k_null'`), el valor que se usa para representar `null` en los enums.

## Clases de soporte de infraestructura

En la carpeta `src/Core/Infrastructure/Support` solo hay clases que se integran directamente con Laravel (comandos de consola, fachadas, controladores, middlewares y el `ExceptionHandler`, que se explica en el apartado de Excepciones). Las clases que contienen la lógica de las fachadas están en `Utilities` (siguiente apartado).

### Comandos

El paquete tiene los siguientes comandos de consola (en `Support/Console/Commands`):
- `ClearAll.php` -> `php artisan kalion:clear-all`: ejecuta `optimize:clear` de Laravel y vacía los logs (`kalion:logs-clear`).
- `ConfigCheck.php` -> `php artisan kalion:config-check`: muestra los overrides de configuración activos (ver "Override" en Config).
- `Install.php` -> `php artisan kalion:install`: instala la estructura inicial del paquete en un proyecto. Funciona por pasos (`--step=`), se puede deshacer (`--rollback`) y puede generar archivos de ejemplo (`--with-examples`).
- `JobDispatch.php` -> `php artisan kalion:job-dispatch {job} --p=...`: ejecuta un job a partir de su nombre (ver "Paquetes donde buscar Jobs" en Config).
- `LogsClear.php` -> `php artisan kalion:logs-clear`: vacía los archivos de `storage/logs` (y en Linux/Mac ajusta los permisos).
- `ProcessCheck.php` -> `php artisan kalion:process-check {process}`: comprueba si un proceso (queue, reverb...) está activo y lo muestra como `true` o `false`.

### Fachadas

El paquete expone 7 fachadas (en `Support/Facades`). Cada una apunta a un singleton registrado en el provider (`kalion.*`) cuya lógica está en `Utilities`, donde se explican:
- `Broadcast` -> `BroadcastDispatcher`
- `ConsoleOutput` -> `ConsoleOutputRelay`
- `Cooldown` -> `CooldownManager`
- `KalionConfig` -> `KalionConfigManager`
- `Process` -> `SystemProcessInspector`
- `ResponseStream` -> `ResponseStreamFactory`
- `TabulatorFilter` -> `TabulatorFilterManager`

### Http/Controllers

En esta carpeta hay un controlador base `Controller`, abstracto y vacío (es el mismo que Laravel crea en un proyecto nuevo para que los controladores extiendan de él). Se puede usar este o el de Laravel, es lo mismo.

### Http/Middleware

Aquí está el middleware `EnsureValidCookies`. Lee la configuración `kalion.cookies`, busca las cookies activas (`kalion.cookies.<nombre>.active`) cuyo valor de `store` (`kalion.cookies.<nombre>.store`) sea una clase que implemente la interfaz `CookieStore`, y llama al método `ensureValidCookie()` de cada una. Este método debe asegurarse de que exista una cookie válida y, si no, crearla.

Actualmente, en la configuración solo hay la de `kalion.cookies.user_settings`, que guarda las preferencias del usuario (tema y estado del sidebar).

El provider añade el middleware a los grupos indicados en la clave `middleware_groups` de cada cookie (una lista separada por comas; por defecto `web`). No se añade cuando la app se ejecuta por consola.

Si la clase store tiene el atributo `#[SkipCookieEncryption]` esa cookie no se encripta ni se desencripta (el provider la desactiva en el middleware `EncryptCookies` de Laravel). Esto es útil para cookies que no contienen información sensible y que se leen desde el frontend (por ejemplo para cambiar el tema de la app).

## Utilidades de infraestructura

En `src/Core/Infrastructure/Utilities` está la lógica de infraestructura del paquete. La mayoría de las clases se usan a través de las fachadas del apartado anterior. La carpeta `Internal` contiene clases de uso interno del paquete.

### Broadcasting

Contiene la clase `BroadcastDispatcher` con el método `dispatch(ShouldBroadcast $event)` que envuelve el helper `broadcast()` de Laravel en un try/catch para que no rompa la app si falla el envío del evento. Siempre devuelve un `ResultDto`: con `success: true` si se ha enviado, o con `success: false` y el mensaje del error si ha fallado.

Depende de la configuración `kalion.broadcasting_enabled` (`KALION_BROADCASTING_ENABLED`). Si está a `false` no se envía nada: internamente se lanza una `BroadcastException` que se captura y se devuelve como `success: false`.

Se accede a través de la fachada `Broadcast` del paquete o del helper `safe_broadcast($event)`. Además, las respuestas `JsonResponse` tienen la macro `broadcast($event)` que envía el evento y añade el resultado en `data.broadcasting` del JSON.

### Config

La clase `KalionConfigManager` se accede con la fachada `KalionConfig` y se divide en tres partes: los overrides de configuración, los paquetes donde buscar jobs y las redirecciones.

#### Override

Como el paquete está en beta y la configuración cambia a menudo, quería evitar tener que publicar el archivo de configuración en cada proyecto, ya que cada vez que se actualiza el paquete hay que volver a publicar el archivo y comparar que ha cambiado y como estaba configurado en ese proyecto. Para evitar eso, el paquete tiene un sistema de override de configuración que permite sobrescribir cualquier clave de configuración sin tener que publicar el archivo. De esta forma si cambia alguna key solo hay que ir al provider de cada proyecto y actualizar esa key en el override. El override se hace en el provider de cada proyecto con el método `override()` de la Fachada `KalionConfig`. Por ejemplo:

```php
KalionConfig::override([
  'kalion.auth.display_role_in_exception' => true,
  'kalion.auth.display_permission_in_exception' => true,
  'kalion.exceptions.http.show_logout_form' => true,
], 'app');
```
> El segundo parámetro sirve para identificar quien hace el override y es obligatorio.

Para que aun así se pueda publicar el archivo de configuración, los valores del override solo se aplican si el valor actual es el valor por defecto del paquete. Si el proyecto ya ha publicado el archivo de configuración y ha cambiado algún valor, ese valor no se sobrescribe con el override. Los overrides se aplican cuando la aplicación ya ha arrancado (`app->booted`), y las claves que no existan en los valores por defecto del paquete se ignoran.

Por este motivo casi todas las configuraciones del paquete usan la variable `$defaults` (que se define al inicio del archivo `config/kalion.php` con `$defaults = KalionConfigManager::getDefaults();`) al definir el valor por defecto. De esta forma solo hay que definirlo una vez (en `KalionConfigManager::$defaults`).

El segundo parámetro del método `override()` sirve para identificar quién hace el override porque es posible que otro paquete que use `kalion` también haga un override de la configuración del paquete.

Si no se indica nada más, prevalecerá el override del primer identificador registrado (según el orden en que se carguen los providers), ya que los siguientes encuentran la clave con un valor que ya no es el de por defecto. Para poder asegurar la prioridad existe el método `setPriority()`. Ejemplo:

```php
KalionConfig::setPriority(['app', 'einauth']);
```
> De esta forma el override de la aplicación prevalecerá sobre el del paquete `einauth`.

Para ver los overrides actuales está el comando `php artisan kalion:config-check` que muestra los overrides activos y el identificador que los ha definido. De esta forma se puede comprobar si hay un paquete que hace un override y obtener su identificador para poder cambiar la prioridad.

##### Leer la configuración respetando los overrides (`afterApply`)

Como los overrides se aplican en el *booted*, la configuración que se lee en el `register()` o el `boot()` de un provider tiene todavía el valor sin override. Por eso, el código de los providers que depende de la configuración de Kalion se ejecuta dentro de `KalionConfig::afterApply(callback)`, que ejecuta el callback justo después de aplicar los overrides (o en el momento si ya se han aplicado). Por ejemplo, la carga de migraciones (`kalion.provider.run_migrations`) o la configuración de vistas y acciones de AuthFlow. La configuración que se lee en tiempo de petición (middleware, closures...) ya tiene los overrides aplicados.

##### Claves que no se pueden sobrescribir

Hay claves que se tienen que leer antes de aplicar los overrides y no se pueden retrasar, por lo que solo se pueden cambiar en la configuración publicada o en el `.env`. `override()` lanza una `InvalidValueException` si recibe alguna de ellas (así no se ignora en silencio). La lista está en `KalionConfigManager::$notOverridable` (`getNotOverridable()`):

* `kalion.auth.enabled`: se lee en el `register()` para decidir si se registra el provider de AuthFlow (y Fortify).
* `kalion.provider.register_routes`: las rutas de Kalion se cargan en el `boot()` para que se registren antes que las de la aplicación y esta pueda redefinirlas (por ejemplo `/`). Cargarlas en el *booted* haría que sobrescribieran las de la aplicación.
* `kalion.auth.registration` y `kalion.auth.password_reset`: definen `fortify.features`, que Fortify lee al cargar sus rutas en su `boot()` (mismo motivo que la anterior).

Si se añade una clave que se lee antes del *booted* y no se puede mover a un `afterApply()`, hay que añadirla a `$notOverridable`.

#### Paquetes donde buscar Jobs (`registerPackagesToScanJobs`)

Uno de los comandos que expone el paquete es `JobDispatch` (`php artisan kalion:job-dispatch NombreDelJob --p=valor1 --p=valor2`). Por debajo este comando llama al helper de Laravel `dispatch_sync()` y le pasa los parámetros recibidos en `--p` al constructor del job (como el parámetro `params`).

Aunque el comando `php artisan make:job` crea el job en la carpeta `app/Jobs`, es posible que una app los ponga en otra carpeta (por ejemplo si mueve todo el código a `src` como dice la clean architecture) por lo que el comando escanea las carpetas `app` y `src` de la app recursivamente buscando carpetas con el nombre `Jobs`. Una vez encuentra todos los jobs busca los que contengan en su nombre de archivo el texto pasado como parámetro y ejecuta el que coincida. Si hay más de una coincidencia saca una lista para que el usuario elija cuál ejecutar.

También escanea el propio paquete kalion y, como es posible que haya otros paquetes que tengan jobs propios, hay una configuración `kalion.packages_to_scan_for_jobs` (`KALION_PACKAGES_TO_SCAN_FOR_JOBS`) que permite añadir paquetes (en formato `vendor/paquete`, separados por `;`) para que el comando también busque jobs en ellos.

Como seguramente el programador de la app no sepa qué paquetes tienen jobs, el paquete tiene un método `registerPackagesToScanJobs()` que permite registrar paquetes para que el comando busque jobs en ellos. Este método se puede llamar desde el provider de la app o desde el provider del paquete que tenga jobs. Por ejemplo:

```php
    KalionConfig::registerPackagesToScanJobs('itnow/laravel-auth-cloud-bundle');
```

#### Redirecciones (Feature AuthFlow)

Más adelante se explicará la feature `AuthFlow` que por debajo usa `Fortify`.

Para esta Feature se puede configurar a dónde redirigirá la aplicación en tres situaciones:
* Al hacer logout (se usa `redirect_guests`).
* Al hacer login/register (se usa `redirect_users`, y si había una URL "pretendida" se redirige a ella).
* Al entrar a la ruta raíz `/` (se usa `redirect_users`). Esta situación es independiente de la Feature AuthFlow.

Existen dos configuraciones para esto (en `config/kalion.php`):
* `kalion.auth.redirect_guests` (`KALION_AUTH_REDIRECT_GUESTS`)
* `kalion.auth.redirect_users` (`KALION_AUTH_REDIRECT_USERS`)

Para casos más complejos, puedes utilizar el método de configuración:

```php
use Illuminate\Http\Request;
use Thehouseofel\Kalion\Core\Infrastructure\Support\Facades\KalionConfig;

public function register(): void
{
     KalionConfig::redirectTo(
        guests: '/welcome',
        users: '/panel',
    );

     // Using a closure...
    KalionConfig::redirectTo(
        guests: fn(Request $request) => route('welcome'),
        users: fn(Request $request) => route('panel'),
    );
}
```

En caso de no estar configuradas, primero se busca si existen rutas con los nombres:
`dashboard`
`home`
`welcome`

Si no se encuentra ninguna, se buscan rutas que coincidan con los patrones:
`/dashboard`
`/home`
`/welcome`

Si tampoco se encuentra ninguna, se redirige a la raíz `/`.

Hay que tener en cuenta que la ruta raíz `/` (de nombre `index`) ya está definida en el paquete y redirige a la configuración `kalion.auth.redirect_users` (esté o no autenticado el usuario). Si no está configurada e intenta redirigir a la propia raíz `/` lanzará una excepción (500) para no entrar en un bucle infinito de redirecciones. Por lo que al menos es necesario o definir `kalion.auth.redirect_users` o redefinir la ruta raíz `/` en el archivo de rutas de la app.

La configuración `kalion.auth.redirect_guests` solo se usa al hacer logout. No hace falta definirla como `login` para que los usuarios no autenticados vayan al login: eso lo hace Laravel automáticamente con el middleware `auth`, que redirige a la ruta `login` (que por cierto también existe en el paquete y se explicará más adelante en la Feature AuthFlow).

### Cookies

Aquí es donde se definen las cookies que usa el paquete (mencionadas antes en el middleware `EnsureValidCookies`). Actualmente solo hay una, `user_settings` (`UserSettingsCookieStore`), que guarda las preferencias del usuario (tema, estado del sidebar y estado del sidebar por página) mediante el DTO `UserSettingsDto`. Se pueden añadir más cookies siguiendo el mismo patrón: la clase debe implementar la interfaz `CookieStore` (métodos `get`, `set`, `ensureValidCookie` y `getCookieName`) y registrarse en `config/kalion.php` en la clave `kalion.cookies` (con `active`, `store` y `middleware_groups`).

`UserSettingsCookieStore` vuelve a crear la cookie con los valores por defecto si no existe, es inválida o su `version` no coincide con la actual. Se escribe con `httpOnly: false` para poder leerla desde JavaScript.

Como hemos comentado antes, si la clase tiene el atributo `#[SkipCookieEncryption]` la cookie no se encripta ni se desencripta.

### Cooldown

Permite ejecutar un proceso con un tiempo de espera entre ejecuciones, evitando además ejecuciones concurrentes. Por ejemplo, si quieres que cuando un usuario entre a una página se ejecute un proceso, pero no más de una vez cada hora.

Se accede a través de la fachada `Cooldown` (clase `CooldownManager`), que tiene estos métodos:
- `for(string $key): PendingCooldown`: crea un cooldown identificado por la clave y devuelve un builder fluido.
- `touch(string $key, ?DateTimeInterface $time = null)`: marca manualmente la última ejecución (por defecto, ahora).
- `getLastExecutedAt(string $key): ?CarbonImmutable`: devuelve la fecha de la última ejecución.

El builder `PendingCooldown` tiene estos métodos:
- `every(int|DateTimeInterface)`: tiempo mínimo entre ejecuciones (por defecto 1 hora).
- `expiresIn(int|DateTimeInterface)`: duración máxima del bloqueo (mutex) mientras el proceso se ejecuta (por defecto 5 minutos).
- `skipWhen(bool)`: si es `true` nunca se ejecuta (útil para desactivarlo por config).
- `forceWhen(bool)`: si es `true` ignora el tiempo de espera y fuerza la ejecución (el mutex sigue activo).
- `onSkipped(callable)`: se llama con la fecha de la última ejecución cuando no se ejecuta porque está en cooldown o desactivado.
- `onLocked(callable)`: se llama cuando no se ejecuta porque otro proceso ya está ejecutándolo.
- `withStore(CooldownStore)`: cambia dónde se guarda la fecha de la última ejecución.
- `run(callable)`: ejecuta el callback, que recibe `(?CarbonImmutable $lastExecutedAt, CooldownContext $context)`. Devuelve lo que devuelva el callback, o el resultado de `onSkipped`/`onLocked` (si no se definen, devuelve la fecha de la última ejecución). Si el callback llama a `$context->skipUpdateLastExecutedAt()` no se actualiza la fecha de última ejecución.

Por defecto la fecha y el mutex se guardan en la cache de Laravel (`CacheCooldownStore` y `CacheMutex`), usando el store indicado en `kalion.cooldown.cache_store` (`KALION_COOLDOWN_CACHE_STORE`; `null` = el de por defecto; se recomienda `redis` si hay varios procesos). Internamente comprueba el tiempo, adquiere el mutex y vuelve a comprobar dentro del bloqueo (double-check) para evitar ejecuciones duplicadas.

```php

final readonly class SyncProductStockIfNeededUseCase
{
    public function __construct(
        protected ProductCooldownStoreFactory $storeFactory,
        protected ProductRepository           $productRepository,
        protected StockApiService             $stockService,
    )
    {
    }

    public function __invoke(int $productId, bool $force = false): SyncStockResponseVo
    {
        return Cooldown::for('sync-stock-' . $productId)
            ->withStore($this->storeFactory->for($productId))
            ->every(config('shop.stock_sync.every'))
            ->expiresIn(config('shop.stock_sync.expires_in'))
            ->skipWhen(! config('shop.stock_sync.active'))
            ->forceWhen($force)
            ->onSkipped(fn(?CarbonImmutable $at) => new SyncStockResponseVo(false, $at))
            ->onLocked(fn(?CarbonImmutable $at) => new SyncStockResponseVo(false, $at))
            ->run(function (?CarbonImmutable $at, CooldownContext $context) use ($productId) {
                $product = $this->productRepository->find($productId);

                // Si el producto no tiene referencia externa no hay nada que sincronizar
                // y no se actualiza la fecha de la última ejecución
                if ($product->externalRef === null) {
                    $context->skipUpdateLastExecutedAt();
                    return new SyncStockResponseVo(false, null);
                }

                $this->stockService->syncFromApi($product);

                return new SyncStockResponseVo(true, now()->toImmutable());
            });
    }
}

interface ProductCooldownStoreFactory
{
    public function for(int $productId): CooldownStore;
}

final class EloquentProductCooldownStoreFactory implements ProductCooldownStoreFactory
{
    public function for(int $productId): CooldownStore
    {
        return new EloquentProductCooldownStore($productId);
    }
}

final readonly class EloquentProductCooldownStore implements CooldownStore
{
    public function __construct(private int $productId)
    {
    }

    public function getLastExecutedAt(): ?CarbonImmutable
    {
        $value = Product::find($this->productId)?->stock_last_sync_at;
        return $value ? CarbonImmutable::parse($value) : null;
    }

    public function setLastExecutedAt(DateTimeInterface $time): void
    {
        Product::where('id', $this->productId)->update(['stock_last_sync_at' => $time]);
    }
}
```
> En este ejemplo (sincronizar el stock de un producto desde una API externa) se cambia el store para que guarde la fecha de la última ejecución en la base de datos del producto, en vez de usar la cache.

### Filters

Permite filtrar y ordenar queries a partir de los filtros y sorters de Tabulator. Se accede a través de la fachada `TabulatorFilter` (clase `TabulatorFilterManager`, un `Manager` de Laravel con drivers) y tiene el método `filter(mixed $query, ?array $filters, ?array $sorters = null)` que recibe una query (por ahora, de Eloquent), los filtros y sorters que envía Tabulator, y devuelve la query modificada.

El driver se elige con la configuración `kalion.filters.tabulator.driver` (`KALION_FILTER_TABULATOR_DRIVER`). Hoy solo existe `eloquent` (`EloquentTabulatorFilter`), pero la interfaz `TabulatorFilterInterface` permite añadir más drivers.

### Install

Es la lógica del comando `kalion:install`. Se encarga de copiar la estructura inicial del paquete a un proyecto (y puede generar archivos de ejemplo). Funciona por pasos: cada paso es una clase que extiende de `StepBase`, se marca con el atributo `#[Step]` (título, rutas, etc.) y define los métodos `up()` (instalar) y `down()` (deshacer con `--rollback`). `InstallStepProcessor` descubre los pasos (ordenados de forma natural), los ejecuta uno a uno mostrando el progreso y captura los errores. Con `--step=` se ejecuta un solo paso. Un paso puede lanzar `SkippedStep` para indicar que se omite. Requiere Laravel 12.32 o superior.

### Internal

Clases internas del paquete que no forman parte de la API pública (`ConfigParser`, `PackageAssets` y `PhpClass`). Se usan desde otras clases del paquete y pueden cambiar sin previo aviso.

### Output

Permite enviar mensajes a la consola desde cualquier parte del paquete (o de la app) sin tener que pasar el objeto `OutputInterface` de Symfony. Se accede a través de la fachada `ConsoleOutput` (clase `ConsoleOutputRelay`) y tiene los métodos `info()`, `error()`, `warn()` y `line()` (texto sin formato), además de `setOutput()` y `getOutput()`. Por defecto usa un `NullOutput`, por lo que si nadie asigna un output (por ejemplo, fuera de un comando) los mensajes simplemente no se muestran.

### Process

Permite comprobar si un proceso del sistema está activo (un `php artisan ...` en ejecución cuyo comando contenga el nombre del proceso). Funciona en Windows (PowerShell) y en Linux/macOS (`ps`). Se accede a través de la fachada `Process` (clase `SystemProcessInspector`) y recibe un `CheckableProcessVo` (`queue`, `reverb`...):
- `isRunning`: devuelve si está activo; lanza `ProcessException` si falla la comprobación.
- `tryIsRunning`: igual pero devuelve `false` si falla en vez de lanzar la excepción.
- `assert`: lanza `ProcessException` si no está activo (con un mensaje opcional).
- Atajos para los procesos conocidos: `isRunningQueue`, `tryIsRunningQueue`, `assertQueue`, `isRunningReverb`, `tryIsRunningReverb` y `assertReverb`.
- `withCache()` / `withoutCache()`: devuelven una copia que guarda (o no) el resultado de la comprobación.

Si la configuración `kalion.process.status_should_use_cache` (`KALION_PROCESS_STATUS_SHOULD_USE_CACHE`) está activa, cada comprobación guarda en la cache (con `ProcessStateStore`) si el proceso está desactivado (claves `queue_disabled` y `reverb_disabled`). Así la app puede consultarlo (`ProcessStateStore::isQueueDisabled()`, `isReverbDisabled()`) sin ejecutar el comando del sistema cada vez.

### Response

Permite enviar respuestas de streaming como si se usara `response()->stream()` pero sin tener que llamar a `ob_flush` o `flush` tras cada `echo`. Se accede a través de la fachada `ResponseStream` (clase `ResponseStreamFactory`) con el método `make(callable $callback, int $status = 200, array $headers = [])`. También hay un helper `response_stream()` que hace lo mismo. El callback recibe un `ResponseStreamer` con el método `echo()`, que escribe y vacía el buffer. Por defecto se añade la cabecera `X-Accel-Buffering: no` para que Nginx no almacene la respuesta en buffer (se puede sobrescribir en `$headers`).

Ejemplo de uso:

```php
Route::get('/stream', function () {
    return response_stream(function (ResponseStreamer $streamer) {
        $streamer->echo("inicio<br>");
        for ($i = 0; $i < 10; $i++) {
            $streamer->echo("Line $i\n");
            sleep(1);
        }
        $streamer->echo("<br>fin");
    });
});
```

## Helpers de infraestructura

En `Core/helpers_infrastructure.php` hay funciones globales que dependen de Laravel y se pueden usar desde cualquier lugar de la capa de infraestructura. Todas están protegidas con `function_exists`, por lo que la app puede redefinirlas.

Respuestas JSON:
* `response_json($success, $message, $data = null, $responseCode = 200)`: devuelve un `JsonResponse` con la estructura estándar `{ success, message, data }`.
* `response_json_with(array $data = [], $responseCode = 200)`: devuelve un `JsonResponse` con el array tal cual, sin la estructura estándar.
* `response_json_error(Throwable $e, $includeDebugInfo = true)`: devuelve la respuesta JSON estándar para cualquier excepción (usa `ExceptionRenderer::json()`, el mismo que el `ExceptionHandler`). Incluye la información de debug solo si `$includeDebugInfo` es `true` y la app está en modo debug. Útil para devolver errores desde un `catch` sin relanzar.

Streaming:
* `response_stream($callback, $status = 200, $headers = [])`: atajo de `ResponseStream::make()` (ver "Response" en Utilidades).

Rutas y URLs:
* `src_path($path = '')`: ruta absoluta a la carpeta `src` de la app (equivalente a `app_path()` pero para `src`), con el subpath opcional.
* `safe_route($name, $default = null, $params = [])`: igual que `route()` pero sin lanzar `RouteNotFoundException`. Si `$name` es `null` o la ruta no existe devuelve el fallback: `null` si no hay `$default`, `'#'` si `$default` es `'#'`, o `url($default)` en otro caso. Útil en vistas para rutas opcionales.
* `app_url()`: devuelve la URL raíz de la aplicación (`url('/')`).
* `vite_asset($asset, $silent = false)`: devuelve la URL de un asset con Vite. Si falla (por ejemplo, no existe en el manifest) lanza la excepción, salvo que `$silent` sea `true`, en cuyo caso devuelve `null`.

Broadcasting:
* `safe_broadcast(ShouldBroadcast $event)`: atajo de `Broadcast::dispatch()`. Envía el evento sin lanzar excepciones y devuelve un `ResultDto` con el resultado (ver "Broadcasting" en Utilidades).

# Features

La parte Features contiene funcionalidades completas (con rutas, controladores, vistas, etc.) que se pueden usar en cualquier proyecto de Laravel. Cada funcionalidad se divide internamente en las capas (Domain, Application e Infrastructure) siguiendo la Clean Architecture.

## Auth

Envuelve el Auth de Laravel para devolver el usuario autenticado como una **entidad** con roles y permisos. Solo se activa con `kalion.auth.enabled` (los roles y permisos además con `kalion.auth.abilities_enabled`).

### Guards

Los guards se configuran en `kalion.auth.guards` (por defecto `web` y `api`). Kalion los registra en Laravel (`auth.guards.{guard}` y `auth.providers.{provider}` con el driver `eloquent`), sustituyendo las definiciones con el mismo nombre de `config/auth.php`. El guard por defecto sigue siendo `auth.defaults.guard`, por lo que debe estar definido en `kalion.auth.guards`.

```php
'guards' => [
    'web' => [
        'driver' => 'session',                    // driver del guard de Laravel
        'provider' => 'users',                    // nombre del provider de Laravel (por defecto, el nombre del guard)
        'model' => User::class,                   // modelo Eloquent (con el trait HasAbilities del modelo)
        'entity' => UserEntity::class,            // entidad que devuelve user() (implementa AuthenticatableEntity)
        'query_ability_resolver' => null,         // clase que resuelve los roles "query" (implementa QueryAbilityResolver)
        'login_field' => 'email',                 // clave de "kalion.auth.available_fields"
        'pivot_table' => 'role_user',             // tabla pivote entre los usuarios del guard y los roles
        'foreign_key' => 'user_id',               // columna de la tabla pivote que apunta al usuario
    ],
],
```

Helpers y fachada:
* `user(?string $guard = null)`: entidad del usuario autenticado o `null`.
* `kauth(?string $guard = null)`: sin parámetro devuelve el `AuthFactory` (reenvía las llamadas al guard por defecto) y con parámetro el `Guard` de ese guard. Métodos del `Guard`: `name()`, `user()`, `check()`, `guest()`, `id()`, `loginField()`, `modelClass()`, `entityClass()`.
* La fachada `Support\Facades\Auth` apunta al `AuthFactory`.
* El contrato `AuthFactory` se puede inyectar.

`AuthFactory` se registra como *scoped* (`scoped(AuthFactory::class, AuthManager::class)`, una instancia por petición). El manager crea cada guard con `container->make(Guard::class, ['name' => $name])` (`Guard` está enlazado a `EntityGuard` con `bind`, se puede sustituir con otro `bind`). El `EntityGuard` cachea la entidad y solo la reconstruye si cambia el usuario autenticado de Laravel (login, logout, `actingAs`...).

### Roles y permisos

Tablas: `roles` (`has_all_permissions`, `is_query`), `permissions` (`has_all_roles`), `permission_role` y una tabla pivote con los roles por guard (`role_user` y `api_role_user`, configurables con `pivot_table` y `foreign_key`). Los permisos se obtienen siempre a través de los roles.

El trait `HasAbilities` del modelo lee la tabla pivote del guard cuyo `model` es el modelo (se puede sobrescribir con `getRolePivotTable()` y `getRolePivotForeignKey()`); la pivote apunta a la clave primaria del modelo y las migraciones la crean con la tabla y la clave del `model` del guard. La clave primaria no es configurable: para usar uuid/ulid se publican las migraciones, se usan los traits nativos (`HasUuids`/`HasUlids`) en el modelo y una entidad con un id string.

Las entidades de usuario implementan `AuthenticatableEntity` con el trait de dominio `HasAbilities` y se crean con la relación `roles.permissions`:
* `is($roles, ...$params)` / `isAny(...)`: tiene todos / alguno de los roles.
* `can($permissions, ...$params)` / `canAny(...)`: tiene todos / alguno de los permisos.
* `hasAllPermissions()` (computada): tiene un rol estático con `has_all_permissions`.
* `roles()` (relación) y `permissions()` (computada: permisos de todos sus roles, sin duplicados; se calcula desde `roles.permissions` porque las comprobaciones necesitan saber qué rol otorga cada permiso).
* `toArrayWithAbilities()`: `toArray()` más el mapa `['is' => [...], 'can' => [...]]` de todos los roles estáticos y permisos (del `AbilityCatalog`) con lo que tiene el usuario. Los roles *query* no se incluyen porque dependen de parámetros. Útil para compartirlo con el frontend.
* Las habilidades se pueden pasar como string separado por `|`, como array, y con parámetros (`'role:1,2;3'` o como argumentos adicionales). Ver `AbilityParser`.

Reglas:
* Un rol estático se cumple si está asignado al usuario.
* Un rol *query* (`is_query`) se cumple si está asignado y además lo aprueba el `QueryAbilityResolver` del guard (recibe el usuario, el rol y los parámetros).
* Un permiso se cumple si el usuario tiene un rol estático con `has_all_permissions` o que lo otorgue, o si el permiso tiene `has_all_roles` (`PermissionEntity::hasAllRoles()`) y el usuario tiene algún rol estático (lo otorgan todos los roles sin enlazarlo en `permission_role`; un usuario sin roles no lo tiene). Si solo lo tiene a través de roles *query*, se llama al resolver con el permiso (o con el rol *query* si es el que tiene `has_all_permissions`).
* Flujo de `checkPermission()`:
  1) Roles del usuario que otorgan el permiso (`RoleEntity::hasPermission()`, incluye `has_all_permissions`).
  2) Si alguno de esos roles es estático, `true`.
  3) Si el permiso tiene `has_all_roles` (se busca en los permisos del usuario o, si no está asignado a sus roles, en el `AbilityCatalog`; sin catálogo no se tiene en cuenta), lo otorgan todos los roles del usuario. Si no hay roles, `false`.
  4) Si alguno de esos roles es estático (vía `has_all_roles`), `true`.
  5) Si algún rol *query* lo tiene explícitamente (o el permiso tiene `has_all_roles`), se resuelve el permiso.
  6) Si no, se resuelve cada rol *query* con `has_all_permissions`.
* `isQuery()` solo existe en `RoleEntity`: si un permiso es *query* depende de los roles del usuario (el mismo permiso puede estar en un rol estático y en uno *query*), no del permiso.
* Si hace falta el resolver y el guard no tiene, se lanza `RequiredDefinitionException`.

Así el dominio no depende de infraestructura: la entidad recibe el resolver (puerto `QueryAbilityResolver`) y el catálogo de habilidades (puerto `AbilityCatalog`) desde el `EntityGuard`. Lo más sencillo es extender `AbstractQueryAbilityResolver`, que llama al método con el nombre de la habilidad (tal cual o en camelCase) con el usuario y los parámetros (`can('admin_tags:1,2;3,4')` llama a `admin_tags($user, [1, 2], [3, 4])`):

```php
class AppQueryAbilityResolver extends AbstractQueryAbilityResolver
{
    public function is_important_group(UserEntity $user, array $groupIds = []): bool { /* consulta */ }
}
```

### Middleware

Alias `ability`: `ability:{is|isAny|can|canAny},{habilidades}[,{guard}]`. Las habilidades se separan con `|` y, como `,` separa los parámetros del middleware, los valores de un parámetro se separan con `+`. Si no hay usuario lanza `AuthenticationException` (Laravel redirige al login o devuelve 401) y si no tiene las habilidades `UnauthorizedException` (403).

```php
Route::get('/admin', ...)->middleware('ability:is,admin');
Route::get('/posts', ...)->middleware('ability:canAny,edit_posts|delete_posts,api');
```

## AuthFlow

Flujo de autenticación (login, logout, registro, recuperación y confirmación de contraseña) construido sobre **Laravel Fortify**. Solo se activa con `kalion.auth.enabled`. Fortify aporta las rutas, los controladores y el *pipeline* de login (incluido el *throttle*). Kalion aporta las vistas, las acciones, las respuestas (redirecciones) y el modo *fake*.

Todo se configura desde `AuthFlowServiceProvider` (lo registra `KalionServiceProvider`, y este registra a su vez el `FortifyServiceProvider`; en las apps Fortify también se auto-descubre, lo cual no supone ningún problema). No hace falta publicar `config/fortify.php`.

Orden de configuración del provider:
* `register()`: funcionalidades de Fortify (`fortify.features` y `fortify.limiters.login`, Fortify las lee al cargar sus rutas, por lo que no respetan `KalionConfig::override()`), respuestas y `LoginRequest`.
* `boot()`: dentro de un `KalionConfig::afterApply()` (se respetan los overrides): campo de login (`fortify.username`), vistas y acciones.
* El rate limiter lo define `KalionServiceProvider` en su *booted*, después de forzar los drivers `array` (ver "Rate limiter").

### Configuración

* `kalion.auth.fake` (`KALION_AUTH_FAKE`): login *fake* (ver más abajo).
* `kalion.auth.registration` (`KALION_AUTH_REGISTRATION`): activa el registro (rutas `register`).
* `kalion.auth.password_reset` (`KALION_AUTH_PASSWORD_RESET`): activa la recuperación de contraseña (rutas `password.request`, `password.email`, `password.reset`, `password.update`).
* `kalion.auth.redirect_users` / `kalion.auth.redirect_guests`: ver "Redirecciones (Feature AuthFlow)".
* `kalion.auth.blades.*`: vistas `fake`, `login`, `register`, `forgot_password`, `reset_password` y `confirm_password` (por defecto en `kal::pages.auth.*`).
* `kalion.auth.actions.*`: acciones `authenticate_user`, `create_new_user` y `reset_user_password`.

### Funcionalidades y rutas de Fortify

Kalion define `fortify.features` en el `register()` del provider (Fortify lo lee al cargar sus rutas) y solo activa `registration` y `resetPasswords` según la configuración anterior, porque son las únicas con vistas y acciones en Kalion. Por eso `kalion.auth.registration` y `kalion.auth.password_reset` solo se pueden cambiar en la configuración o el `.env`, no con `KalionConfig::override()` (se aplica en el *booted*, cuando las rutas ya existen; si se intenta, lanza una excepción). Las rutas de login, logout y confirmación de contraseña (`password.confirm`) las define Fortify siempre. Si una app necesita otras funcionalidades (verificación de email, 2FA...), las añade a `fortify.features` en el `register()` de su service provider y define sus vistas y acciones.

Los enlaces de la vista de login a registro y recuperación se muestran solo si existen las rutas (`Route::has()`). La vista de login también muestra el mensaje `status` de la sesión (por ejemplo, tras restablecer la contraseña).

### Guard y campo de login

Se usa el guard de Fortify (`fortify.guard`, por defecto `web`), que debe estar en `kalion.auth.guards`. `fortify.username` se sincroniza con el `login_field` de ese guard, por lo que el formulario y la validación usan ese campo.

### Login *fake*

Con `kalion.auth.fake` el login se hace solo con el campo de login (sin contraseña) usando la vista `blades.fake`. Pensado para desarrollo: **siempre se ignora en producción**. Para saber si está activo se usa `FakeLogin::enabled()`. La `LoginRequest` de Kalion (enlazada en el contenedor en lugar de la de Fortify) hace la contraseña opcional en este modo.

### Acciones

Se registran en Fortify con sus métodos (`authenticateUsing()`, `createUsersUsing()` y `resetUserPasswordsUsing()`):
* `authenticate_user` (`Actions\AuthenticateUser`): implementa `Contracts\AuthenticatesUsers` (`authenticate(Request $request): ?Authenticatable`). Usa el *user provider* del guard de Fortify (`retrieveByCredentials()`, `validateCredentials()` y `rehashPasswordIfRequired()`); en modo *fake* solo busca el usuario por el campo de login. Si devuelve `null`, Fortify lanza el error de validación `auth.failed`.
* `create_new_user` (`Actions\CreateNewUser`): implementa `CreatesNewUsers` de Fortify. Crea el usuario con el modelo del guard (`kauth()->modelClass()`), valida `name`, `email` (único), `password` (reglas de `Actions\Concerns\PasswordValidationRules`) y `terms` (`accepted`).
* `reset_user_password` (`Actions\ResetUserPassword`): implementa `ResetsUserPasswords` de Fortify. Recibe `Model&Authenticatable` y guarda en la columna `getAuthPasswordName()`.

Para personalizarlas se crea una clase propia (o se extiende la de Kalion) y se indica en la configuración.

### Respuestas

`Http\Responses\LoginResponse`, `RegisterResponse` y `LogoutResponse` sustituyen a las de Fortify. Login y registro redirigen a la URL pretendida o a `redirect_users`; logout a `redirect_guests`. En JSON devuelven lo mismo que Fortify (login `{"two_factor": false}`, registro `201` y logout `204`).

### Rate limiter

Kalion define el limiter `login` (5 intentos por minuto por campo de login + IP) y lo asigna a `fortify.limiters.login` si la app no ha definido otro. Se define en el *booted* de `KalionServiceProvider` (`AuthFlowServiceProvider::configureRateLimiting()`), después de forzar los drivers `array` si corresponde, porque en algunos entornos cloud instanciar la cache configurada tarda demasiado. Como se define después del `boot()` de la app, para usar un limiter propio hay que darle otro nombre y asignarlo en `fortify.limiters.login`.
## Components

El paquete tiene componentes con los estilos de los componentes de Flowbite.

## Database

## Examples

## Jobs

## Processes

## Shared

## Support

# Estructura de archivos del paquete

Esta es la estructura de archivos de mi paquete Kalion:

```text
kalion/
├── config/
├── database/
├── lang/
├── resources/
│   └── views/
│       ├── components/
│       └── ...
├── routes/
└── src/
    ├── Core/
    │   ├── Domain/
    │   │   ├── Concerns/
    │   │   │   ├── Enums/
    │   │   │   │   ├── HasArray.php
    │   │   │   │   ├── HasFromOr.php
    │   │   │   │   ├── HasIds.php
    │   │   │   │   ├── HasLabels.php
    │   │   │   │   └── Nullable.php
    │   │   │   ├── CountMethods.php
    │   │   │   ├── HasTryFrom.php
    │   │   │   └── InteractsWithContainer.php
    │   │   ├── Contracts/
    │   │   │   ├── Enums/
    │   │   │   │   ├── ArrayableEnum.php
    │   │   │   │   ├── Identifiable.php
    │   │   │   │   └── Labelable.php
    │   │   │   ├── Exceptions/
    │   │   │   │   └── KalionExceptionInterface.php
    │   │   │   ├── Arrayable.php
    │   │   │   ├── BuildArrayable.php
    │   │   │   ├── Constructable.php
    │   │   │   ├── Hydratable.php
    │   │   │   ├── Parsable.php
    │   │   │   ├── Relatable.php
    │   │   │   └── Resolvable.php
    │   │   ├── Exceptions/                                # Excepciones propias del dominio (en el ExceptionHandler de Laravel se controla como se renderizan)
    │   │   │   ├── Base/
    │   │   │   │   ├── KalionException.php
    │   │   │   │   ├── KalionHttpException.php
    │   │   │   │   ├── KalionLogicException.php
    │   │   │   │   └── KalionRuntimeException.php
    │   │   │   ├── Concerns/
    │   │   │   │   └── KalionExceptionBehavior.php
    │   │   │   ├── Database/
    │   │   │   │   ├── DuplicatedRecordException.php
    │   │   │   │   ├── EntityRelationException.php
    │   │   │   │   ├── RecordAlreadyExistsException.php
    │   │   │   │   └── RecordNotFoundException.php
    │   │   │   ├── AbortException.php
    │   │   │   ├── AppException.php
    │   │   │   ├── FeatureUnavailableException.php
    │   │   │   ├── InvalidValueException.php
    │   │   │   ├── KalionReflectionException.php
    │   │   │   ├── NeverCalledException.php
    │   │   │   ├── ProcessException.php
    │   │   │   ├── RequiredDefinitionException.php
    │   │   │   ├── UnauthorizedException.php
    │   │   │   ├── UnexpectedApiResponseException.php
    │   │   │   └── UnexpectedLogicException.php
    │   │   ├── Objects/                                   # Objetos de dominio (DTOs, Entities, ValueObjects y Collections)
    │   │   │   ├── Attributes/
    │   │   │   │   ├── BuildParams.php
    │   │   │   │   ├── UseMethod.php
    │   │   │   │   └── With.php
    │   │   │   ├── Collections/
    │   │   │   │   ├── Abstracts/
    │   │   │   │   │   ├── AbstractCollectionBase.php
    │   │   │   │   │   ├── AbstractCollectionDto.php
    │   │   │   │   │   ├── AbstractCollectionEntity.php
    │   │   │   │   │   └── AbstractCollectionVo.php
    │   │   │   │   ├── Attributes/
    │   │   │   │   │   └── CollectionOf.php
    │   │   │   │   ├── Concerns/                          # Traits internos de las colecciones
    │   │   │   │   │   ├── BuildsFromData.php
    │   │   │   │   │   ├── DerivesCollections.php
    │   │   │   │   │   ├── HasConversions.php
    │   │   │   │   │   ├── HasItemType.php
    │   │   │   │   │   ├── HasRelatableOptions.php
    │   │   │   │   │   └── ResolvesItemData.php
    │   │   │   │   └── Collection.php
    │   │   │   ├── DataObjects/
    │   │   │   │   ├── Attributes/
    │   │   │   │   │   └── DisableReflection.php
    │   │   │   │   ├── Collections/
    │   │   │   │   │   ├── TabulatorDataCollection.php
    │   │   │   │   │   ├── TabulatorFilterCollection.php
    │   │   │   │   │   └── TabulatorSortCollection.php
    │   │   │   │   ├── Responses/
    │   │   │   │   │   └── HttpResponseDto.php
    │   │   │   │   ├── AbstractDataTransferObject.php
    │   │   │   │   ├── PaginationDataDto.php
    │   │   │   │   ├── ResultDto.php
    │   │   │   │   ├── SnapshotDiff.php
    │   │   │   │   ├── TabulatorFilterDto.php
    │   │   │   │   └── TabulatorSortDto.php
    │   │   │   ├── Entities/
    │   │   │   │   ├── Attributes/
    │   │   │   │   │   ├── Computed.php
    │   │   │   │   │   └── RelationOf.php
    │   │   │   │   ├── AbstractEntity.php
    │   │   │   │   └── ParsesRelationDefinitions.php
    │   │   │   └── ValueObjects/
    │   │   │       ├── Parameters/
    │   │   │       │   ├── CheckableProcessVo.php
    │   │   │       │   ├── DateFormat.php
    │   │   │       │   ├── EnvVo.php
    │   │   │       │   ├── ProcessStatusKeysVo.php
    │   │   │       │   ├── SidebarState.php
    │   │   │       │   └── ThemeVo.php
    │   │   │       ├── Primitives/
    │   │   │       │   ├── Abstracts/
    │   │   │       │   │   ├── Base/
    │   │   │       │   │   │   ├── AbstractArrayVo.php
    │   │   │       │   │   │   ├── AbstractBoolVo.php
    │   │   │       │   │   │   ├── AbstractDateTimeVo.php
    │   │   │       │   │   │   ├── AbstractFloatVo.php
    │   │   │       │   │   │   ├── AbstractIntVo.php
    │   │   │       │   │   │   ├── AbstractJsonVo.php
    │   │   │       │   │   │   └── AbstractStringVo.php
    │   │   │       │   │   ├── AbstractDateVo.php
    │   │   │       │   │   ├── AbstractId.php
    │   │   │       │   │   ├── AbstractIdZero.php
    │   │   │       │   │   ├── AbstractTimestampVo.php
    │   │   │       │   │   ├── AbstractTimeVo.php
    │   │   │       │   │   └── AbstractUnsignedIntVo.php
    │   │   │       │   ├── Collections/
    │   │   │       │   │   ├── CollectionIds.php
    │   │   │       │   │   ├── CollectionInts.php
    │   │   │       │   │   └── CollectionStrings.php
    │   │   │       │   ├── ArrayNullVo.php
    │   │   │       │   ├── ArrayVo.php
    │   │   │       │   ├── BoolNullVo.php
    │   │   │       │   ├── BoolVo.php
    │   │   │       │   ├── DateNullVo.php
    │   │   │       │   ├── DateTimeNullVo.php
    │   │   │       │   ├── DateTimeVo.php
    │   │   │       │   ├── DateVo.php
    │   │   │       │   ├── FloatNullVo.php
    │   │   │       │   ├── FloatVo.php
    │   │   │       │   ├── IdNullVo.php
    │   │   │       │   ├── IdVo.php
    │   │   │       │   ├── IdZeroNullVo.php
    │   │   │       │   ├── IdZeroVo.php
    │   │   │       │   ├── IntNullVo.php
    │   │   │       │   ├── IntVo.php
    │   │   │       │   ├── JsonNullVo.php
    │   │   │       │   ├── JsonVo.php
    │   │   │       │   ├── StringNullVo.php
    │   │   │       │   ├── StringVo.php
    │   │   │       │   ├── TimeNullVo.php
    │   │   │       │   ├── TimestampNullVo.php
    │   │   │       │   ├── TimestampVo.php
    │   │   │       │   ├── TimeVo.php
    │   │   │       │   ├── UnsignedIntNullVo.php
    │   │   │       │   └── UnsignedIntVo.php
    │   │   │       └── AbstractValueObject.php
    │   │   ├── Support/                                   # Clases de soporte del dominio
    │   │   │   ├── Internal/
    │   │   │   │   ├── DebugData.php
    │   │   │   │   ├── Serialization.php
    │   │   │   │   └── WeightedGenerator.php
    │   │   │   ├── Reflection/
    │   │   │   │   ├── Dto/
    │   │   │   │   │   ├── ComputedMetadata.php
    │   │   │   │   │   ├── ConstructorParams.php
    │   │   │   │   │   ├── DisabledData.php
    │   │   │   │   │   ├── ParamMetadata.php
    │   │   │   │   │   ├── ReflectionConfig.php
    │   │   │   │   │   └── UnionTypeResolution.php
    │   │   │   │   └── UsesReflection.php
    │   │   │   ├── Arr.php
    │   │   │   ├── DateHelper.php
    │   │   │   ├── Os.php
    │   │   │   ├── Path.php
    │   │   │   ├── Random.php
    │   │   │   ├── Str.php
    │   │   │   ├── Type.php
    │   │   │   └── Utf8Normalizer.php
    │   │   ├── KalionConfigReader.php                     # Lector de la configuración para el dominio (lo devuelve `kalion()->config()`)
    │   │   └── KalionKernel.php                           # Clase que se devuelve en el helper `kalion()` (cuando el contenedor de Laravel no se ha iniciado como en los tests) y que permite acceder a las configuraciones y traducciones por defecto del paquete sin instanciar el contenedor de Laravel
    │   ├── Infrastructure/
    │   │   ├── Support/                                   # Clases propias de Laravel (fachadas, controllers o middlewares)
    │   │   │   ├── Console/                                   # Comandos de consola del paquete (kalion:install, kalion:job-dispatch, ...)
    │   │   │   │   └── Comands/
    │   │   │   │       ├── ClearAll.php
    │   │   │   │       ├── ConfigCheck.php
    │   │   │   │       ├── Install.php
    │   │   │   │       ├── JobDispatch.php
    │   │   │   │       ├── LogsClear.php
    │   │   │   │       └── ProcessCheck.php
    │   │   │   ├── Exceptions/                                # ExceptionHandler para llamar desde `->withExceptions` en `bootstrap/app.php` (Laravel 11+)
    │   │   │   │   └── ExceptionHandler.php
    │   │   │   ├── Facades/                                   # Todas las fachadas del paquete (KalionConfig, Cooldown, TabulatorFilter, ...)
    │   │   │   │   ├── Broadcast.php
    │   │   │   │   ├── ConsoleOutput.php
    │   │   │   │   ├── Cooldown.php
    │   │   │   │   ├── KalionConfig.php
    │   │   │   │   ├── Process.php
    │   │   │   │   ├── ResponseStream.php
    │   │   │   │   └── TabulatorFilter.php
    │   │   │   └── Http/                                      # Middleware EnsureValidCookies que llama a la utilidad Cookies
    │   │   │       ├── Controllers/
    │   │   │       │   └── Controller.php
    │   │   │       └── Middleware/
    │   │   │           └── EnsureValidCookies.php
    │   │   ├── Utilities/                                 # Utilidades del paquete que dependen de Laravel (Cache, config(), etc.)
    │   │   │   ├── Broadcasting/                              # Lanzar broadcast dentro de un tryCatch (fachada Broadcast + helper safe_broadcast)
    │   │   │   │   └── BroadcastDispatcher.php
    │   │   │   ├── Config/                                    # Clases para sobreescribir la config del paquete desde el provider (fachada KalionConfig)
    │   │   │   │   ├── Redirect/
    │   │   │   │   │   ├── RedirectGuests.php
    │   │   │   │   │   ├── Redirector.php
    │   │   │   │   │   └── RedirectUsers.php
    │   │   │   │   └── KalionConfigManager.php
    │   │   │   ├── Cookies/                                   # Gestión de cookies para preferencias del usuario (llamado desde el provider)
    │   │   │   │   ├── Attributes/
    │   │   │   │   │   └── SkipCookieEncryption.php
    │   │   │   │   ├── CookieStore.php
    │   │   │   │   ├── UserSettingsCookieStore.php
    │   │   │   │   └── UserSettingsDto.php
    │   │   │   ├── Cooldown/                                  # Utilidad para ejecutar código cada cierto tiempo (fachada Cooldown)
    │   │   │   │   ├── Contracts/
    │   │   │   │   │   ├── CooldownStore.php
    │   │   │   │   │   ├── CooldownStoreFactory.php
    │   │   │   │   │   └── Mutex.php
    │   │   │   │   ├── Mutex/
    │   │   │   │   │   └── CacheMutex.php
    │   │   │   │   ├── Store/
    │   │   │   │   │   ├── CacheCooldownStore.php
    │   │   │   │   │   └── CacheCooldownStoreFactory.php
    │   │   │   │   ├── CooldownContext.php
    │   │   │   │   ├── CooldownManager.php
    │   │   │   │   └── PendingCooldown.php
    │   │   │   ├── Exceptions/                                # Presentación de las excepciones (estructura `success`/`message`/`data`, página de error y trace de debug)
    │   │   │   │   ├── ExceptionContext.php
    │   │   │   │   └── ExceptionRenderer.php
    │   │   │   ├── Filters/                                   # Utilidad para filtrar queries con filtros de Tabulator (fachada TabulatorFilter)
    │   │   │   │   ├── Contracts/
    │   │   │   │   │   └── TabulatorFilterInterface.php
    │   │   │   │   ├── Drivers/
    │   │   │   │   │   └── EloquentTabulatorFilter.php
    │   │   │   │   └── TabulatorFilterManager.php
    │   │   │   ├── Install/                                   # Lógica interna del comando `kalion:install` (crea archivos iniciales)
    │   │   │   │   ├── Attributes/
    │   │   │   │   │   ├── Step.php
    │   │   │   │   │   └── Title.php
    │   │   │   │   ├── Exceptions/
    │   │   │   │   │   └── SkippedStep.php
    │   │   │   │   ├── Objects/
    │   │   │   │   │   ├── InstallDto.php
    │   │   │   │   │   └── StepDto.php
    │   │   │   │   ├── InstallStepProcessor.php
    │   │   │   │   ├── ProcessorBuilder.php
    │   │   │   │   └── StepBase.php
    │   │   │   ├── Internal/                                  # Utilidades internas que dependen de infraestructura de Laravel
    │   │   │   │   ├── ConfigParser.php
    │   │   │   │   ├── PackageAssets.php
    │   │   │   │   └── PhpClass.php
    │   │   │   ├── Output/                                    # Utilidad para enviar mensajes a la consola (fachada ConsoleOutput)
    │   │   │   │   └── ConsoleOutputRelay.php
    │   │   │   ├── Process/                                   # Utilidad para comprobar el estado de procesos en segundo plano (fachada Process)
    │   │   │   │   ├── ProcessStateStore.php
    │   │   │   │   └── SystemProcessInspector.php
    │   │   │   └── Response/                                  # Utilidad para enviar respuestas HTTP en streaming (fachada ResponseStream)
    │   │   │       ├── ResponseStreamer.php
    │   │   │       └── ResponseStreamFactory.php
    │   │   └── Kalion.php                                 # Clase que se devuelve en el helper `kalion()` (cuando el contenedor de Laravel ya se ha iniciado) y que permite acceder a las configuraciones y traducciones paquete
    │   ├── helpers_domain.php                             # Helpers de dominio (kalion, kabort, kabort_if, is_kalion_exception, kcollect, enum_values)
    │   └── helpers_infrastructure.php                     # Helpers de infraestructura (response_json, response_stream, src_path, safe_route, app_url, vite_asset, safe_broadcast)
    ├── Features/                                          # Bloques completos de funcionalidad (casos de uso, entidades, repos, controllers, vistas...)
    │   ├── Auth/                                              # Wrapper de Laravel que devuelve entidad de usuario con `is`/`can` + middleware roles/permisos
    │   │   ├── Domain/
    │   │   ├── Infrastructure/
    │   │   └── helpers_feat_auth_infra.php                        # Helpers de infraestructura de la feature Auth (kauth, user)
    │   ├── AuthFlow/                                          # Flujo de autenticación (login, registro, recuperación de contraseña) sobre Fortify
    │   │   └── Infrastructure/
    │   │       ├── Actions/                                       # AuthenticateUser, CreateNewUser, ResetUserPassword (+ Concerns/PasswordValidationRules)
    │   │       ├── Contracts/                                     # AuthenticatesUsers
    │   │       ├── Http/
    │   │       │   ├── Requests/                                  # LoginRequest (contraseña opcional en modo fake)
    │   │       │   └── Responses/                                 # LoginResponse, LogoutResponse, RegisterResponse
    │   │       ├── AuthFlowServiceProvider.php                    # Registra y configura Fortify (features, vistas, acciones, respuestas, rate limiter)
    │   │       └── FakeLogin.php                                  # FakeLogin::enabled() (nunca en producción)
    │   ├── Components/                                        # Configuraciones del menú y el sidebar de la app (a traves de la clase estatica KalionMenu)
    │   │   ├── Domain/
    │   │   │   └── Objects/
    │   │   │       └── DataObjects/
    │   │   │           └── Menu/
    │   │   │               └── MenuDefinition.php
    │   │   │               └── MenuLink.php
    │   │   │               └── Navbar.php
    │   │   │               └── NavbarDropdown.php
    │   │   │               └── NavbarDropdownItem
    │   │   │               └── NavbarItem.php
    │   │   │               └── Sidebar.php
    │   │   │               └── SidebarItem.php
    │   │   │               └── UserInfo.php
    │   │   └── Infrastructure/
    │   │       ├── Layout/
    │   │       │   └── LayoutResolver.php
    │   │       ├── Menu/
    │   │       │   ├── DefaultMenu.php
    │   │       │   ├── MenuRegistry.php
    │   │       │   └── MenuResolver.php
    │   │       ├── Support/
    │   │       │   └── Console/
    │   │       │       └── Commands/
    │   │       │           ├── MenuCache.php
    │   │       │           └── MenuClear.php
    │   │       └── KalionMenu.php
    │   ├── Database/                                          # Interfaz TransactionManager para no manchar el dominio con dependencias de Laravel
    │   │   ├── Domain/
    │   │   │   └── Contracts/
    │   │   │       └── TransactionManager.php
    │   │   └── Infrastructure/
    │   │       └── LaravelTransactionManager.php
    │   ├── Examples/                                          # Controller con vistas de ejemplo para mostrar cómo usar los componentes
    │   │   └── Infrastructure/
    │   │       └── Http/
    │   │           └── Controllers/
    │   │               └── Web/
    │   │                   └── ExampleController.php
    │   ├── Jobs/                                              # Rutas y vistas para mostrar los jobs en cola y fallidos de la app
    │   │   ├── Application/
    │   │   │   ├── GetAllFailedJobsUseCase.php
    │   │   │   └── GetAllJobsUseCase.php
    │   │   ├── Domain/
    │   │   │   └── Objects/
    │   │   │       └── DataObjects/
    │   │   │           └── Views/
    │   │   │               └── ViewFailedJobsDto.php
    │   │   └── Infrastructure/
    │   │       └── Http/
    │   │           └── Controllers/
    │   │               ├── Ajax/
    │   │               │   └── AjaxJobsController.php
    │   │               └── Web/
    │   │                   └── JobsController.php
    │   ├── Processes/                                         # Rutas AJAX para comprobar el estado de procesos en segundo plano (reverb y queue)
    │   │   ├── Application/
    │   │   │   ├── CheckProcessQueueUseCase.php
    │   │   │   └── CheckProcessReverbUseCase.php
    │   │   └── Infrastructure/
    │   │       ├── Controllers/
    │   │       │   └── AjaxCheckProcessController.php
    │   │       └── Events/
    │   │           └── ProcessStatusChecked.php
    │   ├── Shared/                                            # Modelos, entidades y repositorios de Jobs y Status
    │   │   ├── Domain/
    │   │   │   ├── Contracts/
    │   │   │   │   └── Repositories/
    │   │   │   │       ├── JobRepository.php
    │   │   │   │       ├── StatusRepository.php
    │   │   │   │       └── TabulatorRepository.php
    │   │   │   └── Objects/
    │   │   │   │   └── Entities/
    │   │   │   │       ├── Collections/
    │   │   │   │       │   ├── FailedJobCollection.php
    │   │   │   │       │   ├── JobCollection.php
    │   │   │   │       │   └── StatusCollection.php
    │   │   │   │       ├── FailedJobEntity.php
    │   │   │   │       ├── JobEntity.php
    │   │   │   │       └── StatusEntity.php
    │   │   └── Infrastructure/
    │   └── Support/                                           # Fachadas de las otras features (como Auth)
    │       └── Facades/
    │           └── Auth.php
    └── KalionServiceProvider.php
