<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use Illuminate\Support\Facades\Validator;
use App\Models\Nnapren;
use App\Models\Traslados;
use App\Models\TerceroAsignado;
use App\Models\TerceroVive;
use Barryvdh\Snappy\Facades\SnappyPdf as PDF;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use setasign\Fpdi\Fpdi;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class WSController extends Controller
{
    public function obtenerPaises($id = null)
    {
        if (!empty($id)) {
            $paises = "SELECT * FROM ENROLLMENT.REF_COUNTRY@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM WHERE CODE_COUNTRY = " . $id;
        } else {
            $paises = "SELECT * FROM ENROLLMENT.REF_COUNTRY@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM";
        }
        
        $result = \DB::select($paises);
        $data = ['paises' => $result];
        $message =  ['success'=>[__('Paises')]];
        return ApiHelpers::success($data, $message);
    }

    public function obtenerDepartamentos($id = null)
    {
        if (!empty($id)) {
            $paises = "SELECT * FROM ENROLLMENT.REF_DEPARTMENT@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM WHERE DEPARTMENT_CODE  = " . $id;
        } else {
            $paises = "SELECT * FROM ENROLLMENT.REF_DEPARTMENT@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM";
        }
        
        $result = \DB::select($paises);
        $data = ['departamentos' => $result];
        $message =  ['success'=>[__('Departamento')]];
        return ApiHelpers::success($data, $message);
    }

    public function obtenerMunicipios($id = null, $id2 = null)
    {
        if (!empty($id)) {
            if (!empty($id2)) {
                $paises = "SELECT * FROM ENROLLMENT.REF_MUNICIPALITY@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM WHERE DEPARTMENT_CODE  = " . $id. " AND MUNICIPALITY_CODE  = " . $id2;
            } else {
                $paises = "SELECT * FROM ENROLLMENT.REF_MUNICIPALITY@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM WHERE DEPARTMENT_CODE  = " . $id;
            }
            
        } else {
            $paises = "SELECT * FROM ENROLLMENT.REF_MUNICIPALITY@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM";
        }
        
        $result = \DB::select($paises);
        $data = ['municipios' => $result];
        $message =  ['success'=>[__('Municipios')]];
        return ApiHelpers::success($data, $message);
    }

    public function obtenerBarrios($id = null, $id2 = null, $id3 = null, $id4 = null)
    {
        if (!empty($id)) {
            if (!empty($id2) && empty($id3)) {
                $query = "SELECT * FROM ENROLLMENT.REF_BARRIO@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM 
                          WHERE DEPARTMENT_CODE = :id 
                          AND MUNICIPALITY_CODE = :id2";
                $bindings = ['id' => $id, 'id2' => $id2];
            } elseif (!empty($id2) && !empty($id3) && empty($id4)) {
                $query = "SELECT * FROM ENROLLMENT.REF_BARRIO@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM 
                          WHERE DEPARTMENT_CODE = :id 
                          AND MUNICIPALITY_CODE = :id2 
                          AND CITY_CODE = :id3";
                $bindings = ['id' => $id, 'id2' => $id2, 'id3' => $id3];
            } elseif (!empty($id2) && !empty($id3) && !empty($id4)) {
                $query = "SELECT * FROM ENROLLMENT.REF_BARRIO@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM 
                          WHERE DEPARTMENT_CODE = :id 
                          AND MUNICIPALITY_CODE = :id2 
                          AND CITY_CODE = :id3 
                          AND suburb_code = :id4";
                $bindings = ['id' => $id, 'id2' => $id2, 'id3' => $id3, 'id4' => $id4];
            } else {
                $query = "SELECT * FROM ENROLLMENT.REF_BARRIO@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM 
                WHERE DEPARTMENT_CODE = :id";
                $bindings = ['id' => $id];
            }
        } else {
            $query = "SELECT * FROM ENROLLMENT.REF_BARRIO@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM";
            $bindings = [];
        }
    
        $result = \DB::select($query, $bindings);
        
        $data = ['barrios' => $result];
        $message =  ['success'=>[__('Barrios')]];
        return ApiHelpers::success($data, $message);
    }


    public function obtenerGrupoEtnicos($id = null)
    {
        if (!empty($id)) {
            $paises = "SELECT * FROM ENROLLMENT.REF_GRUPO_ETNICO@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM WHERE GRUPO_ETNICO_CODE  = " . $id;
        } else {
            $paises = "SELECT * FROM ENROLLMENT.REF_GRUPO_ETNICO@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM";
        }
        
        $result = \DB::select($paises);
        $data = ['grupoetnicos' => $result];
        $message =  ['success'=>[__('Grupo Etnicos')]];
        return ApiHelpers::success($data, $message);
    }

    public function obtenerParentesco($id = null)
    {
        if (!empty($id)) {
            $paises = "SELECT * FROM ENROLLMENT.REF_PARENTESCO@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM WHERE PARENTESCO_CODE  = " . $id;
        } else {
            $paises = "SELECT * FROM ENROLLMENT.REF_PARENTESCO@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM";
        }
        
        $result = \DB::select($paises);
        $data = ['parentesco' => $result];
        $message =  ['success'=>[__('Parentesco')]];
        return ApiHelpers::success($data, $message);
    }

    public function obtenerGenero($id = null)
    {
        if (!empty($id)) {
            $paises = "SELECT * FROM ENROLLMENT.REF_PARENTESCO@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM WHERE PARENTESCO_CODE  = " . $id;
        } else {
            $paises = "SELECT * FROM ENROLLMENT.REF_PARENTESCO@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM";
        }
        
        $result = \DB::select($paises);
        $data = ['parentesco' => $result];
        $message =  ['success'=>[__('Parentesco')]];
        return ApiHelpers::success($data, $message);
    }


    public function obtenerCiudadano($id = null)
    {
        if (!empty($id)) {
            $paises = "SELECT * FROM ENROLLMENT.CIUDADANOS@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM WHERE IDENTITY_NUMBER  = " . $id;
        } else {
            $paises = "SELECT * FROM ENROLLMENT.CIUDADANOS@ENROL.NETNLUALB.VCNZVJWP.ORACLEVCN.COM";
        }
        
        $result = \DB::select($paises);
        $data = ['ciudadano' => $result];
        $message =  ['success'=>[__('Ciudadano')]];
        return ApiHelpers::success($data, $message);
    }


    public function PreRegistroNNA(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'DNI_NNA' => 'required'
        ], [
            'DNI_NNA.required' => 'El campo DNI es obligatorio.',
        ]);

        if ($validator->fails()) {
            $error = ['error' => $validator->errors()->all()];
            return ApiHelpers::validation($error);
        }
    
        $existe = Nnapren::where('DNI_NNA', $request->DNI_NNA)->first();

        if (!empty($existe)) {
            $error = ['error' => [__("Ya existe una solicitud de pre-enrolamiento pendiente para este DNI.")]];
            return ApiHelpers::validation($error);
        } else {
        
            $input = $request->all();
            $input['FchDeclaPreRegistroNNA']           =  Carbon::now()->toDateTimeString();
            $input['EstadoDeclaPreRegistroNNA']        = "P";
            $input['FechaProcesaDeclaPreRegistroNNA']  = Carbon::now()->toDateTimeString();

            $datos = Nnapren::create($input);

            if (!empty($input['tercero_a_dni'])) {
                TerceroAsignado::create([
                    'id_prenna'          => $datos->id,
                    'dni'                => $input['tercero_a_dni'],
                    'nombre'             => $input['tercero_a_nombre'] ?? null,
                    'correo'             => $input['tercero_a_correo'] ?? null,
                    'telefono'           => $input['tercero_a_telefono'] ?? null,
                    'domicilio_completo' => $input['tercero_a_domicilio_completo'] ?? null,
                    'departamento_code'  => $input['tercero_a_departamento_code'] ?? null,
                    'departamento_label' => $input['tercero_a_departamento_label'] ?? null,
                    'municipio_code'     => $input['tercero_a_municipio_code'] ?? null,
                    'municipio_label'    => $input['tercero_a_municipio_label'] ?? null,
                    'city_code'          => $input['tercero_a_city_code'] ?? null,
                    'city_label'         => $input['tercero_a_city_label'] ?? null,
                    'barrio_code'        => $input['tercero_a_barrio_code'] ?? null,
                    'barrio_label'       => $input['tercero_a_barrio_label'] ?? null,
                    'direccion_exacta'   => $input['tercero_a_direccion_exacta'] ?? null,
                ]);
            }

            if (!empty($input['tercero_v_dni'])) {
                TerceroVive::create([
                    'id_prenna'          => $datos->id,
                    'dni'                => $input['tercero_v_dni'],
                    'nombre'             => $input['tercero_v_nombre'] ?? null,
                    'correo'             => $input['tercero_v_correo'] ?? null,
                    'telefono'           => $input['tercero_v_telefono'] ?? null,
                    'domicilio_completo' => $input['tercero_v_domicilio_completo'] ?? null,
                    'departamento_code'  => $input['tercero_v_departamento_code'] ?? null,
                    'departamento_label' => $input['tercero_v_departamento_label'] ?? null,
                    'municipio_code'     => $input['tercero_v_municipio_code'] ?? null,
                    'municipio_label'    => $input['tercero_v_municipio_label'] ?? null,
                    'city_code'          => $input['tercero_v_city_code'] ?? null,
                    'city_label'         => $input['tercero_v_city_label'] ?? null,
                    'barrio_code'        => $input['tercero_v_barrio_code'] ?? null,
                    'barrio_label'       => $input['tercero_v_barrio_label'] ?? null,
                    'direccion_exacta'   => $input['tercero_v_direccion_exacta'] ?? null,
                ]);
            }

            // Construir la respuesta con solo el ID y otro campo
            $data = [
                'PreRegistroNNA' => [
                    'id' => $datos->id, // ID del registro
                    'dni_nna' => $datos->DNI_NNA, // Otro campo específico
                ]
            ];
            $message =  ['success'=>[__('Registro Exitoso')]];
            return ApiHelpers::success($data, $message);
        }
    }

    public function addPreRegistroNNA(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'DNI_NNA' => 'required'
        ], [
            'DNI_NNA.required' => 'El campo DNI es obligatorio.',
        ]);

        if ($validator->fails()) {
            $error = ['error' => $validator->errors()->all()];
            return ApiHelpers::validation($error);
        }


        $existe = Nnapren::where('DNI_NNA', $request->DNI_NNA)->first();
        if ($existe) {
            Log::warning('SI Existe Registro DNI_NNA: ', [
                'DNI' => $request->DNI_NNA,
            ]);

            $error = ['error' => [__("Ya existe una solicitud de pre-enrolamiento pendiente para este DNI.")]];
            return ApiHelpers::validation($error);
        } else {
        Log::warning('NO Existe Registro DNI_NNA: ', [
                'DNI' => $request->DNI_NNA,
            ]);

            $input = $request->all();
            $input['FchDeclaPreRegistroNNA']           =  Carbon::now()->toDateTimeString();
            $input['EstadoDeclaPreRegistroNNA']        = "P";
            $input['FechaProcesaDeclaPreRegistroNNA']  = Carbon::now()->toDateTimeString();

            $datos = Nnapren::create($input);

            if (!empty($input['tercero_a_dni'])) {
                TerceroAsignado::create([
                    'id_prenna'          => $datos->id,
                    'dni'                => $input['tercero_a_dni'],
                    'nombre'             => $input['tercero_a_nombre'] ?? null,
                    'correo'             => $input['tercero_a_correo'] ?? null,
                    'telefono'           => $input['tercero_a_telefono'] ?? null,
                    'domicilio_completo' => $input['tercero_a_domicilio_completo'] ?? null,
                    'departamento_code'  => $input['tercero_a_departamento_code'] ?? null,
                    'departamento_label' => $input['tercero_a_departamento_label'] ?? null,
                    'municipio_code'     => $input['tercero_a_municipio_code'] ?? null,
                    'municipio_label'    => $input['tercero_a_municipio_label'] ?? null,
                    'city_code'          => $input['tercero_a_city_code'] ?? null,
                    'city_label'         => $input['tercero_a_city_label'] ?? null,
                    'barrio_code'        => $input['tercero_a_barrio_code'] ?? null,
                    'barrio_label'       => $input['tercero_a_barrio_label'] ?? null,
                    'direccion_exacta'   => $input['tercero_a_direccion_exacta'] ?? null,
                ]);
            }

            if (!empty($input['tercero_v_dni'])) {
                TerceroVive::create([
                    'id_prenna'          => $datos->id,
                    'dni'                => $input['tercero_v_dni'],
                    'nombre'             => $input['tercero_v_nombre'] ?? null,
                    'correo'             => $input['tercero_v_correo'] ?? null,
                    'telefono'           => $input['tercero_v_telefono'] ?? null,
                    'domicilio_completo' => $input['tercero_v_domicilio_completo'] ?? null,
                    'departamento_code'  => $input['tercero_v_departamento_code'] ?? null,
                    'departamento_label' => $input['tercero_v_departamento_label'] ?? null,
                    'municipio_code'     => $input['tercero_v_municipio_code'] ?? null,
                    'municipio_label'    => $input['tercero_v_municipio_label'] ?? null,
                    'city_code'          => $input['tercero_v_city_code'] ?? null,
                    'city_label'         => $input['tercero_v_city_label'] ?? null,
                    'barrio_code'        => $input['tercero_v_barrio_code'] ?? null,
                    'barrio_label'       => $input['tercero_v_barrio_label'] ?? null,
                    'direccion_exacta'   => $input['tercero_v_direccion_exacta'] ?? null,
                ]);
            }

            // Construir la respuesta con solo el ID y otro campo
            $data = [
                'PreRegistroNNA' => [
                    'id' => $datos->id, // ID del registro
                    'dni_nna' => $datos->DNI_NNA, // Otro campo específico
                ]
            ];
            $message =  ['success'=>[__('Registro Exitoso')]];
            return ApiHelpers::success($data, $message);
        }
    }


    public function obtenerPreRegistroNNA($id = null)
    {
        if (empty($id)) {
            $error = ['error' => [__('Ingresar el DNI a consultar.')]];
            return ApiHelpers::validation($error);
        }
    
        $nnapren = Nnapren::with(['terceroAsignado', 'terceroVive'])
                    ->where('DNI_NNA', $id)
                    ->first();
    
        $data = ['PreRegistroNNA' => $nnapren];
        $message = ['success' => [__('PreRegistroNNA')]];
        return ApiHelpers::success($data, $message);
    }
    
    public function addTraslado(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'dni' => 'required'
        ], [
            'dni.required' => 'El campo DNI es obligatorio.',
        ]);

        if ($validator->fails()) {
            $error = ['error' => $validator->errors()->all()];
            return ApiHelpers::validation($error);
        }
 

        $existe = Traslados::where('num_secuencia', $request->num_secuencia)->first();
        if ($existe) {
            $error = ['error' => [__("Ya existe numero de secuencia para el traslado.")]];
            return ApiHelpers::validation($error);
        } else {
       
            $input = $request->all();
            $input['fecha_inicio_gestion']           =  Carbon::now()->toDateTimeString();
            $input['estatus']        = 0; // 0 pendiente

            $datos = Traslados::create($input);

            // Construir la respuesta con solo el ID y otro campo
            $data = [
                'Traslado' => [
                    'id' => $datos->id, // ID del registro
                    'dni' => $datos->dni, // Otro campo específico
                ]
            ];
            $message =  ['success'=>[__('Registro de Traslado Exitoso')]];
            return ApiHelpers::success($data, $message);
        }
    }
    
    public function obtenerTraslado($id = null)
    {
        if (empty($id)) {
            $error = ['error' => [__('Ingresar el DNI a consultar.')]];
            return ApiHelpers::validation($error);
        }
    
        $traslado = Traslados::select(
            'dni',
            'num_secuencia',
            'codigo_departamento_origen',
            'nombre_departamento_origen',
            'codigo_municipio_origen',
            'nombre_municipio_origen',
            'codigo_centro_entrega_origen',
            'nombre_centro_entrega_origen',
            'codigo_departamento_destino',
            'nombre_departamento_destino',
            'codigo_municipio_destino',
            'nombre_municipio_destino',
            'codigo_centro_entrega_destino',
            'nombre_centro_entrega_destino',
            'correo',
            'telefono',
            'fecha_inicio_gestion',
            'estatus'
        )
        ->where('dni', $id)
        ->first();
    
        if (!$traslado) {
            $error = ['error' => [__('No se encontró traslado con ese DNI.')]];
            return ApiHelpers::validation($error);
        }
    
        $data = ['Traslado' => $traslado];
        $message = ['success' => [__('Traslado encontrado correctamente')]];
        return ApiHelpers::success($data, $message);
    }





    public function obtenerCertificadoNacimiento($id = null)
    {
        $xmlBody = '
            <Qry_CertificadoNacimiento xmlns="http://servicios.rnp.hn/">
                <NumeroIdentidad>' . $id . '</NumeroIdentidad>
                <CodigoInstitucion>' . env('CodigoInstitucion') . '</CodigoInstitucion>
                <CodigoSeguridad>' . env('CodigoSeguridad') . '</CodigoSeguridad>
                <UsuarioInstitucion>' . env('UsuarioInstitucion') . '</UsuarioInstitucion>
            </Qry_CertificadoNacimiento>';

        $response = $this->makeSoapRequest('Qry_CertificadoNacimiento', $xmlBody, env('wsRNP_I'), "I");

        if (isset($response['error'])) {
            return response()->json(['error' => $response['error']], 500);
        }

        return ApiHelpers::success([$response], ['success' => ['Certificado Nacimiento']]);
    }
    


    public function obtenerValidarCertificado($id = null)
    {
        $xmlBody = '
            <Qry_ValidarCertificado xmlns="http://servicios.rnp.hn/">
                <codigoQR>http://qr.rnp.hn/validarcertificados.aspx?id=' . $id . '</codigoQR>
                <CodigoInstitucion>' . env('CodigoInstitucion') . '</CodigoInstitucion>
                <CodigoSeguridad>' . env('CodigoSeguridad') . '</CodigoSeguridad>
                <UsuarioInstitucion>' . env('UsuarioInstitucion') . '</UsuarioInstitucion>
            </Qry_ValidarCertificado>';

        $response = $this->makeSoapRequest('Qry_ValidarCertificado', $xmlBody, env('wsRNP_I'), "I");
    
        if (isset($response['error'])) {
            return response()->json(['error' => $response['error']], 500);
        }
    
        $pdfBase64 = $response->Certificado ?? null;
    
        if (!$pdfBase64) {
            return response()->json(['error' => 'No se encontró el PDF en la respuesta.'], 500);
        }
    
        // Decodificar el PDF original
        $pdfBinary = base64_decode($pdfBase64);
        $tempPdfPath = storage_path('app/temp_certificado.pdf');
        file_put_contents($tempPdfPath, $pdfBinary);
    
        // Crear instancia mPDF
        $mpdf = new Mpdf([
            'tempDir' => storage_path('app/mpdf_tmp'),
        ]);
    
        // Importar el PDF original
        $pageCount = $mpdf->SetSourceFile($tempPdfPath);
        $marcaAguaPath = public_path('images/MarcaAgua_ActaRNP.png');
    
        for ($i = 1; $i <= $pageCount; $i++) {
            $templateId = $mpdf->ImportPage($i);
            $mpdf->UseTemplate($templateId);
    
            // 📌 Agregar la marca de agua centrada
            $pageWidth = $mpdf->w;
            $pageHeight = $mpdf->h;
            $marcaAncho = $pageWidth * 0.6; // tamaño relativo
            $marcaAlto = $marcaAncho;       // proporcional
    
            $x = ($pageWidth - $marcaAncho) / 2;
            $y = ($pageHeight - $marcaAlto) / 2;
    
            // Dibujar imagen de marca de agua con transparencia
            $mpdf->Image($marcaAguaPath, $x, $y, $marcaAncho, $marcaAlto, 'png', '', true, false, 0.15, 'C');
    
            if ($i < $pageCount) {
                $mpdf->AddPage();
            }
        }
    
        // Guardar el nuevo PDF
        $finalPdfPath = storage_path('app/certificado_marcado.pdf');
        $mpdf->Output($finalPdfPath, Destination::FILE);
    
        // Convertir a Base64
        $pdfWithWatermarkBase64 = base64_encode(file_get_contents($finalPdfPath));
    
        // Limpiar archivos temporales
        @unlink($tempPdfPath);
        @unlink($finalPdfPath);
        
        $resultado = [
            'Certificado' => (string) $pdfWithWatermarkBase64,
        
            'GUID' => is_array($response->GUID)
                ? $response->GUID[0]
                : (string) $response->GUID,
        
            'DetalleError' => is_object($response->DetalleError)
                ? $response->DetalleError
                : (object) []
        ];
        
        return ApiHelpers::success([$resultado], ['success' => ['Validar Nacimiento']]);
    
    }

    
    public function obtenerValidarCertificadoSinMarca($id = null)
    {
        $xmlBody = '
            <Qry_ValidarCertificado xmlns="http://servicios.rnp.hn/">
                <codigoQR>http://qr.rnp.hn/validarcertificados.aspx?id=' . $id . '</codigoQR>
                <CodigoInstitucion>' . env('CodigoInstitucion') . '</CodigoInstitucion>
                <CodigoSeguridad>' . env('CodigoSeguridad') . '</CodigoSeguridad>
                <UsuarioInstitucion>' . env('UsuarioInstitucion') . '</UsuarioInstitucion>
            </Qry_ValidarCertificado>';

        $response = $this->makeSoapRequest('Qry_ValidarCertificado', $xmlBody, env('wsRNP_I'), "I");

        if (isset($response['error'])) {
            return response()->json(['error' => $response['error']], 500);
        }

        return ApiHelpers::success([$response], ['success' => ['Validar Certificado']]);
    }
    
    
    public function obtenerDNIParaTraslado($id = null)
    {
        $xmlBody = '
            <Lst_Obtener_DNIParaTraslado xmlns="http://servicios.rnp.hn/">
                <NumeroIdentidad>' . $id . '</NumeroIdentidad>
                <CodigoInstitucion>' . env('CodigoInstitucion') . '</CodigoInstitucion>
                <CodigoSeguridad>' . env('CodigoSeguridad') . '</CodigoSeguridad>
                <UsuarioInstitucion>' . env('UsuarioInstitucion') . '</UsuarioInstitucion>
            </Lst_Obtener_DNIParaTraslado>';

        $response = $this->makeSoapRequest('Lst_Obtener_DNIParaTraslado', $xmlBody, env('wsRNP_I'), "I");

        if (isset($response['error'])) {
            return response()->json(['error' => $response['error']], 500);
        }
        
        
        return ApiHelpers::success([$response], ['success' => ['DNI Para Traslado']]);
    }
    
    public function obtenerCentrosDeEntrega(Request $request)
    {
        $xmlBody = '
            <Lst_Obtener_CentrosDeEntrega xmlns="http://servicios.rnp.hn/">
               <CodigoDepartamento>' . $request->CodigoDepartamento . '</CodigoDepartamento>
                <CodigoMunicipio>' . $request->CodigoMunicipio . '</CodigoMunicipio>
                <MaxCount>' . $request->MaxCount . '</MaxCount>
                <SkipCount>' . $request->SkipCount . '</SkipCount>
                <Sorting>' . $request->Sorting . '</Sorting>
                <CodigoInstitucion>' . env('CodigoInstitucion') . '</CodigoInstitucion>
                <CodigoSeguridad>' . env('CodigoSeguridad') . '</CodigoSeguridad>
                <UsuarioInstitucion>' . env('UsuarioInstitucion') . '</UsuarioInstitucion>
            </Lst_Obtener_CentrosDeEntrega>';

        $response = $this->makeSoapRequest('Lst_Obtener_CentrosDeEntrega', $xmlBody, env('wsRNP_I'), "I");

        if (isset($response['error'])) {
            return response()->json(['error' => $response['error']], 500);
        }
        
        return ApiHelpers::success([$response], ['success' => ['Centros De Entrega']]);

    }
    
    
    public function obtenerValidarCertificadoNOOOO($id = null)
    {

        $curl = curl_init();
        
        curl_setopt_array($curl, array(
          CURLOPT_URL => env('wsRNP_WebQR'),
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_SSL_VERIFYHOST => false,
          CURLOPT_SSL_VERIFYPEER => false,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_POST => true,
          CURLOPT_POSTFIELDS => '<?xml version="1.0" encoding="utf-8"?>
        <soap12:Envelope xmlns:soap12="http://www.w3.org/2003/05/soap-envelope">
          <soap12:Body>
            <tns:ValidarCertificado xmlns:tns="http://tempuri.org/">
              <tns:titulo>' . $id . '</tns:titulo>
            </tns:ValidarCertificado>
          </soap12:Body>
        </soap12:Envelope>',
          CURLOPT_HTTPHEADER => array(
            'Content-Type: application/soap+xml; charset=utf-8'
          ),
        ));
        
        $response = curl_exec($curl);
        
        if (curl_errno($curl)) {
            $error_msg = curl_error($curl);
            curl_close($curl);
            die("Error en la solicitud CURL: $error_msg");
        }
        
        curl_close($curl);
        
        // Procesar la respuesta XML
        try {
            $xml = simplexml_load_string($response);
            $namespaces = $xml->getNamespaces(true);
            $body = $xml->children($namespaces['soap'])->Body;
            $responseBody = $body->children($namespaces[''])->{'ValidarCertificadoResponse'};
        } catch (\Throwable $e) {
            die("Error procesando la respuesta XML: " . $e->getMessage());
        }

        $certificado = $responseBody->{'ValidarCertificadoResult'};

        $data = ['Certificado' => $certificado];
        $message = ['success' => [__('Validar Certificado')]];
        return ApiHelpers::success($data, $message);

    }



    
    public function obtenerArbolGenealogico($id = null)
    {
        $xmlBody = '
            <Qry_ArbolGenealogico xmlns="http://servicios.rnp.hn/">
                <identidad>' . $id . '</identidad>
                <CodigoInstitucion>' . env('CodigoInstitucion') . '</CodigoInstitucion>
                <CodigoSeguridad>' . env('CodigoSeguridad') . '</CodigoSeguridad>
                <UsuarioInstitucion>' . env('UsuarioInstitucion') . '</UsuarioInstitucion>
            </Qry_ArbolGenealogico>';

        $response = $this->makeSoapRequest('Qry_ArbolGenealogico', $xmlBody, env('wsRNP_I'), "I");

        if (isset($response['error'])) {
            return response()->json(['error' => $response['error']], 500);
        }

        return ApiHelpers::success([$response], ['success' => ['Arbol Genealogico']]);
    }
    
    public function obtenerArbolGenNuclear($id = null)
    {
        $xmlBody = '
            <Qry_ArbolGenNuclear xmlns="http://servicios.rnp.hn/">
                <identidad>' . $id . '</identidad>
                <CodigoInstitucion>' . env('CodigoInstitucion') . '</CodigoInstitucion>
                <CodigoSeguridad>' . env('CodigoSeguridad') . '</CodigoSeguridad>
                <UsuarioInstitucion>' . env('UsuarioInstitucion') . '</UsuarioInstitucion>
            </Qry_ArbolGenNuclear>';

        $response = $this->makeSoapRequest('Qry_ArbolGenNuclear', $xmlBody, env('wsRNP_I'), "I");

        if (isset($response['error'])) {
            return response()->json(['error' => $response['error']], 500);
        }

        return ApiHelpers::success([$response], ['success' => ['Arbol Genealogico']]);
    }

    public function obtenerArbolGenealogicoPost(Request $request)
    {
        $xmlBody = '
            <Qry_ArbolGenNuclear xmlns="http://servicios.rnp.hn/">
                <identidad>' . $request->dni . '</identidad>
                <CodigoInstitucion>' . env('CodigoInstitucion') . '</CodigoInstitucion>
                <CodigoSeguridad>' . env('CodigoSeguridad') . '</CodigoSeguridad>
                <UsuarioInstitucion>' . env('UsuarioInstitucion') . '</UsuarioInstitucion>
            </Qry_ArbolGenNuclear>';

        $response = $this->makeSoapRequest('Qry_ArbolGenNuclear', $xmlBody, env('wsRNP_I'), "I");

        if (isset($response['error'])) {
            return response()->json(['error' => $response['error']], 500);
        }

        return ApiHelpers::success([$response], ['success' => ['Arbol Genealogico']]);
    }
    
    public function ObtenerExpedientes(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'idExpediente' => 'required|string',
        ]);
    
        if ($validator->fails()) {
            return ApiHelpers::validation([
                'error' => $validator->errors()->all()
            ]);
        }
    
        $idExpediente = $request->idExpediente;
    
        $xmlBody = '
            <Lst_ExpedienteCODEX xmlns="http://servicios.rnp.hn/">
                <IdExpediente>' . htmlspecialchars($idExpediente, ENT_XML1, 'UTF-8') . '</IdExpediente>
                <CodigoInstitucion>' . env('CodigoInstitucion') . '</CodigoInstitucion>
                <CodigoSeguridad>' . env('CodigoSeguridad') . '</CodigoSeguridad>
                <UsuarioInstitucion>' . env('UsuarioInstitucion') . '</UsuarioInstitucion>
            </Lst_ExpedienteCODEX>';
    
        $response = $this->makeSoapRequest(
            'Lst_ExpedienteCODEX',
            $xmlBody,
            env('wsRNP_I'),
            'I'
        );
    
        // Convertir objetos stdClass y estructuras SOAP a arreglo
        $response = json_decode(json_encode($response), true);
    
        if (isset($response['error'])) {
            return response()->json([
                'error' => $response['error']
            ], 500);
        }
    
        if (isset($response['ExpedienteEstado'])) {
            $expedienteEstado = $response['ExpedienteEstado'];
    
            $estadoOriginal = $expedienteEstado['Estado'] ?? null;
            $traduccion = $expedienteEstado['Traduccion'] ?? null;
    
            // Eliminar primero los campos originales
            unset(
                $expedienteEstado['Estado'],
                $expedienteEstado['Traduccion']
            );
    
            // Crear los campos con los nombres requeridos
            $expedienteEstado['EstadoOld'] = $estadoOriginal;
            $expedienteEstado['Estado'] = $traduccion;
    
            $response['ExpedienteEstado'] = $expedienteEstado;
        }
    
        return ApiHelpers::success(
            [$response],
            ['success' => ['Lst_ExpedienteCODEX']]
        );
    }


    public function obtenerInscripcionNacimiento($id = null)
    {
        $xmlBody = '
            <Qry_InscripcionNacimiento xmlns="http://servicios.rnp.hn/">
                <NumeroIdentidad>' . $id . '</NumeroIdentidad>
                <CodigoInstitucion>' . env('CodigoInstitucion') . '</CodigoInstitucion>
                <CodigoSeguridad>' . env('CodigoSeguridad') . '</CodigoSeguridad>
                <UsuarioInstitucion>' . env('UsuarioInstitucion') . '</UsuarioInstitucion>
            </Qry_InscripcionNacimiento>';

        $response = $this->makeSoapRequest('Qry_InscripcionNacimiento', $xmlBody, env('wsRNP_I'), "I");

        if (isset($response['error'])) {
            return response()->json(['error' => $response['error']], 500);
        }

        $fechan = $response->FechaDeNacimiento ?? null;

        $edadAnios = null;
        $edadMeses = null;

        if ($fechan) {
            $fechaNacimiento = Carbon::parse($fechan);
            $edadAnios = $fechaNacimiento->age; // años completos
            $edadMeses = intval($fechaNacimiento->diffInMonths(Carbon::now())); // meses totales como entero
        }

        return ApiHelpers::success([
            'InscripcionNacimiento' => $response,
            'Edad' => $edadAnios,
            'EdadMeses' => $edadMeses,
            'FechaServidor' => Carbon::now()->format('d-m-Y')
        ], ['success' => ['Inscripción de Nacimiento']]);


    }

   public function obtenerValidacionDNI($id = null)
    {
        $r = $this->consultarDNIxQR('http://www.rnp.hn/valida/' . $id);

        if (!$r['ok']) {
            return response()->json(['message' => $r['message']], $r['status']);
        }

        $datadirec = $r['data'];
        $dni = $r['dni'];

        $xmlBodyFoto = '
            <Qry_FotoInscrito xmlns="http://servicios.rnp.hn/">
                <NumeroIdentidad>' . $dni . '</NumeroIdentidad>
                <CodigoInstitucion>' . env('CodigoInstitucion') . '</CodigoInstitucion>
                <CodigoSeguridad>' . env('CodigoSeguridad') . '</CodigoSeguridad>
                <UsuarioInstitucion>' . env('UsuarioInstitucion') . '</UsuarioInstitucion>
            </Qry_FotoInscrito>';

        $dataFoto = $this->makeSoapRequest('Qry_FotoInscrito', $xmlBodyFoto, env('wsRNP_I'), "I");
        $foto = is_object($dataFoto) ? ($dataFoto->Foto ?? null) : null;

        $html = view('carnet', compact('datadirec', 'foto'))->render();
        $pdf = Pdf::loadHTML($html);
        $pdf->setTimeout(300);
        $base64Pdf = base64_encode($pdf->output());

        return ApiHelpers::success([$base64Pdf], ['success' => [__('Validacion DNI')]]);
    }

    public function obtenerIdentidadxCodigoBarras(Request $request)
    {
        $validator = Validator::make($request->all(), ['LinkCB' => 'required']);
        if ($validator->fails()) {
            return ApiHelpers::validation(['error' => $validator->errors()->all()]);
        }

        $r = $this->consultarDNIxQR((string) $request->LinkCB);

        if (!$r['ok']) {
            return response()->json(['message' => $r['message']], $r['status']);
        }

        return ApiHelpers::success([
            'IdentidadxCodigoBarras' => $r['data'],
            'Aviso' => $r['aviso'],
            'FechaServidor' => Carbon::now()->format('d-m-Y')
        ], ['success' => ['Identidad por Código de Barras']]);
    }

    /**
     * Único punto que consume qry_RecuperaDNIxQR.
     * Éxito: TipoDeError vacío o NIV y DNI de 13 dígitos. NIV se devuelve como aviso.
     * Cualquier otro código (SSI o desconocido) es error.
     */
    private function consultarDNIxQR(string $codigoQR): array
    {
        $xmlBody = '
            <qry_RecuperaDNIxQR xmlns="http://servicios.rnp.hn/">
                <CodigoQR>' . htmlspecialchars($codigoQR, ENT_XML1, 'UTF-8') . '</CodigoQR>
                <CodigoInstitucion>' . env('CodigoInstitucion') . '</CodigoInstitucion>
                <CodigoSeguridad>' . env('CodigoSeguridad') . '</CodigoSeguridad>
                <UsuarioInstitucion>' . env('UsuarioInstitucion') . '</UsuarioInstitucion>
            </qry_RecuperaDNIxQR>';

        $response = $this->makeSoapRequest('qry_RecuperaDNIxQR', $xmlBody, env('wsRNP_I'), 'I');

        if (is_array($response) && isset($response['error'])) {
            Log::error('qry_RecuperaDNIxQR: fallo en la consulta', ['detalle' => $response['error']]);
            return ['ok' => false, 'status' => 502, 'message' => 'No se pudo consultar el servicio de identidades.'];
        }

        if (empty($response)) {
            return ['ok' => false, 'status' => 404, 'message' => 'No se encontró identidad para el código de barras proporcionado.'];
        }

        $dni  = $this->textoSoap($response->DNI ?? null);
        $tipo = strtoupper($this->textoSoap($response->ErrData->TipoDeError ?? null));
        $desc = $this->textoSoap($response->ErrData->DescripcionError ?? null);

        $codigosOk = ['', 'NIV'];
        $dniValido = (bool) preg_match('/^\d{13}$/', $dni);

        if (!$dniValido || !in_array($tipo, $codigosOk, true)) {
            Log::warning('qry_RecuperaDNIxQR rechazado', [
                'codigo' => $codigoQR,
                'tipo'   => $tipo,
                'motivo' => $desc,
            ]);
            return [
                'ok'      => false,
                'status'  => 404,
                'message' => $desc !== '' ? $desc : 'No se encontró identidad para el código de barras proporcionado.',
            ];
        }

        return [
            'ok'     => true,
            'status' => 200,
            'data'   => $response,
            'dni'    => $dni,
            'aviso'  => $tipo === 'NIV' && $desc !== '' ? $desc : null,
        ];
    }

    /**
     * Convierte un nodo SOAP (SimpleXMLElement, stdClass, array o escalar) a texto.
     */
    private function textoSoap($valor): string
    {
        if ($valor === null) {
            return '';
        }
        if (is_scalar($valor) || $valor instanceof \SimpleXMLElement) {
            return trim((string) $valor);
        }
        $arr = (array) $valor;
        $primero = reset($arr);
        return is_scalar($primero) ? trim((string) $primero) : '';
    }

    public function obtenerComparaFotoInscrito(Request $request)
    {
	$validator = Validator::make($request->all(), [
            'NumeroIdentidad' => 'required',
            'imgFoto' => 'required'
        ]);
        if ($validator->fails()) {
            return ApiHelpers::validation(['error' => $validator->errors()->all()]);
        }

        $xmlBody = '
            <Qry_ComparaFotoInscrito xmlns="http://servicios.rnp.hn/">
                <NumeroIdentidad>' . $request->NumeroIdentidad . '</NumeroIdentidad>
                <imgFoto>' . $request->imgFoto . '</imgFoto>
                <CodigoInstitucion>' . env('CodigoInstitucion') . '</CodigoInstitucion>
                <CodigoSeguridad>' . env('CodigoSeguridad') . '</CodigoSeguridad>
                <UsuarioInstitucion>' . env('UsuarioInstitucion') . '</UsuarioInstitucion>
            </Qry_ComparaFotoInscrito>';

        $response = $this->makeSoapRequest('Qry_ComparaFotoInscrito', $xmlBody, env('wsRNP_I'), "I");

        if (isset($response['error'])) {

            return response()->json(['error' => $response['error']], 500);
        }

        return ApiHelpers::success([
            'ComparaFotoInscrito' => $response,
            'FechaServidor' => Carbon::now()->format('d-m-Y')
        ], ['success' => ['Comparación de Foto de Inscrito']]);
    }

    public function obtenerInfoCompletaInscripcion($id = null)
    {
        $xmlBody = '
            <Qry_InfCompletaInscripcion xmlns="http://servicios.rnp.hn/">
                <NumeroIdentidad>' . $id . '</NumeroIdentidad>
                <CodigoInstitucion>' . env('CodigoInstitucion') . '</CodigoInstitucion>
                <CodigoSeguridad>' . env('CodigoSeguridad') . '</CodigoSeguridad>
                <UsuarioInstitucion>' . env('UsuarioInstitucion') . '</UsuarioInstitucion>
            </Qry_InfCompletaInscripcion>';

        $response = $this->makeSoapRequest('Qry_InfCompletaInscripcion', $xmlBody, env('wsRNP_I'), "I");

        if (isset($response['error'])) {
            return response()->json(['error' => $response['error']], 500);
        }

        return ApiHelpers::success([
            'InfoCompletaInscripcion' => $response,
            'FechaServidor' => Carbon::now()->format('d-m-Y')
        ], ['success' => ['Información Completa de Inscripción']]);
    }



    

    // PARA KIOSKO    
    public function DefuncionesKiosko($id = null)
    {
        $parametros = "
            <NumeroIdentidad>".$id."</NumeroIdentidad>
            <CodigoInstitucion>" . env('CodigoInstitucion_Kiosko') . "</CodigoInstitucion>
            <CodigoSeguridad>" . env('CodigoSeguridad_Kiosko') . "</CodigoSeguridad>
            <UsuarioInstitucion>" . env('UsuarioInstitucion_Kiosko') . "</UsuarioInstitucion>
        ";
        
        $data = [$this->realizarSolicitudSOAP('lst_Defunciones', $parametros)];
        $message = ['success' => [__('Defunciones')]];
        return ApiHelpers::success($data, $message);
    }
    
    public function MatrimoniosKiosko($id = null)
    {
        $parametros = "
            <NumeroIdentidad>".$id."</NumeroIdentidad>
            <CodigoInstitucion>" . env('CodigoInstitucion_Kiosko') . "</CodigoInstitucion>
            <CodigoSeguridad>" . env('CodigoSeguridad_Kiosko') . "</CodigoSeguridad>
            <UsuarioInstitucion>" . env('UsuarioInstitucion_Kiosko') . "</UsuarioInstitucion>
        ";
        
        $data = [$this->realizarSolicitudSOAP('lst_Matrimonios', $parametros)];
        $message = ['success' => [__('Matrimonios')]];
        return ApiHelpers::success($data, $message);
    }


    public function ArbolGenealogicoKiosko($id = null)
    {
        $parametros = "
            <identidad>".$id."</identidad>
            <CodigoInstitucion>" . env('CodigoInstitucion_Kiosko') . "</CodigoInstitucion>
            <CodigoSeguridad>" . env('CodigoSeguridad_Kiosko') . "</CodigoSeguridad>
            <UsuarioInstitucion>" . env('UsuarioInstitucion_Kiosko') . "</UsuarioInstitucion>
        ";
        
        $data = [$this->realizarSolicitudSOAP('Qry_ArbolGenealogico', $parametros)];
        $message = ['success' => [__('Arbol Genealogico')]];
        return ApiHelpers::success($data, $message);
    }

    public function ComparaFotoInscritoKiosko(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'NumeroIdentidad' => 'required',
            'imgFoto' => 'required'
        ]);
        if ($validator->fails()) {
            return ApiHelpers::validation(['error' => $validator->errors()->all()]);
        }

        $parametros = "
            <NumeroIdentidad>".$request->NumeroIdentidad."</NumeroIdentidad>
            <imgFoto>".$request->imgFoto."</imgFoto>
            <CodigoInstitucion>" . env('CodigoInstitucion_Kiosko') . "</CodigoInstitucion>
            <CodigoSeguridad>" . env('CodigoSeguridad_Kiosko') . "</CodigoSeguridad>
            <UsuarioInstitucion>" . env('UsuarioInstitucion_Kiosko') . "</UsuarioInstitucion>
        ";
        
        $data = [$this->realizarSolicitudSOAP('Qry_ComparaFotoInscrito', $parametros)];
        $message = ['success' => [__('Compara Foto Inscrito')]];
        return ApiHelpers::success($data, $message);
    }

    public function ComparaHuellaInscritoKiosko(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'NumeroIdentidad' => 'required',
            'imgHuella' => 'required'
        ]);
        if ($validator->fails()) {
            return ApiHelpers::validation(['error' => $validator->errors()->all()]);
        }

        $parametros = "
            <NumeroIdentidad>".$request->numeroIdentidad."</NumeroIdentidad>
            <imgHuella>".$request->imgHuella."</imgHuella>
            <Digito>0</Digito>
            <CodigoInstitucion>" . env('CodigoInstitucion_Kiosko') . "</CodigoInstitucion>
            <CodigoSeguridad>" . env('CodigoSeguridad_Kiosko') . "</CodigoSeguridad>
            <UsuarioInstitucion>" . env('UsuarioInstitucion_Kiosko') . "</UsuarioInstitucion>
        ";
        
        $data = [$this->realizarSolicitudSOAP('Qry_ComparaHuellaInscrito', $parametros)];
        $message = ['success' => [__('Compara Huella Inscrito')]];
        return ApiHelpers::success($data, $message);
    }

    public function CertificadoMatrimonioKiosko(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'numeroIdentidad' => 'required',
            'identidadConsultante' => 'required',
            'numeroRecibo' => 'required'
        ]);
        if ($validator->fails()) {
            return ApiHelpers::validation(['error' => $validator->errors()->all()]);
        }

        $parametros = "
            <NumeroIdentidad>".$request->numeroIdentidad."</NumeroIdentidad>
            <identidadConsultante>".$request->identidadConsultante."</identidadConsultante>
            <NumeroRecibo>".$request->numeroRecibo."</NumeroRecibo>
            <CodigoInstitucion>" . env('CodigoInstitucion_Kiosko') . "</CodigoInstitucion>
            <CodigoSeguridad>" . env('CodigoSeguridad_Kiosko') . "</CodigoSeguridad>
            <UsuarioInstitucion>" . env('UsuarioInstitucion_Kiosko') . "</UsuarioInstitucion>
        ";
        
        $data = [$this->realizarSolicitudSOAP('Qry_CertificadoMatrimonio', $parametros)];
        $message = ['success' => [__('Certificado Matrimonio')]];
        return ApiHelpers::success($data, $message);
    }


    public function ListaKioskos()
    {
        $parametros = "
            <CodigoInstitucion>" . env('CodigoInstitucion_Kiosko') . "</CodigoInstitucion>
            <CodigoSeguridad>" . env('CodigoSeguridad_Kiosko') . "</CodigoSeguridad>
            <UsuarioInstitucion>" . env('UsuarioInstitucion_Kiosko') . "</UsuarioInstitucion>
        ";
        
        $data = [$this->realizarSolicitudSOAP('lst_Kioscos', $parametros)];
        $message = ['success' => [__('Lista de Kioskos')]];
        return ApiHelpers::success($data, $message);
    }


    public function LugaresdeEntregaDNIKiosko($id = null)
    {
        $parametros = "
            <CodigoKiosco>".$id."</CodigoKiosco>
            <CodigoInstitucion>" . env('CodigoInstitucion_Kiosko') . "</CodigoInstitucion>
            <CodigoSeguridad>" . env('CodigoSeguridad_Kiosko') . "</CodigoSeguridad>
            <UsuarioInstitucion>" . env('UsuarioInstitucion_Kiosko') . "</UsuarioInstitucion>
        ";
        
        $data = [$this->realizarSolicitudSOAP('lst_LugaresEntregaDNI', $parametros)];
        $message = ['success' => [__('Lugares  de Entrega DNI')]];
        return ApiHelpers::success($data, $message);
    }

    public function RecuperarUltimoDNIKiosko($id = null)
    {
        $parametros = "
            <identidad>".$id."</identidad>
            <CodigoInstitucion>" . env('CodigoInstitucion_Kiosko') . "</CodigoInstitucion>
            <CodigoSeguridad>" . env('CodigoSeguridad_Kiosko') . "</CodigoSeguridad>
            <UsuarioInstitucion>" . env('UsuarioInstitucion_Kiosko') . "</UsuarioInstitucion>
        ";
        
        $data = [$this->realizarSolicitudSOAP('RecuperarUltimoDNI', $parametros)];
        $message = ['success' => [__('Ultimo DNI')]];
        return ApiHelpers::success($data, $message);
    }

    public function crearReciboTGRKiosko(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'numeroIdentidad' => 'required',
            'esTerceraEdad' => 'required',
            'tipoCertificacion' => 'required',
            'montoTotal' => 'required'
        ]);
        if ($validator->fails()) {
            return ApiHelpers::validation(['error' => $validator->errors()->all()]);
        }



        $curl = curl_init();
curl_setopt_array($curl, array(
    CURLOPT_URL => 'https://soapservices.rnp.hn/API/WSkioskos.asmx',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => '',
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_TIMEOUT => 0,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => 'POST',
    CURLOPT_POSTFIELDS => '<?xml version="1.0" encoding="utf-8"?>
<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">
    <soap:Body>
        <crearReciboTGR1 xmlns="http://servicios.rnp.hn/">
            <identidad>0501199503745</identidad>
            <EsTerceraEdad>false</EsTerceraEdad>
            <TipoCertificacion>1</TipoCertificacion>
            <MontoTotal>200</MontoTotal>
            <CodigoInstitucion>APP$1N2.0</CodigoInstitucion>
            <CodigoSeguridad>EC76FBF321184A7FA6C29EE73427C31E</CodigoSeguridad>
            <UsuarioInstitucion>REPODNI</UsuarioInstitucion>
        </crearReciboTGR1>
    </soap:Body>
</soap:Envelope>',
    CURLOPT_HTTPHEADER => array(
        'Content-Type: text/xml; charset=utf-8',
        'SOAPAction: http://servicios.rnp.hn/crearReciboTGR1'
    ),
));

$response = curl_exec($curl);

if (curl_errno($curl)) {
    $error_msg = curl_error($curl);
    curl_close($curl);
    return response()->json(['error' => "Error en la solicitud CURL: $error_msg"], 500);
}

curl_close($curl);

// Convertir la respuesta XML en un objeto
$xml = simplexml_load_string($response, "SimpleXMLElement", LIBXML_NOCDATA);
$json = json_encode($xml);
$array = json_decode($json, true);

// Extraer el contenido de "crearReciboTGR1Result"
$body = $array['soap:Body'] ?? [];
$responseData = $body['crearReciboTGR1Response']['crearReciboTGR1Result'] ?? [];

return response()->json($responseData);

    }

    public function RecuperarReciboTGR1Kiosko(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'numeroIdentidad' => 'required',
            'numeroRecibo' => 'required'
        ]);
        if ($validator->fails()) {
            return ApiHelpers::validation(['error' => $validator->errors()->all()]);
        }

        $parametros = "
            <identidad>".$request->numeroIdentidad."</identidad>
            <NumeroRecibo>".$request->numeroRecibo."</NumeroRecibo>
            <CodigoInstitucion>" . env('CodigoInstitucion_Kiosko') . "</CodigoInstitucion>
            <CodigoSeguridad>" . env('CodigoSeguridad_Kiosko') . "</CodigoSeguridad>
            <UsuarioInstitucion>" . env('UsuarioInstitucion_Kiosko') . "</UsuarioInstitucion>
        ";
        
        $data = [$this->realizarSolicitudSOAP('RecuperarReciboTGR1', $parametros)];
        $message = ['success' => [__('Recuperar DNI')]];
        return ApiHelpers::success($data, $message);
    }








    /**
     * Función genérica para hacer solicitudes SOAP
     */
    private function makeSoapRequest($action, $xmlBody, $wsdl, $ws)
    {
        if ($ws == 'I') {
            $fields = '
                <Envelope xmlns="http://www.w3.org/2003/05/soap-envelope">
                    <Body>' . $xmlBody . '</Body>
                </Envelope>';
        } else {
            $fields = '<?xml version="1.0" encoding="utf-8"?>
                <soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">
                    <soap:Body>' . $xmlBody . '</soap:Body>
                </soap:Envelope>';
        }
        
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $wsdl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $fields,
            CURLOPT_HTTPHEADER => [
                'Content-Type: text/xml; charset=utf-8',
                'SOAPAction: "http://servicios.rnp.hn/' . $action . '"'
            ],
        ]);

        $response = curl_exec($curl);
        if (curl_errno($curl)) {
            $error_msg = curl_error($curl);
            curl_close($curl);
            return ['error' => "Error en la solicitud CURL: $error_msg"];
        }

        //die($response);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        return $this->parseSoapResponse($response, $action, $status);
    }

    /**
     * Procesar respuesta SOAP
     */
    private function parseSoapResponse($response, $action, $status = null)
    {
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string(trim((string) $response));
        $xmlError = libxml_get_last_error();
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (!$xml instanceof \SimpleXMLElement) {
            Log::error("SOAP {$action}: respuesta no es XML valido", [
                'http' => $status,
                'detalle' => $xmlError ? trim($xmlError->message) : 'respuesta vacia',
            ]);
            return ['error' => "El servicio {$action} no esta disponible en este momento."];
        }

        $namespaces = $xml->getNamespaces(true);
        $body = isset($namespaces['soap']) ? $xml->children($namespaces['soap'])->Body : null;
        $responseBody = $body instanceof \SimpleXMLElement
            ? $body->children($namespaces[''] ?? '')->{$action . 'Response'}
            : null;

        if (!$responseBody instanceof \SimpleXMLElement || !isset($responseBody->{$action . 'Result'})) {
            Log::error("SOAP {$action}: respuesta sin {$action}Result", ['http' => $status]);
            return ['error' => "El servicio {$action} devolvio una respuesta inesperada."];
        }

        return $responseBody->{$action . 'Result'};
    }


    private function realizarSolicitudSOAP($accion, $parametros)
    {
        $curl = curl_init();
        
        $soapEnvelope = '<?xml version="1.0" encoding="utf-8"?>
        <soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">
            <soap:Body>
                <' . $accion . ' xmlns="http://servicios.rnp.hn/">
                    ' . $parametros . '
                </' . $accion . '>
            </soap:Body>
        </soap:Envelope>';

        // https://soapservices.rnp.hn/API/WSkioskos.asmx
        // https://wstest.rnp.hn:1893/API/WSkioskos.asmx
    
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://wstest.rnp.hn:82/api/Wsappsrnp.asmx',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS =>$soapEnvelope,
            CURLOPT_HTTPHEADER => array(
              'Content-Type: text/xml; charset=utf-8',
              'SOAPAction: http://servicios.rnp.hn/'. $accion
            ),
          ));
    
        $response = curl_exec($curl);
        
        if (curl_errno($curl)) {
            $error_msg = curl_error($curl);
            curl_close($curl);
            die("Error en la solicitud CURL: $error_msg");
        }
        
        curl_close($curl);
    
        // Procesar la respuesta XML
        try {
            $xml = simplexml_load_string($response);
            $namespaces = $xml->getNamespaces(true);
            $body = $xml->children($namespaces['soap'])->Body;
            $responseBody = $body->children($namespaces[''])->{$accion . 'Response'};
        } catch (\Throwable $e) {
            die("Error procesando la respuesta XML: " . $e->getMessage());
        }
    
        return $responseBody->{$accion . 'Result'};
    }

}
