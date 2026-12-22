<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\PlanRepository;

final class LandingController
{
    public function home(Request $request): Response
    {
        $plans = [];
        try {
            $plans = (new PlanRepository())->listActivePlans();
        } catch (\Throwable) {
            // Fallback seguro caso o banco ainda esteja sendo migrado
        }

        return View::render('landing_home', [
            'title' => 'GestorPro — Gestão inteligente para pequenos negócios',
            'plans' => $plans,
        ], 'public');
    }

    public function terms(Request $request): Response
    {
        return View::render('landing_legal', [
            'title' => 'Termos de Uso — GestorPro',
            'heading' => 'Termos de Uso da Plataforma GestorPro',
            'type' => 'terms',
        ], 'public');
    }

    public function privacy(Request $request): Response
    {
        return View::render('landing_legal', [
            'title' => 'Política de Privacidade — GestorPro',
            'heading' => 'Política de Privacidade e Proteção de Dados (LGPD)',
            'type' => 'privacy',
        ], 'public');
    }
}
