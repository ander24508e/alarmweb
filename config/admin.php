<?php

/*
|--------------------------------------------------------------------------
| Cuenta administrativa fija
|--------------------------------------------------------------------------
|
| El portal tiene una sola cuenta administradora. Su nombre y su correo se
| definen aquí y no se pueden cambiar desde el panel. La contraseña inicial
| solo se usa al crear la cuenta (php artisan db:seed); después se cambia
| desde "Mi cuenta" o con php artisan admin:password, y el seeder nunca la
| vuelve a sobrescribir.
|
*/

return [

    'name' => 'Administrador CSCM-SD',

    'email' => 'admin@cscm-sd.local',

    // Cámbiala en el primer inicio de sesión en producción.
    'initial_password' => env('ADMIN_INITIAL_PASSWORD', 'CscmSD-Admin#2026'),

];
