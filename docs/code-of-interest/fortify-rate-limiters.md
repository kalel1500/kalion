
# Rate limiters de Fortify (two-factor y passkeys)

Rate limiters para las funcionalidades de doble factor (2FA) y passkeys de Fortify (copiados de los starter kits oficiales de Laravel).

Kalion no los define porque no activa esas funcionalidades (no tiene vistas ni acciones para ellas). Si una app las activa, puede definirlos en su service provider y asignarlos en `fortify.limiters.two-factor` y `fortify.limiters.passkeys`.

```php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::for('two-factor', function (Request $request) {
    return Limit::perMinute(5)->by($request->session()->get('login.id'));
});

RateLimiter::for('passkeys', function (Request $request) {
    $credentialId = $request->input('credential.id');

    return Limit::perMinute(10)->by(
        ($credentialId ?: $request->session()->getId()).'|'.$request->ip()
    );
});
```
