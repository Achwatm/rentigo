<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Equipment;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $electronics  = $this->makeCategory('Electronics', $manager);
        $audiovisual  = $this->makeCategory('Audio-Visual', $manager);
        $furniture    = $this->makeCategory('Furniture', $manager);

        $manager->flush();

        $items = [
            ['Laptop Pro 15', 'Dell',    '2022-03-10', 'SN-DELL-001', true,  [$electronics]],
            ['Laptop Air',    'Apple',   '2023-07-01', 'SN-APPL-001', true,  [$electronics]],
            ['Projector HD',  'Epson',   '2021-11-15', 'SN-EPSN-001', true,  [$audiovisual]],
            ['HDMI Splitter', 'Generic', '2020-05-20', 'SN-GNRC-001', true,  [$audiovisual, $electronics]],
            ['Webcam 4K',     'Logitech','2023-01-22', 'SN-LOGI-001', true,  [$electronics, $audiovisual]],
            ['Standing Desk', 'IKEA',    '2022-08-05', 'SN-IKEA-001', true,  [$furniture]],
            ['Office Chair',  'Herman',  '2021-04-17', 'SN-HRMN-001', true,  [$furniture]],
            ['Monitor 27"',   'Samsung', '2023-02-28', 'SN-SMSN-001', true,  [$electronics]],
            ['Whiteboard',    'EXPO',    '2019-09-09', 'SN-EXPO-001', false, [$furniture]],
            ['Microphone',    'Rode',    '2022-12-01', 'SN-RODE-001', true,  [$audiovisual]],
        ];

        foreach ($items as [$name, $producer, $date, $serial, $active, $categories]) {
            $equipment = new Equipment();
            $equipment->setName($name);
            $equipment->setProducer($producer);
            $equipment->setProductionDate(new \DateTimeImmutable($date));
            $equipment->setSerialNumber($serial);
            $equipment->setActive($active);
            foreach ($categories as $category) {
                $equipment->addCategory($category);
            }
            $manager->persist($equipment);
        }

        $manager->flush();
    }

    private function makeCategory(string $name, ObjectManager $manager): Category
    {
        $category = new Category();
        $category->setName($name);
        $manager->persist($category);

        return $category;
    }
}
