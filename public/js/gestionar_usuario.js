document.addEventListener('DOMContentLoaded', function() {
    const config = window.gestionUsuariosConfig || {};
    const form = document.getElementById('user-form');
    const formTitle = document.getElementById('form-title');
    const formDescription = document.getElementById('form-description');
    const submitButton = document.getElementById('submit-button');
    const cancelButton = document.getElementById('cancel-button');
    const methodField = document.getElementById('method-field');
    const passwordField = document.getElementById('password');
    const passwordConfirmField = document.getElementById('password_confirmation');
    const passwordHint = document.getElementById('password-hint');
    const buscarInput = document.getElementById('buscar');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const originalAction = form?.action || '';
    const updateUrl = config.updateUrl || '/gestion/update_usuarios';
    const buscarUrl = config.buscarUrl || '/gestion/buscar_usuarios';
    const destroyUrl = config.destroyUrl || '/gestion/destroy_usuarios';
    const currentUserId = config.currentUserId || null;

    function editUser(user) {
        if (!form) return;

        formTitle.innerText = 'Editar Usuario: ' + user.name;
        formDescription.innerText = 'Modifica los datos del usuario seleccionado.';
        submitButton.innerText = 'Actualizar Usuario';
        cancelButton.classList.remove('hidden');
        passwordHint.classList.remove('hidden');
        
        document.getElementById('name').value = user.name;
        document.getElementById('email').value = user.email;
        document.getElementById('rol').value = user.rol;
        
        form.action = `${updateUrl}/${user.id}`;
        methodField.innerHTML = '<input type="hidden" name="_method" value="PATCH">';
        
        passwordField.required = false;
        passwordConfirmField.required = false;

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    window.editUser = editUser;

    cancelButton.addEventListener('click', () => {
        resetForm();
    });

    function resetForm() {
        formTitle.innerText = 'Añadir Nuevo Usuario';
        formDescription.innerText = 'Completa la información para registrar un nuevo usuario en el sistema.';
        submitButton.innerText = 'Crear Usuario';
        cancelButton.classList.add('hidden');
        passwordHint.classList.add('hidden');
        
        form.reset();
        form.action = originalAction;
        methodField.innerHTML = '';
        passwordField.required = true;
        passwordConfirmField.required = true;
    }

    if (buscarInput) {
        let timeout = null;
        buscarInput.addEventListener('input', function() {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                const buscar = this.value;
                fetch(`${buscarUrl}?buscar=${encodeURIComponent(buscar)}`)
                    .then(response => response.json())
                    .then(usuarios => {
                        const tbody = document.getElementById('tabla-usuarios');
                        if (!tbody) return;

                        tbody.innerHTML = '';
                        usuarios.forEach(usuario => {
                            let rol = usuario.rol;
                            if (rol === 'admin') rol = 'Administrador';
                            else if (rol === 'jefe_tecnico') rol = 'Jefe Técnico';
                            else rol = 'Técnico';

                            const isCurrentUser = usuario.id == currentUserId;
                            let rolColor = '';
                            if (rol === 'Técnico') rolColor = 'bg-[#2F80FF]/10 text-[#2F80FF]';
                            else if (rol === 'Jefe Técnico') rolColor = 'bg-[#9333EA]/10 text-[#9333EA]';
                            else if (rol === 'Administrador') rolColor = 'bg-[#EF4444]/10 text-[#EF4444]';

                            const deleteButton = isCurrentUser ? '' : `
                                <form action="${destroyUrl}/${usuario.id}" method="POST" class="inline" onsubmit="return confirm('¿Estás seguro de que quieres eliminar este usuario?')">
                                    <input type="hidden" name="_token" value="${csrfToken}">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="text-[#EF4444] hover:text-[#DC2626] transition-colors" title="Eliminar">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                            `;

                            tbody.innerHTML += `
                                <tr class="hover:bg-[#F5F6F8] dark:hover:bg-gray-900/30 transition-colors group">
                                    <td class="px-6 py-6">
                                        <span class="text-[15px] font-[700] text-[#1E293B] dark:text-gray-200">${usuario.name}</span>
                                    </td>
                                    <td class="px-6 py-6">
                                        <span class="text-[14px] font-[500] text-[#64748B] dark:text-gray-400">${usuario.email}</span>
                                    </td>
                                    <td class="px-6 py-6">
                                        <span class="px-4 py-1.5 rounded-full text-[11px] font-[800] uppercase tracking-wider ${rolColor}">
                                            ${rol}
                                        </span>
                                    </td>
                                    <td class="px-6 py-6">
                                        <div class="flex gap-3">
                                            <button onclick='editUser(${JSON.stringify(usuario)})' class="text-[#2F80FF] hover:text-[#1E40AF] transition-colors" title="Editar">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                            </button>
                                            ${deleteButton}
                                        </div>
                                    </td>
                                </tr>
                            `;
                        });
                    });
            }, 300);
        });
    }
});