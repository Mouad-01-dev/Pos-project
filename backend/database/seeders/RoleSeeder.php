<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [Role::ADMIN, 'Administrateur', ['*']],
            [Role::CASHIER, 'Caissier', ['pos.access', 'sale.create', 'sale.view.own', 'client.view']],
            [Role::STOCK_MANAGER, 'Gestionnaire de stock', ['product.manage', 'category.manage', 'stock.manage', 'stock.view']],
            [Role::CLIENT, 'Client', ['catalog.view', 'purchase.view.own']],
        ];

        foreach ($roles as [$slug, $name, $permissions]) {
            Role::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'permissions' => $permissions]
            );
        }
    }
}
