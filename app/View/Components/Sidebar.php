<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class Sidebar extends Component
{
    public function items(): array
    {
        return [
            ['route' => 'dashboard', 'icon' => 'dashboard',    'label' => 'Dashboard',     'enabled' => true],
            ['route' => null,        'icon' => 'accounts',     'label' => 'Contas',        'enabled' => false],
            ['route' => null,        'icon' => 'transactions', 'label' => 'Transações',    'enabled' => false],
            ['route' => null,        'icon' => 'budgets',      'label' => 'Orçamentos',    'enabled' => false],
            ['route' => null,        'icon' => 'receivable',   'label' => 'Receber',       'enabled' => false],
            ['route' => null,        'icon' => 'reports',      'label' => 'Relatórios',    'enabled' => false],
            ['route' => null,        'icon' => 'settings',     'label' => 'Configurações', 'enabled' => false],
        ];
    }

    public function render(): View
    {
        return view('components.sidebar');
    }
}
