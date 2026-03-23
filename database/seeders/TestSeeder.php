<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\Section;
use App\Models\Table;
use Illuminate\Database\Seeder;

class TestSeeder extends Seeder
{
    public function run(): void
    {
        $section = Section::create(['name' => 'Adentro']);
        $locA = Location::create(['code' => 'A', 'section_id' => $section->id]);
        $locB = Location::create(['code' => 'B', 'section_id' => $section->id]);

        Table::create(['number' => '1', 'capacity' => 2, 'location_id' => $locA->id]);
        Table::create(['number' => '2', 'capacity' => 2, 'location_id' => $locA->id]);
        Table::create(['number' => '3', 'capacity' => 4, 'location_id' => $locA->id]);
    }
}
