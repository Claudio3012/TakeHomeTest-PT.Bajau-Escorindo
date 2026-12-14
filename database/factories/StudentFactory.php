<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class StudentFactory extends Factory
{
    public function definition(): array
    {
        $jk = fake()->randomElement(['L', 'P']);

        return [
            'nisn' => '00'.fake()->unique()->numerify('########'),
            'nama' => fake('id_ID')->name($jk === 'L' ? 'male' : 'female'),
            'kelas' => fake()->randomElement(['X', 'XI', 'XII']).'-'.fake()->numberBetween(1, 8),
            'jenis_kelamin' => $jk,
            'tanggal_lahir' => fake()->dateTimeBetween('-18 years', '-15 years')->format('Y-m-d'),
            'alamat' => fake('id_ID')->streetAddress().', '.fake()->randomElement(['Kelapa Dua', 'Curug', 'Pagedangan', 'Cikupa', 'Legok', 'Bojong Nangka']).', Kab. Tangerang',
            'no_hp' => '08'.fake()->numerify('##########'),
        ];
    }
}
