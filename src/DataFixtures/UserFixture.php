<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class UserFixture extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();

        $admin = new User();
        $admin->setEmail('admin@example.org');
        $admin->setFullName($faker->name());
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword(password_hash('admin', PASSWORD_DEFAULT));
        $manager->persist($admin);

        $user = new User();
        $user->setEmail('user@example.org');
        $user->setFullName($faker->name());
        $user->setRoles(['ROLE_USER']);
        $user->setPassword(password_hash('user', PASSWORD_DEFAULT));
        $manager->persist($user);


        $manager->flush();
    }
}
