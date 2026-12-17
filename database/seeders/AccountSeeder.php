<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $main_account = Account::query()->create([
            'name' => 'در آمد های عملیاتی',
            'branch_id' => 1,
            'code' => 8,
            'type' => 'revenue'
        ]);

        Account::query()->create([
            'name' => 'فروش کالا',
            'branch_id' => 1,
            'account_id' => $main_account->id,
            'code' => 81,
            'type' => 'revenue'
        ]);

        $main_account_receive = Account::query()->create([
            'name' => 'دارایی های جاری',
            'branch_id' => 1,
            'code' => 4,
            'type' => 'system'
        ]);

        Account::query()->create([
            'name' => 'حساب های دریافتنی',
            'branch_id' => 1,
            'account_id' => $main_account_receive->id,
            'code' => 41,
            'type' => 'system'
        ]);

        $main_account_persons = Account::query()->create([
            'name' => 'حساب اشخاص',
            'branch_id' => 1,
            'code' => 9,
            'type' => 'system'
        ]);

         Account::query()->create([
            'name' => 'اشخاص حقیقی و حقوقی',
            'branch_id' => 1,
            'account_id' => $main_account_persons->id,
            'code' => 91,
            'type' => 'system'
        ]);

    }
}
