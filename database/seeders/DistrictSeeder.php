<?php

namespace Database\Seeders;

use App\Models\District;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
{
    private const CITY_COUNCILS = [
        'Lusaka',
        'Kitwe',
        'Chipata',
        'Livingstone',
        'Ndola',
    ];

    private const MUNICIPAL_COUNCILS = [
        'Choma',
        'Mazabuka',
        'Chongwe',
        'Kabwe',
        'Kasama',
        'Mongu',
        'Mansa',
        'Chinsali',
    ];

    public function run(): void
    {
        $provinces = [
            'Central' => ['Chibombo', 'Chisamba', 'Chitambo', 'Kabwe', 'Kapiri Mposhi', 'Luano', 'Mkushi', 'Mumbwa', 'Ngabwe', 'Serenje', 'Shibuyunji'],
            'Copperbelt' => ['Chililabombwe', 'Chingola', 'Kalulushi', 'Kitwe', 'Luanshya', 'Lufwanyama', 'Masaiti', 'Mpongwe', 'Mufulira', 'Ndola'],
            'Eastern' => ['Chadiza', 'Chasefu', 'Chipangali', 'Chipata', 'Kasenengwa', 'Katete', 'Lumezi', 'Lundazi', 'Lusangazi', 'Mambwe', 'Nyimba', 'Petauke', 'Sinda', 'Vubwi'],
            'Luapula' => ['Chembe', 'Chiengi', 'Chifunabuli', 'Chipili', 'Kawambwa', 'Lunga', 'Mansa', 'Milenge', 'Mwansabombwe', 'Mwense', 'Nchelenge', 'Samfya'],
            'Lusaka' => ['Chilanga', 'Chirundu', 'Chongwe', 'Kafue', 'Luangwa', 'Lusaka', 'Rufunsa'],
            'Muchinga' => ['Chama', 'Chinsali', 'Isoka', 'Kanchibiya', 'Lavushimanda', 'Mafinga', 'Mpika', 'Nakonde', 'Shiwangandu'],
            'Northern' => ['Chilubi', 'Kaputa', 'Kasama', 'Lunte', 'Lupososhi', 'Luwingu', 'Mbala', 'Mporokoso', 'Mpulungu', 'Mungwi', 'Nsama', 'Senga Hill'],
            'North-Western' => ['Chavuma', 'Ikelenge', 'Kabompo', 'Kalumbila', 'Kasempa', 'Manyinga', 'Mufumbwe', 'Mushindamo', 'Mwinilunga', 'Solwezi', 'Zambezi'],
            'Southern' => ['Chikankata', 'Choma', 'Gwembe', 'Itezhi-Tezhi', 'Kalomo', 'Kazungula', 'Livingstone', 'Mazabuka', 'Monze', 'Namwala', 'Pemba', 'Siavonga', 'Sinazongwe', 'Zimba'],
            'Western' => ['Kalabo', 'Kaoma', 'Limulunga', 'Luampa', 'Lukulu', 'Mitete', 'Mongu', 'Mulobezi', 'Mwandi', 'Nalolo', 'Nkeyema', 'Senanga', 'Sesheke', 'Shangombo', 'Sikongo', 'Sioma'],
        ];

        foreach ($provinces as $province => $districts) {
            foreach ($districts as $name) {
                $councilType = $this->councilType($name);

                District::updateOrCreate(
                    ['name' => $name, 'province' => $province],
                    [
                        'council_name' => "{$name} {$councilType}",
                        'council_type' => $councilType,
                        'is_active' => true,
                        'is_other' => false,
                    ]
                );
            }
        }

        District::updateOrCreate(
            ['name' => 'Other District', 'province' => null],
            [
                'council_name' => 'Other Council',
                'council_type' => 'Other Council',
                'is_active' => true,
                'is_other' => true,
            ]
        );
    }

    private function councilType(string $district): string
    {
        if (in_array($district, self::CITY_COUNCILS, true)) {
            return 'City Council';
        }

        if (in_array($district, self::MUNICIPAL_COUNCILS, true)) {
            return 'Municipal Council';
        }

        return 'Town Council';
    }
}
