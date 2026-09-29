<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Equipment;
use App\Entity\User;
use App\Enum\UserRole;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $password = 'zaq1@WSX';

        $admin   = $this->makeUser('admin@example.com',    $password, UserRole::ADMIN,    null,    $manager);
        $manager1 = $this->makeUser('manager1@example.com', $password, UserRole::MANAGER,  null,    $manager);
        $manager2 = $this->makeUser('manager2@example.com', $password, UserRole::MANAGER,  null,    $manager);
        $this->makeUser('employee1@example.com', $password, UserRole::EMPLOYEE, $manager1, $manager);
        $this->makeUser('employee2@example.com', $password, UserRole::EMPLOYEE, $manager1, $manager);
        $this->makeUser('employee3@example.com', $password, UserRole::EMPLOYEE, $manager2, $manager);
        $this->makeUser('user1@example.com',     $password, UserRole::USER,     null,      $manager);
        $this->makeUser('user2@example.com',     $password, UserRole::USER,     null,      $manager);

        unset($admin);

        $construction = $this->makeCategory('Construction', $manager);
        $agricultural = $this->makeCategory('Agricultural', $manager);

        $manager->flush();

        $items = [
            // Construction
            ['Concrete Mixer 350L',   'Altrad',        '2021-06-15', 'SN-ALTR-001', true,  [$construction]],
            ['Tower Crane 10t',       'Liebherr',      '2020-03-22', 'SN-LIEB-001', true,  [$construction]],
            ['Hydraulic Excavator',   'Caterpillar',   '2022-09-10', 'SN-CTRP-001', true,  [$construction]],
            ['Plate Compactor',       'Wacker Neuson', '2021-11-05', 'SN-WCKR-001', true,  [$construction]],
            ['Angle Grinder 230mm',   'Bosch',         '2023-02-18', 'SN-BSCH-001', true,  [$construction]],
            ['Rotary Hammer SDS+',    'Makita',        '2022-07-30', 'SN-MKIT-001', true,  [$construction]],
            ['Scaffolding Set 50m²',  'Layher',        '2019-05-12', 'SN-LYHR-001', false, [$construction]],
            ['Laser Level 360°',      'Leica',         '2023-04-07', 'SN-LEIC-001', true,  [$construction]],
            ['Dump Truck 20t',        'Volvo',         '2020-08-19', 'SN-VLVO-001', true,  [$construction]],
            ['Air Compressor 500L',   'Atlas Copco',   '2021-10-25', 'SN-ATLC-001', true,  [$construction]],
            // Agricultural
            ['Tractor 120HP',         'John Deere',    '2022-04-14', 'SN-JDRE-001', true,  [$agricultural]],
            ['Combine Harvester',     'Claas',         '2021-08-03', 'SN-CLAS-001', true,  [$agricultural]],
            ['Seed Drill 6m',         'Horsch',        '2020-11-20', 'SN-HRSC-001', true,  [$agricultural]],
            ['Sprayer 3000L',         'Amazone',       '2023-03-09', 'SN-AMZN-001', true,  [$agricultural]],
            ['Round Baler',           'New Holland',   '2022-06-27', 'SN-NHOL-001', true,  [$agricultural]],
            ['Disc Harrow 4m',        'Lemken',        '2021-02-16', 'SN-LMKN-001', true,  [$agricultural]],
            ['Fertiliser Spreader',   'Kuhn',          '2020-09-01', 'SN-KUHN-001', false, [$agricultural]],
            ['Front Loader',          'Stoll',         '2022-12-11', 'SN-STLL-001', true,  [$agricultural]],
            ['Potato Harvester',      'Grimme',        '2019-07-23', 'SN-GRMM-001', false, [$agricultural]],
            ['Irrigation Pump 80m³',  'Grundfos',      '2023-01-30', 'SN-GNDF-001', true,  [$agricultural]],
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

    private function makeUser(string $email, string $password, UserRole $role, ?User $supervisor, ObjectManager $manager): User
    {
        $user = new User();
        $user->setEmail($email);
        $user->setRole($role);
        $user->setPassword($this->hasher->hashPassword($user, $password));
        if ($supervisor !== null) {
            $user->setSupervisor($supervisor);
        }
        $manager->persist($user);

        return $user;
    }

    private function makeCategory(string $name, ObjectManager $manager): Category
    {
        $category = new Category();
        $category->setName($name);
        $manager->persist($category);

        return $category;
    }
}
