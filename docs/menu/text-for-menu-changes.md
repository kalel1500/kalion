Quiero rehacer el sistema de enlaces del paquete Kalion.

El paquete aún está en beta, por lo que puedes hacer todos los "breaking changes" que quieras. Lo importante es que quede general y profesional para un paquete público.

Ahora todo se define en la config `kalion_links.php` y me cuesta mucho no olvidarme de keys cuando todo esta en arrays.

Además, hay datos dinámicos en los que solo declaro métodos que después debo definir siempre en la clase BaseLayoutData y que en cada app se debe extender con AppLayoutData.


Me gustaría cambiar la configuración de Laravel por un sistema como este que se defina en el provider usando una clase como por ejemplo `KalionMenu` y que tenga métodos estáticos para definir el menú de la app, tanto el navbar como el sidebar.

Te adjunto un ejemplo de como me gustaría que quedara la definición del menú en el provider en el archivo `ExampleServiceProvider`

```php

class ExampleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        KalionMenu::define(function () {
            KalionMenu::navbar(
                search_show : true,
                search_route: null,
                items       : [
                    KalionMenu::navbarItem(
                        code           : 'notifications',
                        icon           : 'heroicon-s-bell',
                        text           : 'View notifications',
                        tooltip        : null,
                        route_name     : null,
                        is_theme_toggle: false,
                        is_user        : false,
                        dropdown       : KalionMenu::navbarDropdown(
                            is_list   : true,
                            is_square : false,
                            items_from: 'getNavbarNotifications',
                            header    : 'Notifications',
                            footer    : KalionMenu::navbarDropdownFooter(
                                icon      : 'heroicon-s-eye',
                                text      : 'View all',
                                route_name: null,
                            ),
                        )
                    ),
                    KalionMenu::navbarItem(
                        code           : 'apps',
                        icon           : 'heroicon-s-squares-2x2',
                        text           : 'View other links of the application',
                        tooltip        : null,
                        route_name     : null,
                        is_theme_toggle: false,
                        is_user        : false,
                        dropdown       : KalionMenu::navbarDropdown(
                            is_list   : false,
                            is_square : true,
                            items_from: null,
                            header    : 'Apps',
                            footer    : null,
                            items     : [
                                KalionMenu::navbarDropdownItem(
                                    code        : 'apps-1',
                                    icon        : 'heroicon-s-shopping-bag',
                                    text        : 'Sales',
                                    tooltip     : null,
                                    route_name  : null,
                                    is_separator: false,
                                ),
                                KalionMenu::navbarDropdownItem(
                                    code        : 'apps-2',
                                    icon        : 'heroicon-s-user-group',
                                    text        : 'Users',
                                    tooltip     : null,
                                    route_name  : null,
                                    is_separator: false,
                                ),
                                KalionMenu::navbarDropdownItem(
                                    code        : 'apps-3',
                                    icon        : 'heroicon-s-inbox',
                                    text        : 'Inbox',
                                    tooltip     : null,
                                    route_name  : null,
                                    is_separator: false,
                                ),
                                KalionMenu::navbarDropdownItem(
                                    code        : 'apps-4',
                                    icon        : 'heroicon-s-user-circle',
                                    text        : 'Profile',
                                    tooltip     : null,
                                    route_name  : null,
                                    is_separator: false,
                                ),
                                KalionMenu::navbarDropdownItem(
                                    code        : 'apps-5',
                                    icon        : 'heroicon-s-cog-8-tooth',
                                    text        : 'Settings',
                                    tooltip     : null,
                                    route_name  : null,
                                    is_separator: false,
                                ),
                                KalionMenu::navbarDropdownItem(
                                    code        : 'apps-6',
                                    icon        : 'heroicon-s-archive-box',
                                    text        : 'Products',
                                    tooltip     : null,
                                    route_name  : null,
                                    is_separator: false,
                                ),
                                KalionMenu::navbarDropdownItem(
                                    code        : 'apps-7',
                                    icon        : 'heroicon-s-currency-dollar',
                                    text        : 'Pricing',
                                    tooltip     : null,
                                    route_name  : null,
                                    is_separator: false,
                                ),
                                KalionMenu::navbarDropdownItem(
                                    code        : 'apps-8',
                                    icon        : 'heroicon-s-receipt-percent',
                                    text        : 'Billing',
                                    tooltip     : null,
                                    route_name  : null,
                                    is_separator: false,
                                ),
                                KalionMenu::navbarDropdownItem(
                                    code        : 'apps-9',
                                    icon        : 'heroicon-s-arrow-left-end-on-rectangle',
                                    text        : 'Logout',
                                    tooltip     : null,
                                    route_name  : null,
                                    is_separator: false,
                                ),
                            ]
                        )
                    ),
                    KalionMenu::navbarItem(
                        code           : 'theme-toggle',
                        is_theme_toggle: true,
                    ),
                    KalionMenu::navbarItem(
                        code           : 'user',
                        icon           : null,
                        text           : 'Open user menu',
                        tooltip        : null,
                        route_name     : null,
                        is_theme_toggle: false,
                        is_user        : true,
                        dropdown       : KalionMenu::navbarDropdown(
                            is_list       : false,
                            is_square     : false,
                            user_info_from: 'getUserInfo',
                            items_from    : null,
                            header        : null,
                            footer        : null,
                            items         : [
                                KalionMenu::navbarDropdownItem(
                                    code        : 'user-1',
                                    icon        : null,
                                    text        : 'My profile',
                                    tooltip     : null,
                                    route_name  : null,
                                    is_separator: false,
                                ),
                                KalionMenu::navbarDropdownItem(
                                    code        : 'user-2',
                                    icon        : null,
                                    text        : 'Account settings',
                                    tooltip     : null,
                                    route_name  : null,
                                    is_separator: false,
                                ),
                                KalionMenu::navbarDropdownItem(
                                    code        : 'user-3',
                                    is_separator: true,
                                ),
                                KalionMenu::navbarDropdownItem(
                                    code        : 'user-4',
                                    icon        : 'heroicon-s-heart',
                                    text        : 'My likes',
                                    tooltip     : null,
                                    route_name  : null,
                                    is_separator: false,
                                ),
                                KalionMenu::navbarDropdownItem(
                                    code        : 'user-5',
                                    icon        : 'heroicon-s-rectangle-stack',
                                    text        : 'Collections',
                                    tooltip     : null,
                                    route_name  : null,
                                    is_separator: false,
                                ),
                                KalionMenu::navbarDropdownItem(
                                    code        : 'user-6',
                                    icon        : 'heroicon-s-fire;text-blue-600 dark:text-blue-500',
                                    text        : 'Pro version',
                                    tooltip     : null,
                                    route_name  : null,
                                    is_separator: false,
                                ),
                                KalionMenu::navbarDropdownItem(
                                    code        : 'user-7',
                                    is_separator: true,
                                ),
                                KalionMenu::navbarDropdownItem(
                                    code        : 'user-8',
                                    icon        : 'heroicon-s-arrow-left-end-on-rectangle',
                                    text        : 'Log Out',
                                    tooltip     : null,
                                    route_name  : 'logout',
                                    is_post     : true,
                                    is_separator: false,
                                ),
                            ]
                        )
                    ),
                ]
            );
            KalionMenu::sidebar(
                search_show : true,
                search_route: null,
                items       : [
                    KalionMenu::sidebarItem(
                        code          : null,
                        icon          : 'heroicon-s-chart-pie',
                        text          : 'Overview',
                        short_text    : 'Overview',
                        tooltip       : null,
                        route_name    : null,
                        counter_from  : null,
                        collapsed     : false,
                        is_separator  : false,
                        dropdown_items: null,
                    ),
                    KalionMenu::sidebarItem(
                        code          : null,
                        icon          : 'heroicon-s-document-text',
                        text          : 'Pages',
                        short_text    : 'Pages',
                        tooltip       : null,
                        route_name    : null,
                        counter_from  : null,
                        collapsed     : false,
                        is_separator  : false,
                        dropdown_items: [
                            KalionMenu::sidebarDropdownItem(
                                code        : null,
                                text        : 'Settings',
                                short_text  : 'Settings',
                                tooltip     : null,
                                route_name  : null,
                                counter_from: null,
                                collapsed   : false,
                            ),
                            KalionMenu::sidebarDropdownItem(
                                code        : null,
                                text        : 'Kanban',
                                short_text  : 'Kanban',
                                tooltip     : null,
                                route_name  : null,
                                counter_from: null,
                                collapsed   : false,
                            ),
                            KalionMenu::sidebarDropdownItem(
                                code        : null,
                                text        : 'Calendar',
                                short_text  : 'Calendar',
                                tooltip     : null,
                                route_name  : null,
                                counter_from: null,
                                collapsed   : false,
                            ),
                        ]

                    ),
                    KalionMenu::sidebarItem(
                        code          : null,
                        icon          : 'heroicon-s-shopping-bag',
                        text          : 'Sales',
                        short_text    : 'Sales',
                        tooltip       : null,
                        route_name    : null,
                        counter_from  : null,
                        collapsed     : false,
                        is_separator  : false,
                        dropdown_items: [
                            KalionMenu::sidebarDropdownItem(
                                code        : null,
                                text        : 'Products',
                                short_text  : 'Products',
                                tooltip     : null,
                                route_name  : null,
                                counter_from: null,
                                collapsed   : false,
                            ),
                            KalionMenu::sidebarDropdownItem(
                                code        : null,
                                text        : 'Billing',
                                short_text  : 'Billing',
                                tooltip     : null,
                                route_name  : null,
                                counter_from: null,
                                collapsed   : false,
                            ),
                            KalionMenu::sidebarDropdownItem(
                                code        : null,
                                text        : 'Invoice',
                                short_text  : 'Invoice',
                                tooltip     : null,
                                route_name  : null,
                                counter_from: null,
                                collapsed   : false,
                            ),
                        ]
                    ),
                    KalionMenu::sidebarItem(
                        code          : null,
                        icon          : 'heroicon-s-inbox-arrow-down',
                        text          : 'Messages',
                        short_text    : 'Messages',
                        tooltip       : null,
                        route_name    : null,
                        counter_from  : 'getMessageCounter',
                        collapsed     : false,
                        is_separator  : false,
                        dropdown_items: null,
                    ),
                    KalionMenu::sidebarItem(
                        code          : null,
                        icon          : 'heroicon-s-lock-closed',
                        text          : 'Authentication',
                        short_text    : 'Auth',
                        tooltip       : null,
                        route_name    : null,
                        counter_from  : null,
                        collapsed     : false,
                        is_separator  : false,
                        dropdown_items: [
                            KalionMenu::sidebarDropdownItem(
                                code        : null,
                                text        : 'Sign In',
                                short_text  : 'Sign In',
                                tooltip     : null,
                                route_name  : null,
                                counter_from: null,
                                collapsed   : false,
                            ),
                            KalionMenu::sidebarDropdownItem(
                                code        : null,
                                text        : 'Sign Up',
                                short_text  : 'Sign Up',
                                tooltip     : null,
                                route_name  : null,
                                counter_from: null,
                                collapsed   : false,
                            ),
                            KalionMenu::sidebarDropdownItem(
                                code        : null,
                                text        : 'Forgot Password',
                                short_text  : 'Forgot Pass',
                                tooltip     : null,
                                route_name  : null,
                                counter_from: null,
                                collapsed   : false,
                            ),
                        ]

                    ),
                    //----- is_separator -----------------------------
                    KalionMenu::sidebarItem(
                        is_separator: true,
                    ),
                    //----- end is_separator -----------------------------
                    KalionMenu::sidebarItem(
                        code          : null,
                        icon          : 'heroicon-s-clipboard-document-list',
                        text          : 'Docs',
                        short_text    : 'Docs',
                        tooltip       : null,
                        route_name    : null,
                        counter_from  : null,
                        collapsed     : false,
                        is_separator  : false,
                        dropdown_items: null,
                    ),
                    KalionMenu::sidebarItem(
                        code          : null,
                        icon          : 'heroicon-s-rectangle-stack',
                        text          : 'Components',
                        short_text    : 'Components',
                        tooltip       : null,
                        route_name    : null,
                        counter_from  : null,
                        collapsed     : false,
                        is_separator  : false,
                        dropdown_items: null,
                    ),
                    KalionMenu::sidebarItem(
                        code          : null,
                        icon          : 'heroicon-s-lifebuoy',
                        text          : 'Help',
                        short_text    : 'Help',
                        tooltip       : null,
                        route_name    : null,
                        counter_from  : null,
                        collapsed     : false,
                        is_separator  : false,
                        dropdown_items: null,
                    ),
                    KalionMenu::sidebarItem(
                        code          : null,
                        icon          : 'heroicon-s-document-text',
                        text          : 'Kalion',
                        short_text    : 'Kalion',
                        tooltip       : null,
                        route_name    : null,
                        counter_from  : null,
                        collapsed     : false,
                        is_separator  : false,
                        dropdown_items: [
                            KalionMenu::sidebarDropdownItem(
                                code          : 'h-pages',
                                text          : 'Pages',
                                short_text    : 'Pages',
                                tooltip       : null,
                                route_name    : null,
                                counter_from  : null,
                                collapsed     : false,
                                dropdown_items: [
                                    KalionMenu::sidebarDropdownItem(
                                        code        : null,
                                        text        : 'Laravel Welcome',
                                        short_text  : 'Welcome',
                                        tooltip     : null,
                                        route_name  : 'welcome',
                                        counter_from: null,
                                        collapsed   : false,
                                    ),
                                    KalionMenu::sidebarDropdownItem(
                                        code        : null,
                                        text        : 'Root',
                                        short_text  : 'Root',
                                        tooltip     : null,
                                        route_name  : 'index',
                                        counter_from: null,
                                        collapsed   : false,
                                    ),
                                    KalionMenu::sidebarDropdownItem(
                                        code        : null,
                                        text        : 'Queued Jobs (Pending)',
                                        short_text  : 'Queued Jobs',
                                        tooltip     : null,
                                        route_name  : 'kalion.queues.queuedJobs',
                                        counter_from: null,
                                        collapsed   : false,
                                    ),
                                    KalionMenu::sidebarDropdownItem(
                                        code        : null,
                                        text        : 'Failed Jobs (Pending)',
                                        short_text  : 'Failed Jobs',
                                        tooltip     : null,
                                        route_name  : 'kalion.queues.failedJobs',
                                        counter_from: null,
                                        collapsed   : false,
                                    ),
                                    KalionMenu::sidebarDropdownItem(
                                        code        : null,
                                        text        : 'Compare Html',
                                        short_text  : 'Compare Html',
                                        tooltip     : null,
                                        route_name  : 'kalion.compareHtml',
                                        counter_from: null,
                                        collapsed   : false,
                                    ),
                                    KalionMenu::sidebarDropdownItem(
                                        code        : null,
                                        text        : 'Update Cookie',
                                        short_text  : 'Update Cookie',
                                        tooltip     : null,
                                        route_name  : 'kalion.modifyCookie',
                                        counter_from: null,
                                        collapsed   : false,
                                    ),
                                    KalionMenu::sidebarDropdownItem(
                                        code        : null,
                                        text        : 'Icons',
                                        short_text  : 'Icons',
                                        tooltip     : null,
                                        route_name  : 'kalion.icons',
                                        counter_from: null,
                                        collapsed   : false,
                                    ),
                                ]

                            ),
                            KalionMenu::sidebarDropdownItem(
                                code          : null,
                                text          : 'Examples',
                                short_text    : 'Examples',
                                tooltip       : null,
                                route_name    : null,
                                counter_from  : null,
                                collapsed     : false,
                                dropdown_items: [
                                    KalionMenu::sidebarDropdownItem(
                                        code        : null,
                                        text        : 'Example 1',
                                        short_text  : 'Example 1',
                                        tooltip     : null,
                                        route_name  : 'kalion.example1',
                                        counter_from: null,
                                        collapsed   : false,
                                    ),
                                    KalionMenu::sidebarDropdownItem(
                                        code        : null,
                                        text        : 'Example 2',
                                        short_text  : 'Example 2',
                                        tooltip     : null,
                                        route_name  : 'kalion.example2',
                                        counter_from: null,
                                        collapsed   : false,
                                    ),
                                    KalionMenu::sidebarDropdownItem(
                                        code        : null,
                                        text        : 'Example 3',
                                        short_text  : 'Example 3',
                                        tooltip     : null,
                                        route_name  : 'kalion.example3',
                                        counter_from: null,
                                        collapsed   : false,
                                    ),
                                    KalionMenu::sidebarDropdownItem(
                                        code        : null,
                                        text        : 'Example 4',
                                        short_text  : 'Example 4',
                                        tooltip     : null,
                                        route_name  : 'kalion.example4',
                                        counter_from: null,
                                        collapsed   : false,
                                    ),
                                ]

                            ),
                        ]

                    ),
                ],
                footer      : [
                    KalionMenu::sidebarItem(
                        code          : null,
                        icon          : 'heroicon-s-adjustments-vertical',
                        text          : null,
                        short_text    : null,
                        tooltip       : null,
                        route_name    : null,
                        counter_from  : null,
                        collapsed     : false,
                        is_separator  : false,
                        dropdown_items: null,
                    ),
                    KalionMenu::sidebarItem(
                        code          : 'settings',
                        icon          : 'heroicon-s-cog-8-tooth',
                        text          : null,
                        short_text    : null,
                        tooltip       : 'Settings page',
                        route_name    : null,
                        counter_from  : null,
                        collapsed     : false,
                        is_separator  : false,
                        dropdown_items: null,
                    ),
                    KalionMenu::sidebarItem(
                        code          : 'language',
                        icon          : 'kal::icon.flag.us-1',
                        text          : null,
                        short_text    : null,
                        tooltip       : null,
                        route_name    : null,
                        counter_from  : null,
                        collapsed     : false,
                        is_separator  : false,
                        dropdown_items: [
                            KalionMenu::sidebarDropdownItem(
                                icon        : 'kal::icon.flag.us-2',
                                text        : 'English (US)',
                                route_name  : null,
                                collapsed   : false,
                            ),
                            KalionMenu::sidebarDropdownItem(
                                icon        : 'kal::icon.flag.de',
                                text        : 'Deutsch',
                                route_name  : null,
                                collapsed   : false,
                            ),
                            KalionMenu::sidebarDropdownItem(
                                icon        : 'kal::icon.flag.it',
                                text        : 'Italiano',
                                route_name  : null,
                                collapsed   : false,
                            ),
                            KalionMenu::sidebarDropdownItem(
                                icon        : 'kal::icon.flag.cn',
                                text        : '中文 (繁體)',
                                route_name  : null,
                                collapsed   : false,
                            ),
                        ],
                    ),
                ]
            );
        });

        // Acciones mezcladas del navbar y sidebar
        KalionMenu::data([
            'getUserInfo'            => function () {
                if (is_null(user())) return null;
                return KalionMenu::userInfo( // UserInfoDto
                    id   : user()->id->value, // 1
                    name : user()->name->value, // Neil Sims
                    email: user()->email->value // name@flowbite.com
                );
            },
            'getMessageCounter'      => function () {
                // El programador de la app llamaría a los repositorios
                return 5;
            },
            'getNavbarNotifications' => function () {
                // El programador de la app llamaría a los repositorios
                return [
                    KalionMenu::navbarItem(
                        icon: 'kal::icon.user-profile',
                        text: 'New message from Bonnie Green: "Hey, what\'s up? All set for the presentation?"',
                        time: 'a few moments ago',
                    ),
                    KalionMenu::navbarItem(
                        icon: 'kal::icon.user-profile',
                        text: 'Jese leos and 5 others started following you.',
                        time: '10 minutes ago',
                    ),
                    KalionMenu::navbarItem(
                        icon: 'kal::icon.user-profile',
                        text: 'Joseph Mcfall and 141 others love your story. See it and view more stories.',
                        time: '44 minutes ago',
                    ),
                    KalionMenu::navbarItem(
                        icon: 'kal::icon.user-profile',
                        text: 'Leslie Livingston mentioned you in a comment: @bonnie.green what do you say?',
                        time: '1 hour ago',
                    ),
                    KalionMenu::navbarItem(
                        icon: 'kal::icon.user-profile',
                        text: 'Robert Brown posted a new video: Glassmorphism - learn how to implement the new design trend.',
                        time: '3 hours ago',
                    ),
                ];
            }
        ]);

        // Enlaces mezclados del navbar y sidebar (se usa el "code")
        KalionMenu::visibility([
            'apps'       => false, // por si se quiere quitar temporalmente durante el desarrollo
            'settings'   => fn() => user()?->is('admin') ?? false,
            'newFeature' => fn() => kalion()->isLocal(),
            // Incluso puede recibir el $link si lo necesita (crea ya la entidad por si mas adelante se pasa a base de datos)
            'reports'    => fn($link) => str_contains($link->route_name, 'admin'),
        ]);
    }
}

```


Cosas a tener en cuenta:

1) En el ejemplo de como quiero que quede he reflejado lo que hay en la config, pero he cambiado cosas:
* en el sidebar `dropdown` pasa a `dropdown_items`
* el `counter_action` por `counter_from`
* el `get_data_action` por `items_from`
* y el `get_data_action` que tenía el `getUserInfo` no se traslada al `items_from` sino al nuevo `user_info_from`

Toda esta info dinámica ahora quiero que esto se pueda seater en el propio provider de Laravel sin tener que crear una clase específica en la app (como el AppLayoutData que hay en los stubs del Install) y tener que declararla en el provider.
Lo haría usando él `KalionMenu::data()`. También quiero poder configurar la visibilidad de cada link usando `KalionMenu::visibility()`. 

2) En el ejemplo tampoco están todas las keys disponibles actualmente. Las puedes encontrar en los dtos en `Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Layout`.

3) También quiero cambiar estas cosas:
* cambiar el `is_post` por un `method`. No se si para todos o para un metodo llamado navbarFormItem(). A dia de hoy solo se usa en `logout` del `dropdown` del user. No se si puede haber mas casos de uso (que ahora no se me ocurren) pero el paquete debe ser genérico para muchas apps.
* eliminar los parámetros `is_theme_toggle`, `is_user`, `is_separator` y llamar a métodos específicos: `KalionMenu::navbarItemThemeToggle(code: 'theme-toggle')`, `KalionMenu::navbarItemUser(code: 'user')`, `KalionMenu::navbarItemSeparator(code: 'separator1')`
* en el `navbarDropdown` cambiar los `is_list` y `is_square` por `style` que pueda tener los valores `normal`, `list` o `square`. Y que se pueda llamar con constantes: `KalionMenu::DROPDOWN_STYLE_NORMAL`, `KalionMenu::DROPDOWN_STYLE_LIST` y `KalionMenu::DROPDOWN_STYLE_SQUARE`.
* A parte de definir el nombre de la ruta (`route_name`) quiero poder definir la url (por si es externa). En este caso no se si es mejor tener dos parametros o uno solo como `path`, `link`, `url` o `route`. Escoge lo que te parezca mejor.

4) Toda la feature de los componentes debe estar aislada en `Features\Components`.

5) Si se puede también me gustaría simplificar los Assemblers (`Thehouseofel\Kalion\Features\Components\Infrastructure\Assemblers`)
Eso sí, lo importante es que desde cada componente se puedan obtener los datos usando el helper `kalion()->...` para que sea sencillo que el usuario publique el componente para sobreescribirlo. No quiero que el componente tenga un import de la clase porque como aun estamos en beta no quiero que los pocos usuarios que usan el paquete tengan que ir actualizando el import caca vez que muevo o renombro la clase.
Por eso que si puedes simplificar/eliminar/rehacer los Assemblers bien pero si no déjalos.

6) Quizás te extraña que los datos dinámicos y la visibilidad se definan de forma separada. Esto es porque en un futuro quiero dar la opción de que se configuren los enlaces en base de datos. Para ese momento estará bien qué este separado para que en la BD solo se definan los códigos de cada enlace o los nombres de los métodos

7) Quiero que el usuario pueda lanzar los comandos `kalion:menu-cache` y `kalion:menu-clear` para cachear lo que haya definido.
Y que también este puesto dentro del `optimize` de Laravel:

```php
   $this->optimizes(
       'kalion:menu-cache',
       'kalion:menu-clear',
       'kalion-menu'
   );
```

8) Por ahora no quiero cambiar el html resultante (lo dejo para una segunda fase). Pero si lo tocas por algun motivo ten en cuenta que para crear mis componentes he copiado los componentes de Flowbite y solo les he añadido logica. Por lo que si tocas algo intenta usar (siempre que sea posible) los colores definidos en `develop-info/flowbite-colors.md`

9) Toda la sintaxis solo es una idea que se me ha ocurrido. Si se te ocurre otra mejor, adelante. Lo importante es que sea sencillo de usar y que se pueda cachear.

10) He diferenciado entre `KalionMenu::navbarItem` y `KalionMenu::navbarDropdownItem` porque el primero tiene `is_theme_toggle` y `is_user` y el segundo `is_separator` pero no sé si hace falta o se puede usar el mismo método.

Lo mismo pasa con `KalionMenu::sidebarItem` y `KalionMenu::sidebarDropdownItem`. Pero en este caso es incluso más parecido por lo que aquí casi seguro que se puede usar el mismo método.

11) Hasta ahora yo había creado un DTO (y su colección) por cada item. Ej: `NavbarItemDto` y `NavbarItemCollection`. Aparte de por comodidad lo hacía para validar que todo el array de la config estuviera bien formado. Ahora como todo van a ser parámetros de métodos puedes enfocarlo como mejor te parezca. Si miras la clase base de mis colecciones verás que por debajo tienen la mayoría de métodos de Laravel.

12) Al terminar complétame la version `v0.66.0-beta.0` del changelog. Como verás al estar en beta uso el segundo número para indicar breaking changes. En esos cambios les pongo el prefijo (breaking). Cuando hay muchos breaking changes suelo añadir al final el apartado Migration notes (aunque no siempre hace falta). Por último aclarar que no me gusta repetir la misma explicación en varios puntos. Lo primero que hago es ver en que apartado va el cambio y si hay que explicar mucho, lo divido en varios subapartados. Si no hace falta, lo pongo en un solo punto.
