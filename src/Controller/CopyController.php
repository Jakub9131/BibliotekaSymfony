<?php

namespace App\Controller;

use App\Entity\Copy;
use App\Repository\BookRepository;
use App\Repository\CopyRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/copies')]
class CopyController extends AbstractController
{
    // GET /copies - Lista wszystkich egzemplarzy
    #[Route('/', name: 'copy_index', methods: ['GET'])]
    public function index(CopyRepository $copyRepository): JsonResponse
    {
        return $this->json($copyRepository->findAll());
    }

    // POST /copies - Dodawanie egzemplarza do książki (wymaga bookId)
    #[Route('/', name: 'copy_new', methods: ['POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, BookRepository $bookRepository, ValidatorInterface $validator): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        $copy = new Copy();
        $copy->setStatus($data['status'] ?? null);

        // Znajdź książkę po ID
        $bookId = $data['bookId'] ?? 0;
        $book = $bookRepository->find($bookId);

        if (!$book) {
            return $this->json(['error' => 'Book not found'], Response::HTTP_NOT_FOUND);
        }

        $copy->setBook($book);

        // Walidacja
        $errors = $validator->validate($copy);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $entityManager->persist($copy);
        $entityManager->flush();

        return $this->json($copy, Response::HTTP_CREATED);
    }

    // DELETE /copies/{id} - Usuwanie egzemplarza
    #[Route('/{id}', name: 'copy_delete', methods: ['DELETE'])]
    public function delete(Copy $copy, EntityManagerInterface $entityManager): JsonResponse
    {
        $entityManager->remove($copy);
        $entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}