<?php

namespace Database\Seeders;

use App\Infrastructure\Persistence\Models\Station;
use Illuminate\Database\Seeder;

class StationSeeder extends Seeder
{
    /**
     * @var list<array{code: string, name: string}>
     */
    private const STATIONS = [
        ['code' => 'S1', 'name' => 'Central Station'],
        ['code' => 'S2', 'name' => 'North Station'],
        ['code' => 'S3', 'name' => 'South Station'],
        ['code' => 'S4', 'name' => 'East Station'],
        ['code' => 'S5', 'name' => 'West Station'],
    ];

    public function run(): void
    {
        foreach (self::STATIONS as $station) {
            Station::query()->updateOrCreate(
                ['code' => $station['code']],
                ['name' => $station['name']],
            );
        }
    }
}
