<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $p = Permission::query()->insert([
            [
                "title" => "مشاهده شخص",
                "permission" => "read-person"
            ],
            [
                "title" => "ایجاد شخص",
                "permission" => "create-person"
            ],[
                "title" => "ویرایش شخص",
                "permission" => "edit-person"
            ],[
                "title" => "حذف شخص",
                "permission" => "delete-person"
            ],
            [
                "title" => "مشاهده کالا",
                "permission" => "read-product"
            ],
            [
                "title" => "ایجاد کالا",
                "permission" => "create-product"
            ],[
                "title" => "ویرایش کالا",
                "permission" => "edit-product"
            ],[
                "title" => "حذف کالا",
                "permission" => "delete-product"
            ],
            [
                "title" => "مشاهده فاکتور",
                "permission" => "read-factor"
            ],
            [
                "title" => "ایجاد فاکتور",
                "permission" => "create-factor"
            ],[
                "title" => "ویرایش فاکتور",
                "permission" => "edit-factor"
            ],[
                "title" => "حذف فاکتور",
                "permission" => "delete-factor"
            ],
            [
                "title" => "مشاهده نقش",
                "permission" => "read-role"
            ],
            [
                "title" => "ایجاد نقش",
                "permission" => "create-role"
            ],[
                "title" => "ویرایش نقش",
                "permission" => "edit-role"
            ],[
                "title" => "حذف نقش",
                "permission" => "delete-role"
            ],
            [
                "title" => "مشاهده کارمند",
                "permission" => "read-staff"
            ],
            [
                "title" => "ایجاد کارمند",
                "permission" => "create-staff"
            ],[
                "title" => "ویرایش کارمند",
                "permission" => "edit-staff"
            ],[
                "title" => "حذف کارمند",
                "permission" => "delete-staff"
            ],
            [
                "title" => "مشاهده سند",
                "permission" => "read-document"
            ],
            [
                "title" => "ایجاد سند",
                "permission" => "create-document"
            ],[
                "title" => "ویرایش سند",
                "permission" => "edit-document"
            ],[
                "title" => "حذف سند",
                "permission" => "delete-document"
            ],
            [
                "title" => "مشاهده دریافت و پرداخت",
                "permission" => "read-ledger"
            ],
            [
                "title" => "ایجاد دریافت و پرداخت",
                "permission" => "create-ledger"
            ],[
                "title" => "ویرایش دریافت و پرداخت",
                "permission" => "edit-ledger"
            ],[
                "title" => "حذف دریافت و پرداخت",
                "permission" => "delete-ledger"
            ],
            [
                "title" => "مشاهده حساب",
                "permission" => "read-account"
            ],
            [
                "title" => "ایجاد حساب",
                "permission" => "create-account"
            ],[
                "title" => "ویرایش حساب",
                "permission" => "edit-account"
            ],[
                "title" => "حذف حساب",
                "permission" => "delete-account"
            ],
            [
                "title" => "مشاهده گزارشات",
                "permission" => "read-reports"
            ],
            [
                "title" => "پشتیبان گیری",
                "permission" => "backup"
            ],
            [
                "title" => "بازیابی",
                "permission" => "restore"
            ]
        ]);

        $branch = Branch::query()->create([
            "name" => "شعبه شیراز",
            "code" => "44225",
            "count_staff" => 5,
            "address" => "خیابان گاز"
        ]);

        $branchRole = Role::query()->create([
            "title" => "مدیر شعبه 1",
            'branch_id' => 1
        ]);

        $branchRole->permissions()->attach(Permission::query()->where("permission", "not like","%-admin")->get());

        $adminRole = Role::query()->create([
            "title" => "مدیر کل"
        ]);

        $adminRole->permissions()->attach(Permission::query()->where("permission", "like","%-admin")->get());
    }
}
