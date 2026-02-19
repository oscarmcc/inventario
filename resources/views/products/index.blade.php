<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Productos</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">

                <div class="flex justify-between items-center mb-4">
                    <div>
                        <button id="create-product-btn" type="button" class="bg-green-600 text-white px-3 py-1 rounded">Crear producto</button>
                    </div>
                </div>

                <x-datatable :ajax="route('products.data')" :columns="$columns">
                    <div class="flex items-center gap-2">
                        <input name="q" id="dt-search" placeholder="Buscar productos..." class="border rounded px-2 py-1" />
                        <button type="button" id="dt-search-btn" class="bg-blue-600 text-white px-3 py-1 rounded">Buscar</button>
                    </div>
                </x-datatable>

                <x-modal name="product-form" :show="false" maxWidth="lg">
                    <form id="product-form" class="p-4">
                        <h3 class="text-lg font-medium mb-4" id="product-form-title">Crear producto</h3>
                        <div class="grid grid-cols-1 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Nombre</label>
                                <input type="text" name="name" id="prod-name" class="mt-1 block w-full border rounded px-2 py-1" required />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Descripción</label>
                                <textarea name="description" id="prod-description" class="mt-1 block w-full border rounded px-2 py-1"></textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Precio</label>
                                <input type="number" step="0.01" name="price" id="prod-price" class="mt-1 block w-full border rounded px-2 py-1" required />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Stock</label>
                                <input type="number" name="stock_quantity" id="prod-stock" class="mt-1 block w-full border rounded px-2 py-1" />
                            </div>
                        </div>

                        <div class="mt-4 flex justify-end gap-2">
                            <button type="button" class="bg-gray-300 px-3 py-1 rounded" x-on:click="show = false">Cancelar</button>
                            <button type="button" id="save-product-btn" class="bg-blue-600 text-white px-3 py-1 rounded">Guardar</button>
                        </div>
                    </form>
                </x-modal>

                <x-modal name="stock-form" :show="false" maxWidth="md">
                    <form id="stock-form" class="p-4">
                        <h3 class="text-lg font-medium mb-4" id="stock-form-title">Ajustar stock</h3>
                        <div class="grid grid-cols-1 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Tipo</label>
                                <select id="stock-type" class="mt-1 block w-full border rounded px-2 py-1">
                                    <option value="in">Añadir</option>
                                    <option value="out">Quitar</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Cantidad</label>
                                <input type="number" min="1" id="stock-quantity-input" class="mt-1 block w-full border rounded px-2 py-1" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Stock actual</label>
                                <input type="number" id="stock-current" class="mt-1 block w-full border rounded px-2 py-1 bg-gray-100" disabled />
                            </div>
                        </div>

                        <div class="mt-4 flex justify-end gap-2">
                            <button type="button" class="bg-gray-300 px-3 py-1 rounded" x-on:click="show = false">Cancelar</button>
                            <button type="button" id="save-stock-btn" class="bg-indigo-600 text-white px-3 py-1 rounded">Guardar</button>
                        </div>
                    </form>
                </x-modal>

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function(){
            const input = document.getElementById('dt-search');
            const btn = document.getElementById('dt-search-btn');
            if(btn && input){
                btn.addEventListener('click', function(){
                    input.dispatchEvent(new Event('change'));
                });
                input.addEventListener('keyup', function(e){ if(e.key === 'Enter'){ input.dispatchEvent(new Event('change')); } });
            }
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function(){
            // configure axios csrf token if available
            if (window.axios && document.querySelector('meta[name="csrf-token"]')) {
                window.axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            }

            const openCreateBtn = document.getElementById('create-product-btn');
            const saveBtn = document.getElementById('save-product-btn');
            const form = document.getElementById('product-form');

            function clearForm(){
                form.removeAttribute('data-edit-id');
                document.getElementById('product-form-title').textContent = 'Crear producto';
                document.getElementById('prod-name').value = '';
                document.getElementById('prod-description').value = '';
                document.getElementById('prod-price').value = '';
                const stockInput = document.getElementById('prod-stock');
                stockInput.value = '';
                stockInput.disabled = false;
            }

            openCreateBtn && openCreateBtn.addEventListener('click', function(){
                clearForm();
                window.dispatchEvent(new CustomEvent('open-modal', { detail: 'product-form' }));
            });

            // delegate edit button
            document.addEventListener('click', function(e){
                if (e.target && e.target.matches('.edit-product')){
                    const id = e.target.getAttribute('data-id');
                    if (!id) return;
                    // fetch product via edit() endpoint
                    window.axios.get('/products/' + id + '/edit').then(resp => {
                        const d = resp.data;
                        document.getElementById('prod-name').value = d.name || '';
                        document.getElementById('prod-description').value = d.description || '';
                        document.getElementById('prod-price').value = d.price || '';
                        const stockInput = document.getElementById('prod-stock');
                        stockInput.value = d.stock_quantity || 0;
                        // disable stock when editing
                        stockInput.disabled = true;
                        form.setAttribute('data-edit-id', id);
                        document.getElementById('product-form-title').textContent = 'Editar producto';
                        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'product-form' }));
                    }).catch(err => console.error(err));
                }
                // stock button
                if (e.target && e.target.matches('.stock-product')){
                    const id = e.target.getAttribute('data-id');
                    if (!id) return;
                    // fetch current product stock via edit endpoint
                    window.axios.get('/products/' + id + '/edit').then(resp => {
                        const d = resp.data;
                        document.getElementById('stock-current').value = d.stock_quantity || 0;
                        document.getElementById('stock-quantity-input').value = '';
                        document.getElementById('stock-type').value = 'in';
                        const formStock = document.getElementById('stock-form');
                        formStock.setAttribute('data-product-id', id);
                        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'stock-form' }));
                    }).catch(err => console.error(err));
                }
                // delete button
                if (e.target && e.target.matches('.delete-product')){
                    const id = e.target.getAttribute('data-id');
                    if (!id) return;

                    const doDelete = function(){
                        window.axios.delete('/products/' + id).then(() => {
                            document.querySelectorAll('.datatable-component').forEach(function(c){
                                if (c.datatable && c.datatable.ajax) c.datatable.ajax.reload();
                            });
                        }).catch(err => {
                            console.error(err);
                            alert('Error al eliminar. Revisa la consola.');
                        });
                    };

                    if (window.Swal) {
                        Swal.fire({
                            title: '¿Eliminar producto?',
                            text: 'Esta acción no se puede deshacer.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Sí, eliminar',
                            cancelButtonText: 'Cancelar'
                        }).then((result) => {
                            if (result.isConfirmed) doDelete();
                        });
                    } else {
                        if (confirm('¿Confirmas eliminar este producto?')) doDelete();
                    }
                }
            });

            saveBtn && saveBtn.addEventListener('click', function(){
                const editId = form.getAttribute('data-edit-id');
                const payload = {
                    name: document.getElementById('prod-name').value,
                    description: document.getElementById('prod-description').value,
                    price: document.getElementById('prod-price').value,
                    stock_quantity: document.getElementById('prod-stock').value,
                };

                const request = editId ? window.axios.patch('/products/' + editId, payload) : window.axios.post('/products', payload);

                request.then(() => {
                    window.dispatchEvent(new CustomEvent('close-modal', { detail: 'product-form' }));
                    // reload datatable(s)
                    document.querySelectorAll('.datatable-component').forEach(function(c){
                        if (c.datatable && c.datatable.ajax) c.datatable.ajax.reload();
                    });
                }).catch(err => {
                    console.error(err);
                    alert('Error al guardar. Revisa la consola.');
                });
            });

            // stock save
            const saveStockBtn = document.getElementById('save-stock-btn');
            saveStockBtn && saveStockBtn.addEventListener('click', function(){
                const formStock = document.getElementById('stock-form');
                const productId = formStock.getAttribute('data-product-id');
                if (!productId) return alert('Producto no especificado');
                const qty = parseInt(document.getElementById('stock-quantity-input').value) || 0;
                const type = document.getElementById('stock-type').value || 'in';
                if (qty <= 0) return alert('Cantidad debe ser mayor que 0');

                window.axios.post('/stock-movement/' + productId, { quantity: qty, movement_type: type })
                .then(() => {
                    window.dispatchEvent(new CustomEvent('close-modal', { detail: 'stock-form' }));
                    document.querySelectorAll('.datatable-component').forEach(function(c){
                        if (c.datatable && c.datatable.ajax) c.datatable.ajax.reload();
                    });
                }).catch(err => {
                    console.error(err);
                    alert('Error al guardar movimiento de stock');
                });
            });

        });
    </script>
</x-app-layout>
