<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $locale = app()->getLocale();
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->role,
                    'locale' => $user->locale,
                    'avatar_url' => $user->avatar_url,
                ] : null,
            ],
            'locale' => $locale,
            'translations' => trans('salonhub'),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'qrAttribution' => fn () => $request->session()->get('qr_attribution'),
            'isImpersonating' => fn () => $request->hasSession() && $request->session()->has('impersonator_admin_id'),
            'unreadNotificationsCount' => fn () => $user ? $user->unreadNotifications()->count() : 0,
            'notifications' => fn () => $user
                ? $user->notifications()->latest()->limit(8)->get()->map(fn ($n) => [
                    'id' => $n->id,
                    'data' => $n->data,
                    'read_at' => $n->read_at,
                    'created_at' => $n->created_at?->diffForHumans(),
                ])
                : [],
        ];
    }
}
