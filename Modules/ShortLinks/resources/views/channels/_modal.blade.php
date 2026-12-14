{{-- Modal único para crear y editar canales: el botón que lo abre trae los datos (data-url, data-name...). --}}
@canany(['create-shortlinks', 'edit-shortlinks'])
    <div class="modal fade" id="channel-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('shortlinks.channels.store') }}" class="modal-content">
                @csrf
                <input type="hidden" name="_method" value="POST">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Crear canal') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Cerrar') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="channel-name">{{ __('Nombre') }}</label>
                        <input type="text" class="form-control" id="channel-name" name="name" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="channel-description">{{ __('Descripción') }}</label>
                        <input type="text" class="form-control" id="channel-description" name="description" maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="channel-color">{{ __('Color') }}</label>
                        <input type="color" class="form-control form-control-color" id="channel-color" name="color" value="#0d6efd">
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="channel-starred" name="starred" value="1">
                        {{-- text-transform: el tema pone capitalize a las etiquetas. --}}
                        <label class="form-check-label" for="channel-starred" style="text-transform:none">{{ __('Destacado (aparece en el menú)') }}</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancelar') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button>
                </div>
            </form>
        </div>
    </div>
    @push('script')
        <script>
            document.getElementById('channel-modal').addEventListener('show.bs.modal', function (e) {
                const d = e.relatedTarget.dataset, form = this.querySelector('form'), f = form.elements;
                form.setAttribute('action', d.url || @json(route('shortlinks.channels.store')));
                f._method.value = d.url ? 'PUT' : 'POST';
                f.name.value = d.name || '';
                f.description.value = d.description || '';
                f.color.value = d.color || '#0d6efd';
                f.starred.checked = d.starred === '1';
                this.querySelector('.modal-title').textContent = d.url ? @json(__('Editar canal')) : @json(__('Crear canal'));
            });
        </script>
    @endpush
@endcanany
