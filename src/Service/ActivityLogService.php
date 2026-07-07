<?php

namespace App\Service;

use App\Entity\ActivityLog;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;

class ActivityLogService
{
    public function __construct(
        private EntityManagerInterface $em,
        private Security $security
    ) {}

    public function log(string $action, ?string $targetData = null, ?User $user = null): void
    {
        if (!$user) {
            /** @var User|null $user */
            $user = $this->security->getUser();
        }

        if (!$user) {
            return;
        }

        $log = new ActivityLog();
        $log->setUserId($user->getId());
        $log->setUsername($user->getEmail());
        $log->setRole(in_array('ROLE_ADMIN', $user->getRoles()) ? 'ROLE_ADMIN' : 'ROLE_STAFF');
        $log->setAction($action);
        $log->setTargetData($targetData);

        $this->em->persist($log);
        $this->em->flush();
    }
}