<?php

namespace Database\Seeders;

use App\Models\Bank;
use App\Models\BankBranch;
use Illuminate\Database\Seeder;

class BankSeeder extends Seeder
{
    private const BOZ_SOURCE =
        'https://www.boz.zm/Registered_Banks_January_2026.pdf';

    private const ZANACO_SOURCE =
        'https://www.zanaco.co.zm/about-us/swift-and-sort-codes/';

    public function run(): void
    {
        $banks = [
            ['AB BANK ZAMBIA LIMITED', 'AB Bank'],
            ['ABSA BANK ZAMBIA PLC', 'Absa'],
            ['ACCESS BANK ZAMBIA LIMITED', 'Access'],
            ['BANK OF CHINA (ZAMBIA) LIMITED', 'Bank of China'],
            ['CITIBANK ZAMBIA LIMITED', 'Citibank'],
            ['ECOBANK ZAMBIA LIMITED', 'Ecobank'],
            ['FIRST ALLIANCE BANK LIMITED', 'First Alliance'],
            ['FIRST CAPITAL BANK ZAMBIA LIMITED', 'First Capital'],
            ['FIRST NATIONAL BANK ZAMBIA LIMITED', 'FNB'],
            ['INDO-ZAMBIA BANK LIMITED', 'Indo-Zambia'],
            ['STANBIC BANK ZAMBIA LIMITED', 'Stanbic'],
            ['STANDARD CHARTERED BANK PLC', 'Standard Chartered'],
            ['UNITED BANK FOR AFRICA ZAMBIA LIMITED', 'UBA'],
            ['ZAMBIA INDUSTRIAL COMMERCIAL BANK PLC', 'ZICB'],
            ['ZAMBIA NATIONAL COMMERCIAL BANK PLC', 'Zanaco'],
        ];

        foreach ($banks as [$name, $shortName]) {
            $bank = Bank::updateOrCreate(
                ['name' => $name],
                ['short_name' => $shortName, 'is_active' => true]
            );

            BankBranch::updateOrCreate(
                ['bank_id' => $bank->id, 'name' => 'Other / Unlisted Branch'],
                [
                    'sort_code' => null,
                    'is_other' => true,
                    'is_verified' => false,
                    'source_url' => self::BOZ_SOURCE,
                    'is_active' => true,
                ]
            );
        }

        $zanaco = Bank::where('short_name', 'Zanaco')->firstOrFail();

        foreach ($this->zanacoBranches() as [$name, $area, $branch]) {
            BankBranch::updateOrCreate(
                ['bank_id' => $zanaco->id, 'name' => $name],
                [
                    'sort_code' => sprintf('01%02d%02d', $area, $branch),
                    'is_other' => false,
                    'is_verified' => true,
                    'source_url' => self::ZANACO_SOURCE,
                    'is_active' => true,
                ]
            );
        }
    }

    private function zanacoBranches(): array
    {
        return [
            ['Head Office', 0, 1],
            ['International Banking', 0, 2],
            ['Lusaka Business Centre', 0, 3],
            ['Kawambwa', 21, 4],
            ['Petauke', 43, 5],
            ['Mfuwe', 26, 6],
            ['Human Resources', 0, 7],
            ['Chisamba', 45, 8],
            ['Mkushi', 23, 9],
            ['Head Office Processing Centre', 0, 16],
            ['Kitwe Clearing Centre', 2, 17],
            ['Treasury', 0, 18],
            ['Cairo Business Centre', 0, 40],
            ['Lusaka North End', 0, 41],
            ['Ndola Business Centre', 1, 42],
            ['Mufulira', 5, 43],
            ['Livingstone', 10, 44],
            ['Kitwe Obote', 2, 45],
            ['Kabwe', 9, 46],
            ['Mazabuka', 36, 47],
            ['Mansa', 19, 48],
            ['Chingola', 3, 49],
            ['Government Business Centre', 0, 50],
            ['Mongu', 31, 51],
            ['Lusaka Centre', 0, 52],
            ['Lusaka Kwacha', 0, 53],
            ['Ndola West', 1, 54],
            ['Debt Recovery', 0, 55],
            ['Kitwe Industrial', 2, 56],
            ['Monze', 37, 57],
            ['Kafue', 34, 58],
            ['Choma', 12, 59],
            ['Chipata', 11, 60],
            ['Kapiri Mposhi', 24, 61],
            ['Kasama', 8, 62],
            ['Luanshya', 7, 63],
            ['Ndola Industrial', 1, 64],
            ['Mpika', 18, 65],
            ['Lusaka Premium House', 0, 66],
            ['Lusaka Civic Centre', 0, 67],
            ['Solwezi', 28, 68],
            ['Siavonga', 38, 69],
            ['Maamba', 40, 70],
            ['Lundazi', 25, 71],
            ['Namwala', 33, 72],
            ['Twin Palms Mall', 0, 73],
            ['Lusaka City Market', 0, 74],
            ['Northmead', 0, 75],
            ['Manda Hill', 0, 78],
            ['Itezhi-Tezhi', 47, 79],
            ['Senanga', 51, 81],
            ['Chirundu', 35, 82],
            ['Xapit', 0, 83],
            ['Government Complex', 0, 84],
            ['Woodlands', 0, 85],
            ['Acacia Park Branch', 0, 86],
            ['Virtual Branch', 0, 93],
            ['Nakonde', 15, 96],
            ['Mukuba Branch', 2, 98],
            ['Waterfalls', 0, 99],
            ['Chinsali Branch', 17, 7],
        ];
    }
}
