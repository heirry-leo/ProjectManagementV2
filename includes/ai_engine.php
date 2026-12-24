<?php
// includes/ai_engine.php

function getGeminiApiKey() {
    $keyFile = __DIR__ . '/ai_key.php';
    if (file_exists($keyFile)) {
        include $keyFile;
        return defined('GEMINI_API_KEY') ? GEMINI_API_KEY : '';
    }
    return '';
}

function askGemini($prompt) {
    $apiKey = getGeminiApiKey();
    if (empty($apiKey)) {
        return "Error: Gemini API Key is not set. Please configure it in AI Settings.";
    }

    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . $apiKey;
    
    $data = [
        "contents" => [
            [
                "parts" => [
                    ["text" => $prompt]
                ]
            ]
        ],
        "generationConfig" => [
            "temperature" => 0.2
        ]
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // For local XAMPP compat
    
    $response = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err) {
        return "cURL Error: " . $err;
    }

    $result = json_decode($response, true);
    if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
        return $result['candidates'][0]['content']['parts'][0]['text'];
    } elseif (isset($result['error'])) {
        return "API Error: " . $result['error']['message'];
    }

    return "Error: Unexpected response format from AI.";
}
