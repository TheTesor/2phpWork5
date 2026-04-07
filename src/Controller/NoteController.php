<?php

namespace App\Controller;

use App\Entity\Note;
use App\Repository\NoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/notes')]
final class NoteController extends AbstractController
{
    #[Route('', name: 'note_list', methods: ['GET'])]
    #[OA\Get(
        path: '/api/notes',
        summary: 'Получить список заметок',
        parameters: [
            new OA\Parameter(name: 'search', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'sort', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['createdAt'])),
            new OA\Parameter(name: 'order', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'])),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Список заметок',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(
                        properties: [
                            new OA\Property(property: 'id', type: 'integer', example: 1),
                            new OA\Property(property: 'title', type: 'string', example: 'План на день'),
                            new OA\Property(property: 'content', type: 'string', example: 'Купить молоко'),
                            new OA\Property(property: 'createdAt', type: 'string', format: 'date-time'),
                        ]
                    )
                )
            ),
        ]
    )]
    public function list(Request $request, NoteRepository $repository): JsonResponse
    {
        $notes = $repository->findByFilters(
            $request->query->get('search'),
            $request->query->get('sort'),
            $request->query->get('order')
        );

        $data = array_map([$this, 'noteToArray'], $notes);

        return $this->json($data, Response::HTTP_OK);
    }

    #[Route('/{id}', name: 'note_get', methods: ['GET'])]
    #[OA\Get(
        path: '/api/notes/{id}',
        summary: 'Получить одну заметку',
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Заметка найдена',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'integer'),
                        new OA\Property(property: 'title', type: 'string'),
                        new OA\Property(property: 'content', type: 'string'),
                        new OA\Property(property: 'createdAt', type: 'string', format: 'date-time'),
                    ]
                )
            ),
            new OA\Response(response: 404, description: 'Заметка не найдена'),
        ]
    )]
    public function getById(?Note $note): JsonResponse
    {
        if ($note === null) {
            return $this->json(['error' => 'Note not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($this->noteToArray($note), Response::HTTP_OK);
    }

    #[Route('', name: 'note_create', methods: ['POST'])]
    #[OA\Post(
        path: '/api/notes',
        summary: 'Создать заметку',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title', 'content'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', example: 'Идея'),
                    new OA\Property(property: 'content', type: 'string', example: 'Запустить pet-проект'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Заметка создана',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'integer'),
                        new OA\Property(property: 'title', type: 'string'),
                        new OA\Property(property: 'content', type: 'string'),
                        new OA\Property(property: 'createdAt', type: 'string', format: 'date-time'),
                    ]
                )
            ),
            new OA\Response(response: 400, description: 'Ошибка валидации или JSON'),
        ]
    )]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator
    ): JsonResponse {
        $payload = $this->parseJson($request);
        if ($payload === null) {
            return $this->json(['error' => 'Invalid JSON body'], Response::HTTP_BAD_REQUEST);
        }

        if (!array_key_exists('title', $payload) || !array_key_exists('content', $payload)) {
            return $this->json(['error' => 'Fields "title" and "content" are required'], Response::HTTP_BAD_REQUEST);
        }

        if (!is_string($payload['title']) || !is_string($payload['content'])) {
            return $this->json(['error' => 'Fields "title" and "content" must be strings'], Response::HTTP_BAD_REQUEST);
        }

        $note = new Note();
        $note->setTitle(trim($payload['title']));
        $note->setContent($payload['content']);

        $errors = $validator->validate($note);
        if (count($errors) > 0) {
            return $this->json(['errors' => [(string) $errors[0]->getMessage()]], Response::HTTP_BAD_REQUEST);
        }

        $entityManager->persist($note);
        $entityManager->flush();

        return $this->json($this->noteToArray($note), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'note_update', methods: ['PUT'])]
    #[OA\Put(
        path: '/api/notes/{id}',
        summary: 'Обновить заметку',
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title', 'content'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', example: 'Обновленный заголовок'),
                    new OA\Property(property: 'content', type: 'string', example: 'Обновленный текст'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Заметка обновлена'),
            new OA\Response(response: 400, description: 'Ошибка валидации или JSON'),
            new OA\Response(response: 404, description: 'Заметка не найдена'),
        ]
    )]
    public function update(
        Request $request,
        ?Note $note,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator
    ): JsonResponse {
        if ($note === null) {
            return $this->json(['error' => 'Note not found'], Response::HTTP_NOT_FOUND);
        }

        $payload = $this->parseJson($request);
        if ($payload === null) {
            return $this->json(['error' => 'Invalid JSON body'], Response::HTTP_BAD_REQUEST);
        }

        if (!array_key_exists('title', $payload) || !array_key_exists('content', $payload)) {
            return $this->json(['error' => 'Fields "title" and "content" are required'], Response::HTTP_BAD_REQUEST);
        }

        if (!is_string($payload['title']) || !is_string($payload['content'])) {
            return $this->json(['error' => 'Fields "title" and "content" must be strings'], Response::HTTP_BAD_REQUEST);
        }

        $note->setTitle(trim($payload['title']));
        $note->setContent($payload['content']);

        $errors = $validator->validate($note);
        if (count($errors) > 0) {
            return $this->json(['errors' => [(string) $errors[0]->getMessage()]], Response::HTTP_BAD_REQUEST);
        }

        $entityManager->flush();

        return $this->json($this->noteToArray($note), Response::HTTP_OK);
    }

    #[Route('/{id}', name: 'note_delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: '/api/notes/{id}',
        summary: 'Удалить заметку',
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Заметка удалена'),
            new OA\Response(response: 404, description: 'Заметка не найдена'),
        ]
    )]
    public function delete(?Note $note, EntityManagerInterface $entityManager): JsonResponse
    {
        if ($note === null) {
            return $this->json(['error' => 'Note not found'], Response::HTTP_NOT_FOUND);
        }

        $entityManager->remove($note);
        $entityManager->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function noteToArray(Note $note): array
    {
        return [
            'id' => $note->getId(),
            'title' => $note->getTitle(),
            'content' => $note->getContent(),
            'createdAt' => $note->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ];
    }

    private function parseJson(Request $request): ?array
    {
        if ($request->getContent() === '') {
            return null;
        }

        try {
            $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return is_array($data) ? $data : null;
    }
}
