<?php

namespace Database\Seeders;

use App\Enums\Category;
use App\Enums\Condition;
use App\Enums\District;
use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed demo donors and donations. Every account uses the password "password".
     */
    public function run(): void
    {
        // These accounts share a known password, so they must never exist on a real site.
        if (app()->isProduction()) {
            $this->command?->error('The demo data is not seeded in production. Use app:make-admin for a moderator.');

            return;
        }

        $maria = User::factory()->create([
            'name' => 'Maria Santos',
            'email' => 'maria@example.com',
            'phone' => '912 345 678',
        ]);

        User::factory()->create([
            'name' => 'Moderação',
            'email' => 'admin@example.com',
            'is_admin' => true,
        ]);

        $joao = User::factory()->create([
            'name' => 'João Pereira',
            'email' => 'joao@example.com',
            'phone' => '961 112 233',
        ]);

        $items = [
            [$maria, 'Cama de solteiro com gavetas', 'Estrutura em pinho, em bom estado. Tem duas gavetas por baixo. O colchão não está incluído.', Category::Furniture, Condition::LikeNew, District::Lisboa, 'Benfica', ItemStatus::Available, 'bed.jpg', 2],
            [$joao, 'Roupa de inverno, tamanhos M e L', 'Saco com casacos e camisolas de adulto, lavados e prontos a usar.', Category::Clothing, Condition::Used, District::Coimbra, 'Coimbra', ItemStatus::Available, 'clothes.jpg', 5],
            [$maria, 'Frigorífico combinado', 'Funciona bem. Só sai porque mudámos de cozinha. Levantamento no local.', Category::Appliances, Condition::Used, District::Porto, 'Matosinhos', ItemStatus::Reserved, 'fridge.jpg', 26],
            [$joao, 'Coleção de livros infantis', 'Cerca de vinte livros ilustrados, para crianças dos 4 aos 8 anos.', Category::Books, Condition::LikeNew, District::Braga, 'Guimarães', ItemStatus::Available, null, 50],
            [$maria, 'Sofá de dois lugares', 'Tecido cinzento com algum uso, estrutura sólida.', Category::Furniture, Condition::Used, District::Setubal, 'Almada', ItemStatus::Available, null, 74],
            [$joao, 'Bicicleta de criança, roda 20', 'Travões revistos. Precisa de câmaras de ar novas.', Category::Sports, Condition::Used, District::Faro, 'Loulé', ItemStatus::Available, null, 98],
        ];

        foreach ($items as [$owner, $title, $description, $category, $condition, $district, $locality, $status, $photo, $hoursAgo]) {
            $item = Item::factory()->for($owner)->create([
                'title' => $title,
                'description' => $description,
                'category' => $category,
                'condition' => $condition,
                'district' => $district,
                'locality' => $locality,
                'status' => $status,
                'created_at' => now()->subHours($hoursAgo),
            ]);

            if ($photo !== null) {
                $path = Storage::disk('public')->putFileAs(
                    $item->photoDirectory(),
                    new File(database_path('seeders/photos/'.$photo)),
                    $photo,
                );

                $item->photos()->create(['path' => $path, 'position' => 1]);
            }
        }
    }
}
