<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /* Корневой шаблон Inertia.*/
    protected $rootView = 'app';

    /*Общие данные, доступные всем Inertia-страницам. */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $request->user()
                    ? [
                        'id' => $request->user()->id,
                        'login' => $request->user()->login,
                        'full_name' => $request->user()->full_name,
                        'role' => $request->user()->role,
                    ]
                    : null,
            ],
        ]);
    }
}