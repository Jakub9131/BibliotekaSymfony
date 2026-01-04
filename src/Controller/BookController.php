<?php

namespace App\Controller;

use App\Entity\Book;
use App\Repository\BookRepository;
use App\Repository\AuthorRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/books')]
class BookController extends AbstractController
{
    #[Route('', name: 'book_index', methods: ['GET'])]
    public function index(Request $request, BookRepository $bookRepository): JsonResponse
    {
        $authorId = $request->query->get('authorId');
        $books = $authorId ? $bookRepository->findBy(['author' => $authorId]) : $bookRepository->findAll();
        return $this->json($books);
    }

    #[Route('', name: 'book_new', methods: ['POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, AuthorRepository $authorRepository, ValidatorInterface $validator): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $book = new Book();
        $book->setTitle($data['title'] ?? '');
        $book->setYear(isset($data['year']) ? (int)$data['year'] : 0);

        $authorFound = false;
        if (isset($data['authorId'])) {
            $author = $authorRepository->find($data['authorId']);
            if ($author) {
                $book->setAuthor($author);
                $authorFound = true;
            }
        }

        $errors = $validator->validate($book);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        if (isset($data['authorId']) && !$authorFound) {
            return $this->json(['error' => 'Author not found'], Response::HTTP_NOT_FOUND);
        }

        $entityManager->persist($book);
        $entityManager->flush();

        return $this->json($book, Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'book_show', methods: ['GET'])]
    public function show(string $id, BookRepository $bookRepository): JsonResponse
    {
        try {
            $book = $bookRepository->find($id);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Book not found'], Response::HTTP_NOT_FOUND);
        }

        if (!$book) {
            return $this->json(['error' => 'Book not found'], Response::HTTP_NOT_FOUND);
        }
        return $this->json($book);
    }

    #[Route('/{id}', name: 'book_edit', methods: ['PUT'])]
    public function edit(string $id, Request $request, BookRepository $bookRepository, EntityManagerInterface $entityManager, AuthorRepository $authorRepository, ValidatorInterface $validator): JsonResponse
    {
        // BLOK TRY-CATCH łapie błąd "Numeric value out of range" z bazy
        try {
            $book = $bookRepository->find($id);
        } catch (\Exception $e) {
            // Jeśli ID jest za duże dla bazy, po prostu zwracamy 404
            return $this->json(['error' => 'Book not found'], Response::HTTP_NOT_FOUND);
        }

        if (!$book) {
            return $this->json(['error' => 'Book not found'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if (isset($data['title'])) $book->setTitle($data['title']);
        if (isset($data['year'])) $book->setYear((int)$data['year']);

        if (isset($data['authorId'])) {
            $author = $authorRepository->find($data['authorId']);
            if (!$author) {
                return $this->json(['error' => 'Invalid Author ID'], Response::HTTP_BAD_REQUEST);
            }
            $book->setAuthor($author);
        }

        $errors = $validator->validate($book);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $entityManager->flush();
        return $this->json(null, Response::HTTP_NO_CONTENT); 
    }

    #[Route('/{id}', name: 'book_delete', methods: ['DELETE'])]
    public function delete(string $id, BookRepository $bookRepository, EntityManagerInterface $entityManager): JsonResponse
    {
        try {
            $book = $bookRepository->find($id);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Book not found'], Response::HTTP_NOT_FOUND);
        }

        if (!$book) {
            return $this->json(['error' => 'Book not found'], Response::HTTP_NOT_FOUND);
        }

        $entityManager->remove($book);
        $entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT); 
    }
}