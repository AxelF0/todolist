<?php

use Slim\Factory\AppFactory;
use Selective\BasePath\BasePathMiddleware;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Src\Controllers\TodoController;

// Configurar el manejo de errores
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Cargar el autoloader de Composer
require __DIR__ . '/../vendor/autoload.php';

// Crear la aplicación Slim
$app = AppFactory::create();

// Agregar middleware para manejar la ruta base
$app->add(new BasePathMiddleware($app));

// IMPORTANTE: Agregar middleware para parsear el body JSON y form-urlencoded
$app->addBodyParsingMiddleware();

// Middleware para manejar errores JSON
$app->addErrorMiddleware(true, true, true);

// Middleware para CORS (Cross-Origin Resource Sharing)
$app->add(function ($request, $handler) {
    $response = $handler->handle($request);
    return $response
        ->withHeader('Access-Control-Allow-Origin', '*')
        ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
        ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, PATCH, OPTIONS');
});

// Manejar solicitudes OPTIONS para CORS preflight
$app->options('/{routes:.+}', function ($request, $response, $args) {
    return $response;
});

// ===========================================
// RUTAS DE LA API
// ===========================================

// Instanciar el controlador
$todoController = new TodoController();

// Ruta raíz - Información de la API
$app->get('/', function (Request $request, Response $response, $args) {
    $apiInfo = [
        'name' => 'Todo List API',
        'version' => '1.0.0',
        'endpoints' => [
            'GET /' => 'Información de la API',
            'GET /todos' => 'Obtener todas las tareas',
            'GET /todos/{id}' => 'Obtener una tarea específica',
            'POST /todos' => 'Crear una nueva tarea',
            'PUT /todos/{id}' => 'Actualizar una tarea',
            'DELETE /todos/{id}' => 'Eliminar una tarea',
            'PATCH /todos/{id}/toggle' => 'Cambiar estado de completado',
            'POST /todos/action' => 'Endpoint especial (action: create/update)'
        ]
    ];
    
    $response->getBody()->write(json_encode($apiInfo, JSON_PRETTY_PRINT));
    return $response->withHeader('Content-Type', 'application/json');
});

// ===========================================
// RUTAS CRUD PARA TODOS
// ===========================================

// GET - Obtener todas las tareas
$app->get('/todos', [$todoController, 'getAll']);

// GET - Obtener una tarea específica
$app->get('/todos/{id}', [$todoController, 'getOne']);

// POST - Crear una nueva tarea
$app->post('/todos', [$todoController, 'create']);

// PUT - Actualizar una tarea
$app->put('/todos/{id}', [$todoController, 'update']);

// DELETE - Eliminar una tarea
$app->delete('/todos/{id}', [$todoController, 'delete']);

// PATCH - Cambiar estado de completado
$app->patch('/todos/{id}/toggle', [$todoController, 'toggleComplete']);

// ===========================================
// RUTA ESPECIAL PARA LA PRUEBA TÉCNICA
// ===========================================

// POST /todos/action con action parameter para manejar múltiples acciones
$app->post('/todos/action', function (Request $request, Response $response) use ($todoController) {
    $contentType = $request->getHeaderLine('Content-Type');
    
    // Obtener los datos del body (funciona con JSON y form-urlencoded)
    $data = $request->getParsedBody();
    
    // Si no hay datos parseados, intentar obtenerlos como JSON
    if (empty($data)) {
        $body = (string) $request->getBody();
        $data = json_decode($body, true);
    }
    
    $action = $data['action'] ?? null;
    
    switch($action) {
        case 'create':
            // Crear un nuevo request con los datos para el controlador
            $newRequest = $request->withParsedBody($data);
            return $todoController->create($newRequest, $response, []);
            
        case 'update':
            if (empty($data['id'])) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'message' => 'ID requerido para actualizar'
                ]));
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(400);
            }
            $newRequest = $request->withParsedBody($data);
            return $todoController->update($newRequest, $response, ['id' => $data['id']]);
            
        default:
            $response->getBody()->write(json_encode([
                'success' => false,
                'message' => 'Acción no válida. Use: create o update'
            ]));
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(400);
    }
});

// Ejecutar la aplicación
$app->run();