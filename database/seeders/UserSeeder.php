<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        for ($i = 3; $i < 1203; $i++) {
            DB::table('responses')->insert([
                'user_id' => $i,
                'quiz_id' => 1,
                'responses' => '{}',
                'evaluations' => '{}',
                'extra_infos' => '{"name": "h"}'
            ]);
            sleep(.1);
        }
    }
}
