<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Form\BookingType;
use App\Repository\BookingRepository;
use App\Service\ActivityLogService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/bookings')]
#[IsGranted('ROLE_STAFF')]
class BookingController extends AbstractController
{
    #[Route('', name: 'booking_index')]
    public function index(Request $request, BookingRepository $bookingRepo): Response
    {
        $query = $request->query->get('q');

        if ($this->isGranted('ROLE_ADMIN')) {
            $bookings = $query ? $bookingRepo->search($query) : $bookingRepo->findAll();
        } else {
            $bookings = $bookingRepo->findByUser($this->getUser());
        }

        return $this->render('booking/index.html.twig', ['bookings' => $bookings]);
    }

    #[Route('/new', name: 'booking_new')]
    public function new(Request $request, EntityManagerInterface $em, ActivityLogService $logService): Response
    {
        $booking = new Booking();
        $form = $this->createForm(BookingType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $booking->setCreatedBy($this->getUser());
            $em->persist($booking);
            $em->flush();

            $logService->log('CREATE', 'Booking: ' . $booking->getCustomerName() . ' (ID: ' . $booking->getId() . ')');
            $this->addFlash('success', 'Booking created successfully.');
            return $this->redirectToRoute('booking_index');
        }

        return $this->render('booking/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}/edit', name: 'booking_edit')]
    public function edit(Booking $booking, Request $request, EntityManagerInterface $em, ActivityLogService $logService): Response
    {
        if (!$this->isGranted('ROLE_ADMIN') && $booking->getCreatedBy() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(BookingType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $logService->log('UPDATE', 'Booking: ' . $booking->getCustomerName() . ' (ID: ' . $booking->getId() . ')');
            $this->addFlash('success', 'Booking updated successfully.');
            return $this->redirectToRoute('booking_index');
        }

        return $this->render('booking/edit.html.twig', ['form' => $form, 'booking' => $booking]);
    }

    #[Route('/{id}/delete', name: 'booking_delete', methods: ['POST'])]
    public function delete(Booking $booking, Request $request, EntityManagerInterface $em, ActivityLogService $logService): Response
    {
        if (!$this->isGranted('ROLE_ADMIN') && $booking->getCreatedBy() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('delete' . $booking->getId(), $request->request->get('_token'))) {
            $logService->log('DELETE', 'Booking: ' . $booking->getCustomerName() . ' (ID: ' . $booking->getId() . ')');
            $em->remove($booking);
            $em->flush();
            $this->addFlash('success', 'Booking deleted successfully.');
        }

        return $this->redirectToRoute('booking_index');
    }
}