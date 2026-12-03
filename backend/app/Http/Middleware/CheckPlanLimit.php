<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPlanLimit
{
    private const FREE_PLAIN_LIMIT = 10;

    /**
     * Handle an incoming request.
     *
     * @param Closure(Request): (Response) $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->plan === 'free') {
            $activeMonitorsCount = $user->monitors->where('is_active', true)->count();
            if ($activeMonitorsCount >= self::FREE_PLAIN_LIMIT) {
                return response(['message' => 'Limite do plano gratuito atigido (máximo de ' . self::FREE_PLAIN_LIMIT . ' produtos ativos). Faça upgrade para o plano Pro',
                    'code' => 'PLAIN_LIMIT_REACHED'], 403);
            }
        }
        return $next($request);
    }
}
