<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $hasher
    ) {}

    public function load(ObjectManager $manager): void
    {
        // Create Admin
        $admin = new User();
        $admin->setName('Administrator');
        $admin->setEmail('admin@freshfold.com');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, 'admin123'));
        $admin->setStatus('active');
        $manager->persist($admin);

        // Create Staff
        $staff = new User();
        $staff->setName('Staff User');
        $staff->setEmail('staff@freshfold.com');
        $staff->setRoles(['ROLE_STAFF']);
        $staff->setPassword($this->hasher->hashPassword($staff, 'staff123'));
        $staff->setStatus('active');
        $manager->persist($staff);

        // Create Customer
        $customer = new User();
        $customer->setName('John Customer');
        $customer->setEmail('customer@freshfold.com');
        $customer->setRoles(['ROLE_CUSTOMER']);
        $customer->setPassword($this->hasher->hashPassword($customer, 'customer123'));
        $customer->setStatus('active');
        $manager->persist($customer);

        $manager->flush();
    }
}