<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Chama o Gemini 2.5 Flash para curar um array de termos brutos.
 *
 * @param array $raw_terms  Items com 'id' e 'value'.
 * @return array|null       Array curado [{ value, source_ids, relevance_score }] ou null em caso de falha.
 */
function exame_gemini_curate_terms( array $raw_terms ): ?array {
    $api_key = defined('EXAME_GEMINI_API_KEY') ? EXAME_GEMINI_API_KEY : '';
    if ( empty($api_key) || empty($raw_terms) ) return null;

    $terms_json = wp_json_encode(
        array_map( fn($t) => [ 'id' => $t['id'], 'value' => $t['value'] ], $raw_terms )
    );

    $prompt = <<<PROMPT
Você é um curador de termos de busca em português. Receberá um array JSON de termos brutos digitados por usuários num campo de pesquisa.

Sua tarefa:
1. REMOVER termos ofensivos, inapropriados, absurdos ou sem sentido de busca
2. CORRIGIR erros de ortografia (ex: "Pisicologia" → "Psicologia", "Educacão" → "Educação")
3. UNIFICAR termos essencialmente idênticos após correção (manter somente um)
4. MANTER termos distintos separados mesmo que relacionados (ex: "Psicologia do dia a dia" e "Psicologia do cotidiano" são termos diferentes e devem ambos aparecer)
5. Atribuir um "relevance_score" de 1 a 10 para cada termo curado com base em dois critérios combinados:
   - ESPECIFICIDADE: termos específicos e acionáveis valem mais do que termos genéricos (ex: "como investir em fundos imobiliários" > "investimentos" > "dinheiro")
   - INTENÇÃO DE CONSUMO DE CONTEÚDO: o termo indica claramente que o usuário quer aprender, entender ou se informar sobre algo? (ex: "crise econômica 2025" > "bolsa" > "análise")
   - Escala: 8-10 = específico e com intenção clara; 4-7 = relevante mas genérico; 1-3 = vago ou sem intenção clara de consumo
6. Retornar SOMENTE JSON válido, sem markdown, sem explicação

Formato de entrada: [{"id": "...", "value": "..."}]
Formato de saída: [{"value": "...", "source_ids": ["id1", "id2"], "relevance_score": 8}]
Regras:
- "source_ids" contém os IDs dos termos originais que originaram este termo curado
- Para correções/unificações, inclua todos os IDs originais em source_ids
- Termos removidos simplesmente não aparecem na saída
- "relevance_score" deve ser um inteiro entre 1 e 10

Termos brutos:
$terms_json
PROMPT;

    $response = wp_remote_post(
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . $api_key,
        [
            'timeout'   => 30,
            'sslverify' => false,
            'headers'   => [ 'Content-Type' => 'application/json' ],
            'body'      => wp_json_encode( [
                'contents' => [ [ 'parts' => [ [ 'text' => $prompt ] ] ] ],
            ] ),
        ]
    );

    if ( is_wp_error($response) ) {
        exame_gemini_save_last_error( 'WP_Error: ' . $response->get_error_message() );
        return null;
    }

    $status   = wp_remote_retrieve_response_code($response);
    $raw_body = wp_remote_retrieve_body($response);
    $body     = json_decode( $raw_body, true );

    if ( $status !== 200 ) {
        $api_msg = $body['error']['message'] ?? $raw_body;
        exame_gemini_save_last_error( "HTTP $status: $api_msg" );
        return null;
    }

    $text   = $body['candidates'][0]['content']['parts'][0]['text'] ?? '';

    // Remove blocos de markdown caso o modelo os inclua mesmo sem responseMimeType
    $text   = preg_replace('/^```(?:json)?\s*/i', '', trim($text));
    $text   = preg_replace('/\s*```$/', '', $text);

    $parsed = json_decode( $text, true );

    if ( ! is_array($parsed) ) {
        exame_gemini_save_last_error( 'JSON inválido na resposta: ' . $text );
        return null;
    }

    exame_gemini_save_last_error( null );
    return $parsed;
}

function exame_gemini_save_last_error( ?string $msg ): void {
    update_option( 'exame_gemini_last_error', $msg, false );
}

function exame_gemini_get_last_error(): ?string {
    $v = get_option('exame_gemini_last_error', null);
    return is_string($v) ? $v : null;
}