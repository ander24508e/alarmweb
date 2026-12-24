<?php

/*
|--------------------------------------------------------------------------
| Catálogo de permisos del panel
|--------------------------------------------------------------------------
|
| Única fuente de los permisos. El RoleSeeder sincroniza la tabla
| "permissions" con esta lista: crea los que falten y borra los que ya no
| aparecen. El módulo Roles muestra la matriz agrupada por módulo.
|
| Cada permiso se llama "<módulo>.<acción>". Las acciones "view" son de
| lectura: son las que recibe el rol Usuario por defecto. Después, los
| administradores pueden activarle o quitarle permisos con un clic desde el
| módulo Roles, salvo los de los módulos bloqueados (restricted_from_readers).
|
*/

return [

    'actions' => [
        'view' => 'Ver',
        'create' => 'Crear',
        'update' => 'Editar',
        'delete' => 'Eliminar',
    ],

    'modules' => [
        'content' => ['label' => 'Contenido', 'actions' => ['view', 'create', 'update', 'delete']],
        'media' => ['label' => 'Multimedia', 'actions' => ['view', 'create', 'update', 'delete']],
        'redirects' => ['label' => 'Enlaces y QR', 'actions' => ['view', 'create', 'update', 'delete']],
        'support' => ['label' => 'Soporte', 'actions' => ['view', 'update', 'delete']],
        'settings' => ['label' => 'Configuración', 'actions' => ['view', 'update']],
        'users' => ['label' => 'Usuarios', 'actions' => ['view', 'create', 'update', 'delete']],
        'roles' => ['label' => 'Roles', 'actions' => ['view', 'create', 'update', 'delete']],
    ],

    // Módulos bloqueados para el rol Usuario: no puede verlos ni recibir
    // ninguno de sus permisos. La gestión de accesos es exclusiva de los
    // administradores.
    'restricted_from_readers' => ['users', 'roles'],

];
