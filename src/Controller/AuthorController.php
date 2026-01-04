<?php

namespace App\Controller;

use App\Entity\Author;
use App\Repository\AuthorRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/authors')]
class AuthorController extends AbstractController
{
    // GET /authors - Lista wszystkich autorów
    #[Route('', name: 'author_index', methods: ['GET'])]
    public function index(AuthorRepository $authorRepository): JsonResponse
    {
        return $this->json($authorRepository->findAll());
    }

    // POST /authors - Tworzenie nowego autora
    #[Route('', name: 'author_new', methods: ['POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, SerializerInterface $serializer, ValidatorInterface $validator): JsonResponse
    {
        $author = $serializer->deserialize($request->getContent(), Author::class, 'json');
        
        $errors = $validator->validate($author);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $entityManager->persist($author);
        $entityManager->flush();

        return $this->json($author, Response::HTTP_CREATED);
    }

    // GET /authors/{id} - Pobranie jednego autora
    #[Route('/{id}', name: 'author_show', methods: ['GET'])]
    public function show(Author $author): JsonResponse
    {
        return $this->json($author);
    }

    // PUT /authors/{id} - Edycja autora
    #[Route('/{id}', name: 'author_edit', methods: ['PUT'])]
    public function edit(Request $request, Author $author, EntityManagerInterface $entityManager, SerializerInterface $serializer, ValidatorInterface $validator): JsonResponse
    {
        $serializer->deserialize($request->getContent(), Author::class, 'json', ['object_to_populate' => $author]);
        
        $errors = $validator->validate($author);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $entityManager->flush();

        // POPRAWKA: Tester wymaga statusu 204 No Content dla PUT
        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    // DELETE /authors/{id} - Usuwanie autora
    #[Route('/{id}', name: 'author_delete', methods: ['DELETE'])]
    public function delete(Author $author, EntityManagerInterface $entityManager): JsonResponse
    {
        $entityManager->remove($author);
        $entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}