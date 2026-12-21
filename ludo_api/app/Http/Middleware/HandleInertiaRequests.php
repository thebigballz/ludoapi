<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;

if (class_exists(\Inertia\Middleware::class)) {
    class HandleInertiaRequests extends \Inertia\Middleware
    {
        protected $rootView = 'app';

        public function version(Request $request): ?string
        {
            return parent::version($request);
        }

        public function share(Request $request): array
        {
            $user = $request->user();

            return array_merge(parent::share($request), [
                'auth' => [
                    'user' => $user ? [
                        'id'       => $user->id,
                        'name'     => $user->name,
                        'phone'    => $user->phone,
                        'email'    => $user->email,
                        'is_admin' => (bool) $user->is_admin,
                    ] : null,
                ],
                'flash' => [
                    'message' => fn () => $request->session()->get('message'),
                    'success' => fn () => $request->session()->get('success'),
                    'error'   => fn () => $request->session()->get('error'),
                ],
            ]);
        }
    }
} else {
    class HandleInertiaRequests
    {
        public function handle(Request $request, \Closure $next)
        {
            return $next($request);
        }
    }
}
