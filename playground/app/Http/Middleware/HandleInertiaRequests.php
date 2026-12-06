<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * Choose the root template for the requested frontend.
     */
    public function rootView(Request $request): string
    {
        return $request->route('frontend') === 'react' ? 'react' : 'vue';
    }
}
