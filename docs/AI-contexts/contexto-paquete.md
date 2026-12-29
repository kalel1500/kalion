# kalel1500/kalion

Este es un paquete de Laravel llamado Kalion para facilitar el uso de la **Clean architecture** y el **DDD** en Laravel. Aunque con el tiempo he ido añadiendo más funcionalidades.

## Objetos (Entities, ValueObjects, DTOs y Colecciones)

La base son las Entidades, ValueObjects, DTOs y Colecciones que se encuentran en el dominio, y que son independientes de Laravel (la única dependencia es que mis colecciones extienden de las de Laravel `Illuminate\Support\Collection`). Con estos objetos es más fácil crear un dominio limpio y desacoplado de Laravel (sobre todo de eloquent).

Para cada objeto hay una clase abstracta que implementa la lógica común de todos los objetos de ese tipo. Por ejemplo, AbstractValueObject, AbstractEntity, AbstractDataTransferObject, AbstractBaseCollection.

Todos los objetos del dominio tienen el método estático `from` que permite crear un objeto. Este método es *estricto* por lo que si una propiedad es `StringVo` y le pasamos un int, saltará una excepción.

Las entidades, DTOs y colecciones también tienen el método `hydrate`. Este método es *flexible* por lo que si una propiedad es `StringVo` y le pasamos un int, lo convertirá a string y no saltará una excepción.

Los Value Objects en vez del método `hydrate` tienen el método `parse` que también es flexible y permite parsear un valor a un Value Object.

### Colecciones

Las colecciones sirven para `tipar` arrays de objetos: colección de entidades, colección de DTOs, colección de Value Objects.

Las colecciones extienden de la colección de Laravel `Illuminate\Support\Collection` por lo que tienen todos los métodos de las colecciones de Laravel. La diferencia es que algunos de ellos se modifican para adaptarse a tener un array de objetos y no arrays planos. Todos los closures reciben el objeto de la colección y no un array plano.

Para mas detalle ver el archivo `AbstractCollectionBase.php`

### Value Objects

Los Value Objects son objetos que representan un valor. Según la teoría de la **Clean architecture** se debería declarar uno para cada propiedad de cada entidad. Pero yo prefiero tener genéricos para cada tipo de dato (String, Int, Float, Bool, DateTime, etc.) para no tener que crear tantas clases iguales (la mayoría serán strings). En los pocos casos donde haya una lógica de negocio específica para un valor, entonces sí que creo un Value Object especifico para ese valor. En este paquete hay Value Objects genéricos para cada tipo de dato como StringVo, IntVo, etc. cada uno tiene su version nullable (StringNullVo, IntNullVo, etc.)

Los VOs tienen las constantes `CLASS_REQUIRED` y `CLASS_NULLABLE` y los métodos `toNull()` y `toNotNull()` que devuelven la clase correspondiente.

#### VOs de fechas (AbstractDateTimeVo)

El constructor recibe `DateTimeInterface` y el `timezone` y guarda una instancia de carbon en el `value`.

Tiene una propiedad estática `$formats` que el método `from` debe cumplir si recibe un string.

Hay varias configuraciónes para definir el timezone y el formato del paquete (al serializar los valores).

Para más detalle ver el archivo `AbstractDateTimeVo.php`

## Entities y DTOs

Son clases que representan datos con varios valores. Normalmente, todas las propiedades suelen estar tipadas con los VOs (aunque no es obligatorio).

Las Entities son objetos que representan una entidad del dominio. Es decir que para cada modelo de eloquent debería haber una entidad que lo represente.
Toda la lógica de negocio debería estar en las entidades y no en los modelos de eloquent. Los modelos de eloquent deberían ser solo para persistir y leer los datos en la base de datos. Cuanto más pegada a la entidad este la lógica mejor.

### Relaciones

Las entidades también tienen relaciones como en Laravel, pero en vez de devolver un modelo de eloquent devuelven otra entidad o una colección de entidades.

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

Como ves las entidades están completamente desacopladas de Laravel y Eloquent. Las relaciones deben estar en el dato de la query y el `->with()` de la entidad solo le indica que relaciones debe obtener del array y setearlas dentro de la entidad

### Propiedades computadas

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

#### Flag `isFull` para cargar propiedades computadas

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

#### Contextos para propiedades computadas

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
    public function isFromOldGeo(): bool
    {
        return $this->computed(fn() => $this->id->isLessThan(self::NEW_GEO_FIRST_ID));
    }
```
> De esta forma se añadirá siempre sin tener que pasar al parámetro `isFull` en el with (ni el flag si es una relación).

##### Cosas a tener en cuenta con los contextos

La propiedad computada puede recibir varios contextos si se le pasa un array. Por ejemplo `#[Computed(['forDashboard','forAdmin'])]`. En este caso la propiedad computada se añadirá al `toArray()` si se pasa el contexto `forDashboard` o el contexto `forAdmin` en el `isFull` del `with`.

Cuando se añade un contexto a una propiedad computada, esa propiedad solo se añadirá al `toArray()` si se pasa el contexto en el `isFull` del `with`. Si no se pasa el contexto, la propiedad computada no se añadirá al `toArray()` aunque se haya pasado el flag `isFull: true`. Si queremos que la propiedad computada se añada siempre al `toArray()` aunque tenga contextos, podemos usar el segundo parámetro `$addOnFull` del atributo `#[Computed]`. Por ejemplo `#[Computed(contexts: 'forDashboard', addOnFull: true)]`. En este caso la propiedad computada se añadirá al `toArray()` tanto si el `isFull` del `with` es `true` como si es `'forDashboard'`.

### DTOs

Son más simples que las entidades: no tienen relaciones pero sí propiedades computadas. Son objetos que representan datos que se pasan entre capas de la aplicación. Normalmente se usan para no pasar arrays planos y tipar los datos que se pasan como parámetros. Por ejemplo, un DTO puede representar los datos que se reciben de una petición HTTP o los datos que se envían a una vista.

En algún caso complejo se puede necesitar desactivar la reflexion automática (que se llama en los métodos `hydrate` y `from`). Para ello se puede usar el atributo `#[DisableReflection]` en la clase del DTO. Al usarlo se debe implementar el método `props` para definir como se transforma el DTO a un array. Otra opción es habilitar la serialización JSON pasándole el parámetro `useJsonSerialization` al atributo: `#[DisableReflection(useJsonSerialization: true)]`.

## Components de Blade

El paquete tiene componentes con los estilos de los componentes de Flowbite.

## Archivos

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
    │   │   │   │   └── Serialization.php
    │   │   │   ├── Random/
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
    │   │   │   ├── KalionConfigReader.php
    │   │   │   ├── Os.php
    │   │   │   ├── Path.php
    │   │   │   ├── Random.php
    │   │   │   ├── Str.php
    │   │   │   ├── Type.php
    │   │   │   └── Utf8Normalizer.php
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
    │   ├── AuthFlow/                                          # FortifyServiceProvider que configura vistas y respuestas de Fortify
    │   │   └── Infrastructure/
    │   │       ├── Actions/
    │   │       ├── Responses/
    │   │       ├── Traits/
    │   │       └── FortifyServiceProvider.php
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
