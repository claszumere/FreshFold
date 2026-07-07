<?php

namespace App\Controller;

use App\Repository\BookingRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/staff')]
#[IsGranted('ROLE_STAFF')]
class StaffController extends AbstractController
{
    #[Route('', name: 'staff_dashboard')]
    public function dashboard(BookingRepository $bookingRepo): Response
    {
        $user = $this->getUser();
        $bookings = $bookingRepo->findByUser($user);

        $stats = [
            'total' => count($bookings),
            'pending' => count(array_filter($bookings, fn($b) => $b->getStatus() === 'pending')),
            'processing' => count(array_filter($bookings, fn($b) => $b->getStatus() === 'processing')),
            'completed' => count(array_filter($bookings, fn($b) => $b->getStatus() === 'completed')),
        ];

        return $this->render('staff/dashboard.html.twig', [
            'stats' => $stats,
            'recentBookings' => array_slice($bookings, 0, 5),
        ]);
    }
}