<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Usuarios</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">

                <div class="flex justify-between items-center mb-4">
                    <div>
                        <button id="create-user-btn" type="button"
                            class="bg-indigo-600 text-white px-3 py-1 rounded">Crear usuario</button>
                    </div>
                </div>

                <x-datatable :ajax="route('users.data')" :columns="$columns">
                    <div class="flex items-center gap-2">
                        <input id="users-search" name="q" placeholder="Buscar usuarios..."
                            class="border rounded px-2 py-1" />
                        <button type="button" id="users-search-btn"
                            class="bg-blue-600 text-white px-3 py-1 rounded">Buscar</button>
                    </div>
                </x-datatable>

                <x-modal name="user-form" :show="false" maxWidth="lg">
                    <form id="user-form" class="p-4">
                        <h3 class="text-lg font-medium mb-4" id="user-form-title">Crear usuario</h3>
                        <input type="hidden" id="user-edit-id" />
                        <div class="grid grid-cols-1 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Nombre</label>
                                <input type="text" name="name" id="user-name"
                                    class="mt-1 block w-full border rounded px-2 py-1" required />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Email</label>
                                <input type="email" name="email" id="user-email"
                                    class="mt-1 block w-full border rounded px-2 py-1" required />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Contraseña</label>
                                <div class="relative">
                                    <input type="password" name="password" id="user-password"
                                        class="mt-1 block w-full border rounded px-2 py-1 pr-10" />
                                    <button type="button" id="toggle-user-password" aria-label="Mostrar contraseña" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-none">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Confirmar contraseña</label>
                                <div class="relative">
                                    <input type="password" name="password_confirmation" id="user-password-confirmation"
                                        class="mt-1 block w-full border rounded px-2 py-1 pr-10" />
                                    <button type="button" id="toggle-user-password-confirmation" aria-label="Mostrar confirmar contraseña" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-none">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex justify-end gap-2">
                            <button type="button" class="bg-gray-300 px-3 py-1 rounded"
                                x-on:click="show = false">Cancelar</button>
                            <button type="button" id="save-user-btn"
                                class="bg-green-500 text-white px-3 py-1 rounded">Guardar</button>
                        </div>
                    </form>
                </x-modal>

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const input = document.getElementById('users-search');
            const btn = document.getElementById('users-search-btn');
            if (btn && input) {
                btn.addEventListener('click', function() {
                    input.dispatchEvent(new Event('change'));
                });
                input.addEventListener('keyup', function(e) {
                    if (e.key === 'Enter') {
                        input.dispatchEvent(new Event('change'));
                    }
                });
            }
        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // configure axios csrf token if available
            if (window.axios && document.querySelector('meta[name="csrf-token"]')) {
                window.axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector(
                    'meta[name="csrf-token"]').getAttribute('content');
            }

            // password visibility toggles (Font Awesome lineal icons)
            const togglePwd = document.getElementById('toggle-user-password');
            const togglePwdConf = document.getElementById('toggle-user-password-confirmation');
            const pwd = document.getElementById('user-password');
            const pwdConf = document.getElementById('user-password-confirmation');
            if (togglePwd && pwd) {
                togglePwd.addEventListener('click', function(){
                    const isVisible = pwd.type === 'text';
                    pwd.type = isVisible ? 'password' : 'text';
                    const icon = togglePwd.querySelector('i');
                    if (icon) {
                        icon.className = isVisible ? 'fa-regular fa-eye' : 'fa-regular fa-eye-slash';
                    }
                });
            }
            if (togglePwdConf && pwdConf) {
                togglePwdConf.addEventListener('click', function(){
                    const isVisible = pwdConf.type === 'text';
                    pwdConf.type = isVisible ? 'password' : 'text';
                    const icon = togglePwdConf.querySelector('i');
                    if (icon) {
                        icon.className = isVisible ? 'fa-regular fa-eye' : 'fa-regular fa-eye-slash';
                    }
                });
            }

            const openCreateBtn = document.getElementById('create-user-btn');
            const saveBtn = document.getElementById('save-user-btn');
            const form = document.getElementById('user-form');

            function clearForm() {
                document.getElementById('user-edit-id').value = '';
                document.getElementById('user-form-title').textContent = 'Crear usuario';
                document.getElementById('user-name').value = '';
                document.getElementById('user-email').value = '';
                document.getElementById('user-password').value = '';
                document.getElementById('user-password-confirmation').value = '';
            }

            openCreateBtn && openCreateBtn.addEventListener('click', function() {
                clearForm();
                window.dispatchEvent(new CustomEvent('open-modal', {
                    detail: 'user-form'
                }));
            });

            // delegate edit/delete buttons
            document.addEventListener('click', function(e) {
                if (e.target && e.target.matches('.edit-user')) {
                    const id = e.target.getAttribute('data-id');
                    if (!id) return;
                    // fetch user via edit() endpoint
                    window.axios.get('/users/' + id + '/edit').then(resp => {
                        const d = resp.data;
                        document.getElementById('user-name').value = d.name || '';
                        document.getElementById('user-email').value = d.email || '';
                        document.getElementById('user-password').value = '';
                        document.getElementById('user-password-confirmation').value = '';
                        document.getElementById('user-edit-id').value = id;
                        document.getElementById('user-form-title').textContent = 'Editar usuario';
                        window.dispatchEvent(new CustomEvent('open-modal', {
                            detail: 'user-form'
                        }));
                    }).catch(err => console.error(err));
                }
                // delete button
                if (e.target && e.target.matches('.delete-user')) {
                    const id = e.target.getAttribute('data-id');
                    if (!id) return;

                    const doDelete = function() {
                        window.axios.delete('/users/' + id).then(() => {
                            document.querySelectorAll('.datatable-component').forEach(function(
                                c) {
                                if (c.datatable && c.datatable.ajax) c.datatable.ajax
                                    .reload();
                            });
                        }).catch(err => {
                            console.error(err);
                            alert('Error al eliminar. Revisa la consola.');
                        });
                    };

                    if (window.Swal) {
                        Swal.fire({
                            title: '¿Eliminar usuario?',
                            text: 'Esta acción no se puede deshacer.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Sí, eliminar',
                            cancelButtonText: 'Cancelar'
                        }).then((result) => {
                            if (result.isConfirmed) doDelete();
                        });
                    } else {
                        if (confirm('¿Confirmas eliminar este usuario?')) doDelete();
                    }
                }
            });

            saveBtn && saveBtn.addEventListener('click', function() {
                const editId = document.getElementById('user-edit-id').value;
                const payload = {
                    name: document.getElementById('user-name').value,
                    email: document.getElementById('user-email').value,
                    password: document.getElementById('user-password').value,
                    password_confirmation: document.getElementById('user-password-confirmation').value,
                };

                const request = editId ? window.axios.patch('/users/' + editId, payload) : window.axios
                    .post('/users', payload);

                request.then(() => {
                    window.dispatchEvent(new CustomEvent('close-modal', {
                        detail: 'user-form'
                    }));
                    // reload datatable(s)
                    document.querySelectorAll('.datatable-component').forEach(function(c) {
                        if (c.datatable && c.datatable.ajax) c.datatable.ajax.reload();
                    });
                }).catch(err => {
                    console.error(err);
                    alert('Error al guardar. Revisa la consola.');
                });
            });

        });
    </script>
</x-app-layout>
