<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CheckProduction extends Command
{
    protected $signature = 'hf:verificar-produccion';

    protected $description = 'Revisa la configuración de producción antes del despliegue.';

    public function handle(): int
    {
        $requirements = [
            'Entorno production' => app()->environment('production'),
            'Depuración desactivada' => config('app.debug') === false,
            'Clave de aplicación configurada' => filled(config('app.key')),
            'URL pública con HTTPS' => str_starts_with((string) config('app.url'), 'https://'),
            'Cookie de sesión Secure' => config('session.secure') === true,
            'Cookie de sesión HttpOnly' => config('session.http_only') === true,
            'Cookie de sesión con SameSite' => in_array(config('session.same_site'), ['lax', 'strict'], true),
            'Acceso de demostración desactivado' => config('commerce.demo') === false,
            'Pagos simulados desactivados' => config('commerce.simulate_payments') === false,
            'Recursos de Vite compilados' => is_file(public_path('build/manifest.json')),
            'Servidor de Vite de desarrollo desactivado' => ! is_file(public_path('hot')),
        ];

        foreach ($requirements as $label => $passed) {
            $passed ? $this->info('[OK] '.$label) : $this->error('[REVISAR] '.$label);
        }

        return in_array(false, $requirements, true) ? self::FAILURE : self::SUCCESS;
    }
}
