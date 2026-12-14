<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MaeNotario;
use DB;
use App\Http\Helpers\Api\Helpers as ApiHelpers;

class SearchController extends Controller
{
    public function buscar(Request $request)
    {
        $query = $request->input('query');

        $resultados = MaeNotario::where('dni', 'LIKE', "%$query%")->where('status', 1)->get();

        if ($resultados->isEmpty()) {
            return response()->json(['mensaje' => 'No se encontraron resultados.']);
        } else {
            return response()->json($resultados);
        }
    }


    public function buscarDNIApi(Request $request)
    {
        $query = $request->input('query');
        
        $xmlBody = '
            <Qry_InscripcionNacimiento xmlns="http://servicios.rnp.hn/">
                <NumeroIdentidad>' . $query . '</NumeroIdentidad>
                <CodigoInstitucion>' . env('CodigoInstitucion') . '</CodigoInstitucion>
                <CodigoSeguridad>' . env('CodigoSeguridad') . '</CodigoSeguridad>
                <UsuarioInstitucion>' . env('UsuarioInstitucion') . '</UsuarioInstitucion>
            </Qry_InscripcionNacimiento>';

        $response = $this->makeSoapRequest('Qry_InscripcionNacimiento', $xmlBody, env('wsRNP_I'), "I");

        if (isset($response['error'])) {
            return response()->json(['error' => $response['error']], 500);
        }
        
        // Convertir a formato json
        $json_result = json_encode($response);

        // Resultado
        echo $json_result;
        




    }

    public function obtenerListaElectoral($id)
    {
        $personal = DB::table('personal_votaciones')->where('periodo', $id)->get();
        return response()->json($personal);
    }


    public function obtenerMunicipiosPorDeptos($id)
    {
        $Municipios = DB::table('municipios')->where('codigodepto', $id)->get();
        return response()->json($Municipios);
    }

    public function obtenerRCMS($id1, $id2)
    {
        $rcms = DB::table('rcms')->where('idDepto', $id1)->where('idMunicipio', $id2)->get();
        return response()->json($rcms);
    }

    public function obtenerEmpleados($id1, $id2, $id3)
    {
        $empleados = DB::table('empleados')->where('idDepto', $id1)->where('idMunicipio', $id2)->where('rcm_id', $id3)->get();
        return response()->json($empleados);
    }

    public function obtenerStatusporLocal($id) 
    {
        $local = DB::table('tipo_inmuebles')->where('id', $id)->first();
        return response()->json($local);
    }

    public function obtenerAldeasPorMunicipios($id1, $id2)
    {
        $Aldeas = DB::table('tbl_dpge_a_aldea')->where('CODIGO_DEPARTAMENTO', $id1)->where('CODIGO_MUNICIPIO', $id2)->get();
        return response()->json($Aldeas);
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
        curl_close($curl);
        return $this->parseSoapResponse($response, $action);
    }

    /**
     * Procesar respuesta SOAP
     */
    private function parseSoapResponse($response, $action)
    {
        try {
            $xml = simplexml_load_string($response);
            $namespaces = $xml->getNamespaces(true);
            $body = $xml->children($namespaces['soap'])->Body;
            $responseBody = $body->children($namespaces[''])->{$action . 'Response'};

            return $responseBody->{$action . 'Result'};
        } catch (Exception $e) {
            return ['error' => "Error procesando la respuesta XML: " . $e->getMessage()];
        }
    }
}


