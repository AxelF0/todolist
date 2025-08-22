<?php

namespace Src\Models;

use PDO;
use PDOException;

class Todo
{
    private $conn;
    private $table_name = "todos";

    // Propiedades del modelo
    public $id;
    public $title;
    public $description;
    public $is_done;
    public $created_at;
    public $updated_at;

    /**
     * Constructor
     * @param PDO $db Conexión a la base de datos
     */
    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * Obtener todas las tareas
     * @return array
     */
    public function getAll()
    {
        try {
            $query = "SELECT * FROM " . $this->table_name . " ORDER BY created_at DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return [
                'success' => true,
                'data' => $stmt->fetchAll()
            ];
        } catch(PDOException $e) {
            return [
                'success' => false,
                'message' => 'Error al obtener las tareas: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener una tarea por ID
     * @param int $id
     * @return array
     */
    public function getById($id)
    {
        try {
            $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            
            $todo = $stmt->fetch();
            
            if ($todo) {
                return [
                    'success' => true,
                    'data' => $todo
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Tarea no encontrada'
                ];
            }
        } catch(PDOException $e) {
            return [
                'success' => false,
                'message' => 'Error al obtener la tarea: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Crear una nueva tarea
     * @return array
     */
    public function create()
    {
        try {
            $query = "INSERT INTO " . $this->table_name . " 
                      (title, description, is_done) 
                      VALUES (:title, :description, :is_done)";
            
            $stmt = $this->conn->prepare($query);
            
            // Limpiar datos
            $this->title = htmlspecialchars(strip_tags($this->title));
            $this->description = htmlspecialchars(strip_tags($this->description));
            $this->is_done = $this->is_done ? 1 : 0;
            
            // Vincular valores
            $stmt->bindParam(':title', $this->title);
            $stmt->bindParam(':description', $this->description);
            $stmt->bindParam(':is_done', $this->is_done, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $this->id = $this->conn->lastInsertId();
                return [
                    'success' => true,
                    'message' => 'Tarea creada exitosamente',
                    'id' => $this->id
                ];
            }
            
            return [
                'success' => false,
                'message' => 'No se pudo crear la tarea'
            ];
            
        } catch(PDOException $e) {
            return [
                'success' => false,
                'message' => 'Error al crear la tarea: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Actualizar una tarea existente
     * @return array
     */
    public function update()
    {
        try {
            $query = "UPDATE " . $this->table_name . " 
                      SET title = :title, 
                          description = :description, 
                          is_done = :is_done 
                      WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            
            // Limpiar datos
            $this->title = htmlspecialchars(strip_tags($this->title));
            $this->description = htmlspecialchars(strip_tags($this->description));
            $this->is_done = $this->is_done ? 1 : 0;
            $this->id = (int)$this->id;
            
            // Vincular valores
            $stmt->bindParam(':title', $this->title);
            $stmt->bindParam(':description', $this->description);
            $stmt->bindParam(':is_done', $this->is_done, PDO::PARAM_INT);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Tarea actualizada exitosamente'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'No se pudo actualizar la tarea'
            ];
            
        } catch(PDOException $e) {
            return [
                'success' => false,
                'message' => 'Error al actualizar la tarea: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Eliminar una tarea
     * @param int $id
     * @return array
     */
    public function delete($id)
    {
        try {
            $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                if ($stmt->rowCount() > 0) {
                    return [
                        'success' => true,
                        'message' => 'Tarea eliminada exitosamente'
                    ];
                } else {
                    return [
                        'success' => false,
                        'message' => 'Tarea no encontrada'
                    ];
                }
            }
            
            return [
                'success' => false,
                'message' => 'No se pudo eliminar la tarea'
            ];
            
        } catch(PDOException $e) {
            return [
                'success' => false,
                'message' => 'Error al eliminar la tarea: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Cambiar el estado de completado de una tarea
     * @param int $id
     * @return array
     */
    public function toggleComplete($id)
    {
        try {
            $query = "UPDATE " . $this->table_name . " 
                      SET is_done = NOT is_done 
                      WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Estado de la tarea actualizado'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'No se pudo actualizar el estado'
            ];
            
        } catch(PDOException $e) {
            return [
                'success' => false,
                'message' => 'Error al actualizar el estado: ' . $e->getMessage()
            ];
        }
    }
}