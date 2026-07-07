<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserType;
use App\Repository\ActivityLogRepository;
use App\Repository\BookingRepository;
use App\Repository\UserRepository;
use App\Service\ActivityLogService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    #[Route('', name: 'admin_dashboard')]
    public function dashboard(UserRepository $userRepo, BookingRepository $bookingRepo, ActivityLogRepository $logRepo): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'totalUsers' => $userRepo->count([]),
            'totalAdmin' => $userRepo->countByRole('ROLE_ADMIN'),
            'totalStaff' => $userRepo->countByRole('ROLE_STAFF'),
            'totalBookings' => $bookingRepo->countAll(),
            'recentLogs' => $logRepo->findRecent(10),
        ]);
    }

    #[Route('/users', name: 'admin_users')]
    public function users(UserRepository $userRepo): Response
    {
        return $this->render('admin/users/index.html.twig', [
            'users' => $userRepo->findAllStaffAndAdmin(),
        ]);
    }

    #[Route('/users/new', name: 'admin_users_new')]
    public function newUser(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher, ActivityLogService $logService): Response
    {
        $user = new User();
        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setPassword($hasher->hashPassword($user, $form->get('plainPassword')->getData()));
            $em->persist($user);
            $em->flush();

            $logService->log('CREATE', 'User: ' . $user->getEmail() . ' (ID: ' . $user->getId() . ')');
            $this->addFlash('success', 'User created successfully.');
            return $this->redirectToRoute('admin_users');
        }

        return $this->render('admin/users/new.html.twig', ['form' => $form]);
    }

    #[Route('/users/{id}/edit', name: 'admin_users_edit')]
    public function editUser(User $user, Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher, ActivityLogService $logService): Response
    {
        $form = $this->createForm(UserType::class, $user, ['include_password' => true, 'password_required' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();
            if ($plainPassword) {
                $user->setPassword($hasher->hashPassword($user, $plainPassword));
            }
            $em->flush();

            $logService->log('UPDATE', 'User: ' . $user->getEmail() . ' (ID: ' . $user->getId() . ')');
            $this->addFlash('success', 'User updated successfully.');
            return $this->redirectToRoute('admin_users');
        }

        return $this->render('admin/users/edit.html.twig', ['form' => $form, 'user' => $user]);
    }

    #[Route('/users/{id}/delete', name: 'admin_users_delete', methods: ['POST'])]
    public function deleteUser(User $user, Request $request, EntityManagerInterface $em, ActivityLogService $logService): Response
    {
        if ($this->isCsrfTokenValid('delete' . $user->getId(), $request->request->get('_token'))) {
            $logService->log('DELETE', 'User: ' . $user->getEmail() . ' (ID: ' . $user->getId() . ')');
            $em->remove($user);
            $em->flush();
            $this->addFlash('success', 'User deleted successfully.');
        }
        return $this->redirectToRoute('admin_users');
    }

    #[Route('/logs', name: 'admin_logs')]
    public function logs(Request $request, ActivityLogRepository $logRepo): Response
    {
        $logs = $logRepo->filterLogs(
            $request->query->get('user'),
            $request->query->get('action'),
            $request->query->get('date')
        );

        return $this->render('admin/logs/index.html.twig', ['logs' => $logs]);
    }
}