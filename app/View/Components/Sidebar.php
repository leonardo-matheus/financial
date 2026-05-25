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
            ['route' => 'budgets.index',            'icon' => 'budgets',      'label' => 'Orçamentos',    'enabled' => true],
            ['route' => 'receivables.index',        'icon' => 'receivable',   'label' => 'Receber',       'enabled' => true],
            ['route' => 'reports.index',            'icon' => 'reports',      'label' => 'Relatórios',    'enabled' => true],
            ['route' => 'settings.pluggy-bridge.show', 'icon' => 'settings',  'label' => 'Configurações', 'enabled' => true],
        ];
    }

    public function render(): View
    {
        return view('components.sidebar');
    }
}
