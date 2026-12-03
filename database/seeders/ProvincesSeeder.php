<?php

namespace Database\Seeders;

use App\Models\Province;
use Illuminate\Database\Seeder;

class ProvincesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Province::query()->exists()) {
            return;
        }

        $provinces = [
            ['id' => 1, 'name' => 'آذربایجان شرقی', 'created_at' => '2023-07-04 01:12:08', 'updated_at' => null],
            ['id' => 2, 'name' => 'آذربایجان غربی', 'created_at' => '2023-06-11 03:55:22', 'updated_at' => null],
            ['id' => 3, 'name' => 'اردبیل', 'created_at' => '2023-07-07 18:54:22', 'updated_at' => null],
            ['id' => 4, 'name' => 'اصفهان', 'created_at' => '2023-07-07 20:04:03', 'updated_at' => null],
            ['id' => 5, 'name' => 'البرز', 'created_at' => '2023-06-16 11:34:39', 'updated_at' => null],
            ['id' => 6, 'name' => 'ایلام', 'created_at' => '2022-12-06 00:48:13', 'updated_at' => null],
            ['id' => 7, 'name' => 'بوشهر', 'created_at' => '2023-01-11 20:42:11', 'updated_at' => null],
            ['id' => 8, 'name' => 'تهران', 'created_at' => '2023-03-04 16:18:46', 'updated_at' => null],
            ['id' => 9, 'name' => 'چهارمحال و بختیاری', 'created_at' => '2023-04-20 14:21:20', 'updated_at' => null],
            ['id' => 10, 'name' => 'خراسان جنوبی', 'created_at' => '2022-12-31 08:10:08', 'updated_at' => null],
            ['id' => 11, 'name' => 'خراسان رضوی', 'created_at' => '2023-07-10 13:39:54', 'updated_at' => null],
            ['id' => 12, 'name' => 'خراسان شمالی', 'created_at' => '2022-11-28 04:41:05', 'updated_at' => null],
            ['id' => 13, 'name' => 'خوزستان', 'created_at' => '2022-10-06 22:48:31', 'updated_at' => null],
            ['id' => 14, 'name' => 'زنجان', 'created_at' => '2023-07-17 12:24:44', 'updated_at' => null],
            ['id' => 15, 'name' => 'سمنان', 'created_at' => '2022-11-10 11:04:20', 'updated_at' => null],
            ['id' => 16, 'name' => 'سیستان و بلوچستان', 'created_at' => '2022-11-02 12:33:29', 'updated_at' => null],
            ['id' => 17, 'name' => 'فارس', 'created_at' => '2023-02-21 15:03:45', 'updated_at' => null],
            ['id' => 18, 'name' => 'قزوین', 'created_at' => '2022-12-30 00:41:37', 'updated_at' => null],
            ['id' => 19, 'name' => 'قم', 'created_at' => '2023-05-20 10:23:57', 'updated_at' => null],
            ['id' => 20, 'name' => 'کردستان', 'created_at' => '2022-12-31 11:51:03', 'updated_at' => null],
            ['id' => 21, 'name' => 'کرمان', 'created_at' => '2023-02-12 19:00:56', 'updated_at' => null],
            ['id' => 22, 'name' => 'کرمانشاه', 'created_at' => '2023-01-26 21:42:03', 'updated_at' => null],
            ['id' => 23, 'name' => 'کهگیلویه و بویراحمد', 'created_at' => '2023-07-17 21:28:48', 'updated_at' => null],
            ['id' => 24, 'name' => 'گلستان', 'created_at' => '2023-01-13 01:46:54', 'updated_at' => null],
            ['id' => 25, 'name' => 'لرستان', 'created_at' => '2023-07-30 13:19:19', 'updated_at' => null],
            ['id' => 26, 'name' => 'گیلان', 'created_at' => '2023-01-07 11:47:49', 'updated_at' => null],
            ['id' => 27, 'name' => 'مازندران', 'created_at' => '2023-01-30 06:39:42', 'updated_at' => null],
            ['id' => 28, 'name' => 'مرکزی', 'created_at' => '2022-12-01 19:52:01', 'updated_at' => null],
            ['id' => 29, 'name' => 'هرمزگان', 'created_at' => '2022-12-20 03:06:26', 'updated_at' => null],
            ['id' => 30, 'name' => 'همدان', 'created_at' => '2023-03-29 05:59:29', 'updated_at' => null],
            ['id' => 31, 'name' => 'یزد', 'created_at' => '2022-10-18 21:35:29', 'updated_at' => null],
        ];

        Province::insert($provinces);
    }
}
