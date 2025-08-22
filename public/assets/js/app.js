// assets/js/app.js

class TodoApp {
    constructor() {
        this.apiUrl = this.getApiUrl();
        this.tasks = [];
        this.createModal = null;
        this.editModal = null;
        this.currentEditId = null;
        this.init();
    }

    getApiUrl() {
        const currentPath = window.location.pathname;
        const basePath = currentPath.substring(0, currentPath.lastIndexOf('/'));
        return window.location.origin + basePath;
    }

    init() {
        this.setupModals();
        this.setupEventListeners();
        this.setupAlertify();
        this.loadTasks();
        console.log('Todo App iniciado. API URL:', this.apiUrl);
    }

    setupModals() {
        // Inicializar modales de Bootstrap
        this.createModal = new bootstrap.Modal(document.getElementById('createTaskModal'));
        this.editModal = new bootstrap.Modal(document.getElementById('editTaskModal'));
    }

    setupAlertify() {
        alertify.set('notifier', 'position', 'top-right');
        alertify.set('notifier', 'delay', 3);
    }

    setupEventListeners() {
        // Limpiar formulario cuando se cierra el modal de crear
        document.getElementById('createTaskModal').addEventListener('hidden.bs.modal', () => {
            this.resetCreateForm();
        });

        // Limpiar formulario cuando se cierra el modal de editar
        document.getElementById('editTaskModal').addEventListener('hidden.bs.modal', () => {
            this.resetEditForm();
        });

        // Validación en tiempo real para crear
        const createTitle = document.getElementById('createTitle');
        const createDescription = document.getElementById('createDescription');
        
        createTitle.addEventListener('input', (e) => {
            this.validateField(e.target, 255, 'El título es obligatorio');
        });
        
        createDescription.addEventListener('input', (e) => {
            this.validateField(e.target, 1000);
        });

        // Validación en tiempo real para editar
        const editTitle = document.getElementById('editTitle');
        const editDescription = document.getElementById('editDescription');
        
        editTitle.addEventListener('input', (e) => {
            this.validateField(e.target, 255, 'El título es obligatorio');
        });
        
        editDescription.addEventListener('input', (e) => {
            this.validateField(e.target, 1000);
        });

        // Enviar con Ctrl+Enter
        document.addEventListener('keydown', (e) => {
            if (e.ctrlKey && e.key === 'Enter') {
                const createModalElement = document.getElementById('createTaskModal');
                const editModalElement = document.getElementById('editTaskModal');
                
                if (createModalElement.classList.contains('show')) {
                    this.handleCreateSubmit();
                } else if (editModalElement.classList.contains('show')) {
                    this.handleEditSubmit();
                }
            }
        });
    }

    validateField(field, maxLength, requiredMessage = null) {
        const value = field.value.trim();
        
        // Limpiar errores previos
        field.classList.remove('is-invalid');
        const errorDiv = field.parentNode.querySelector('.invalid-feedback');
        if (errorDiv) errorDiv.remove();

        // Validar campo requerido
        if (requiredMessage && value.length === 0) {
            this.showFieldError(field, requiredMessage);
            return false;
        }

        // Validar longitud máxima
        if (value.length > maxLength) {
            this.showFieldError(field, `Máximo ${maxLength} caracteres`);
            return false;
        }

        return true;
    }

    showFieldError(field, message) {
        field.classList.add('is-invalid');
        const errorDiv = document.createElement('div');
        errorDiv.className = 'invalid-feedback';
        errorDiv.textContent = message;
        field.parentNode.appendChild(errorDiv);
    }

    showLoading() {
        document.getElementById('loadingState').style.display = 'block';
        document.getElementById('tasksContainer').style.display = 'none';
    }

    hideLoading() {
        document.getElementById('loadingState').style.display = 'none';
        document.getElementById('tasksContainer').style.display = 'block';
    }

    async loadTasks() {
        this.showLoading();
        
        try {
            const response = await fetch(`${this.apiUrl}/todos`);
            const result = await response.json();
            
            if (result.success && result.data) {
                this.tasks = result.data;
                this.renderTasks();
                this.updateStats();
            } else {
                throw new Error(result.message || 'Error al cargar las tareas');
            }
        } catch (error) {
            console.error('Error:', error);
            alertify.error('Error al cargar las tareas: ' + error.message);
            this.renderEmptyState();
        } finally {
            this.hideLoading();
        }
    }

    renderTasks() {
        const container = document.getElementById('tasksContainer');
        
        if (this.tasks.length === 0) {
            this.renderEmptyState();
            return;
        }

        container.innerHTML = this.tasks.map(task => this.createTaskHTML(task)).join('');
    }

    createTaskHTML(task) {
        const isCompleted = parseInt(task.is_done) === 1;
        const statusClass = isCompleted ? 'todo-completed' : '';
        const statusBadge = isCompleted ? 
            '<span class="status-badge status-completed">Completada</span>' : 
            '<span class="status-badge status-pending">Pendiente</span>';

        const createdDate = new Date(task.created_at).toLocaleDateString('es-ES', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });

        return `
            <div class="todo-item ${statusClass}" data-id="${task.id}">
                <div class="todo-header">
                    <div class="d-flex justify-content-between align-items-start">
                        <h6 class="todo-title">${this.escapeHtml(task.title)}</h6>
                        ${statusBadge}
                    </div>
                </div>
                
                ${task.description ? `
                <div class="todo-body">
                    <p class="todo-description">${this.escapeHtml(task.description)}</p>
                </div>
                ` : ''}
                
                <div class="todo-actions">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="todo-meta">
                            <i class="bi bi-calendar3 me-1"></i>
                            ${createdDate}
                        </small>
                        <div class="btn-group btn-group-sm" role="group">
                            <button class="btn btn-action ${isCompleted ? 'btn-pending' : 'btn-complete'}" 
                                    onclick="todoApp.toggleTask(${task.id})" 
                                    title="${isCompleted ? 'Marcar como pendiente' : 'Marcar como completada'}">
                                <i class="bi ${isCompleted ? 'bi-arrow-counterclockwise' : 'bi-check-lg'}"></i>
                            </button>
                            <button class="btn btn-action btn-edit" 
                                    onclick="todoApp.openEditModal(${task.id})" 
                                    title="Editar tarea">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-action btn-delete" 
                                    onclick="todoApp.deleteTask(${task.id})" 
                                    title="Eliminar tarea">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    renderEmptyState() {
        const container = document.getElementById('tasksContainer');
        container.innerHTML = `
            <div id="emptyState" class="empty-state">
                <i class="bi bi-clipboard-x"></i>
                <h5>No hay tareas</h5>
                <p class="text-muted">¡Crea tu primera tarea para empezar!</p>
                <button class="btn btn-gradient" onclick="todoApp.openCreateModal()">
                    <i class="bi bi-plus-lg me-2"></i>
                    Crear Primera Tarea
                </button>
            </div>
        `;
    }

    updateStats() {
        const total = this.tasks.length;
        const completed = this.tasks.filter(task => parseInt(task.is_done) === 1).length;
        const pending = total - completed;

        document.getElementById('totalTasks').textContent = total;
        document.getElementById('completedTasks').textContent = completed;
        document.getElementById('pendingTasks').textContent = pending;
    }

    openCreateModal() {
        this.resetCreateForm();
        this.createModal.show();
        setTimeout(() => {
            document.getElementById('createTitle').focus();
        }, 300);
    }

    resetCreateForm() {
        const form = document.getElementById('createTaskForm');
        form.reset();
        form.querySelectorAll('.is-invalid').forEach(field => {
            field.classList.remove('is-invalid');
        });
        form.querySelectorAll('.invalid-feedback').forEach(error => {
            error.remove();
        });
    }

    async handleCreateSubmit() {
        const form = document.getElementById('createTaskForm');
        const formData = new FormData(form);
        
        const taskData = {
            title: formData.get('title').trim(),
            description: formData.get('description').trim(),
            is_done: document.getElementById('createCompleted').checked ? 1 : 0
        };

        if (!taskData.title) {
            this.showFieldError(document.getElementById('createTitle'), 'El título es obligatorio');
            return;
        }

        this.setModalButtonsEnabled('create', false);

        try {
            const response = await fetch(`${this.apiUrl}/todos`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(taskData)
            });

            const result = await response.json();

            if (result.success) {
                alertify.success('¡Tarea creada exitosamente!');
                this.createModal.hide();
                await this.loadTasks();
            } else {
                throw new Error(result.message || 'Error al crear la tarea');
            }
        } catch (error) {
            console.error('Error:', error);
            alertify.error('Error al crear la tarea: ' + error.message);
        } finally {
            this.setModalButtonsEnabled('create', true);
        }
    }

    async openEditModal(id) {
        this.currentEditId = id;
        this.resetEditForm();
        this.showEditLoading(true);
        this.editModal.show();

        try {
            const response = await fetch(`${this.apiUrl}/todos/${id}`);
            const result = await response.json();

            if (result.success && result.data) {
                this.populateEditForm(result.data);
                this.showEditLoading(false);
                setTimeout(() => {
                    document.getElementById('editTitle').focus();
                }, 300);
            } else {
                throw new Error(result.message || 'Error al cargar la tarea');
            }
        } catch (error) {
            console.error('Error:', error);
            alertify.error('Error al cargar la tarea: ' + error.message);
            this.editModal.hide();
        }
    }

    showEditLoading(show) {
        document.getElementById('editLoadingState').style.display = show ? 'block' : 'none';
        document.getElementById('editTaskForm').style.display = show ? 'none' : 'block';
        document.getElementById('editSubmitBtn').disabled = show;
    }

    populateEditForm(task) {
        document.getElementById('editTaskId').value = task.id;
        document.getElementById('editTitle').value = task.title || '';
        document.getElementById('editDescription').value = task.description || '';
        document.getElementById('editCompleted').checked = parseInt(task.is_done) === 1;

        if (task.created_at) {
            const createdDate = new Date(task.created_at).toLocaleDateString('es-ES', {
                day: 'numeric',
                month: 'long',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            document.getElementById('editCreatedDate').textContent = createdDate;
        }

        if (task.updated_at) {
            const updatedDate = new Date(task.updated_at).toLocaleDateString('es-ES', {
                day: 'numeric',
                month: 'long',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            document.getElementById('editUpdatedDate').textContent = updatedDate;
        }
    }

    resetEditForm() {
        const form = document.getElementById('editTaskForm');
        form.reset();
        this.currentEditId = null;
        form.querySelectorAll('.is-invalid').forEach(field => {
            field.classList.remove('is-invalid');
        });
        form.querySelectorAll('.invalid-feedback').forEach(error => {
            error.remove();
        });
    }

    async handleEditSubmit() {
        if (!this.currentEditId) return;

        const form = document.getElementById('editTaskForm');
        const formData = new FormData(form);
        
        const taskData = {
            title: formData.get('title').trim(),
            description: formData.get('description').trim(),
            is_done: document.getElementById('editCompleted').checked ? 1 : 0
        };

        if (!taskData.title) {
            this.showFieldError(document.getElementById('editTitle'), 'El título es obligatorio');
            return;
        }

        this.setModalButtonsEnabled('edit', false);

        try {
            const response = await fetch(`${this.apiUrl}/todos/${this.currentEditId}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(taskData)
            });

            const result = await response.json();

            if (result.success) {
                alertify.success('¡Tarea actualizada exitosamente!');
                this.editModal.hide();
                await this.loadTasks();
            } else {
                throw new Error(result.message || 'Error al actualizar la tarea');
            }
        } catch (error) {
            console.error('Error:', error);
            alertify.error('Error al actualizar la tarea: ' + error.message);
        } finally {
            this.setModalButtonsEnabled('edit', true);
        }
    }

    async toggleTask(id) {
        try {
            const response = await fetch(`${this.apiUrl}/todos/${id}/toggle`, {
                method: 'PATCH'
            });
            
            const result = await response.json();
            
            if (result.success) {
                alertify.success('Estado actualizado');
                await this.loadTasks();
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Error:', error);
            alertify.error('Error al cambiar el estado: ' + error.message);
        }
    }

    async deleteTask(id) {
        alertify.confirm('Confirmar eliminación', 
            '¿Estás seguro de que quieres eliminar esta tarea?',
            async () => {
                try {
                    const response = await fetch(`${this.apiUrl}/todos/${id}`, {
                        method: 'DELETE'
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        alertify.success('Tarea eliminada exitosamente');
                        await this.loadTasks();
                    } else {
                        throw new Error(result.message);
                    }
                } catch (error) {
                    console.error('Error:', error);
                    alertify.error('Error al eliminar: ' + error.message);
                }
            },
            () => {
                alertify.message('Eliminación cancelada');
            }
        );
    }

    setModalButtonsEnabled(modal, enabled) {
        if (modal === 'create') {
            const btns = document.querySelectorAll('#createTaskModal button');
            btns.forEach(btn => btn.disabled = !enabled);
            
            const submitBtn = document.querySelector('#createTaskModal .btn-gradient');
            if (submitBtn) {
                submitBtn.innerHTML = enabled ? 
                    '<i class="bi bi-check-lg me-1"></i>Crear Tarea' : 
                    '<i class="bi bi-hourglass-split me-1"></i>Creando...';
            }
        } else if (modal === 'edit') {
            const btns = document.querySelectorAll('#editTaskModal button');
            btns.forEach(btn => btn.disabled = !enabled);
            
            const submitBtn = document.getElementById('editSubmitBtn');
            if (submitBtn) {
                submitBtn.innerHTML = enabled ? 
                    '<i class="bi bi-check-lg me-1"></i>Actualizar Tarea' : 
                    '<i class="bi bi-hourglass-split me-1"></i>Actualizando...';
            }
        }
    }

    escapeHtml(unsafe) {
        return unsafe
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
}

document.addEventListener('DOMContentLoaded', function() {
    window.todoApp = new TodoApp();
});