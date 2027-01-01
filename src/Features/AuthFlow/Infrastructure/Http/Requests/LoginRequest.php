<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\Http\Requests;

use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;
use Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\FakeLogin;

class LoginRequest extends FortifyLoginRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        if (FakeLogin::enabled()) {
            $rules['password'] = 'nullable|string';
        }

        return $rules;
    }
}
