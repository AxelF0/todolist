<?php

namespace Src\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Src\Config\Database;
use Src\Models\Todo;

class TodoController
{
    private $db;
    private $todoModel;

    /**
     * Constructor
     */
    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->todoModel = new Todo($this->db);
    }

    /**
     * Obtener todas las tareas
     * GET /todos
     */
    public function getAll(Request $request, Response $response, $args)
    {
        $result = $this->todoModel->getAll();
        
        $response->getBody()->write(json_encode($result));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($result['success'] ? 200 : 500);
    }

    /**
     * Obtener una tarea específica
     * GET /todos/{id}
     */
    public function getOne(Request $request, Response $response, $args)
    {
        $id = $args['id'] ?? null;
        
        if (!$id) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'message' => 'ID no proporcionado'
            ]));
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(400);
        }
        
        $result = $this->todoModel->getById($id);
        
        $response->getBody()->write(json_encode($result));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($result['success'] ? 200 : 404);
    }

    /**
     * Crear una nueva tarea
     * POST /todos
     */
    public function create(Request $request, Response $response, $args)
    {
        $data = $request->getParsedBody();
        
        // Validación básica
        if (empty($data['title'])) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'message' => 'El título es obligatorio'
            ]));
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(400);
        }
        
        // Asignar valores al modelo
        $this->todoModel->title = $data['title'];
        $this->todoModel->description = $data['description'] ?? '';
        $this->todoModel->is_done = $data['is_done'] ?? false;
        
        // Crear la tarea
        $result = $this->todoModel->create();
        
        // Si se creó exitosamente, devolver la tarea completa
        if ($result['success']) {
            $todoData = $this->todoModel->getById($result['id']);
            $result['data'] = $todoData['data'] ?? null;
        }
        
        $response->getBody()->write(json_encode($result));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($result['success'] ? 201 : 500);
    }

    /**
     * Actualizar una tarea existente
     * PUT /todos/{id}
     */
    public function update(Request $request, Response $response, $args)
    {
        $id = $args['id'] ?? null;
        $data = $request->getParsedBody();
        
        // Validación
        if (!$id) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'message' => 'ID no proporcionado'
            ]));
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(400);
        }
        
        if (empty($data['title'])) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'message' => 'El título es obligatorio'
            ]));
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(400);
        }
        
        // Verificar si existe la tarea
        $exists = $this->todoModel->getById($id);
        if (!$exists['success']) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'message' => 'Tarea no encontrada'
            ]));
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(404);
        }
        
        // Asignar valores al modelo
        $this->todoModel->id = $id;
        $this->todoModel->title = $data['title'];
        $this->todoModel->description = $data['description'] ?? '';
        $this->todoModel->is_done = $data['is_done'] ?? false;
        
        // Actualizar la tarea
        $result = $this->todoModel->update();
        
        // Si se actualizó exitosamente, devolver la tarea actualizada
        if ($result['success']) {
            $todoData = $this->todoModel->getById($id);
            $result['data'] = $todoData['data'] ?? null;
        }
        
        $response->getBody()->write(json_encode($result));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($result['success'] ? 200 : 500);
    }

    /**
     * Eliminar una tarea
     * DELETE /todos/{id}
     */
    public function delete(Request $request, Response $response, $args)
    {
        $id = $args['id'] ?? null;
        
        if (!$id) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'message' => 'ID no proporcionado'
            ]));
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(400);
        }
        
        $result = $this->todoModel->delete($id);
        
        $response->getBody()->write(json_encode($result));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($result['success'] ? 200 : 404);
    }

    /**
     * Cambiar el estado de una tarea (completada/pendiente)
     * PATCH /todos/{id}/toggle
     */
    public function toggleComplete(Request $request, Response $response, $args)
    {
        $id = $args['id'] ?? null;
        
        if (!$id) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'message' => 'ID no proporcionado'
            ]));
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(400);
        }
        
        $result = $this->todoModel->toggleComplete($id);
        
        // Si se actualizó exitosamente, devolver la tarea actualizada
        if ($result['success']) {
            $todoData = $this->todoModel->getById($id);
            $result['data'] = $todoData['data'] ?? null;
        }
        
        $response->getBody()->write(json_encode($result));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($result['success'] ? 200 : 404);
    }
}