<?php

namespace App\Http\Controllers\Adocao;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class LocalidadeController extends Controller
{
    public function __invoke(string $cep): JsonResponse
    {
        Validator::make(['cep' => $cep], ['cep' => ['required', 'regex:/^\d{8}$/D']])->validate();

        $cliente = Http::acceptJson()->timeout(3);

        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            $cliente->withOptions(['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]]);
        }

        try {
            $resposta = $cliente->get("https://viacep.com.br/ws/{$cep}/json/");
        } catch (ConnectionException) {
            abort(503, 'Consulta de CEP temporariamente indisponível.');
        }

        abort_unless($resposta->successful(), 503, 'Consulta de CEP temporariamente indisponível.');
        abort_if(in_array($resposta->json('erro'), [true, 'true'], true), 404, 'CEP não encontrado.');

        $cidade = $resposta->json('localidade');
        $uf = $resposta->json('uf');
        abort_unless(is_string($cidade) && is_string($uf), 503, 'Consulta de CEP temporariamente indisponível.');

        return response()->json(['data' => ['cep' => $cep, 'cidade' => $cidade, 'uf' => $uf]]);
    }
}
