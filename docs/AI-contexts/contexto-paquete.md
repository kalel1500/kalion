He creado un paquete de Laravel llamado Kalion para facilitar el uso de la "Clean architecture" y el "DDD" en Laravel.

Además, también le puse componentes con los etilos de los componentes de Flowbite.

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
    │   │   │   ├── Constructable.php
    │   │   │   ├── Hydratable.php
    │   │   │   ├── MakeArrayable.php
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
    │   │   │   │   ├── ExceptionContextDto.php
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
    │   │   └── KalionKernel.php                           # Clase que se devuelve en el helper "kalion()" (cuando el contenedor de Laravel no se ha iniciado como en los tests) y que permite acceder a las configuraciones y traducciones por defecto del paquete sin instanciar el contenedor de Laravel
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
    │   │   │   ├── Exceptions/                                # ExceptionHandler para llamar desde "->withExceptions" en "bootstrap/app.php" (Laravel 11+)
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
    │   │   │   ├── Filters/                                   # Utilidad para filtrar queries con filtros de Tabulator (fachada TabulatorFilter)
    │   │   │   │   ├── Contracts/
    │   │   │   │   │   └── TabulatorFilterInterface.php
    │   │   │   │   ├── Drivers/
    │   │   │   │   │   └── EloquentTabulatorFilter.php
    │   │   │   │   └── TabulatorFilterManager.php
    │   │   │   ├── Install/                                   # Lógica interna del comando "kalion:install" (crea archivos iniciales)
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
    │   │   │   │   ├── Debug.php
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
    │   │   └── Kalion.php                                 # Clase que se devuelve en el helper "kalion()" (cuando el contenedor de Laravel ya se ha iniciado) y que permite acceder a las configuraciones y traducciones paquete
    │   ├── helpers_domain.php                             # Helpers de dominio (kalion, kabort, kabort_if, is_kalion_exception, kcollect, enum_values)
    │   └── helpers_infrastructure.php                     # Helpers de infraestructura (response_json, response_stream, src_path, safe_route, app_url, vite_asset, safe_broadcast)
    ├── Features/                                          # Bloques completos de funcionalidad (casos de uso, entidades, repos, controllers, vistas...)
    │   ├── Auth/                                              # Wrapper de Laravel que devuelve entidad de usuario con "is"/"can" + middleware roles/permisos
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
