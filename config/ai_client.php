<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';

/**
 * AiClient — Client Gemini API pour l'orientation médicale (Module 6 Rendezvouya).
 * Utilise GEMINI_API_KEY (et GEMINI_MODEL optionnel) via .env / config/secrets.php.
 * Retourne null en cas d'absence de clé, d'erreur réseau ou de réponse invalide
 * afin de permettre un repli transparent sur le moteur de règles hors-ligne.
 */
final class AiClient
{
    /**
     * Analyse des symptômes via Gemini et retourne une orientation structurée :
     * ['specialty' => string, 'is_emergency' => bool, 'urgency_badge' => string, 'guidance' => string]
     * ou null si le service IA n'est pas configuré / indisponible.
     *
     * @param string[] $allowedSpecialties
     */
    public static function triageSymptoms(string $symptoms, string $ageGroup, array $allowedSpecialties): ?array
    {
        $apiKey = app_env('GEMINI_API_KEY', '');
        if ($apiKey === '' || !function_exists('curl_init')) {
            return null;
        }

        $primaryModel = app_env('GEMINI_MODEL', 'gemini-flash-lite-latest');
        if (!preg_match('/^[a-zA-Z0-9._-]+$/', $primaryModel)) {
            $primaryModel = 'gemini-flash-lite-latest';
        }
        $modelsToTry = array_values(array_unique([
            $primaryModel,
            'gemini-flash-lite-latest',
            'gemini-2.5-flash-lite',
            'gemini-2.5-flash',
            'gemini-2.0-flash',
        ]));

        $ageLabel = match ($ageGroup) {
            'child'  => 'Enfant / Bébé',
            'senior' => 'Senior',
            default  => 'Adulte',
        };

        $specialtiesList = implode(', ', $allowedSpecialties);

        $systemInstruction = "Tu es l'assistant d'orientation médicale de Rendezvouya (Tunisie). "
            . "Tu comprends le français, l'arabe, la darija tunisienne (y compris en arabizi) et l'anglais. "
            . "À partir des symptômes et de la tranche d'âge du patient, tu dois UNIQUEMENT orienter vers une spécialité médicale "
            . "(sans poser de diagnostic définitif ni prescrire de médicaments). "
            . "La spécialité choisie DOIT être exactement l'une de ces valeurs : {$specialtiesList}. "
            . "Si les symptômes évoquent une urgence vitale (douleur thoracique intense, AVC, paralysie, détresse respiratoire, perte de connaissance, hémorragie grave), "
            . "mets is_emergency à true et indique d'appeler immédiatement le SAMU 190 (Tunisie). "
            . "Réponds STRICTEMENT en JSON valide avec les clés suivantes : "
            . '{"specialty": "...", "is_emergency": false, "urgency_badge": "...", "guidance": "..."} '
            . "(guidance en français clair, 2 à 3 phrases courtes maximum).";

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemInstruction]],
            ],
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => [['text' => "Tranche d'âge : {$ageLabel}\nSymptômes décrits : {$symptoms}"]],
                ],
            ],
            'generationConfig' => [
                'temperature'      => 0.2,
                'maxOutputTokens'  => 512,
                'responseMimeType' => 'application/json',
            ],
        ];

        $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($encoded === false) {
            return null;
        }

        $raw = null;
        foreach ($modelsToTry as $model) {
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
                . rawurlencode($model) . ':generateContent?key=' . rawurlencode($apiKey);

            $ch = curl_init($url);
            if ($ch === false) {
                continue;
            }

            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS     => $encoded,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT        => 15,
            ]);

            $resp = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if (is_string($resp) && $resp !== '' && $httpCode >= 200 && $httpCode < 300) {
                $raw = $resp;
                break;
            }
            error_log("[AiClient] {$model} HTTP {$httpCode}" . ($curlErr !== '' ? ' — ' . $curlErr : ''));
        }

        if ($raw === null) {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return null;
        }

        $text = (string) ($decoded['candidates'][0]['content']['parts'][0]['text'] ?? '');
        if ($text === '') {
            return null;
        }

        // Nettoyer d'éventuelles balises markdown ```json ... ```
        $text = trim(preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($text)) ?? $text);
        $result = json_decode($text, true);
        if (!is_array($result)) {
            return null;
        }

        $specialty = trim((string) ($result['specialty'] ?? ''));
        if (!in_array($specialty, $allowedSpecialties, true)) {
            return null;
        }

        $guidance = trim((string) ($result['guidance'] ?? ''));
        if ($guidance === '') {
            return null;
        }

        $isEmergency = (bool) ($result['is_emergency'] ?? false);
        $urgencyBadge = trim((string) ($result['urgency_badge'] ?? ''));
        if ($urgencyBadge === '') {
            $urgencyBadge = $isEmergency ? 'URGENCE — Appelez le SAMU 190' : 'Orientation : ' . $specialty;
        }

        return [
            'specialty'     => $specialty,
            'is_emergency'  => $isEmergency,
            'urgency_badge' => $urgencyBadge,
            'guidance'      => $guidance,
        ];
    }
}
