<?php
declare(strict_types=1);

function demo_login_accounts(): array
{
    return [
        ['username' => 'admin', 'role' => 'admin', 'name' => 'Demo Administrator'],
        ['username' => 'employee', 'role' => 'employee_manager', 'name' => 'Demo Employee Manager'],
        ['username' => 'caretaker', 'role' => 'caretaker', 'name' => 'Demo Caretaker'],
        ['username' => 'vet', 'role' => 'veterinarian', 'name' => 'Demo Veterinarian'],
        ['username' => 'hatchery', 'role' => 'hatchery_technician', 'name' => 'Demo Hatchery Technician'],
        ['username' => 'inventory', 'role' => 'inventory_feed_clerk', 'name' => 'Demo Inventory Clerk'],
        ['username' => 'support', 'role' => 'customer_support', 'name' => 'Demo Customer Support'],
        ['username' => 'banding', 'role' => 'wingband_maintenance', 'name' => 'Demo Banding Staff'],
        ['username' => 'staff', 'role' => 'staff', 'name' => 'Demo Farm Staff'],
        ['username' => 'guest', 'role' => 'guest', 'name' => 'Demo Guest'],
    ];
}
