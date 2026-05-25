<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class Sidebar extends Component
{
    public function items(): array
    {
        return [
            ['route' => 'dashboard',                'icon' => 'dashboard',    'label' => 'Dashboard',     'enabled' => true],
            ['route' => 'accounts.index',           'icon' => 'accounts',     'label' => 'Contas',        'enabled' => true],
            ['route' => 'transactions.index',       'icon' => 'transactions', 'label' => 'Transações',    'enabled' => true],
            ['route' => null,                       'icon' => 'budgets',      'label' => 'Orçamentos',    'enabled' => false],
            ['route' => null,                       'icon' => 'receivable',   'label' => 'Receber',       'enabled' => false],
            ['route' => null,                       'icon' => 'reports',      'label' => 'Relatórios',    'enabled' => false],
            ['route' => 'settings.pluggy-bridge.show', 'icon' => 'settings',  'label' => 'Configurações', 'enabled' => true],
        ];
    }

    public function render(): View
    {
        return view('components.sidebar');
    }
}
