@extends('layouts.main')
@section('title', __('Documentación API Móvil'))

{{--
|--------------------------------------------------------------------------
| Documentación de la API Móvil
|--------------------------------------------------------------------------
| Pantalla tipo «docs»: índice lateral fijo a la izquierda y el detalle por
| secciones a la derecha. El manual vive AQUÍ y en ningún otro lado.
|
| Capturas: public/images/documentacion/api-movil/
| Mientras un archivo no exista, la galería deja un marcador con su nombre.
--}}

@section('breadcrumb')
    <div class="col-md-12">
        <div class="page-header-title">
            <h4 class="m-b-10">{{ __('Documentación API Móvil') }}</h4>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item">{!! html()->a(route('home'), __('Dashboard')) !!}</li>
            <li class="breadcrumb-item">{!! html()->a(route('movil.index'), __('Seguridad API Móvil')) !!}</li>
            <li class="breadcrumb-item active">{{ __('Documentación') }}</li>
        </ul>
    </div>
@endsection

@section('content')
@php $imgBase = 'images/documentacion/api-movil'; @endphp
<div class="am-doc">

    <div class="alert alert-soft-primary d-flex align-items-start" role="alert">
        <i class="ti ti-info-circle me-2 mt-1"></i>
        <div>
            <strong>Acerca de esta guía.</strong>
            Explica cómo poner en marcha y operar la API que usa la app RNP Móvil: crear la llave de cada aplicación,
            colocar los archivos secretos en el servidor, ajustar la pantalla de seguridad, encender la protección por
            etapas y comprobar todo con Postman. Está escrita para quien administra el sistema, no para quien programa.
            Use el índice de la izquierda para saltar a cualquier paso.
        </div>
    </div>

    <div class="row">
        {{-- ====================== ÍNDICE LATERAL ====================== --}}
        <div class="col-lg-3 mb-3">
            <div class="card sticky-top am-doc-index">
                <div class="card-header py-2">
                    <h5 class="mb-0">{{ __('Contenido') }}</h5>
                </div>
                <div class="list-group list-group-flush" id="amDocIndex">
                    @foreach ($secciones as [$id, $titulo, $icono])
                        <a class="list-group-item list-group-item-action" href="#sec-{{ $id }}" data-target="sec-{{ $id }}">
                            <i class="{{ $icono }}"></i>{{ $titulo }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- ====================== CONTENIDO ====================== --}}
        <div class="col-lg-9">

            {{-- ============================================================ --}}
            <div class="card mb-3 am-doc-section" id="sec-para-que-sirve">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="d-flex align-items-center">
                        <span class="doc-icon"><i class="ti ti-help"></i></span>
                        <h4 class="mb-0 text-white">Para qué sirve y qué no cubre</h4>
                    </span>
                </div>
                <div class="card-body">
                    <div class="am-doc-h"><i class="ti ti-target"></i>Qué es</div>
                    <p>
                        La API es la puerta por la que la app RNP Móvil, los kioskos y otras integraciones consultan
                        y registran información. Cada petición llega con una <strong>llave</strong> que dice quién es
                        la aplicación y qué rutas puede usar. Encima de la llave, la app móvil lleva dos protecciones
                        más: la <strong>sesión de dispositivo</strong>, que comprueba que la petición viene de la app
                        real instalada en un teléfono y no de una copia, y el <strong>token por escaneo</strong>, que
                        evita que el número de identidad viaje en la dirección de la consulta.
                    </p>
                    <p>
                        La API vigente responde en <code>/api/v2/…</code>. Las mismas rutas siguen respondiendo en
                        <code>/api/…</code> (versión 1) para los teléfonos que todavía no actualizan la app; se
                        retiran cuando ya nadie las use.
                    </p>

                    <div class="am-doc-h"><i class="ti ti-eye-off"></i>Qué no cubre</div>
                    <ul>
                        <li>No administra a las personas que usan la app: la app no tiene cuentas, se identifica por dispositivo.</li>
                        <li>No configura el web service del RNP que entrega los datos oficiales; solo lo consume. Si ese servicio está caído, la API responde <code>SERVICIO_NO_DISPONIBLE</code>.</li>
                        <li>No reemplaza los respaldos ni la administración del servidor.</li>
                    </ul>

                    <div class="am-doc-h"><i class="ti ti-user-check"></i>Quién la administra</div>
                    <p class="mb-0">
                        Un usuario del panel con los permisos <span class="doc-route">manage-apikey</span>,
                        <span class="doc-route">manage-setting</span> y <span class="doc-route">manage-apilog</span>.
                        Los archivos secretos del servidor los coloca el equipo técnico.
                    </p>
                </div>
            </div>

            {{-- ============================================================ --}}
            <div class="card mb-3 am-doc-section" id="sec-convenciones">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="d-flex align-items-center">
                        <span class="doc-icon"><i class="ti ti-bolt"></i></span>
                        <h4 class="mb-0 text-white">Cómo leer estas pantallas</h4>
                    </span>
                </div>
                <div class="card-body">
                    <p class="text-muted small">Estos símbolos y palabras se repiten en Apikey, Seguridad API Móvil y Api Log.</p>
                    <div class="table-responsive">
                        <table class="table table-sm table-borderless doc-table mb-0">
                            <thead><tr><th>Símbolo</th><th>Qué significa</th></tr></thead>
                            <tbody>
                                <tr><td><span class="badge badge-soft-success">encontrado</span></td><td>El archivo existe en el servidor y se puede leer.</td></tr>
                                <tr><td><span class="badge badge-soft-danger">falta</span></td><td>El archivo no está donde se indica. La función que lo necesita no va a funcionar.</td></tr>
                                <tr><td><span class="badge badge-soft-warning">revisar</span></td><td>Algo está distinto de lo recomendado o es válido solo en pruebas.</td></tr>
                                <tr><td><strong>En uso</strong></td><td>El valor con el que la API trabaja ahora mismo, venga de la pantalla o del archivo de configuración del servidor.</td></tr>
                                <tr><td><strong>Recomendado</strong></td><td>El valor sugerido por el plan de seguridad. Pase el ratón encima para ver el motivo.</td></tr>
                                <tr><td><span class="doc-route">v2.obtenerPaises</span></td><td>Nombre de una ruta. Es lo que se marca en la llave para dar acceso y lo que aparece en la columna Servicio de la bitácora.</td></tr>
                                <tr><td><strong>Nivel A · B · C</strong></td><td>A: datos personales por número de identidad. B: registros que la app guarda. C: catálogos y contenido. Cada nivel tiene su propio límite y su propio modo.</td></tr>
                                <tr><td><strong>Observación · estricto</strong></td><td>En observación la API deja pasar las peticiones sin sesión y solo las anota. En estricto las rechaza.</td></tr>
                                <tr><td><span class="badge badge-soft-primary">Guardar cambios</span></td><td>Aplica lo que está en el formulario. Un campo vacío mantiene el valor del servidor.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- ============================================================ --}}
            <div class="card mb-3 am-doc-section" id="sec-paso-llave">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="d-flex align-items-center">
                        <span class="doc-icon"><i class="ti ti-key"></i></span>
                        <h4 class="mb-0 text-white">Paso 1 · Crear la llave (Apikey)</h4>
                    </span>
                    <a href="{{ route('apikey.index') }}" class="btn btn-xs btn-white">Ir a la pantalla</a>
                </div>
                <div class="card-body">
                    <div class="am-doc-h"><i class="ti ti-help"></i>¿Qué responde?</div>
                    <p>Con qué llave entra cada aplicación, hasta cuándo y a qué rutas.</p>

                    @include('documentacion.api-movil.partials.galeria', ['imgs' => [
                        ['file' => 'apikey-lista.png', 'caption' => 'Lista de llaves con versión, vencimiento y estado'],
                        ['file' => 'apikey-crear.png', 'caption' => 'Formulario: nombre, versión, días, llave y permisos por ruta'],
                    ]])

                    <div class="am-doc-h"><i class="ti ti-list-numbers"></i>Cómo crear una llave</div>
                    <ol>
                        <li>Presione <span class="badge badge-soft-primary">Nuevo</span> y escriba el <strong>Nombre App</strong>, por ejemplo <em>RNP Móvil</em> o <em>Kioskos</em>. Ese nombre aparece luego en la bitácora y en la lista de exentos de sesión.</li>
                        <li>Elija la <strong>Versión API</strong>: V2 para la app actual, V1 solo para integraciones que todavía usan las rutas viejas. Una llave sirve para una sola versión.</li>
                        <li>Indique los <strong>Días disponible</strong>. Cero o vacío significa que la llave no vence.</li>
                        <li>La <strong>ApiKey</strong> se genera sola. Cópiela desde este formulario, porque es el único momento en que se muestra completa.</li>
                        <li>Marque los <strong>Permisos</strong>: cada casilla es una ruta. Para la app móvil marque la carpeta de sesión y token (<span class="doc-route">v2.dispositivo.desafio</span>, <span class="doc-route">v2.dispositivo.sesion</span>, <span class="doc-route">v2.token</span> y las tres consultas por token) más las rutas que la app use. <em>Marcar todos</em> sirve para pruebas, no para producción.</li>
                        <li><span class="badge badge-soft-primary">Guardar</span>. Entregue la llave por un medio seguro, nunca por correo ni chat.</li>
                    </ol>

                    <div class="am-doc-h"><i class="ti ti-table"></i>Campos</div>
                    <div class="table-responsive">
                        <table class="table table-sm doc-table">
                            <thead><tr><th>Campo</th><th>Para qué sirve</th></tr></thead>
                            <tbody>
                                <tr><td>Nombre App</td><td>Identifica a la aplicación en la bitácora (<em>app#hash</em>) y en «API keys exentas de sesión».</td></tr>
                                <tr><td>Versión API</td><td>V1 o V2. Una llave V2 es rechazada en <code>/api/…</code> y una V1 en <code>/api/v2/…</code>.</td></tr>
                                <tr><td>Días disponible</td><td>Vencimiento. Al vencer la API responde <code>NO_AUTORIZADO</code>.</td></tr>
                                <tr><td>Permisos</td><td>Nombres de ruta autorizados. Una ruta sin marcar responde <code>PERMISO_DENEGADO</code>.</td></tr>
                                <tr><td>Estado (en la lista)</td><td>Apaga la llave sin borrarla. Es la forma correcta de retirar una llave.</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="alert alert-soft-warning">
                        <i class="ti ti-alert-triangle me-1"></i><strong>Cuidado:</strong> cree una llave distinta por aplicación y por ambiente
                        (apptest y producción). Compartir una llave entre la app y los kioskos obliga a darle a ambos los permisos del otro.
                    </div>

                    <div class="am-doc-h"><i class="ti ti-lock"></i>Permiso requerido</div>
                    <p class="mb-0"><span class="doc-route">manage-apikey</span></p>
                </div>
            </div>

            {{-- ============================================================ --}}
            <div class="card mb-3 am-doc-section" id="sec-paso-secretos">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="d-flex align-items-center">
                        <span class="doc-icon"><i class="ti ti-lock"></i></span>
                        <h4 class="mb-0 text-white">Paso 2 · Archivos secretos en el servidor</h4>
                    </span>
                    <a href="{{ route('movil.index') }}#movil-estado" class="btn btn-xs btn-white">Ver estado</a>
                </div>
                <div class="card-body">
                    <div class="am-doc-h"><i class="ti ti-help"></i>¿Qué responde?</div>
                    <p>Qué archivos necesita el servidor para firmar sesiones y verificar que la app es auténtica, y dónde deben estar.</p>

                    @include('documentacion.api-movil.partials.galeria', ['imgs' => [
                        ['file' => 'seguridad-estado.png', 'caption' => 'Estado actual: cada archivo marca encontrado o falta'],
                    ]])

                    <div class="am-doc-h"><i class="ti ti-folder"></i>La carpeta de secretos</div>
                    <p>
                        Todos van en una carpeta fuera del sitio web, por convención <code>/home/opc/rnp-movil</code>, legible solo
                        por el usuario del servidor web. La pantalla Seguridad API Móvil la toma de «Carpeta de secretos» y busca ahí
                        los archivos por su nombre; si alguno está en otro sitio, indique su ruta individual.
                    </p>
                    <div class="table-responsive">
                        <table class="table table-sm doc-table">
                            <thead><tr><th>Archivo</th><th>Para qué</th><th>De dónde sale</th></tr></thead>
                            <tbody>
                                <tr><td><code>sesion.key</code> y <code>sesion.pub</code></td><td>Firmar y verificar las sesiones de dispositivo (JWT ES256).</td><td>Se generan en el servidor con <code>openssl</code> (comandos abajo).</td></tr>
                                <tr><td><code>play-integrity.json</code></td><td>Verificar la atestación de Android (Play Integrity).</td><td>Cuenta de servicio de Google Cloud con la <em>Play Integrity API</em> habilitada, en el proyecto vinculado a Play Console. Por defecto se reutiliza la cuenta de Google Wallet.</td></tr>
                                <tr><td><code>Apple_App_Attestation_Root_CA.pem</code></td><td>Verificar la atestación de iOS (App Attest).</td><td>Descarga pública de <em>apple.com/certificateauthority</em>.</td></tr>
                            </tbody>
                        </table>
                    </div>
<pre class="am-doc-pre"><code>openssl ecparam -name prime256v1 -genkey -noout -out /home/opc/rnp-movil/sesion.key
openssl ec -in /home/opc/rnp-movil/sesion.key -pubout -out /home/opc/rnp-movil/sesion.pub</code></pre>

                    <div class="am-doc-h"><i class="ti ti-settings"></i>Configuración del servidor</div>
                    <ul>
                        <li>El archivo <code>.env</code> del servidor lleva las credenciales del web service del RNP y la carpeta de secretos; la plantilla con todas las variables es <code>.env.example</code>. Después de cambiarlo, el equipo técnico ejecuta <code>php artisan config:cache</code>.</li>
                        <li>El servidor web debe pasar el encabezado <em>Authorization</em> a la aplicación (regla ya incluida en el <code>.htaccess</code>). Sin ella, toda sesión llega vacía y el modo estricto responde <code>SESION_REQUERIDA</code>.</li>
                        <li>El programador de tareas (<code>php artisan schedule:run</code> cada minuto) debe estar activo para las alertas del paso 6.</li>
                        <li>Si hay más de un servidor por ambiente, la caché debe ser compartida (<code>CACHE_DRIVER=database</code>) para que desafíos y tokens valgan en todos.</li>
                    </ul>

                    <div class="alert alert-soft-danger">
                        <i class="ti ti-ban me-1"></i><strong>Nunca</strong> copie estos archivos dentro de la carpeta pública del sitio ni al repositorio de código.
                        Si una llave privada se expone, hay que rotarla (ver «Rotar llaves y secretos»).
                    </div>
                </div>
            </div>

            {{-- ============================================================ --}}
            <div class="card mb-3 am-doc-section" id="sec-paso-seguridad">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="d-flex align-items-center">
                        <span class="doc-icon"><i class="ti ti-shield-lock"></i></span>
                        <h4 class="mb-0 text-white">Paso 3 · Pantalla Seguridad API Móvil</h4>
                    </span>
                    <a href="{{ route('movil.index') }}" class="btn btn-xs btn-white">Ir a la pantalla</a>
                </div>
                <div class="card-body">
                    <div class="am-doc-h"><i class="ti ti-help"></i>¿Qué responde?</div>
                    <p>Cómo se comporta la protección ahora mismo y con qué valores. Todo lo que se guarda aquí aplica de inmediato, sin reiniciar nada.</p>

                    @include('documentacion.api-movil.partials.galeria', ['imgs' => [
                        ['file' => 'seguridad-modo.png', 'caption' => 'Modo y versión: valor en uso, recomendado y motivo'],
                        ['file' => 'seguridad-limites.png', 'caption' => 'Límites por instalación y por IP'],
                    ]])

                    <div class="am-doc-h"><i class="ti ti-activity"></i>Estado actual</div>
                    <p>
                        La primera fila, <strong>Valores recomendados</strong>, dice «todos en uso» o enumera qué ajustes revisar. Debajo, cada
                        archivo del paso 2 marca <span class="badge badge-soft-success">encontrado</span> o <span class="badge badge-soft-danger">falta</span>,
                        y el bypass de pruebas marca <span class="badge badge-soft-warning">revisar</span> mientras esté habilitado.
                        El equipo técnico ve lo mismo en la consola con <code>php artisan movil:config</code>.
                    </p>

                    <div class="am-doc-h"><i class="ti ti-forms"></i>Cómo se usa el formulario</div>
                    <ul>
                        <li>Cada campo muestra <strong>En uso</strong> (el valor efectivo) y, cuando existe, <strong>Recomendado</strong> con su motivo.</li>
                        <li>Los campos sin valor guardado ya vienen con el recomendado propuesto: basta con <span class="badge badge-soft-primary">Guardar cambios</span> para dejarlo en uso.</li>
                        <li><span class="badge badge-soft-primary">Restablecer recomendados</span> vuelve a cargar los valores sugeridos en todos los campos que los tienen; después hay que guardar.</li>
                        <li>Un campo vacío mantiene el valor del <code>.env</code> del servidor. Lo guardado en la pantalla tiene prioridad sobre ese archivo.</li>
                    </ul>

                    <div class="am-doc-h"><i class="ti ti-layout-list"></i>Qué hay en cada sección</div>
                    <div class="table-responsive">
                        <table class="table table-sm doc-table">
                            <thead><tr><th>Sección</th><th>Qué decide</th><th>Recomendado</th></tr></thead>
                            <tbody>
                                <tr><td>Modo y versión</td><td>Observación o estricto por nivel, versión mínima de la app, aplicaciones exentas de sesión, duración de la sesión.</td><td>A y B estricto, C observación; versión mínima = primer build con sesión; sesión de 30 minutos.</td></tr>
                                <tr><td>Límites de peticiones</td><td>Peticiones por minuto por instalación y por IP. Al superarlas la API responde 429 con el tiempo de espera.</td><td>A 10/30, B 5/20, C 60/120; desafío 10; sesión 5/5; token 5 por minuto y 20 por hora.</td></tr>
                                <tr><td>Sesión de dispositivo (JWT)</td><td>Carpeta de secretos, emisor y nombre (kid) de la llave que firma las sesiones, llave anterior durante una rotación.</td><td>Emisor = dominio de la app.</td></tr>
                                <tr><td>Atestación Android</td><td>Package de la app, cuenta de servicio de Play Integrity, exigir licencia de Play.</td><td>Package <code>info.rnphn.sin_rnp</code>; no exigir licencia.</td></tr>
                                <tr><td>Atestación iOS</td><td>Team ID, Bundle ID, App ID, raíz de Apple, aceptar entorno development.</td><td>Bundle <code>rnphn.info.sinrnphn80</code>; development solo en apptest.</td></tr>
                                <tr><td>Bypass de pruebas</td><td>Crear sesión sin atestación desde emuladores, con un secreto y una lista de instalaciones.</td><td>Deshabilitado en producción.</td></tr>
                                <tr><td>Token por escaneo y minimización</td><td>Vigencia y usos del token de consulta; campos que devuelven las consultas por token.</td><td>600 segundos y 3 usos; quitar <code>NumeroIdentidad</code> de los familiares en el árbol.</td></tr>
                                <tr><td>Alertas</td><td>Correo de aviso y umbrales por hora.</td><td>100 llaves inválidas, 30 DNI distintos, 20 atestaciones fallidas, 100 sin sesión, 5 IP por instalación.</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="alert alert-soft-warning">
                        <i class="ti ti-alert-triangle me-1"></i><strong>Cuidado en apptest:</strong> «Restablecer recomendados» deja el bypass
                        deshabilitado y el nivel B en estricto. En ese ambiente vuelva a poner el bypass en Sí antes de guardar.
                    </div>

                    <div class="am-doc-h"><i class="ti ti-lock"></i>Permiso requerido</div>
                    <p class="mb-0"><span class="doc-route">manage-setting</span></p>
                </div>
            </div>

            {{-- ============================================================ --}}
            <div class="card mb-3 am-doc-section" id="sec-paso-activacion">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="d-flex align-items-center">
                        <span class="doc-icon"><i class="ti ti-stairs-up"></i></span>
                        <h4 class="mb-0 text-white">Paso 4 · Orden de activación</h4>
                    </span>
                </div>
                <div class="card-body">
                    <div class="am-doc-h"><i class="ti ti-help"></i>¿Qué responde?</div>
                    <p>En qué orden se enciende la protección para no dejar sin servicio a quien todavía tiene la app anterior.</p>

                    <ol>
                        <li><strong>Todo en observación.</strong> La API atiende a todos y solo anota en la bitácora las peticiones que llegan sin sesión. Sirve para medir cuántos teléfonos siguen sin el build nuevo.</li>
                        <li><strong>Publicar el build con sesión</strong> en las tiendas y escribir su número en «Versión mínima de la app». Los builds anteriores reciben <code>ACTUALIZAR_APP</code> y la app les pide actualizar.</li>
                        <li><strong>Nivel A en estricto.</strong> Las consultas de datos personales exigen sesión. Es el paso que cierra el problema original.</li>
                        <li><strong>Nivel B en estricto.</strong> Los registros que la app guarda (pre-registro, traslados, tickets) exigen sesión.</li>
                        <li><strong>Nivel C en estricto</strong> solo cuando toda integración que consulta catálogos tenga sesión o esté en la lista de exentos.</li>
                        <li><strong>Retirar la versión 1</strong> cuando en la bitácora ya no aparezcan servicios sin el prefijo <code>v2.</code>. Lo hace el equipo técnico borrando una línea del archivo de rutas.</li>
                    </ol>

                    <div class="alert alert-soft-info">
                        <i class="ti ti-info-circle me-1"></i>Cómo saber si ya se puede subir de paso: en Api Log filtre por resultado y
                        busque <code>SESION_REQUERIDA</code>. Mientras aparezca con frecuencia, todavía hay teléfonos con la app anterior.
                    </div>
                    <div class="alert alert-soft-warning mb-0">
                        <i class="ti ti-alert-triangle me-1"></i><strong>Cuidado:</strong> poner un nivel en estricto antes de que el build con
                        sesión esté en las tiendas deja a todos los usuarios sin ese servicio.
                    </div>
                </div>
            </div>

            {{-- ============================================================ --}}
            <div class="card mb-3 am-doc-section" id="sec-paso-postman">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="d-flex align-items-center">
                        <span class="doc-icon"><i class="ti ti-send"></i></span>
                        <h4 class="mb-0 text-white">Paso 5 · Probar con Postman</h4>
                    </span>
                </div>
                <div class="card-body">
                    <div class="am-doc-h"><i class="ti ti-help"></i>¿Qué responde?</div>
                    <p>Cómo comprobar, sin la app, que la llave, la sesión y cada consulta funcionan.</p>

                    @include('documentacion.api-movil.partials.galeria', ['imgs' => [
                        ['file' => 'postman-carpetas.png', 'caption' => 'La colección: carpetas en orden de uso y variables'],
                        ['file' => 'postman-sesion.png', 'caption' => 'Una petición con su explicación y el script que guarda el token'],
                    ]])

                    <div class="am-doc-h"><i class="ti ti-list-numbers"></i>Pasos</div>
                    <ol>
                        <li>Importe en Postman el archivo <code>API-App-RNP.postman_collection.json</code> (está en <code>docs/postman/</code> del proyecto; pídalo al equipo técnico si no tiene acceso al repositorio).</li>
                        <li>En las <strong>Variables</strong> de la colección escriba <code>BASE_URL</code> (por ejemplo <code>https://apptest.rnp.hn/api/v2</code>), <code>X-API-KEY</code> (una llave V2 con las rutas marcadas), <code>INSTALACION_ID</code> y, en apptest, <code>BYPASS_SECRETO</code>. <code>DNI_PRUEBA</code> y los demás datos de prueba ya vienen llenos.</li>
                        <li>Ejecute la carpeta <strong>00 Sesión y token</strong> en orden: desafío, sesión y token. Cada petición guarda sola lo que necesita la siguiente.</li>
                        <li>Ejecute cualquier otra petición. La pestaña de descripción de cada una explica qué hace, sus parámetros, el nivel, el límite por minuto y el nombre de ruta que hay que marcar en la llave.</li>
                    </ol>
                    <p>Para probar la versión 1, quite <code>/v2</code> de <code>BASE_URL</code> y omita la carpeta 00.</p>

                    <div class="am-doc-h"><i class="ti ti-alert-circle"></i>Si algo responde error</div>
                    <div class="table-responsive">
                        <table class="table table-sm doc-table">
                            <thead><tr><th>Respuesta</th><th>Causa habitual</th><th>Qué revisar</th></tr></thead>
                            <tbody>
                                <tr><td>401 <code>NO_AUTORIZADO</code></td><td>Llave ausente, inválida, apagada o vencida.</td><td>Variable <code>X-API-KEY</code>; la llave en Apikey (estado y días).</td></tr>
                                <tr><td>403 <code>PERMISO_DENEGADO</code></td><td>La ruta no está marcada en la llave, o la llave es de otra versión.</td><td>Permisos y Versión API de la llave.</td></tr>
                                <tr><td>401 <code>SESION_REQUERIDA</code></td><td>Nivel en estricto y la petición llegó sin sesión.</td><td>Ejecute la carpeta 00; en el servidor, la regla de <em>Authorization</em> del paso 2.</td></tr>
                                <tr><td>403 <code>ATESTACION_FALLIDA</code></td><td>Sin atestación válida ni bypass.</td><td>En apptest: bypass habilitado, secreto e instalación autorizada.</td></tr>
                                <tr><td>426 <code>ACTUALIZAR_APP</code></td><td><code>APP_VERSION</code> menor que la versión mínima.</td><td>Variable <code>APP_VERSION</code> o «Versión mínima de la app».</td></tr>
                                <tr><td>429 <code>LIMITE_EXCEDIDO</code></td><td>Se superó el límite por instalación o por IP.</td><td>Espere el tiempo indicado en <em>Retry-After</em> o ajuste los límites.</td></tr>
                                <tr><td>502 <code>SERVICIO_NO_DISPONIBLE</code></td><td>El web service del RNP no respondió.</td><td>Las direcciones y credenciales del <code>.env</code>; el registro técnico del servidor.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- ============================================================ --}}
            <div class="card mb-3 am-doc-section" id="sec-paso-bitacora">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="d-flex align-items-center">
                        <span class="doc-icon"><i class="ti ti-list-search"></i></span>
                        <h4 class="mb-0 text-white">Paso 6 · Bitácora y alertas</h4>
                    </span>
                    <a href="{{ route('apilog.index') }}" class="btn btn-xs btn-white">Ir a la pantalla</a>
                </div>
                <div class="card-body">
                    <div class="am-doc-h"><i class="ti ti-help"></i>¿Qué responde?</div>
                    <p>Qué está pidiendo cada aplicación, con qué resultado y cuánto tarda; y quién avisa cuando algo se sale de lo normal.</p>

                    @include('documentacion.api-movil.partials.galeria', ['imgs' => [
                        ['file' => 'apilog-lista.png', 'caption' => 'Bitácora con filtros por fecha, servicio y HTTP'],
                        ['file' => 'parametros-registrarlogs.png', 'caption' => 'El parámetro RegistrarLogs en 1 enciende la bitácora'],
                    ]])

                    <div class="am-doc-h"><i class="ti ti-toggle-right"></i>Encender la bitácora</div>
                    <p>
                        La bitácora se llena solo si en <a href="{{ route('parametros.index') }}">Parametros</a> el parámetro
                        <strong>RegistrarLogs</strong> vale <strong>1</strong>. Con 0 la API funciona igual pero no anota nada.
                    </p>

                    <div class="am-doc-h"><i class="ti ti-columns"></i>Qué muestra</div>
                    <ul>
                        <li><strong>Servicio</strong> es el nombre de la ruta (por ejemplo <code>v2.obtenerCertificadoNacimiento</code>); <strong>Endpoint</strong> es la dirección con el número de identidad enmascarado, solo se ven sus últimos cuatro dígitos.</li>
                        <li><strong>HTTP</strong> y <strong>Resultado</strong> dicen si la petición pasó (200), fue rechazada (401, 403, 429) o falló (500, 502), y el motivo.</li>
                        <li><strong>Tiempo (ms)</strong> incluye la espera del web service del RNP; un tiempo alto sostenido suele ser de ese lado.</li>
                        <li><strong>Request</strong> y <strong>Response</strong> abren el cuerpo enviado y el recibido.</li>
                        <li>Filtros: rango de fechas, método, servicio, HTTP (2xx, 4xx, 5xx) y búsqueda libre.</li>
                    </ul>

                    <div class="am-doc-h"><i class="ti ti-eye-off"></i>Qué no muestra, a propósito</div>
                    <ul>
                        <li>La llave completa: se guarda como <em>nombre#hash</em> para poder correlacionar sin exponerla.</li>
                        <li>Las sesiones y tokens, los PDF, fotos y huellas en Base64, y cualquier texto largo: aparecen como <code>[oculto]</code>.</li>
                        <li>El número de identidad completo, ni en la dirección ni en los cuerpos.</li>
                    </ul>

                    <div class="am-doc-h"><i class="ti ti-bell"></i>Alertas</div>
                    <p>
                        Cada hora, una tarea automática revisa la bitácora y avisa por el registro del servidor y, si escribió un
                        correo en la pantalla de seguridad, por correo: muchas llaves inválidas, demasiados números de identidad
                        distintos desde una misma IP o instalación, atestaciones fallidas, picos de peticiones sin sesión y una
                        instalación que cambia de IP muchas veces. Los umbrales se ajustan en la sección Alertas.
                    </p>

                    <div class="am-doc-h"><i class="ti ti-lock"></i>Permiso requerido</div>
                    <p class="mb-0"><span class="doc-route">manage-apilog</span></p>
                </div>
            </div>

            {{-- ============================================================ --}}
            <div class="card mb-3 am-doc-section" id="sec-paso-kioskos">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="d-flex align-items-center">
                        <span class="doc-icon"><i class="ti ti-device-desktop"></i></span>
                        <h4 class="mb-0 text-white">Paso 7 · Kioskos y otras integraciones</h4>
                    </span>
                    <a href="{{ route('apikey.index') }}" class="btn btn-xs btn-white">Ir a Apikey</a>
                </div>
                <div class="card-body">
                    <div class="am-doc-h"><i class="ti ti-help"></i>¿Qué responde?</div>
                    <p>Cómo dar acceso a los kioskos de autoservicio y a otros sistemas que no son la app móvil y, por lo tanto, no pueden crear una sesión de dispositivo.</p>
                    <ol>
                        <li>Cree una llave propia (por ejemplo <em>Kioskos</em>) y marque solo sus rutas: las que empiezan por <code>kiosko/</code> en la colección Postman, más las que necesite.</li>
                        <li>Escriba ese mismo nombre en «API keys exentas de sesión» de la pantalla de seguridad. Así la API no le exige sesión aunque el nivel esté en estricto.</li>
                        <li>Los límites por minuto se aplican igual, por IP. Si un local tiene varios kioskos detrás de la misma salida a internet, suba el límite por IP del nivel A.</li>
                    </ol>
                    <div class="alert alert-soft-warning mb-0">
                        <i class="ti ti-alert-triangle me-1"></i>Una llave exenta de sesión solo se protege con la llave misma. Entréguela únicamente
                        a integraciones institucionales y rótela si cambia de manos.
                    </div>
                </div>
            </div>

            {{-- ============================================================ --}}
            <div class="card mb-3 am-doc-section" id="sec-apptest">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="d-flex align-items-center">
                        <span class="doc-icon"><i class="ti ti-flask"></i></span>
                        <h4 class="mb-0 text-white">apptest y producción</h4>
                    </span>
                </div>
                <div class="card-body">
                    <div class="am-doc-h"><i class="ti ti-help"></i>¿Qué responde?</div>
                    <p>Qué se configura distinto en el ambiente de pruebas y qué nunca debe llegar a producción.</p>
                    <div class="table-responsive">
                        <table class="table table-sm doc-table">
                            <thead><tr><th>Ajuste</th><th>apptest</th><th>producción</th></tr></thead>
                            <tbody>
                                <tr><td>Bypass de pruebas</td><td>Sí, con secreto y lista de instalaciones de los emuladores</td><td>No; además el archivo <code>BypassPruebas.php</code> se elimina en el despliegue</td></tr>
                                <tr><td>Aceptar entorno development de Apple</td><td>Sí</td><td>No</td></tr>
                                <tr><td>Llaves de API</td><td>Propias de apptest</td><td>Propias de producción; nunca las mismas</td></tr>
                                <tr><td>Dominio</td><td><code>apptest.rnp.hn</code></td><td><code>app.rnp.hn</code></td></tr>
                                <tr><td>Versión mínima</td><td>La del build en pruebas</td><td>La del build publicado en tiendas</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="am-doc-h"><i class="ti ti-device-mobile"></i>Probar desde un emulador</div>
                    <p class="mb-0">
                        Escriba el identificador de instalación del emulador en «Instalaciones autorizadas», defina el «Secreto X-Dev-Bypass»
                        y ponga el bypass en Sí. La app de pruebas, o Postman con <code>BYPASS_SECRETO</code>, podrá crear sesión sin
                        atestación. El estado actual marca <span class="badge badge-soft-warning">revisar</span> mientras esté así.
                    </p>
                </div>
            </div>

            {{-- ============================================================ --}}
            <div class="card mb-3 am-doc-section" id="sec-rotacion">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="d-flex align-items-center">
                        <span class="doc-icon"><i class="ti ti-refresh"></i></span>
                        <h4 class="mb-0 text-white">Rotar llaves y secretos</h4>
                    </span>
                </div>
                <div class="card-body">
                    <div class="am-doc-h"><i class="ti ti-key"></i>Llave de API (doble llave)</div>
                    <ol>
                        <li>Cree la llave nueva con los mismos permisos y entréguela a la aplicación.</li>
                        <li>Espere a que la bitácora muestre peticiones con la llave nueva.</li>
                        <li>Apague la llave vieja desde su estado en la lista. No la borre de inmediato: sirve para auditar.</li>
                    </ol>

                    <div class="am-doc-h"><i class="ti ti-certificate"></i>Llave que firma las sesiones (JWT)</div>
                    <ol>
                        <li>Copie la llave pública vigente con otro nombre (por ejemplo <code>sesion-anterior.pub</code>) y escriba su ruta en «Ruta llave pública anterior» y el kid vigente en «JWT kid anterior».</li>
                        <li>Genere las nuevas <code>sesion.key</code> y <code>sesion.pub</code> con los comandos del paso 2.</li>
                        <li>Escriba un «JWT kid actual» nuevo (por ejemplo <code>sesion-2026-11</code>) y guarde. Las sesiones firmadas con la llave anterior siguen valiendo durante su rotación.</li>
                        <li>Una hora después, vacíe los dos campos «anterior» y guarde.</li>
                    </ol>

                    <div class="am-doc-h"><i class="ti ti-server"></i>Credenciales del web service del RNP y secreto del bypass</div>
                    <p class="mb-0">
                        Las credenciales institucionales (<code>CodigoSeguridad</code> y compañía) viven en el <code>.env</code> del servidor y las cambia
                        el equipo técnico, seguido de <code>php artisan config:cache</code>. El secreto del bypass se cambia desde la pantalla de
                        seguridad; conviene renovarlo cada vez que cambie el equipo de pruebas.
                    </p>
                </div>
            </div>

            {{-- ============================================================ --}}
            <div class="card mb-3 am-doc-section" id="sec-preguntas">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="d-flex align-items-center">
                        <span class="doc-icon"><i class="ti ti-message-circle"></i></span>
                        <h4 class="mb-0 text-white">Preguntas frecuentes</h4>
                    </span>
                </div>
                <div class="card-body">
                    <div class="am-doc-h"><i class="ti ti-question-mark"></i>Cambié el archivo <code>.env</code> y la pantalla sigue mostrando el valor viejo</div>
                    <p>El servidor guarda la configuración en caché. El equipo técnico debe ejecutar <code>php artisan config:cache</code>. Si el campo tiene un valor guardado en la pantalla, ese gana sobre el <code>.env</code>.</p>

                    <div class="am-doc-h"><i class="ti ti-question-mark"></i>La app dice «Debe actualizar la aplicación» aunque es la última</div>
                    <p>La «Versión mínima de la app» es mayor que la versión del build instalado. Revise el número en la pantalla de seguridad.</p>

                    <div class="am-doc-h"><i class="ti ti-question-mark"></i>Todo responde <code>SESION_REQUERIDA</code> apenas puse el nivel A en estricto</div>
                    <p>O la app instalada aún no tiene sesión (vuelva a observación y siga el orden del paso 4), o el servidor no pasa el encabezado <em>Authorization</em> (paso 2).</p>

                    <div class="am-doc-h"><i class="ti ti-question-mark"></i>El estado actual marca «falta» en un archivo que sí subí</div>
                    <p>Revise que la ruta sea exactamente la de la pantalla y que el usuario del servidor web pueda leer el archivo. La carpeta de secretos decide dónde se buscan los tres archivos.</p>

                    <div class="am-doc-h"><i class="ti ti-question-mark"></i>¿Dónde veo el detalle técnico de un error?</div>
                    <p>En Api Log está el cuerpo de la respuesta que recibió la aplicación. El detalle interno (por ejemplo, qué respondió el web service del RNP) queda en el registro del servidor, <code>storage/logs/laravel.log</code>, al que accede el equipo técnico.</p>

                    <div class="am-doc-h"><i class="ti ti-question-mark"></i>¿Puedo borrar una llave?</div>
                    <p class="mb-0">Puede, pero es mejor apagarla: la bitácora sigue mostrando su nombre y así se puede auditar qué hizo.</p>
                </div>
            </div>

            <div class="text-center text-muted small py-3">
                <i class="ti ti-circle-check text-success"></i> Documentación API Móvil
            </div>
        </div>
    </div>
</div>

{{-- Visor a pantalla completa: la captura llena la pantalla sin deformarse. --}}
<div class="doc-lightbox" id="docLightbox" aria-hidden="true">
    <button type="button" class="doc-lightbox__btn doc-lightbox__close" aria-label="Cerrar">&times;</button>
    <button type="button" class="doc-lightbox__btn doc-lightbox__nav doc-lightbox__prev" aria-label="Anterior">&#10094;</button>
    <div class="doc-lightbox__stage"><img src="" alt=""></div>
    <button type="button" class="doc-lightbox__btn doc-lightbox__nav doc-lightbox__next" aria-label="Siguiente">&#10095;</button>
    <div class="doc-lightbox__caption"></div>
</div>
@endsection

@push('style')
<style>
    /* ====== Documentación API Móvil (azul cielo: base #0ea5e9, claro #51c5fb, tinte #eff7fb) ====== */
    html { scroll-behavior: smooth; }

    /* El tema pone position: relative a toda .card; sticky-top (Bootstrap, !important) lo vence. El scroll ocurre en body. */
    body .am-doc .card.am-doc-index { position: sticky !important; top: 90px; z-index: 5; max-height: calc(100vh - 110px); overflow-y: auto; }
    body #amDocIndex .list-group-item {
        border: 0; border-left: 3px solid transparent; border-radius: 0; background: transparent;
        padding: .5rem .85rem; font-size: .875rem; color: #4b5563; cursor: pointer;
    }
    body #amDocIndex .list-group-item:hover { background: #f3f5f9; color: #1f2d3d; }
    /* El tema pinta .list-group-item.active con degradado morado; aquí gana el id. */
    body #amDocIndex .list-group-item.active, body #amDocIndex .list-group-item.active:hover {
        background: #eff7fb !important; color: #0ea5e9 !important; border-left-color: #0ea5e9 !important; font-weight: 600;
    }
    body #amDocIndex .list-group-item i { width: 1.25rem; text-align: center; margin-right: .45rem; color: #0ea5e9; font-size: 1rem; }
    body #amDocIndex .list-group-item.active i { color: #0ea5e9; }

    .am-doc-section { scroll-margin-top: 90px; }
    .am-doc-section .card-header { background: linear-gradient(90deg, #0ea5e9 0%, #51c5fb 100%); color: #fff; }
    .am-doc-section .card-header .doc-icon {
        width: 40px; height: 40px; border-radius: 10px; background: rgba(255,255,255,.20);
        display: inline-flex; align-items: center; justify-content: center; font-size: 1.25rem; margin-right: .65rem;
    }
    .am-doc-h { font-size: .95rem; font-weight: 700; color: #1f2d3d; margin: 1rem 0 .35rem; }
    .am-doc-h i { color: #0ea5e9; margin-right: .35rem; }
    .am-doc-section p, .am-doc-section li { line-height: 1.65; color: #33475b; }
    .am-doc-section table.doc-table th { font-size: .78rem; text-transform: uppercase; letter-spacing: .03em; color: #64748b; }
    .am-doc-section table.doc-table td { font-size: .85rem; vertical-align: middle; }
    .am-doc-pre { background: #1f2937; color: #e5e7eb; border-radius: 8px; padding: .75rem 1rem; font-size: .8rem; overflow-x: auto; }
    .am-doc-pre code { color: inherit; background: transparent; }

    /* Estos estilos "soft" no existen en el tema del panel; se definen aquí con el color del módulo. */
    .am-doc .alert-soft-primary { background: #eff7fb; border-color: #bfe6fa; color: #0b6f9e; }
    .am-doc .alert-soft-info { background: #eef6ff; border-color: #cfe4ff; color: #1d4f8f; }
    .am-doc .alert-soft-warning { background: #fff7e6; border-color: #ffe2a8; color: #8a5a00; }
    .am-doc .alert-soft-danger { background: #fdeeee; border-color: #f8c6c6; color: #9b1c1c; }
    .am-doc .badge-soft-primary { background: #eff7fb; color: #0b6f9e; }
    .am-doc .badge-soft-success { background: #eef9f1; color: #0a7a4f; }
    .am-doc .badge-soft-warning { background: #fff7e6; color: #8a5a00; }
    .am-doc .badge-soft-danger { background: #fdeeee; color: #9b1c1c; }
    .am-doc .btn-xs { padding: .15rem .6rem; font-size: .75rem; }
    .am-doc .btn-white { background: #fff; color: #0b6f9e; border: 1px solid #fff; }
    .am-doc .btn-white:hover { background: #eff7fb; }

    /* Chip de permiso o ruta: siempre oscuro, en todos los módulos. */
    .doc-route {
        display: inline-block; background: #1f2937; color: #93f5c1;
        font-family: SFMono-Regular, Consolas, monospace; font-size: .8rem; padding: .15rem .5rem; border-radius: 6px;
    }

    /* ====== Galería de capturas y visor a pantalla completa ====== */
    .doc-img-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; margin: 1rem 0; }
    @media (max-width: 575.98px) { .doc-img-grid { grid-template-columns: 1fr; } }
    .doc-img-grid .doc-img-item { margin: 0; }
    .doc-img-grid a.doc-img-link { display: block; }
    .doc-img-grid img.doc-img {
        width: 100%; max-height: 320px; object-fit: contain; background: #f8fafc; border: 1px solid #e6eaf1;
        border-radius: 10px; padding: 4px; cursor: zoom-in; transition: transform .15s, box-shadow .15s;
    }
    .doc-img-grid img.doc-img:hover { transform: translateY(-2px); box-shadow: 0 8px 22px rgba(31,42,72,.16); }
    .doc-img-grid figcaption { font-size: .78rem; color: #94a3b8; text-align: center; margin-top: .35rem; }
    .doc-img-fallback {
        border: 2px dashed #c7d2e1; border-radius: 10px; background: #f8fafc; color: #94a3b8; text-align: center;
        padding: 2rem 1rem; font-size: .85rem; min-height: 160px; display: flex; flex-direction: column; gap: .35rem;
        align-items: center; justify-content: center;
    }
    .doc-lightbox {
        position: fixed; inset: 0; z-index: 20000; display: none; flex-direction: column; align-items: center;
        justify-content: center; background: rgba(15, 23, 42, .93); padding: 1rem;
    }
    .doc-lightbox.open { display: flex; }
    .doc-lightbox__stage { width: 95vw; height: 86vh; display: flex; align-items: center; justify-content: center; }
    .doc-lightbox__stage img { width: 100%; height: 100%; object-fit: contain; border-radius: 6px; box-shadow: 0 12px 48px rgba(0,0,0,.55); }
    .doc-lightbox__caption { color: #e5e7eb; margin-top: .65rem; font-size: .9rem; text-align: center; min-height: 1.2em; }
    .doc-lightbox__btn {
        position: absolute; background: rgba(255,255,255,.14); color: #fff; border: 0; cursor: pointer;
        display: flex; align-items: center; justify-content: center; transition: background .15s;
    }
    .doc-lightbox__btn:hover { background: rgba(255,255,255,.28); }
    .doc-lightbox__close { top: 1rem; right: 1.25rem; width: 46px; height: 46px; border-radius: 50%; font-size: 1.7rem; line-height: 1; }
    .doc-lightbox__nav { top: 50%; transform: translateY(-50%); width: 50px; height: 50px; border-radius: 50%; font-size: 1.5rem; }
    .doc-lightbox__prev { left: 1rem; }
    .doc-lightbox__next { right: 1rem; }

    @media (max-width: 991.98px) { body .am-doc .card.am-doc-index { position: static !important; max-height: none; } }
    @media print { .doc-lightbox { display: none !important; } }
</style>
@endpush

@push('script')
{{-- Captura pendiente: deja un marcador con el nombre del archivo que falta. --}}
<script>
    function docImgFallback(img) {
        var fig = img.closest('.doc-img-item');
        if (! fig) { return; }
        var file = img.getAttribute('data-file') || '';
        fig.innerHTML = '<div class="doc-img-fallback">' +
            '<span style="font-size:1.6rem">\u{1F4F7}</span>' +
            '<code>' + file + '</code>' +
            '<span>Captura pendiente de subir</span></div>';
    }
</script>
<script>
    "use strict";
    (function () {
        var lb = document.getElementById('docLightbox');
        if (! lb) { return; }
        var img  = lb.querySelector('.doc-lightbox__stage img');
        var cap  = lb.querySelector('.doc-lightbox__caption');
        var prev = lb.querySelector('.doc-lightbox__prev');
        var next = lb.querySelector('.doc-lightbox__next');
        var list = [], idx = 0;

        function render() {
            var it = list[idx];
            if (! it) { return; }
            img.src = it.src;
            img.alt = it.caption || '';
            cap.textContent = it.caption || '';
            var multi = list.length > 1; // las flechas solo con más de una captura
            prev.style.display = multi ? 'flex' : 'none';
            next.style.display = multi ? 'flex' : 'none';
        }
        function abrir(items, i) { list = items; idx = i; render(); lb.classList.add('open'); document.body.style.overflow = 'hidden'; }
        function cerrar() { lb.classList.remove('open'); document.body.style.overflow = ''; img.src = ''; }
        function mover(d) { if (list.length < 2) { return; } idx = (idx + d + list.length) % list.length; render(); }

        document.addEventListener('click', function (e) {
            var link = e.target.closest('a.doc-img-link');
            if (link) {
                e.preventDefault();
                // Navega dentro de la galería de esa sección, no de toda la página.
                var grid  = link.closest('.doc-img-grid');
                var links = grid ? Array.prototype.slice.call(grid.querySelectorAll('a.doc-img-link')) : [link];
                abrir(links.map(function (l) {
                    return { src: l.getAttribute('href'), caption: l.getAttribute('data-caption') || '' };
                }), links.indexOf(link));
                return;
            }
            if (e.target.closest('.doc-lightbox__prev')) { mover(-1); return; }
            if (e.target.closest('.doc-lightbox__next')) { mover(1); return; }
            if (e.target.closest('.doc-lightbox__close') || e.target === lb || e.target.classList.contains('doc-lightbox__stage')) { cerrar(); }
        });
        document.addEventListener('keydown', function (e) {
            if (! lb.classList.contains('open')) { return; }
            if (e.key === 'Escape') { cerrar(); }
            else if (e.key === 'ArrowLeft') { mover(-1); }
            else if (e.key === 'ArrowRight') { mover(1); }
        });
    })();
</script>
{{-- Ilumina en el índice la sección visible al bajar. En este tema el scroll ocurre en body: ScrollSpy de Bootstrap sobre body. --}}
<script>
    "use strict";
    (function () {
        if (window.bootstrap && bootstrap.ScrollSpy && document.getElementById('amDocIndex')) {
            new bootstrap.ScrollSpy(document.body, { target: '#amDocIndex', offset: 120, rootMargin: '0px 0px -75%' });
            return;
        }
        // Sin Bootstrap: observador propio sobre la ventana.
        var links = Array.prototype.slice.call(document.querySelectorAll('#amDocIndex .list-group-item'));
        var sections = links.map(function (l) { return document.getElementById(l.getAttribute('data-target')); }).filter(Boolean);
        if (! sections.length) { return; }
        function activar(id) { links.forEach(function (l) { l.classList.toggle('active', l.getAttribute('data-target') === id); }); }
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) { if (entry.isIntersecting) { activar(entry.target.id); } });
        }, { rootMargin: '-20% 0px -70% 0px', threshold: 0 });
        sections.forEach(function (s) { observer.observe(s); });
        activar(sections[0].id);
    })();
</script>
@endpush
