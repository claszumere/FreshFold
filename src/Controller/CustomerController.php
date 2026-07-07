<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\CustomerInfo;
use App\Entity\User;
use App\Form\BookingType;
use App\Form\CustomerInfoType;
use App\Form\ChangePasswordType;
use App\Repository\BookingRepository;
use App\Repository\CustomerInfoRepository;
use App\Service\ActivityLogService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/customer')]
#[IsGranted('ROLE_CUSTOMER')]
class CustomerController extends AbstractController
{
    #[Route('', name: 'customer_dashboard')]
    public function dashboard(BookingRepository $bookingRepo): Response
    {
        $bookings = $bookingRepo->findByUser($this->getUser());

        $stats = [
            'total' => count($bookings),
            'pending' => count(array_filter($bookings, fn($b) => $b->getStatus() === 'pending')),
            'processing' => count(array_filter($bookings, fn($b) => $b->getStatus() === 'processing')),
            'completed' => count(array_filter($bookings, fn($b) => $b->getStatus() === 'completed')),
        ];

        return $this->render('customer/dashboard.html.twig', [
            'stats' => $stats,
            'recentBookings' => array_slice($bookings, 0, 5),
        ]);
    }

    #[Route('/bookings', name: 'customer_bookings')]
    public function bookings(BookingRepository $bookingRepo): Response
    {
        return $this->render('customer/bookings.html.twig', [
            'bookings' => $bookingRepo->findByUser($this->getUser()),
        ]);
    }

    #[Route('/book', name: 'customer_book')]
    public function book(Request $request, EntityManagerInterface $em, ActivityLogService $logService, CustomerInfoRepository $infoRepo): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $customerInfo = $infoRepo->findByUser($user);

        $booking = new Booking();
        $booking->setCustomerName($user->getName());
        
        if ($customerInfo && $customerInfo->getPhone()) {
            $booking->setCustomerPhone($customerInfo->getPhone());
        }

        $form = $this->createForm(BookingType::class, $booking, ['is_customer' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $booking->setCreatedBy($user);
            $booking->setStatus('pending');
            $em->persist($booking);
            $em->flush();

            $logService->log('CREATE', 'Booking: ' . $booking->getCustomerName() . ' (ID: ' . $booking->getId() . ')');
            $this->addFlash('success', 'Booking submitted successfully!');
            return $this->redirectToRoute('customer_bookings');
        }

        return $this->render('customer/book.html.twig', ['form' => $form]);
    }

    #[Route('/info', name: 'customer_info')]
    public function info(CustomerInfoRepository $infoRepo): Response
    {
        $customerInfo = $infoRepo->findByUser($this->getUser());

        return $this->render('customer/info.html.twig', [
            'info' => $customerInfo,
        ]);
    }

    #[Route('/info/edit', name: 'customer_info_edit')]
    public function editInfo(Request $request, EntityManagerInterface $em, CustomerInfoRepository $infoRepo): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $customerInfo = $infoRepo->findByUser($user);

        if (!$customerInfo) {
            $customerInfo = new CustomerInfo();
            $customerInfo->setUser($user);
        }

        $form = $this->createForm(CustomerInfoType::class, $customerInfo);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $customerInfo->setUpdatedAt(new \DateTimeImmutable());
            $em->persist($customerInfo);
            $em->flush();

            $this->addFlash('success', 'Information updated successfully!');
            return $this->redirectToRoute('customer_info');
        }

        return $this->render('customer/edit_info.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/change-password', name: 'customer_change_password')]
    public function changePassword(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {

        /** @var User $user */
        $user = $this->getUser();
        $form = $this->createForm(ChangePasswordType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $currentPassword = $form->get('currentPassword')->getData();

            if (!$hasher->isPasswordValid($user, $currentPassword)) {
                $this->addFlash('error', 'Current password is incorrect.');
                return $this->redirectToRoute('customer_change_password');
            }

            $newPassword = $form->get('newPassword')->getData();
            $user->setPassword($hasher->hashPassword($user, $newPassword));
            $em->flush();

            $this->addFlash('success', 'Password changed successfully.');
            return $this->redirectToRoute('customer_info');
        }

        return $this->render('customer/change_password.html.twig', ['form' => $form]);
    }
}

