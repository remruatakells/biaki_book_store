<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Academic', 'Biography', 'Children', 'History', 'Mizo Culture', 'Novel', 'Poetry', 'Self Development'] as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}
